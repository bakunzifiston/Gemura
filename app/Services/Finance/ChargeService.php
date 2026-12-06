<?php

namespace App\Services\Finance;

use App\Authorization\ActiveAccountContext;
use App\Models\Charge;
use App\Models\ChargeSupplier;
use App\Models\User;
use App\Services\Dairy\Counterparties;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Charges the buyer deducts from supplier payslips. One service for the charge and its supplier list.
 */
class ChargeService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if ($model instanceof ChargeSupplier || ($creating && $this->isSupplierLink($data))) {
            return $this->checkSupplierLink($model, $data, $active);
        }

        if ($creating) {
            $data['customer_account_id'] = $active;
        } elseif ($model->customer_account_id !== $active) {
            $this->fail('name', 'owner_only');
        }

        $kind = $this->value($model, $data, 'kind');
        $recurrence = $this->value($model, $data, 'recurrence');

        if ($kind === 'recurring' && blank($recurrence)) {
            $this->fail('recurrence', 'recurrence_required');
        }

        if ($kind === 'one_time') {
            $data['recurrence'] = null;
        }

        if ($this->value($model, $data, 'amount_type') === 'percentage' && bccomp((string) $this->value($model, $data, 'amount'), '100', 2) > 0) {
            $this->fail('amount', 'percentage_over_100');
        }

        $from = $this->value($model, $data, 'effective_from');
        $to = $this->value($model, $data, 'effective_to');

        if (filled($from) && filled($to) && Carbon::parse($to)->lt(Carbon::parse($from))) {
            $this->fail('effective_to', 'end_before_start');
        }

        return $data;
    }

    /** ChargeSupplier records carry charge_id + supplier_account_id (a charge has neither). */
    private function isSupplierLink(array $data): bool
    {
        return isset($data['charge_id']) && isset($data['supplier_account_id']);
    }

    /** @param  array<string, mixed>  $data */
    private function checkSupplierLink(Model $model, array $data, string $active): array
    {
        $charge = Charge::query()->findOrFail($this->value($model, $data, 'charge_id'));
        $supplier = $this->value($model, $data, 'supplier_account_id');

        if ($charge->customer_account_id !== $active) {
            $this->fail('charge_id', 'owner_only');
        }

        if ($charge->apply_to_all_suppliers) {
            $this->fail('charge_id', 'charge_applies_to_all');
        }

        if (! in_array($supplier, Counterparties::suppliersOf($active), true)) {
            $this->fail('supplier_account_id', 'no_relationship');
        }

        if (ChargeSupplier::query()->where('charge_id', $charge->getKey())->where('supplier_account_id', $supplier)->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists()) {
            $this->fail('supplier_account_id', 'duplicate_record');
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        if ($model instanceof ChargeSupplier) {
            return [];
        }

        return array_keys(array_filter([
            'charge_in_use' => DB::table('charge_applications')->where('charge_id', $model->getKey())->exists()
                || DB::table('payroll_deductions')->where('charge_id', $model->getKey())->exists(),
        ]));
    }
}
