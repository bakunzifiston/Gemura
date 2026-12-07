<?php

return [
    'account_type' => [
        'Asset' => 'Asset',
        'Liability' => 'Liability',
        'Equity' => 'Equity',
        'Revenue' => 'Revenue',
        'Expense' => 'Expense',
    ],
    'borrower_type' => [
        'supplier' => 'Supplier',
        'customer' => 'Customer',
        'other' => 'Other',
    ],
    'status' => [
        'active' => 'Active',
        'closed' => 'Closed',
        'draft' => 'Draft',
        'open' => 'Open',
        'completed' => 'Completed',
        'generated' => 'Generated',
        'paid' => 'Paid',
    ],
    'source' => [
        'direct' => 'Direct',
        'payroll' => 'Payroll deduction',
    ],
    'currency' => [
        'RWF' => 'RWF',
    ],
    'kind' => [
        'one_time' => 'One-time',
        'recurring' => 'Recurring',
    ],
    'recurrence' => [
        'per_payroll' => 'Every payroll',
        'monthly' => 'Monthly',
    ],
    'amount_type' => [
        'fixed' => 'Fixed amount',
        'percentage' => 'Percentage of gross',
    ],
    'deduction_type' => [
        'fee' => 'Charge',
        'loan_repayment' => 'Loan repayment',
        'inventory_debt' => 'Inventory debt',
    ],
    'party_role' => [
        'supplier' => 'Supplier',
        'customer' => 'Customer',
    ],
    'sale_direction' => [
        'sold' => 'Sold',
        'bought' => 'Bought',
    ],
    'payment_state' => [
        'paid' => 'Paid',
        'partial' => 'Partly paid',
        'unpaid' => 'Unpaid',
    ],
    'credit_state' => [
        'credited' => 'Credited',
        'pending' => 'Not credited',
    ],
];
