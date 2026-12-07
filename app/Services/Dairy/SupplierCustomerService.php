<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Models\Account;
use App\Models\SupplierCustomer;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The customer (buyer, usually an MCC) registers its suppliers and agrees the price;
 * suppliers see the relationship but cannot change it.
 */
class SupplierCustomerService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if ($creating) {
            // The buyer is always the active account; the form does not offer it, so it is set here.
            $data['customer_account_id'] = $active;

            if ($data['supplier_account_id'] === $active) {
                $this->fail('supplier_account_id', 'same_party');
            }

            if (SupplierCustomer::query()->where('supplier_account_id', $data['supplier_account_id'])->where('customer_account_id', $active)->exists()) {
                $this->fail('supplier_account_id', 'relationship_exists');
            }
        } elseif ($model->customer_account_id !== $active) {
            // The supplier side may only activate or deactivate; the agreed price stays the customer's decision.
            $priceChanged = array_key_exists('price_per_liter', $data) && bccomp((string) $data['price_per_liter'], (string) $model->price_per_liter, 2) !== 0;
            $quantityChanged = array_key_exists('average_supply_quantity', $data) && bccomp((string) ($data['average_supply_quantity'] ?? '0'), (string) ($model->average_supply_quantity ?? '0'), 2) !== 0;

            if ($model->supplier_account_id !== $active || $priceChanged || $quantityChanged) {
                $this->fail('price_per_liter', 'customer_only');
            }
        }

        return $data;
    }

    /**
     * Links another account to the active one. $direction "supplier": the other account supplies milk to us (we are the
     * customer and agree the price); "customer": it buys milk from us.
     *
     * @throws ValidationException
     */
    public function register(User $actor, Account $other, string $direction, string $price, ?string $averageQuantity): SupplierCustomer
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if ($other->getKey() === $active) {
            $this->fail('account_id', 'same_party');
        }

        if ($other->status->value !== 'active' || $other->type->value === 'admin') {
            $this->fail('account_id', 'account_unavailable');
        }

        [$supplierId, $customerId] = $direction === 'supplier' ? [$other->getKey(), $active] : [$active, $other->getKey()];

        return DB::transaction(function () use ($actor, $supplierId, $customerId, $price, $averageQuantity, $direction, $other) {
            // Serialise concurrent registrations of the same pair.
            DB::table('accounts')->whereIn('id', [$supplierId, $customerId])->orderBy('id')->lockForUpdate()->get();

            $existing = SupplierCustomer::query()->where('supplier_account_id', $supplierId)->where('customer_account_id', $customerId)->first();

            if ($existing !== null) {
                $this->fail('account_id', $existing->relationship_status->value === 'active' ? 'relationship_exists' : 'relationship_inactive');
            }

            $relationship = (new SupplierCustomer)->forceFill([
                'supplier_account_id' => $supplierId, 'customer_account_id' => $customerId, 'price_per_liter' => bcadd($price, '0', 2),
                'average_supply_quantity' => bcadd($averageQuantity === null || $averageQuantity === '' ? '0' : $averageQuantity, '0', 2),
                'relationship_status' => 'active', 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            $relationship->save();

            $this->audit->record('supplier-relationships.created', 'suppliers_customers', (string) $relationship->getKey(), $actor, [
                'direction' => $direction, 'other_account_id' => $other->getKey(), 'price_per_liter' => $relationship->price_per_liter,
            ]);

            return $relationship;
        });
    }
}
