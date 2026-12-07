<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Enums\MilkSaleStatus;
use App\Models\Animal;
use App\Models\MccCreditEvent;
use App\Models\MccGateDelivery;
use App\Models\MccManifestLine;
use App\Models\MilkSale;
use App\Models\SupplierCustomer;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Community\Notifier;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Milk sales between a supplier account and a customer account.
 *
 * Amounts use bcmath (2 decimals) so money is never a float. Payments are appended to
 * payment_history and can never exceed the outstanding amount or be posted twice.
 */
class MilkSaleService extends DefaultResourceService
{
    public const METHODS = ['cash', 'mobile_money', 'bank_transfer', 'other'];

    public function __construct(AuditLogger $audit, private readonly Notifier $notifier)
    {
        parent::__construct($audit);
    }

    /** Edits lock the row first, so an edit can never slip in between the customer's acceptance and its effect. */
    public function update(\App\Crud\Resource $resource, Model $model, array $data, User $user): Model
    {
        return DB::transaction(function () use ($resource, $model, $data, $user) {
            DB::table('milk_sales')->where('id', $model->getKey())->lockForUpdate()->first();

            return parent::update($resource, MilkSale::query()->findOrFail($model->getKey()), $data, $user);
        });
    }

    /** The other party hears about a new sale that waits for its decision. */
    protected function afterSave(Model $model, array $data, bool $creating, User $user): void
    {
        if ($creating) {
            $this->tell($model, 'created', ['update_sales', 'create_sales'], $user);
        }
    }

    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $supplier = $this->value($model, $data, 'supplier_account_id');
        $customer = $this->value($model, $data, 'customer_account_id');

        if ($supplier === $customer) {
            $this->fail('customer_account_id', 'same_party');
        }

        if ($active !== $supplier && $active !== $customer) {
            $this->fail('supplier_account_id', 'not_a_party');
        }

        if (! $creating && $model->status !== MilkSaleStatus::Pending) {
            $this->fail('quantity', 'sale_locked');
        }

        $relationship = SupplierCustomer::query()->where('supplier_account_id', $supplier)->where('customer_account_id', $customer)->first();

        if ($relationship === null || $relationship->relationship_status->value !== 'active') {
            $this->fail($active === $supplier ? 'customer_account_id' : 'supplier_account_id', 'no_relationship');
        }

        if (blank($this->value($model, $data, 'unit_price'))) {
            $data['unit_price'] = $relationship->price_per_liter;
        }

        if (Carbon::parse($this->value($model, $data, 'sale_at'))->gt(now()->addHour())) {
            $this->fail('sale_at', 'date_in_future');
        }

        $this->checkSupplierOwnedLinks($model, $data, $supplier);
        $this->checkTraceability($model, $data, $supplier, $customer);

        if ($creating) {
            $data['recorded_by'] = $user->getKey();
            $data['status'] = MilkSaleStatus::Pending->value;
            $data['payment_status'] = 'unpaid';
            $data['amount_paid'] = '0.00';
        }

