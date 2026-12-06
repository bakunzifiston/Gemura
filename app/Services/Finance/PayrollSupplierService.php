<?php

namespace App\Services\Finance;

use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Payment terms of a supplier. The schema allows one configuration per supplier across the platform. */
class PayrollSupplierService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if ($creating && DB::table('payroll_suppliers')->where('supplier_account_id', $data['supplier_account_id'])->exists()) {
            $this->fail('supplier_account_id', 'duplicate_record');
        }

        return $data;
    }
}
