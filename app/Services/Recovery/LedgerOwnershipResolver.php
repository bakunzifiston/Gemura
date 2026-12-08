<?php

namespace App\Services\Recovery;

use Illuminate\Database\Connection;

/**
 * Works out who owns each recovered ledger transaction (ENH-1 account_id) and HOW that is known (ENH-2 ownership_basis).
 *
 * The backup gives ledger transactions no owner, only the user who created them, and some users work for several accounts. The
 * transaction text, however, describes a record that does name its account, so ownership is CONFIRMED from that record:
 *  - "Milk collection from X - nL @ P Frw/L" / "Milk sale to X ..." -> the milk sale (same recorder, litres, price, timestamp):
 *    the buyer's account for a collection, the seller's account for a sale;
 *  - "Payroll payment to X - Period: a to b" -> the payroll run of the payslip with that net amount and period;
 *  - "Loan repayment from X (loan id prefix)" -> the lender of that loan;
 *  - "Sale of PRODUCT - n units to X" -> the account that owns the product.
 * A rule applies only when exactly ONE account results. Everything else falls back to the creator's default account and is
 * labelled as INFERRED (creator_sole_account when the creator belongs to a single account, creator_default otherwise).
 */
class LedgerOwnershipResolver
{
    private const SQL = <<<'SQL'
with base as (
  select t.id, t.created_by, t.transaction_date, t.total_amount, t.description, u.default_account_id as creator_account
  from accounting_transactions t left join users u on u.id = t.created_by
),
sale as (
  select b.id, count(distinct o.owner) n, min(o.owner::text)::uuid owner from base b
  join lateral (select case when m[1] = 'collection from' then s.customer_account_id else s.supplier_account_id end as owner
      from (select regexp_match(b.description, '^Milk (collection from|sale to) (.+) - ([0-9.]+)L @ ([0-9.]+) Frw/L') m) p
      join milk_sales s on s.recorded_by = b.created_by and s.quantity = p.m[3]::numeric and s.unit_price = p.m[4]::numeric and s.sale_at = b.transaction_date
      where p.m is not null) o on true
  group by b.id
),
payroll as (
  select b.id, count(distinct r.account_id) n, min(r.account_id::text)::uuid owner from base b
  join lateral (select regexp_match(b.description, '^Payroll payment to (.+) - Period: ([0-9-]+) to ([0-9-]+)') m) p on p.m is not null
  join payroll_payslips ps on ps.net_amount = b.total_amount and ps.period_start::date = p.m[2]::date and ps.period_end::date = p.m[3]::date
  join payroll_runs r on r.id = ps.run_id and r.account_id is not null
  group by b.id
),
loan as (
  select b.id, count(distinct l.lender_account_id) n, min(l.lender_account_id::text)::uuid owner from base b
  join lateral (select regexp_match(b.description, '^Loan repayment from .+ \(([0-9a-f]{8})\)') m) p on p.m is not null
  join loan_repayments lr on lr.amount = b.total_amount and lr.repayment_date::date = b.transaction_date::date
  join loans l on l.id = lr.loan_id and l.id::text like p.m[1] || '%'
  group by b.id
),
inv as (
  select b.id, count(distinct pr.account_id) n, min(pr.account_id::text)::uuid owner from base b
  join lateral (select regexp_match(b.description, '^Sale of (.+) - [0-9.]+ units to ') m) p on p.m is not null
  join inventory_sales s on s.total_amount = b.total_amount and s.sale_date::date = b.transaction_date::date
  join products pr on pr.id = s.product_id and pr.name = p.m[1] and pr.account_id is not null
  group by b.id
)
select b.id,
  case when sale.n = 1 then sale.owner when payroll.n = 1 then payroll.owner when loan.n = 1 then loan.owner when inv.n = 1 then inv.owner else b.creator_account end as account_id,
  case when sale.n = 1 then 'sale_record' when payroll.n = 1 then 'payroll_record' when loan.n = 1 then 'loan_record' when inv.n = 1 then 'inventory_record'
       when b.creator_account is not null then (case when (select count(*) from user_accounts ua where ua.user_id = b.created_by and ua.status = 'active') = 1 then 'creator_sole_account' else 'creator_default' end) end as basis,
  b.creator_account
from base b left join sale on sale.id = b.id left join payroll on payroll.id = b.id left join loan on loan.id = b.id left join inv on inv.id = b.id
SQL;

    /** @return array<string, array{account_id: ?string, basis: ?string}> transaction id => owner and basis */
    public function resolve(Connection $source): array
    {
        $map = [];

        foreach ($source->cursor('select id, account_id, basis from ('.self::SQL.') resolved') as $row) {
            $map[$row->id] = ['account_id' => $row->account_id, 'basis' => $row->basis];
        }

        return $map;
    }
}
