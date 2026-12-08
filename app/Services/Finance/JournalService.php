<?php

namespace App\Services\Finance;

use App\Authorization\ActiveAccountContext;
use App\Models\AccountingTransaction;
use App\Models\AccountingTransactionEntry;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Double-entry posting. A journal is posted atomically and balanced to the cent; once posted it
 * is never changed: a mistake is corrected with a reversal that mirrors it.
 *
 * Amounts are strings with two decimals (bcmath) - never floats.
 */
class JournalService
{
    public const RESERVED_TAG_PREFIXES = ['reversal_of:'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{transaction_date: string, description?: ?string, farm_id?: ?string, dairy_share_pct?: ?string, cost_tags?: list<string>}  $header
     * @param  list<array{account_id: string, debit?: ?string, credit?: ?string, description?: ?string}>  $lines
     *
     * @throws ValidationException
     */
    public function post(array $header, array $lines, User $user): AccountingTransaction
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $normalised = $this->normalise($lines);

        return DB::transaction(function () use ($header, $normalised, $user, $active) {
            $this->assertAccountsUsable(array_column($normalised, 'account_id'));

            [$debits, $credits] = $this->totals($normalised);

            if (bccomp($debits, $credits, 2) !== 0) {
                $this->fail('lines', 'journal_unbalanced', ['debits' => $debits, 'credits' => $credits]);
            }

            if (bccomp($debits, '0', 2) <= 0) {
                $this->fail('lines', 'journal_empty');
            }

            $tags = $this->cleanTags($header['cost_tags'] ?? []);

            return $this->persist($header, $normalised, $debits, $tags, $user, $active, 'accounting.posted');
        });
    }

