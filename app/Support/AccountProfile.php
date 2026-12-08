<?php

namespace App\Support;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Models\Animal;
use App\Models\Farm;
use App\Models\MilkProduction;
use App\Models\PigBatch;
use App\Models\PoultryFlock;
use App\Models\User;

/**
 * What kind of account the active account is, as far as the screens are concerned: a collection centre (MCC) and/or a farm. Used by
 * the dashboard and the sidebar so a collection centre does not see empty farm screens (and the other way round).
 */
class AccountProfile
{
    public function __construct(private readonly PermissionService $permissions, private readonly ActiveAccountContext $context) {}

    /** The person works as a collection centre in the active account (holds an MCC operations permission). */
    public function isCollectionCentre(User $user): bool
    {
        $account = $this->context->accountId();

        if ($account === null) {
            return false;
        }

        foreach (['mcc_view_operations', 'mcc_manage_operations', 'mcc_floor_operations'] as $code) {
            if ($this->permissions->can($user, $code, $account)) {
                return true;
            }
        }

        return false;
    }

    /** The active account keeps a farm: farms, animals, flocks, pig batches or milk production. */
    public function hasFarmData(): bool
    {
        return $this->context->accountId() !== null
            && (Farm::query()->exists() || Animal::query()->exists() || PoultryFlock::query()->exists() || PigBatch::query()->exists() || MilkProduction::query()->exists());
    }

    /** Farm screens are hidden for a collection centre that keeps no farm. */
    public function hidesFarmScreens(User $user): bool
    {
        return $this->isCollectionCentre($user) && ! $this->hasFarmData();
    }
}
