<?php

namespace App\Services\Finance;

use App\Enums\WalletStatus;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Wallets. The schema has no wallet ledger, so a balance is never typed in: it starts at zero and
 * changes only through an explicit, reasoned, audited adjustment that cannot make it negative.
 */
class WalletService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if ($creating) {
            $data['code'] = $this->generateCode();
            $data['balance'] = '0.00';
        }

        $status = $this->value($model, $data, 'status');
        $status = $status instanceof WalletStatus ? $status->value : $status;
        $default = (bool) $this->value($model, $data, 'is_default');

        if ($default && $status !== 'active') {
            $this->fail('is_default', 'default_wallet_inactive');
        }

        if (! $default && $model->exists && $model->is_default && Wallet::query()->where('is_default', true)->whereKeyNot($model->getKey())->doesntExist()) {
            // The account must always keep a default wallet once it has one.
            $this->fail('is_default', 'default_wallet_required');
        }

        if ($status !== 'active' && $model->exists && bccomp((string) $model->balance, '0', 2) !== 0) {
            $this->fail('status', 'wallet_has_balance');
        }

        return $data;
    }

    /** Only one default wallet per account: promoting one demotes the others. */
    protected function afterSave(Model $model, array $data, bool $creating, User $user): void
    {
        if ($model->is_default) {
            Wallet::query()->where('is_default', true)->whereKeyNot($model->getKey())->update(['is_default' => false]);
        }
    }

    public function adjust(Wallet $wallet, string $amount, string $reason, User $user): Wallet
    {
        return DB::transaction(function () use ($wallet, $amount, $reason, $user) {
            DB::table('wallets')->where('id', $wallet->getKey())->lockForUpdate()->first();
            $wallet = Wallet::query()->findOrFail($wallet->getKey());
            $amount = bcadd($amount, '0', 2);

            if ($wallet->status !== WalletStatus::Active) {
                $this->fail('amount', 'wallet_not_active');
            }

            if (bccomp($amount, '0', 2) === 0) {
                $this->fail('amount', 'amount_invalid');
            }

            if (mb_strlen(trim($reason)) < 5) {
                $this->fail('reason', 'reason_required');
            }

            $after = bcadd((string) $wallet->balance, $amount, 2);

            if (bccomp($after, '0', 2) < 0) {
                $this->fail('amount', 'wallet_negative');
            }

            $before = (string) $wallet->balance;
            $wallet->forceFill(['balance' => $after, 'updated_by' => $user->getKey()])->save();
            $this->audit->record('wallets.adjusted', 'wallets', (string) $wallet->getKey(), $user, ['before' => $before, 'after' => $after, 'amount' => $amount, 'reason' => trim($reason)]);

            return $wallet;
        });
    }

    private function generateCode(): string
    {
        for ($i = 0; $i < 20; $i++) {
            $code = 'WLT-'.Str::upper(Str::random(8));

            if (! DB::table('wallets')->where('code', $code)->exists()) {
                return $code;
            }
        }

        $this->fail('code', 'code_generation_failed');
    }
}
