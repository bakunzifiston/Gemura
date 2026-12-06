<?php

namespace App\Services\Finance;

use App\Authorization\ActiveAccountContext;
use App\Crud\Resource;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\User;
use App\Services\Dairy\Counterparties;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Loans and repayments. The lender is always the active account. amount_repaid always equals the sum
 * of repayments (the existing data satisfies this), a repayment can never exceed the outstanding
 * amount, and a fully repaid loan is closed. Arithmetic uses bcmath.
 */
class LoanService extends DefaultResourceService
{
    /** Creates a Loan or a LoanRepayment, depending on the resource. */
    public function create(Resource $resource, array $data, User $user): Model
    {
        if ($resource->model() === LoanRepayment::class) {
            return $this->recordRepayment(Loan::query()->findOrFail($data['loan_id']), $data['amount'], $data['repayment_date'], $data['notes'] ?? null, 'direct', $user);
        }

        return parent::create($resource, $data, $user);
    }

    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if (! $creating && $model->lender_account_id !== $active) {
            $this->fail('notes', 'owner_only');
        }

        $type = $this->value($model, $data, 'borrower_type');
        $borrower = $this->value($model, $data, 'borrower_account_id');
        $name = $this->value($model, $data, 'borrower_name');

        if ($creating) {
            $data['lender_account_id'] = $active;
            $data['status'] = 'active';
            $data['amount_repaid'] = '0.00';
        }

        if ($borrower === $active) {
            $this->fail('borrower_account_id', 'same_party');
        }

        if (blank($borrower) && blank($name)) {
            $this->fail('borrower_account_id', 'borrower_required');
        }

        if (in_array($type, ['supplier', 'customer'], true) && blank($borrower)) {
            $this->fail('borrower_account_id', 'borrower_account_required');
        }

        if (filled($borrower)) {
            $reachable = $type === 'customer' ? Counterparties::customersOf($active) : Counterparties::suppliersOf($active);

            if ($type !== 'other' && ! in_array($borrower, $reachable, true)) {
                $this->fail('borrower_account_id', 'no_relationship');
            }
        }

        $disbursed = Carbon::parse($this->value($model, $data, 'disbursement_date'));

        if ($disbursed->gt(now()->addDay())) {
            $this->fail('disbursement_date', 'date_in_future');
        }

        if (filled($due = $this->value($model, $data, 'due_date')) && Carbon::parse($due)->lt($disbursed)) {
            $this->fail('due_date', 'due_before_disbursement');
        }

        if (! $creating && DB::table('loan_repayments')->where('loan_id', $model->getKey())->exists()
            && ((isset($data['principal']) && bccomp((string) $data['principal'], (string) $model->principal, 2) !== 0)
                || (array_key_exists('borrower_account_id', $data) && $data['borrower_account_id'] !== $model->borrower_account_id))) {
            $this->fail('principal', 'loan_has_repayments');
        }

        return $data;
    }

    /**
     * Records a repayment and keeps the loan consistent, atomically.
     *
     * @param  string  $source  'direct' or 'payroll'
     */
    public function recordRepayment(Loan $loan, string $amount, string $date, ?string $notes, string $source, User $user, bool $requireLender = true): LoanRepayment
    {
        return DB::transaction(function () use ($loan, $amount, $date, $notes, $source, $user, $requireLender) {
            DB::table('loans')->where('id', $loan->getKey())->lockForUpdate()->first();
            $loan = Loan::query()->findOrFail($loan->getKey());

            if ($requireLender && $loan->lender_account_id !== app(ActiveAccountContext::class)->requireAccountId()) {
                $this->fail('amount', 'owner_only');
            }

            if ($loan->status !== 'active') {
                $this->fail('amount', 'loan_closed');
            }

            $amount = bcadd($amount, '0', 2);
            $outstanding = bcsub((string) $loan->principal, (string) $loan->amount_repaid, 2);

            if (bccomp($amount, '0', 2) <= 0) {
                $this->fail('amount', 'amount_invalid');
            }

            if (bccomp($amount, $outstanding, 2) > 0) {
                $this->fail('amount', 'exceeds_outstanding');
            }

            $when = Carbon::parse($date);

            if ($when->gt(now()->addMinutes(5))) {
                $this->fail('repayment_date', 'date_in_future');
            }

            if ($when->lt($loan->disbursement_date->startOfDay())) {
                $this->fail('repayment_date', 'before_disbursement');
            }

            $repayment = (new LoanRepayment)->forceFill(['loan_id' => $loan->getKey(), 'amount' => $amount, 'repayment_date' => $when, 'notes' => $notes, 'source' => $source]);
            $repayment->save();

            $repaid = bcadd((string) $loan->amount_repaid, $amount, 2);
            $loan->forceFill(['amount_repaid' => $repaid, 'status' => bccomp($repaid, (string) $loan->principal, 2) === 0 ? 'closed' : 'active'])->save();

            $this->audit->record('loans.repayment_recorded', 'loans', (string) $loan->getKey(), $user, [
                'amount' => $amount, 'source' => $source, 'outstanding_after' => bcsub((string) $loan->principal, $repaid, 2), 'repayment_id' => $repayment->getKey(),
            ]);

            return $repayment;
        });
    }
}
