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
];
