<?php

return [
    'payment_recorded' => 'Payment recorded.',
    'methods' => [
        'cash' => 'Cash',
        'mobile_money' => 'Mobile money',
        'bank_transfer' => 'Bank transfer',
        'other' => 'Other',
    ],
    'sale' => [
        'amounts' => 'Amounts',
        'change_status' => 'Change status',
        'reason' => 'Reason (required to reject or cancel)',
        'payments' => 'Payments',
        'no_payments' => 'No payments recorded.',
        'paid_at' => 'Paid at',
        'amount' => 'Amount',
        'method' => 'Method',
        'reference' => 'Reference',
        'record_payment' => 'Record payment',
    ],
    'credited' => 'Delivery credited to the farmers.',
    'credit' => [
        'title' => 'Crediting',
        'done' => 'This delivery has been credited.',
        'hint' => 'Credits the accepted milk to the farmers. Requires decided quality tests (and an accepted manifest for route-operator deliveries). Can be done once.',
        'action' => 'Credit delivery',
    ],
    'manifest' => [
        'volumes' => 'Volumes',
        'declared' => 'Declared (litres)',
        'gate' => 'Gate volume (litres)',
        'variance' => 'Variance (litres)',
        'workflow' => 'Workflow',
        'submit' => 'Submit manifest',
        'accept' => 'Accept',
        'reject' => 'Reject',
        'reject_reason' => 'Reason for rejection',
        'reopen' => 'Reopen as draft',
    ],
    'test' => [
        'decide' => 'Record the result',
        'record' => 'Record result',
    ],
    'shift' => [
        'end' => 'End shift',
    ],
    'state' => [
        'unpaid' => 'Unpaid',
        'partial' => 'Partly paid',
        'paid' => 'Paid',
    ],
];
