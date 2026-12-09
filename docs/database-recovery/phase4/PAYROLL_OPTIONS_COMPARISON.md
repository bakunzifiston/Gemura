# D2 payroll approval: comparison of options A - D (decision paper, nothing enabled)

Status 9 December 2026. **No payroll payment is enabled or changed by this paper.** It supplements `PAYROLL_APPROVAL_PROPOSAL.md` with figures read from the development copy of the backup (read-only) and from the code.

## 1. Facts that drive the decision
| Fact | Value | Source |
|---|---|---|
| Accounts that generated payroll | **41** (217 runs) | `payroll_runs` |
| Payslips waiting to be paid | **3,038**, net **419,010,152 RWF**, in 37 accounts | `payroll_payslips` |
| Payslips already paid in the old system | 370, **all 370 paid by the person who created the run** | `paid_by = run.created_by` |
| Who can pay today (`payroll.approve`, `PayrollPayslipPolicy`) | `accountant` and `system_admin` only; there are **2** such people in tenant accounts, in other accounts | role grants |
| Members of the 41 payroll accounts by role | admin 32, customer 9, manager 4, supplier 2 | `user_accounts` |
| Payroll accounts by number of admins | **0 admins: 12**, 1 admin: 27, 2 or more: 2 | `user_accounts` |
| Payroll accounts with two or more members at all | **3 of 41** | `user_accounts` |
| What "pay" does (`PayslipService::pay`) | locks the payslip, sets `paid`, records the date and `paid_by`, writes the audit entry `payroll.payslip_paid`. It **moves no money** and posts **no journal entry** itself; the actual transfer happens outside the application | code |
| Existing controls that stay in every option | payer side only, positive net, not in the future, a payslip cannot be paid twice, overlapping periods refused, loan/inventory deductions capped by net | code, tests |
| Prepared, off by default | separation of duties: the person who generated a run cannot pay it (`finance.payroll_separation_of_duties`, env `PAYROLL_SEPARATION_OF_DUTIES`) | `config/finance.php` |

The one fact that changes the comparison: **only 3 of the 41 accounts have two people**, so any rule that needs a second person cannot be met by 38 of them.

## 2. The options
| | A. Accountant per MCC | B. Admin pays + separation of duties | C. Admin pays, as in the old system | D. Keep as is |
|---|---|---|---|---|
| Rule | Only a person appointed `accountant` pays | `admin` receives `payroll.approve`; the generator cannot be the payer | `admin` receives `payroll.approve`; no separation | Nobody pays until an accountant exists |
| Change needed | A way to appoint accountants (role request answered by a platform administrator, like D11); no grant change | One grant (`admin` + `payroll.approve`) and the flag set to true | One grant | None |
| **Security** | Strongest: payment authority is a distinct role; anti-escalation holds (an admin cannot create an accountant) | Strong in principle (two people) but also widens `payroll.approve` to every admin (32 people) | Weakest: one person can create and pay a run, as in the old system; widens `payroll.approve` to every admin | Strongest by default: no payment is possible |
| **Accounting integrity** | Clear segregation; the paying role is auditable; fits an accountant's normal duty | Segregation enforced by the application, audited (`paid_by`, run `created_by`) | No segregation; relies on the owner's honesty; 370/370 historical payments had none | Nothing changes; backlog of 3,038 slips (419 M RWF) stays open |
| **Operational effect** | Each MCC must name an accountant first; payroll stays blocked until appointed; realistic for MCCs that have staff | **Blocks 38 of 41 accounts** (one person only) and those with no admin (12); only the 3 two-person accounts can pay | Restores payroll everywhere an admin exists (29 of 41); 12 accounts with no admin stay blocked | Payroll stays blocked everywhere |
| Work for us | Appointment workflow + guide; role-request rule similar to D11 | Config + grant + tests (flag already built and tested) | One grant + test | None |
| Rollback | Remove the appointments | Set the flag false; remove the grant row | Remove the grant row | n/a |
| Residual risk | Slow adoption; an accountant could be a family member | Admins will be blocked and may ask for exceptions | Fraud and error without a second look | Operators pay outside the application with no record |

## 3. Recommendation
1. **A, with B's control as the end state.** Appoint an accountant (or equivalent second approver) per MCC through a request answered by a platform administrator, and switch separation of duties on once an MCC has two people. Do **not** choose C: it re-creates the control gap the clean-up removed.
2. **Do not choose B for everyone yet**: with one person per account it blocks nearly everyone, which is the same as D with extra steps. Use B only for accounts that already have two admins (2 accounts) after a dry run.
3. **Until then keep D**: payroll stays blocked, which is safe but is a business impact. The 3,038 generated payslips are not lost; they stay `generated`.
4. Before enabling anything for real money: a dry run on copies of two real MCC accounts in development; confirm that a paid status in the application matches a real transfer made outside it (the application does not move money).

## 4. What I need from you
- Choose A, B, C or D (or a mix by account size), and who names each MCC's payer.
- Confirm whether the application should ever move money, or only record that a payment was made (today only record).
- If A: approve making `accountant` a requestable role with the same safeguards as D11 (MCC only, platform administrator answers, never automatic).

## 5. Not done, on purpose
No grant of `payroll.approve`, no flag change, no new requestable role, no payment, no change to a payslip or run.