        return $data;
    }

    /** Production and animal links must belong to the SUPPLIER's account. */
    private function checkSupplierOwnedLinks(Model $model, array $data, string $supplier): void
    {
        if (filled($id = $this->value($model, $data, 'milk_production_id')) && ! DB::table('milk_productions')->where('id', $id)->where('account_id', $supplier)->exists()) {
            $this->fail('milk_production_id', 'link_not_supplier_owned');
        }

        if (filled($id = $this->value($model, $data, 'animal_id')) && ! DB::table('animals')->where('id', $id)->where('account_id', $supplier)->exists()) {
            $this->fail('animal_id', 'link_not_supplier_owned');
        }
    }

    /**
     * A sale linked to a delivery or manifest line must match its parties and may not exceed
     * the milk actually credited to that supplier.
     */
    private function checkTraceability(Model $model, array $data, string $supplier, string $customer): void
    {
        $deliveryId = $this->value($model, $data, 'mcc_gate_delivery_id');
        $lineId = $this->value($model, $data, 'mcc_manifest_line_id');

        if (blank($deliveryId) && blank($lineId)) {
            return;
        }

        if (filled($deliveryId) && filled($lineId)) {
            $this->fail('mcc_manifest_line_id', 'link_one_only');
        }

        // The database allows one sale per delivery and one per manifest line (unique indexes).
        foreach (['mcc_gate_delivery_id' => $this->value($model, $data, 'mcc_gate_delivery_id'), 'mcc_manifest_line_id' => $this->value($model, $data, 'mcc_manifest_line_id')] as $column => $value) {
            if (filled($value) && DB::table('milk_sales')->where($column, $value)->when($model->exists, fn ($q) => $q->where('id', '!=', $model->getKey()))->exists()) {
                $this->fail($column, 'link_already_used');
            }
        }

        $quantity = (string) $this->value($model, $data, 'quantity');

        if (filled($lineId)) {
            $line = MccManifestLine::query()->with('manifest')->findOrFail($lineId);
            $delivery = $line->manifest->gate_delivery_id;

            if ($line->farmer_supplier_account_id !== $supplier || $line->manifest->mcc_account_id !== $customer) {
                $this->fail('mcc_manifest_line_id', 'link_party_mismatch');
            }

            if (bccomp($quantity, (string) $line->declared_litres, 3) > 0) {
                $this->fail('quantity', 'exceeds_credited');
            }

            $deliveryId = $delivery;
        } else {
            $delivery = MccGateDelivery::query()->findOrFail($deliveryId);

            if ($delivery->mcc_account_id !== $customer || $delivery->source_account_id !== $supplier) {
                $this->fail('mcc_gate_delivery_id', 'link_party_mismatch');
            }
        }

        $credited = (string) MccCreditEvent::query()->where('mcc_gate_delivery_id', $deliveryId)->where('farmer_account_id', $supplier)->sum('volume_credited_litres');

        if (bccomp($credited, '0', 3) <= 0) {
            $this->fail(filled($lineId) ? 'mcc_manifest_line_id' : 'mcc_gate_delivery_id', 'not_credited');
        }

        $others = (string) MilkSale::query()
            ->whereIn('status', [MilkSaleStatus::Pending->value, MilkSaleStatus::Accepted->value])
            ->where(fn ($q) => $q->where('mcc_gate_delivery_id', $deliveryId)->orWhereIn('mcc_manifest_line_id', MccManifestLine::query()->whereHas('manifest', fn ($m) => $m->where('gate_delivery_id', $deliveryId))->select('id')))
            ->where('supplier_account_id', $supplier)
            ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))
            ->sum('quantity');

        if (bccomp(bcadd($others, $quantity, 3), $credited, 3) > 0) {
            $this->fail('quantity', 'exceeds_credited');
        }
    }

    /** A payroll run already paid (or is paying) the supplier for this period, so the sale is part of a payslip. */
    public static function inPayroll(MilkSale $sale): bool
    {
        return DB::table('payroll_payslips as p')->join('payroll_runs as r', 'r.id', '=', 'p.run_id')
            ->where('r.account_id', $sale->customer_account_id)->where('p.supplier_account_id', $sale->supplier_account_id)
            ->whereRaw('p.period_start::date <= ?::date', [$sale->sale_at->toDateString()])->whereRaw('p.period_end::date >= ?::date', [$sale->sale_at->toDateString()])->exists();
    }

    /** @return list<string> */
    public static function allowedTransitions(MilkSale $sale): array
    {
        $active = app(ActiveAccountContext::class)->accountId();
        $isCustomer = $sale->customer_account_id === $active;

        return match ($sale->status) {
            MilkSaleStatus::Pending => $isCustomer ? ['accepted', 'rejected', 'cancelled', 'deleted'] : ['cancelled', 'deleted'],
            MilkSaleStatus::Accepted => $isCustomer && bccomp((string) $sale->amount_paid, '0', 2) === 0 && ! self::inPayroll($sale) ? ['cancelled'] : [],
            MilkSaleStatus::Rejected, MilkSaleStatus::Cancelled => ['deleted'],
            default => [],
        };
    }

    /**
     * @throws ValidationException
     */
    public function transition(MilkSale $sale, MilkSaleStatus $to, User $user, ?string $reason = null): MilkSale
    {
        return DB::transaction(function () use ($sale, $to, $user, $reason) {
            DB::table('milk_sales')->where('id', $sale->getKey())->lockForUpdate()->first();
            $sale = MilkSale::query()->findOrFail($sale->getKey());

            if (! in_array($to->value, self::allowedTransitions($sale), true)) {
                $this->fail('status', $sale->status === MilkSaleStatus::Accepted && self::inPayroll($sale) ? 'sale_in_payroll' : 'transition_not_allowed');
            }

            if (in_array($to, [MilkSaleStatus::Rejected, MilkSaleStatus::Cancelled], true) && blank($reason)) {
                $this->fail('reason', 'reason_required');
            }

            $from = $sale->status;
            $note = filled($reason) ? trim(($sale->notes ? $sale->notes."\n" : '').'['.$to->value.'] '.$reason) : $sale->notes;
            $attributes = ['status' => $to, 'notes' => $note, 'updated_by' => $user->getKey()];
            $released = [];

            // A sale that no longer counts must not keep occupying its (unique) delivery / manifest-line link.
            if (in_array($to, [MilkSaleStatus::Rejected, MilkSaleStatus::Cancelled, MilkSaleStatus::Deleted], true)) {
                $released = array_filter(['mcc_gate_delivery_id' => $sale->mcc_gate_delivery_id, 'mcc_manifest_line_id' => $sale->mcc_manifest_line_id]);
                $attributes += array_fill_keys(array_keys($released), null);
            }

            $sale->forceFill($attributes)->save();

            $this->audit->record('milk-sales.status_changed', 'milk_sales', (string) $sale->getKey(), $user, ['from' => $from->value, 'to' => $to->value, 'reason' => $reason] + ($released ? ['released_links' => $released] : []));

            if (in_array($to, [MilkSaleStatus::Accepted, MilkSaleStatus::Rejected, MilkSaleStatus::Cancelled], true)) {
                $this->tell($sale, $to->value, ['view_sales', 'update_sales'], $user);
            }

            return $sale;
        });
    }

    /**
     * Records a payment made by the customer. Rejected: not accepted, not the customer,
     * non-positive, more than outstanding, or a reference already used on this sale.
     *
     * @param  array{amount: string, method: string, reference?: ?string, paid_at?: ?string}  $payment
     *
     * @throws ValidationException
     */
    public function recordPayment(MilkSale $sale, array $payment, User $user): MilkSale
    {
        return DB::transaction(function () use ($sale, $payment, $user) {
            DB::table('milk_sales')->where('id', $sale->getKey())->lockForUpdate()->first();
            $sale = MilkSale::query()->findOrFail($sale->getKey());

            if ($sale->customer_account_id !== app(ActiveAccountContext::class)->requireAccountId()) {
                $this->fail('amount', 'customer_only');
            }

            if ($sale->status !== MilkSaleStatus::Accepted) {
                $this->fail('amount', 'sale_not_accepted');
            }

            $amount = bcadd((string) $payment['amount'], '0', 2);
            $total = MilkSale::lineTotal($sale->quantity, $sale->unit_price);
            $outstanding = bcsub($total, (string) $sale->amount_paid, 2);

            if (bccomp($amount, '0', 2) <= 0) {
                $this->fail('amount', 'amount_invalid');
            }

            if (bccomp($amount, $outstanding, 2) > 0) {
                $this->fail('amount', 'exceeds_outstanding');
            }

            $history = $sale->payment_history ?? [];
            $reference = trim((string) ($payment['reference'] ?? ''));

            if ($reference !== '' && collect($history)->contains(fn ($p) => ($p['reference'] ?? $p['notes'] ?? null) === $reference)) {
                $this->fail('reference', 'duplicate_payment');
            }

            $paidAt = Carbon::parse($payment['paid_at'] ?? now())->toIso8601String();

            // `date`, `amount`, `notes` are the keys of entries written by the legacy system; they are
            // kept on new entries so existing readers keep working. The rest is additional detail.
            $history[] = [
                'id' => (string) Str::uuid(),
                'date' => $paidAt,
                'amount' => $amount,
                'notes' => $reference !== '' ? $reference : null,
                'method' => $payment['method'],
                'reference' => $reference !== '' ? $reference : null,
                'paid_at' => $paidAt,
                'recorded_by' => $user->getKey(),
                'recorded_at' => now()->toIso8601String(),
            ];

            $paid = bcadd((string) $sale->amount_paid, $amount, 2);
            $sale->forceFill([
                'payment_history' => $history,
                'amount_paid' => $paid,
                'payment_status' => bccomp($paid, $total, 2) === 0 ? 'paid' : 'unpaid', // stored vocabulary of the existing data: unpaid | paid
                'updated_by' => $user->getKey(),
            ])->save();

            $this->audit->record('milk-sales.payment_recorded', 'milk_sales', (string) $sale->getKey(), $user, ['amount' => $amount, 'method' => $payment['method'], 'outstanding_after' => bcsub($total, $paid, 2)]);
            $this->tell($sale, 'paid', ['view_sales', 'update_sales'], $user);

            return $sale;
        });
    }

    protected function deletionBlockers(Model $model): array
    {
        return ['sale_not_deletable'];
    }

    /** Notifies the members of the OTHER party (no names or amounts in the text). */
    private function tell(MilkSale $sale, string $event, array $codes, User $actor): void
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $other = $sale->supplier_account_id === $active ? $sale->customer_account_id : $sale->supplier_account_id;

        $this->notifier->toAccountMembers($other, $codes, __("dairy.sale.notify.{$event}_title"), __("dairy.sale.notify.{$event}_body"), exceptUserId: $actor->getKey());
    }
}
