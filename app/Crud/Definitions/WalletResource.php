<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\WalletStatus;
use App\Enums\WalletType;
use App\Models\Wallet;
use App\Services\Farm\DefaultResourceService;
use App\Services\Finance\WalletService;
use Illuminate\Database\Eloquent\Model;

class WalletResource extends Resource
{
    public function model(): string
    {
        return Wallet::class;
    }

    public function slug(): string
    {
        return 'wallets';
    }

    public function module(): string
    {
        return 'wallets';
    }

    public function actions(): array
    {
        return ['create', 'edit'];
    }

    public function fields(): array
    {
        return [
            Field::text('code', 40)->hideOnForm(),
            Field::enum('type', WalletType::class)->required()->default(WalletType::Regular),
            Field::enum('status', WalletStatus::class)->required()->default(WalletStatus::Active),
            Field::choice('currency', ['RWF'])->required()->default('RWF')->immutable(),
            Field::boolean('is_default'),
            Field::boolean('is_joint'),
            Field::decimal('balance', 15, 2)->hideOnForm(),
        ];
    }

    public function title(Model $record): string
    {
        return (string) $record->code;
    }

    public function service(): DefaultResourceService
    {
        return app(WalletService::class);
    }

    public function showPartial(): ?string
    {
        return 'finance.wallet';
    }
}
