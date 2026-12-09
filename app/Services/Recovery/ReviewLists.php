<?php

namespace App\Services\Recovery;

use App\Models\MilkSale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Builds the confirmation lists the account owners and the business use to decide on questionable recovered records. READ-ONLY: it
 * only selects; it never reverses, posts, merges, deletes or edits anything. One CSV per account and list, each with blank
 * decision columns to be filled in by a person, plus an index with the counts. Files hold personal data and are written to the
 * private (git-ignored) storage folder.
 *
 * Lists: D3 cancelled/rejected sales still posted in the ledger, D4 paid-then-cancelled sales (refund review), D5 sales with a
 * missing historical date, D8 duplicate-looking sales and shared national IDs, D9 ledger gaps (postings without a sale, accepted
 * sales without a posting).
 */
class ReviewLists
{
    private const DECISION = ['decision', 'decided_by', 'decided_on', 'note'];

    /** @var array<string, array<string, list<list<mixed>>>> list => account id => rows */
    private array $lists = [];

    /** @var array<string, list<string>> list => header */
    private array $headers = [];

    /** @var array<string, string> */
    private array $names = [];

    /**
     * Builds every list in memory.
     *
     * @return array<string, array{accounts: int, rows: int}> summary per list
     */
    public function build(): array
    {
        $this->lists = [];
        $this->names = DB::table('accounts')->pluck('name', 'id')->all();

        $this->d3();
        $this->d4();
        $this->d5();
        $this->d8Duplicates();
        $this->d8NationalIds();
        $this->d9();

        return collect($this->lists)->map(fn ($byAccount) => ['accounts' => count($byAccount), 'rows' => array_sum(array_map('count', $byAccount))])->all();
    }

    /** @return array<string, array<string, list<list<mixed>>>> */
    public function lists(): array
    {
        return $this->lists;
    }

    /**
     * Writes the lists below storage/app/private/recovery/review/<timestamp>/ and returns that folder.
     */
    public function write(): string
    {
        $dir = storage_path('app/private/recovery/review/'.now()->format('Ymd_His'));
        $index = [['list', 'account_id', 'account_name', 'rows', 'file']];

        foreach ($this->lists as $list => $byAccount) {
            File::ensureDirectoryExists("{$dir}/{$list}");

            foreach ($byAccount as $accountId => $rows) {
                $file = "{$list}/".($accountId === 'platform' ? 'platform' : $accountId).'.csv';
                File::put("{$dir}/{$file}", $this->csv([...$this->headers[$list], ...self::DECISION], $rows));
                $index[] = [$list, $accountId, $accountId === 'platform' ? 'Platform (no owning account)' : ($this->names[$accountId] ?? ''), count($rows), $file];
            }
        }

        File::put("{$dir}/INDEX.csv", $this->csv($index[0], array_slice($index, 1)));

        return $dir;
    }

    // ------------------------------------------------------------------ D3