    /**
     * Posts a mirror image of an existing transaction. Allowed once, never on a reversal itself.
     *
     * @throws ValidationException
     */
    public function reverse(AccountingTransaction $original, string $reason, User $user): AccountingTransaction
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        return DB::transaction(function () use ($original, $reason, $user, $active) {
            DB::table('accounting_transactions')->where('id', $original->getKey())->lockForUpdate()->first();
            $original = AccountingTransaction::query()->with('entries')->findOrFail($original->getKey());

            if (collect($original->cost_tags ?? [])->contains(fn ($t) => str_starts_with($t, 'reversal_of:'))) {
                $this->fail('reason', 'cannot_reverse_a_reversal');
            }

            if (AccountingTransaction::query()->whereRaw('? = any(cost_tags)', ['reversal_of:'.$original->getKey()])->exists()) {
                $this->fail('reason', 'already_reversed');
            }

            if (trim($reason) === '') {
                $this->fail('reason', 'reason_required');
            }

            $lines = $original->entries->map(fn ($e) => [
                'account_id' => $e->account_id,
                'debit' => bcadd((string) $e->credit_amount, '0', 2),
                'credit' => bcadd((string) $e->debit_amount, '0', 2),
                'description' => $e->description,
            ])->all();

            [$debits] = $this->totals($lines);

            $reversal = $this->persist([
                'transaction_date' => now()->toDateTimeString(),
                'description' => Str::limit('Reversal of '.($original->reference_number ?: '#'.substr((string) $original->getKey(), 0, 8)).': '.trim($reason), 480, ''),
                'farm_id' => $original->farm_id,
                'dairy_share_pct' => $original->dairy_share_pct,
            ], $lines, $debits, [...($original->cost_tags ?? []), 'reversal_of:'.$original->getKey()], $user, $active, 'accounting.reversed', [
                'reverses' => $original->getKey(), 'reason' => trim($reason),
            ]);

            // A reversal of a transaction whose owner was only INFERRED is itself provisional: it must not look verified.
            if (in_array($original->ownership_basis, AccountingTransaction::OWNERSHIP_INFERRED, true)) {
                DB::table('accounting_transactions')->where('id', $reversal->getKey())->update(['ownership_basis' => $original->ownership_basis]);
            }

            return $reversal;
        });
    }

    /**
     * @param  list<array{account_id: string, debit: string, credit: string, description: ?string}>  $lines
     * @param  list<string>  $tags
     * @param  array<string, mixed>  $context
     */
    private function persist(array $header, array $lines, string $total, array $tags, User $user, string $active, string $action, array $context = []): AccountingTransaction
    {
        $tx = (new AccountingTransaction)->forceFill([
            'account_id' => $active,
            'transaction_date' => $header['transaction_date'],
            'reference_number' => $this->reference(),
            'description' => $header['description'] ?? null,
            'total_amount' => $total,
            'farm_id' => $header['farm_id'] ?? null,
            'dairy_share_pct' => $header['dairy_share_pct'] ?? null,
            'cost_tags' => $tags,
            'created_by' => $user->getKey(),
        ]);
        $tx->save();

        foreach ($lines as $line) {
            (new AccountingTransactionEntry)->forceFill([
                'transaction_id' => $tx->getKey(),
                'account_id' => $line['account_id'],
                'debit_amount' => $line['debit'],
                'credit_amount' => $line['credit'],
                'description' => $line['description'],
            ])->save();
        }

        $this->audit->record($action, 'accounting_transactions', (string) $tx->getKey(), $user, ['reference' => $tx->reference_number, 'total' => $total, 'lines' => count($lines)] + $context);

        return $tx;
    }

    /**
     * Each line carries exactly one positive amount (debit XOR credit).
     *
     * @param  list<array<string, mixed>>  $lines
     * @return list<array{account_id: string, debit: string, credit: string, description: ?string}>
     */
    private function normalise(array $lines): array
    {
        if (count($lines) < 2) {
            $this->fail('lines', 'journal_min_lines');
        }

        return array_map(function ($line) {
            $debit = bcadd((string) ($line['debit'] ?? '0') ?: '0', '0', 2);
            $credit = bcadd((string) ($line['credit'] ?? '0') ?: '0', '0', 2);
            $d = bccomp($debit, '0', 2) > 0;
            $c = bccomp($credit, '0', 2) > 0;

            if ($d === $c || bccomp($debit, '0', 2) < 0 || bccomp($credit, '0', 2) < 0) {
                $this->fail('lines', 'journal_line_side');
            }

            return ['account_id' => $line['account_id'], 'debit' => $debit, 'credit' => $credit, 'description' => $line['description'] ?? null];
        }, $lines);
    }

    /** @return array{0: string, 1: string} */
    private function totals(array $lines): array
    {
        return [
            array_reduce($lines, fn ($c, $l) => bcadd($c, $l['debit'], 2), '0.00'),
            array_reduce($lines, fn ($c, $l) => bcadd($c, $l['credit'], 2), '0.00'),
        ];
    }

    /** @param  list<string>  $ids */
    private function assertAccountsUsable(array $ids): void
    {
        $found = ChartOfAccount::query()->whereIn('id', array_unique($ids))->where('is_active', true)->count();

        if ($found !== count(array_unique($ids))) {
            $this->fail('lines', 'chart_account_invalid');
        }
    }

    /**
     * @param  list<string>  $tags
     * @return list<string>
     */
    private function cleanTags(array $tags): array
    {
        $out = [];

        foreach ($tags as $tag) {
            $tag = Str::lower(trim($tag));

            foreach (self::RESERVED_TAG_PREFIXES as $reserved) {
                if (str_starts_with($tag, $reserved)) {
                    $this->fail('cost_tags', 'tag_reserved');
                }
            }

            if ($tag !== '') {
                $out[$tag] = $tag;
            }
        }

        return array_values($out);
    }

    private function reference(): string
    {
        for ($i = 0; $i < 20; $i++) {
            $ref = 'JV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

            if (! DB::table('accounting_transactions')->where('reference_number', $ref)->exists()) {
                return $ref;
            }
        }

        $this->fail('reference_number', 'code_generation_failed');
    }

    /** @param  array<string, mixed>  $replace */
    private function fail(string $field, string $key, array $replace = []): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}", $replace)]);
    }
}
