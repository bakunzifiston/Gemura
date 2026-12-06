<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Models\SupplierCustomer;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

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
            $this->fail('price_per_liter', 'customer_only');
        }

        return $data;
    }
}
