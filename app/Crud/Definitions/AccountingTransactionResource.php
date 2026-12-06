<?php

namespace App\Crud\Definitions;

use App\Crud\Field;
use App\Crud\Resource;
use App\Models\AccountingTransaction;
use App\Models\Farm;
use Illuminate\Database\Eloquent\Model;

/**
 * Posted journal entries: read-only here. They are created with the journal form and corrected
 * only by reversal, never edited or deleted.
 */
class AccountingTransactionResource extends Resource
{
    public function model(): string
    {
        return AccountingTransaction::class;
    }

    public function slug(): string
    {
        return 'journal';
    }

    public function module(): string
    {
        return 'accounting';
    }

    public function actions(): array
    {
        return [];
    }

    public function orderBy(): array
    {
        return ['transaction_date', 'desc'];
    }

    public function searchable(): array
    {
        return ['reference_number', 'description'];
    }

    public function fields(): array
    {
        return [
            Field::text('reference_number', 60),
            Field::datetime('transaction_date'),
            Field::text('description', 500),
            Field::decimal('total_amount', 15, 2),
            Field::relation('farm_id', 'farm', Farm::class)->hideOnIndex(),
            Field::decimal('dairy_share_pct', 5, 2)->hideOnIndex(),
            Field::tags('cost_tags')->hideOnIndex(),
        ];
    }

    public function createLink(): ?array
    {
        return ['route' => 'journal.create', 'ability' => 'create'];
    }

    public function title(Model $record): string
    {
        return (string) $record->reference_number;
    }

    public function showPartial(): ?string
    {
        return 'accounting.entries';
    }

    public function showData(Model $record): array
    {
        $entries = $record->load('entries.account')->entries ?? collect();
        $reversalOf = collect($record->cost_tags ?? [])->first(fn ($t) => str_starts_with($t, 'reversal_of:'));

        return [
            'entries' => $record->entries()->with('account')->orderBy('created_at')->orderBy('id')->get(),
            'reversal_of' => $reversalOf ? substr($reversalOf, 12) : null,
            'reversed' => AccountingTransaction::query()->whereRaw('? = any(cost_tags)', ['reversal_of:'.$record->getKey()])->value('id'),
        ];
    }
}
