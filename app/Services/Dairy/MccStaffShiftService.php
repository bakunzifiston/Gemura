<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionService;
use App\Models\MccStaffShift;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Floor staff (mcc_floor_operations) manage only their own shift; managers manage everyone's.
 */
class MccStaffShiftService extends DefaultResourceService
{
    public function __construct(AuditLogger $audit, private readonly PermissionService $permissions)
    {
        parent::__construct($audit);
    }

    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if ($model->exists && $model->mcc_account_id !== $active) {
            $this->fail('notes', 'owner_only');
        }

        $staffId = $this->value($model, $data, 'user_id');
        $staff = User::query()->findOrFail($staffId);
        $assignment = $this->permissions->membership($staff, $active);

        if ($assignment === null) {
            $this->fail('user_id', 'not_member');
        }

        if ($staffId !== $user->getKey() && ! $this->canManage($user, $active)) {
            $this->fail('user_id', 'own_shift_only');
        }

        $start = Carbon::parse($this->value($model, $data, 'started_at'));
        $end = $this->value($model, $data, 'ended_at');

        if ($start->gt(now()->addMinutes(5))) {
            $this->fail('started_at', 'date_in_future');
        }

        if (filled($end) && Carbon::parse($end)->lt($start)) {
            $this->fail('ended_at', 'end_before_start');
        }

        $open = blank($end) && MccStaffShift::query()->where('user_id', $staffId)->whereNull('ended_at')
            ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists();

        if ($open) {
            $this->fail('user_id', 'shift_open');
        }

        if ($creating) {
            $data['role_label_snapshot'] = $assignment->role_slug;
        }

        return $data;
    }

    public function end(MccStaffShift $shift, User $user): MccStaffShift
    {
        return DB::transaction(function () use ($shift, $user) {
            $active = app(ActiveAccountContext::class)->requireAccountId();
            DB::table('mcc_staff_shifts')->where('id', $shift->getKey())->lockForUpdate()->first();
            $shift = MccStaffShift::query()->findOrFail($shift->getKey());

            if ($shift->mcc_account_id !== $active) {
                $this->fail('ended_at', 'owner_only');
            }

            if ($shift->ended_at !== null) {
                $this->fail('ended_at', 'shift_closed');
            }

            if ($shift->user_id !== $user->getKey() && ! $this->canManage($user, $active)) {
                $this->fail('user_id', 'own_shift_only');
            }

            $shift->forceFill(['ended_at' => max(now(), $shift->started_at)])->save();
            $this->audit->record('staff-shifts.ended', 'mcc_staff_shifts', (string) $shift->getKey(), $user);

            return $shift;
        });
    }

    private function canManage(User $user, string $active): bool
    {
        return $this->permissions->can($user, 'mcc_manage_operations', $active);
    }
}
