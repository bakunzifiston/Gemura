<?php

/*
| Dairy/MCC domain parameters. Configuration, not code, so the thresholds can be reviewed
| and changed without touching the business logic.
*/

return [
    // A manifest/credit may declare at most this much more than the volume measured at the gate
    // (weighing and metering are never exact). Over-declaring beyond it is rejected.
    'volume_tolerance_pct' => 2.0,

    // Keys accepted in a milk test's "detail" object, with their value type.
    'test_detail_keys' => [
        'temperature_c' => 'number',
        'fat_pct' => 'number',
        'snf_pct' => 'number',
        'density' => 'number',
        'ph' => 'number',
        'alcohol_test_positive' => 'boolean',
        'antibiotic_positive' => 'boolean',
        'adulteration_suspected' => 'boolean',
        'remarks' => 'string',
    ],
];
