<?php

// Kinyarwanda: written without a native proofreader; review before release.
return [
    'account_type' => [
        'Asset' => 'Umutungo',
        'Liability' => 'Umwenda',
        'Equity' => 'Imari shingiro',
        'Revenue' => 'Ibyinjira',
        'Expense' => 'Ibisohoka',
    ],
    'borrower_type' => [
        'supplier' => 'Utanga amata',
        'customer' => 'Ugura amata',
        'other' => 'Undi',
    ],
    'status' => [
        'active' => 'Irakora',
        'closed' => 'Yarangiye',
        'draft' => 'Igitabo',
        'open' => 'Irafunguye',
        'completed' => 'Cyarangiye',
        'generated' => 'Cyateguwe',
        'paid' => 'Cyishyuwe',
    ],
    'source' => [
        'direct' => 'Ako kanya',
        'payroll' => 'Ikuwe ku mushahara',
    ],
    'currency' => [
        'RWF' => 'RWF',
    ],
    'kind' => [
        'one_time' => 'Rimwe',
        'recurring' => 'Asubirwamo',
    ],
    'recurrence' => [
        'per_payroll' => 'Kuri buri mushahara',
        'monthly' => 'Buri kwezi',
    ],
    'amount_type' => [
        'fixed' => 'Amafaranga ahamye',
        'percentage' => 'Ijanisha ry\'ayose',
    ],
    'deduction_type' => [
        'fee' => 'Amafaranga akurwaho',
        'loan_repayment' => 'Ubwishyu bw\'inguzanyo',
        'inventory_debt' => 'Umwenda w\'ibikoresho',
    ],
    'party_role' => [
        'supplier' => 'Utanga amata',
        'customer' => 'Umukiriya',
    ],
    'sale_direction' => [
        'sold' => 'Byagurishijwe',
        'bought' => 'Byaguzwe',
    ],
    'payment_state' => [
        'paid' => 'Yishyuwe',
        'partial' => 'Yishyuwe igice',
        'unpaid' => 'Ntiyishyuwe',
    ],
    'review' => [
        'date_implausible' => 'Itariki idashoboka',
        'same_party' => 'Konti imwe ku mpande zombi',
        'paid_not_accepted' => 'Yishyuwe ariko ntiyemewe',
        'duplicate_probable' => 'Birashoboka ko ari kabiri',
        'duplicate_possible' => 'Hashobora kuba kabiri',
        'placeholder_party' => 'Konti isimbura',
        'legacy_walk_in' => 'Ibya kera',
        'no_relationship' => 'Nta mubano',
    ],
    'credit_state' => [
        'credited' => 'Yashyizwe kuri konti',
        'pending' => 'Ntiyashyizwe kuri konti',
    ],
];
