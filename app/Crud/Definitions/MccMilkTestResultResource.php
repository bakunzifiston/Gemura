<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Enums\MccMilkTestOutcome;
use App\Enums\MccSourceResolutionStatus;
use App\Models\MccGateDelivery;
use App\Models\MccManifestLine;
use App\Models\MccMilkTestResult;
use App\Models\MilkRejectionReason;
use App\Models\User;
use App\Services\Dairy\MccMilkTestResultService;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

class MccMilkTestResultResource extends Resource
{
    public function model(): string
    {
        return MccMilkTestResult::class;
    }

    public function slug(): string
    {
        return 'test-results';
    }

    public function module(): string
    {
        return 'collections';
    }

    public function orderBy(): array
    {
        return ['tested_at', 'desc'];
    }

    public function fields(): array
    {
        return [
            Field::relation('mcc_gate_delivery_id', 'mccGateDelivery', MccGateDelivery::class, 'arrived_at')->required()->immutable(),
            Field::relation('manifest_line_id', 'manifestLine', MccManifestLine::class, 'container_id')->immutable(),
            Field::enum('outcome', MccMilkTestOutcome::class)->hideOnForm(),
            Field::text('rejection_cause', 500)->hideOnForm(),
            Field::enum('source_resolution_status', MccSourceResolutionStatus::class),
            Field::json('detail'),
            Field::datetime('tested_at')->hideOnForm(),
            Field::relation('tested_by_user_id', 'testedByUser', User::class)->hideOnForm()->hideOnIndex(),
        ];
    }

    public function title(Model $record): string
    {
        return __('resources.test-results.singular').' · '.($record->tested_at?->format('Y-m-d H:i') ?? __('enums.MccMilkTestOutcome.pending'));
    }

    public function service(): DefaultResourceService
    {
        return app(MccMilkTestResultService::class);
    }

    public function showPartial(): ?string
    {
        return 'dairy.test';
    }

    public function showData(Model $record): array
    {
        return [
            'reasons' => MilkRejectionReason::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all(),
            'pending' => $record->outcome === MccMilkTestOutcome::Pending,
        ];
    }
}
