<?php

/*
| Finance domain parameters (configuration, not code).
*/

return [
    // Chart of accounts: allowed account types.
    'account_types' => ['Asset', 'Liability', 'Equity', 'Revenue', 'Expense'],

    // Accounting transactions may not be dated further in the future than this many days.
    'max_future_days' => 1,

    // Payment methods for payslip payments and loan repayments.
    'payment_methods' => ['cash', 'mobile_money', 'bank_transfer', 'other'],

    // Loans: borrower types and statuses as used by the existing data.
    'borrower_types' => ['supplier', 'customer', 'other'],

    /*
     * D2 payroll (decision of 10 December 2026, Option A). The application only RECORDS that a payslip was paid; it never moves money.
     *
     * payroll_payments_enabled is the server-level ceiling of the master payment switch. It defaults to OFF. Even when it is on, payments
     * stay refused until a platform administrator also turns the audited switch on (Platform > Payroll payments). Nobody, including
     * accountants and system administrators, can record a payment while either is off.
     */
    'payroll_payments_enabled' => (bool) env('PAYROLL_PAYMENTS_ENABLED', false),

    /*
     * Separation of duties, decided per account: the person who generated a payroll run cannot record its payments.
     *   off    never enforced
     *   auto   enforced only in an account with at least `payroll_separation_min_approvers` active members who hold payroll.approve,
     *          so an independent approver always exists (an account with one approver is never blocked, only listed on Data Health)
     *   always enforced in every account
     * true / false (the earlier flag) are read as always / off.
     */
    'payroll_separation_of_duties' => env('PAYROLL_SEPARATION_OF_DUTIES', 'auto'),
    'payroll_separation_min_approvers' => 2,
];
