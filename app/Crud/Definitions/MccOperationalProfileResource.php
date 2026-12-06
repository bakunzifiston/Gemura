<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\MccOperationalProfile;
use App\Services\Dairy\MccOperationalProfileService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

class MccOperationalProfileResource extends Resource
{
    public function model(): string
    {
        return MccOperationalProfile::class;
    }

    public function slug(): string
    {
        return 'operational-profile';
    }

    public function module(): string
    {
        return 'mcc';
    }

    public function actions(): array
    {
        return ['create', 'edit'];
    }

    public function orderBy(): array
    {
        return ['updated_at', 'desc'];
    }

    public function fields(): array
    {
        $n = fn (string $k, int $p, int $s) => Field::decimal($k, $p, $s, 0, 10 ** ($p - $s) - 1);

        return [
            $n('daily_milk_volume_litres', 12, 3),
            $n('max_milk_one_day_litres', 12, 3)->hideOnIndex(),
            Field::integer('total_farmers_supplying', 0, 1000000),
            Field::integer('new_farmers_last_3_months', 0, 1000000)->hideOnIndex(),
            Field::integer('expected_daily_deliveries', 0, 1000000),
            Field::integer('milk_transporters_count', 0, 1000000)->hideOnIndex(),
            $n('average_distance_km', 10, 2)->hideOnIndex(),
            $n('furthest_farm_km', 10, 2)->hideOnIndex(),
            Field::text('evening_milk_pattern', 120)->hideOnIndex(),
            Field::text('own_milk_transport_type', 160)->hideOnIndex(),
            $n('generator_capacity_kva', 10, 2),
            Field::json('power_supply_sources'),
            Field::text('tank_capacity_sufficiency', 120)->hideOnIndex(),
            Field::textarea('insufficient_capacity_plan'),
            Field::text('mobile_connectivity', 120)->hideOnIndex(),
            Field::text('record_system', 160)->hideOnIndex(),
            Field::text('main_buyer_name', 255)->hideOnIndex(),
            Field::textarea('formal_supply_agreement_details'),
            Field::integer('avg_days_delivery_to_payment', 0, 3650)->hideOnIndex(),
            $n('average_annual_revenue_rwf', 15, 2)->hideOnIndex(),
            Field::datetime('captured_at')->hideOnForm(),
        ];
    }

    public function title(Model $record): string
    {
        return __('resources.operational-profile.title');
    }

    public function service(): DefaultResourceService
    {
        return app(MccOperationalProfileService::class);
    }
}
