<?php

namespace App\Services\Market;

use App\Authorization\ActiveAccountContext;
use App\Enums\InventoryMovementReferenceType;
use App\Enums\InventoryMovementType;
use App\Models\InventorySale;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Dairy\Counterparties;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use App\Crud\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A sale of stock by the active account. Creating it takes the stock out (one sale_out movement,
 * same transaction) so a sale can never exist without its movement or exceed the stock.
 * Payments follow the existing vocabulary paid | partial | unpaid and can never exceed the total.
 */
class InventorySaleService extends DefaultResourceService
{
    public function __construct(AuditLogger $audit, private readonly StockService $stock)
    {
        parent::__construct($audit);
    }

    public function create(Resource $resource, array $data, User $user): Model
    {
        return DB::transaction(function () use ($data, $user) {
            $active = app(ActiveAccountContext::class)->requireAccountId();
            $product = $this->stock->lock($data['product_id']); // scoped: only the seller's own products

            $quantity = (int) $data['quantity'];
            $unit = bcadd((string) ($data['unit_price'] ?? $product->price), '0', 2);
            $buyerAccount = $data['buyer_account_id'] ?? null;
            $type = $data['buyer_type'];

            if ($buyerAccount === $active) {
                $this->fail('buyer_account_id', 'same_party');
            }

            if ($type === 'other') {
                if (blank($data['buyer_name'] ?? null)) {
                    $this->fail('buyer_name', 'buyer_required');
                }
            } elseif ($buyerAccount === null || ! in_array($buyerAccount, $type === 'supplier' ? Counterparties::suppliersOf($active) : Counterparties::customersOf($active), true)) {
                $this->fail('buyer_account_id', 'no_relationship');
            }

            if (Carbon::parse($data['sale_date'])->gt(now()->addMinutes(5))) {
                $this->fail('sale_date', 'date_in_future');
            }

            $sale = (new InventorySale)->forceFill([
                'product_id' => $product->getKey(), 'buyer_type' => $type, 'buyer_account_id' => $buyerAccount, 'buyer_name' => $data['buyer_name'] ?? null,
                'buyer_phone' => $data['buyer_phone'] ?? null, 'quantity' => bcadd((string) $quantity, '0', 2), 'unit_price' => $unit,
                'total_amount' => bcmul((string) $quantity, $unit, 2), 'amount_paid' => '0.00', 'payment_status' => 'unpaid',
                'sale_date' => $data['sale_date'], 'notes' => $data['notes'] ?? null, 'created_by' => $user->getKey(),
            ]);
            $sale->save();

            $this->stock->move($product, InventoryMovementType::SaleOut, $quantity, null, $unit, InventoryMovementReferenceType::InventorySale, $sale->getKey(), $user);
            $this->audit->record('inventory-sales.created', 'inventory_sales', (string) $sale->getKey(), $user, ['product_id' => $product->getKey(), 'quantity' => $quantity, 'total' => $sale->total_amount]);

            return $sale;
        });
    }

    /**
     * Records a payment received by the seller. Never above the outstanding amount.
     *
     * @throws ValidationException
     */
    public function recordPayment(InventorySale $sale, string $amount, User $user): InventorySale
    {
        return DB::transaction(function () use ($sale, $amount, $user) {
            DB::table('inventory_sales')->where('id', $sale->getKey())->lockForUpdate()->first();
            $sale = InventorySale::query()->with('product')->findOrFail($sale->getKey());

            if ($sale->product?->account_id !== app(ActiveAccountContext::class)->requireAccountId()) {
                $this->fail('amount', 'owner_only');
            }

            return $this->applyPayment($sale, $amount, $user, 'inventory-sales.payment_recorded');
        });
    }

    /** Shared by manual payments and payroll deductions; the caller holds the transaction. */
    public function applyPayment(InventorySale $sale, string $amount, User $user, string $audit): InventorySale
    {
        $amount = bcadd($amount, '0', 2);
        $outstanding = bcsub((string) $sale->total_amount, (string) $sale->amount_paid, 2);

        if (bccomp($amount, '0', 2) <= 0) {
            $this->fail('amount', 'amount_invalid');
        }

        if (bccomp($amount, $outstanding, 2) > 0) {
            $this->fail('amount', 'exceeds_outstanding');
        }

        $paid = bcadd((string) $sale->amount_paid, $amount, 2);
        $sale->forceFill(['amount_paid' => $paid, 'payment_status' => bccomp($paid, (string) $sale->total_amount, 2) === 0 ? 'paid' : 'partial'])->save();
        $this->audit->record($audit, 'inventory_sales', (string) $sale->getKey(), $user, ['amount' => $amount, 'outstanding_after' => bcsub((string) $sale->total_amount, $paid, 2)]);

        return $sale;
    }

    protected function deletionBlockers(Model $model): array
    {
        return ['sale_not_deletable'];
    }
}
