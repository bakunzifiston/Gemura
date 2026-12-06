<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\SupplierTransferStatus;
use App\Models\SupplierTransfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Legacy supplier-to-MCC transfers: read-only (U16, the workflow is undefined). */
class SupplierTransferResource extends Resource
{
    public function model(): string
    {
        return SupplierTransfer::class;
    }

    public function slug(): string
    {
        return 'supplier-transfers';
    }

    public function module(): string
    {
        return 'mcc';
    }

    public function actions(): array
    {
        return [];
    }

    public function orderBy(): array
    {
        return ['submitted_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::datetime('submitted_at'),
            Field::relation('supplier_user_id', 'supplierUser', User::class, 'first_name'),
            Field::decimal('own_liters', 12, 3),
            Field::decimal('external_liters', 12, 3),
            Field::decimal('total_liters', 12, 3),
            Field::enum('status', SupplierTransferStatus::class),
            Field::decimal('accepted_liters', 12, 3)->hideOnIndex(),
            Field::decimal('rejected_liters', 12, 3)->hideOnIndex(),
            Field::textarea('rejection_reason'),
            Field::textarea('notes'),
            Field::datetime('processed_at')->hideOnIndex(),
        ];
    }

    public function title(Model $record): string
    {
        return ($record->submitted_at?->format('Y-m-d') ?? '').' · '.number_format((float) $record->total_liters, 3).' L';
    }
}