    /** Cancelled/rejected sales whose ledger posting has no accepted twin: one list per ledger owner. */
    private function d3(): void
    {
        $this->headers['d3_cancelled_still_posted'] = ['posting_id', 'posting_date', 'counterparty', 'litres', 'unit_price', 'excess_value_rwf', 'sale_ids', 'sale_statuses', 'proposed_treatment'];

        $rows = DB::select("
            with lp as (select t.id tx_id, t.account_id owner, t.created_by, t.transaction_date, t.created_at,
                substring(t.description from ' - ([0-9.]+)L @')::numeric q, substring(t.description from '@ ([0-9.]+) Frw/L')::numeric p
                from accounting_transactions t where t.ownership_basis is not null and t.description like 'Milk %'),
            k as (select s.recorded_by, s.sale_at, s.quantity, s.unit_price, count(*) filter (where s.status = 'accepted') accepted, count(*) filter (where s.status in ('cancelled', 'rejected')) invalid,
                string_agg(s.id::text, ' ' order by s.created_at) filter (where s.status in ('cancelled', 'rejected')) invalid_ids, string_agg(s.status::text, ' ' order by s.created_at) filter (where s.status in ('cancelled', 'rejected')) statuses,
                (array_agg(s.supplier_account_id))[1] sup, (array_agg(s.customer_account_id))[1] cust
                from milk_sales s where s.sale_at >= '2026-01-01' and s.sale_at < '2026-05-25' group by 1, 2, 3, 4)
            select lp.owner, lp.tx_id, lp.transaction_date, k.quantity, k.unit_price, k.invalid_ids, k.statuses, k.sup, k.cust, k.accepted, k.invalid,
                (select count(*) from lp l2 where l2.created_by = k.recorded_by and l2.transaction_date = k.sale_at and l2.q = k.quantity and l2.p = k.unit_price) postings,
                row_number() over (partition by k.recorded_by, k.sale_at, k.quantity, k.unit_price order by lp.created_at) n
            from k join lp on lp.created_by = k.recorded_by and lp.transaction_date = k.sale_at and lp.q = k.quantity and lp.p = k.unit_price where k.invalid > 0 order by lp.owner, lp.transaction_date");

        foreach ($rows as $r) {
            // only the postings beyond the number of accepted sales belong to cancelled/rejected ones
            if ($r->n <= $r->accepted) {
                continue;
            }

            $other = $r->owner === $r->sup ? $r->cust : $r->sup;
            $this->add('d3_cancelled_still_posted', (string) $r->owner, [$r->tx_id, $r->transaction_date, $this->names[$other] ?? '', $r->quantity, $r->unit_price, bcmul((string) $r->quantity, (string) $r->unit_price, 2), $r->invalid_ids, $r->statuses, 'REVERSE the posting (journal reversal) if the sale is really void']);
        }
    }

    // ------------------------------------------------------------------ D4

    /** Sales paid in full but cancelled/rejected: listed for BOTH parties (payer and receiver). */
    private function d4(): void
    {
        $this->headers['d4_refund_review'] = ['sale_id', 'your_role', 'other_party', 'sale_date', 'status', 'last_change', 'litres', 'unit_price', 'amount_paid_rwf', 'payment_events_recorded', 'question'];

        foreach (DB::select("select s.id, s.supplier_account_id, s.customer_account_id, s.status, s.sale_at::date sale_date, s.updated_at::date last_change, s.quantity, s.unit_price, s.amount_paid,
                coalesce(jsonb_array_length(s.payment_history), 0) events from milk_sales s where s.status in ('cancelled', 'rejected') and s.amount_paid > 0 order by s.sale_at") as $s) {
            foreach (['supplier' => [$s->supplier_account_id, $s->customer_account_id], 'customer' => [$s->customer_account_id, $s->supplier_account_id]] as $role => [$me, $other]) {
                $this->add('d4_refund_review', (string) $me, [$s->id, $role === 'customer' ? 'buyer (payer)' : 'seller (receiver)', $this->names[$other] ?? '', $s->sale_date, $s->status, $s->last_change, $s->quantity, $s->unit_price, $s->amount_paid, $s->events,
                    $s->events === 0 ? 'No payment is recorded. Was money really paid? (NEVER_PAID / PAID_REFUND_DUE / PAID_KEEP)' : 'A payment is recorded. Was it refunded? (REFUNDED / REFUND_DUE / PAID_KEEP)']);
            }
        }
    }

    // ------------------------------------------------------------------ D5

    /** Sales whose date is impossible (before 2000): listed under their customer account, supplier by supplier. */
    private function d5(): void
    {
        $this->headers['d5_missing_dates'] = ['sale_id', 'legacy_id', 'supplier', 'recorded_pseudo_date', 'created_at', 'litres', 'unit_price', 'value_rwf', 'real_date_yyyy_mm_dd'];

        foreach (DB::select("select s.id, s.legacy_id, s.customer_account_id, s.supplier_account_id, s.sale_at, s.created_at, s.quantity, s.unit_price, round(s.quantity * s.unit_price, 2) v
                from milk_sales s where s.sale_at < '2000-01-01' and s.status <> 'deleted' order by s.customer_account_id, s.supplier_account_id, s.sale_at") as $s) {
            $this->add('d5_missing_dates', (string) $s->customer_account_id, [$s->id, $s->legacy_id, $this->names[$s->supplier_account_id] ?? '', $s->sale_at, $s->created_at, $s->quantity, $s->unit_price, $s->v, '']);
        }
    }

    // ------------------------------------------------------------------ D8

    /** Probable and possible duplicate groups, under both parties. Groups of distinct legacy records are NOT listed. */
    private function d8Duplicates(): void
    {
        $this->headers['d8_duplicate_sales'] = ['group', 'classification', 'your_role', 'other_party', 'sale_date', 'litres', 'value_each_rwf', 'sale_ids', 'statuses', 'payment_statuses', 'seconds_between_entries', 'question'];

        $review = MilkSale::reviewSql();
        $groups = DB::select("with ms as (select milk_sales.*, ({$review}) as flag from milk_sales where milk_sales.status <> 'deleted')
            select md5(supplier_account_id::text || customer_account_id::text || sale_at::text || quantity::text) g, supplier_account_id, customer_account_id, sale_at, quantity, min(round(quantity * unit_price, 2)) each_value,
              case when bool_or(flag = 'duplicate_probable') then 'probable' else 'possible' end cls, string_agg(id::text, ' ' order by created_at) ids, string_agg(status::text, ' ' order by created_at) statuses, string_agg(payment_status, ' ' order by created_at) pays,
              extract(epoch from (max(created_at) - min(created_at)))::int seconds
            from ms group by supplier_account_id, customer_account_id, sale_at, quantity having count(*) > 1 and (bool_or(flag = 'duplicate_probable') or bool_or(flag = 'duplicate_possible')) order by 4");

        foreach ($groups as $g) {
            foreach (['seller (supplier)' => [$g->supplier_account_id, $g->customer_account_id], 'buyer (customer)' => [$g->customer_account_id, $g->supplier_account_id]] as $role => [$me, $other]) {
                $this->add('d8_duplicate_sales', (string) $me, [$g->g, $g->cls, $role, $this->names[$other] ?? '', substr((string) $g->sale_at, 0, 10), $g->quantity, $g->each_value, $g->ids, $g->statuses, $g->pays, $g->seconds,
                    'Were these separate deliveries? (SEPARATE / DUPLICATE_CANCEL_EXTRA)']);
            }
        }
    }

    /** Shared national IDs, one row per user, routed to the account that onboarded them (or to the platform). IDs are masked. */
    private function d8NationalIds(): void
    {
        $this->headers['d8_shared_national_ids'] = ['group', 'masked_id', 'group_size', 'user_id', 'name', 'phone', 'account_type', 'registered', 'registration_type', 'sales_recorded', 'looks_like', 'question'];

        $rows = DB::select("with sh as (select nid, count(*) n from users where nid is not null and btrim(nid) <> '' group by nid having count(*) > 1)
            select md5(u.nid) g, left(u.nid, 3) || '…' || right(u.nid, 2) masked, sh.n, u.id, u.name, u.phone, u.account_type::text kind, u.created_at::date created, u.registration_type::text reg,
              (select count(*) from milk_sales s where s.recorded_by = u.id) recorded, u.created_by, (select c.default_account_id from users c where c.id = u.created_by) onboarding_account,
              (u.nid ~ '^(.)\\1+\$' or length(btrim(u.nid)) < 10) placeholder, sh.n >= 8 bulk
            from users u join sh on sh.nid = u.nid order by sh.n desc, u.nid, u.created_at");

        foreach ($rows as $r) {
            $looks = $r->placeholder ? 'placeholder number' : ($r->bulk ? 'one ID copied onto many people' : 'shared by a few people');
            $this->add('d8_shared_national_ids', $r->onboarding_account ? (string) $r->onboarding_account : 'platform', [$r->g, $r->masked, $r->n, $r->id, $r->name, $r->phone, $r->kind, $r->created, $r->reg, $r->recorded, $looks,
                'Is this the real ID of this person? (REAL / CLEAR_ID_ASK_PERSON / DEACTIVATE_DUPLICATE_ACCOUNT). Accounts are never merged.']);
        }
    }

    // ------------------------------------------------------------------ D9

    /** Ledger gaps: accepted sales with no posting, and postings with no sale. Per account that keeps a ledger. */
    private function d9(): void
    {
        $this->headers['d9_sales_without_posting'] = ['sale_id', 'sale_date', 'counterparty', 'litres', 'unit_price', 'value_rwf', 'candidate_posting_ids', 'question'];
        $this->headers['d9_postings_without_sale'] = ['posting_id', 'posting_date', 'description', 'amount_rwf', 'candidate_sale_ids', 'question'];

        $rows = DB::select("
            with lp as (select t.id tx_id, t.account_id owner, t.created_by, t.transaction_date, t.total_amount, t.description,
                substring(t.description from ' - ([0-9.]+)L @')::numeric q, substring(t.description from '@ ([0-9.]+) Frw/L')::numeric p
                from accounting_transactions t where t.ownership_basis is not null and t.description like 'Milk %'),
            poster as (select distinct owner from lp),
            miss as (select s.* from milk_sales s where s.status = 'accepted' and s.sale_at >= '2026-01-01' and s.sale_at < '2026-05-25'
                and not exists (select 1 from lp where lp.created_by = s.recorded_by and lp.transaction_date = s.sale_at and lp.q = s.quantity and lp.p = s.unit_price)),
            unm as (select lp.* from lp where lp.transaction_date >= '2026-01-01' and not exists (select 1 from milk_sales s where s.recorded_by = lp.created_by and s.sale_at = lp.transaction_date and s.quantity = lp.q and s.unit_price = lp.p))
            select 'sale' kind, m.id::text id, m.sale_at::text dt, case when p1.owner is not null then m.supplier_account_id end sup_owner, case when p2.owner is not null then m.customer_account_id end cust_owner,
              m.supplier_account_id, m.customer_account_id, m.quantity::text q, m.unit_price::text p, round(m.quantity * m.unit_price, 2)::text v,
              (select string_agg(u.tx_id::text, ' ') from unm u where u.transaction_date::date = m.sale_at::date and u.q = m.quantity and u.owner in (m.supplier_account_id, m.customer_account_id)) candidates, null::text descr
            from miss m left join poster p1 on p1.owner = m.supplier_account_id left join poster p2 on p2.owner = m.customer_account_id
            union all
            select 'posting', u.tx_id::text, u.transaction_date::text, u.owner, null, null, null, u.q::text, u.p::text, u.total_amount::text,
              (select string_agg(m.id::text, ' ') from miss m where m.sale_at::date = u.transaction_date::date and m.quantity = u.q and u.owner in (m.supplier_account_id, m.customer_account_id)), u.description
            from unm u");

        foreach ($rows as $r) {
            if ($r->kind === 'posting') {
                $this->add('d9_postings_without_sale', (string) $r->sup_owner, [$r->id, $r->dt, $r->descr, $r->v, $r->candidates ?? '', 'Which sale is this posting for, or is it wrong? (MATCHES_SALE:<id> / KEEP_NO_SALE / WRONG_REVERSE)']);

                continue;
            }

            foreach (array_filter([$r->sup_owner => $r->customer_account_id, $r->cust_owner => $r->supplier_account_id]) as $owner => $other) {
                $this->add('d9_sales_without_posting', (string) $owner, [$r->id, substr($r->dt, 0, 10), $this->names[$other] ?? '', $r->q, $r->p, $r->v, $r->candidates ?? '', 'Should this sale be in your ledger? (POST_IT / ALREADY_POSTED:<id> / NOT_IN_LEDGER)']);
            }

            if ($r->sup_owner === null && $r->cust_owner === null) {
                $this->add('d9_sales_without_posting', 'platform', [$r->id, substr($r->dt, 0, 10), $this->names[$r->customer_account_id] ?? '', $r->q, $r->p, $r->v, '', 'Neither party keeps a milk ledger: confirm nothing is needed. (NOT_IN_LEDGER)']);
            }
        }
    }

    // ------------------------------------------------------------------ helpers

    /** @param  list<mixed>  $row */
    private function add(string $list, string $account, array $row): void
    {
        $this->lists[$list][$account][] = [...$row, '', '', '', ''];
    }

    /**
     * @param  list<string>  $header
     * @param  list<list<mixed>>  $rows
     */
    private function csv(array $header, array $rows): string
    {
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, $header);

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v) ? "'".$v : $v, $row));
        }

        rewind($handle);
        $out = (string) stream_get_contents($handle);
        fclose($handle);

        return $out;
    }
}
