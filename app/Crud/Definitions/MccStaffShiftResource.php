<?php

namespace App\Crud\Definitions;

use App\Authorization\ActiveAccountContext;
use App\Crud\Field;
use App\Crud\Resource;
use App\Models\MccStaffShift;
use App\Models\User;
use App\Services\Dairy\MccStaffShiftService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MccStaffShiftResource extends Resource
{
    public function model(): string
    {
        return MccStaffShift::class;
    }

    public function slug(): string
    {
        return 'staff-shifts';
    }

    public function module(): string
    {
        return 'mcc';
    }

    public function orderBy(): array
    {
        return ['started_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('user_id', 'user', User::class)->required()->immutable()->scopedBy(function ($q) {
                $q->whereIn('id', DB::table('account_memberships')->where('account_id', app(ActiveAccountContext::class)->requireAccountId())->where('status', 'active')->select('user_id'));
            }),
            Field::datetime('started_at')->required()->default(now()),
            Field::datetime('ended_at'),
            Field::text('role_label_snapshot', 64)->hideOnForm(),
            Field::textarea('notes'),
        ];
    }

    public function service(): DefaultResourceService
    {
        return app(MccStaffShiftService::class);
    }

    public function showPartial(): ?string
    {
        return 'dairy.shift';
    }

    public function showData(Model $record): array
    {
        return ['open' => $record->ended_at === null];
    }
}
