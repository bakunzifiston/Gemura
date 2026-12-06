<?php

/*
| Domain constants used by the farm modules. They are configuration, not code, so they
| can be reviewed and changed without touching business logic.
*/

return [
    // Typical gestation length in days, keyed by lower-cased species code. Used to
    // pre-fill the expected calving/farrowing date; users can always override it.
    'gestation_days' => [
        'cattle' => 283,
        'cow' => 283,
        'goat' => 150,
        'sheep' => 150,
        'pig' => 114,
    ],

    // Neutral weight classes suggested for pig batch weighings: [upper bound exclusive (kg), label].
    // A null bound is "and above". Users may type any band; this only fills it when left blank.
    'pig_weight_bands' => [
        [30, '< 30 kg'],
        [60, '30–60 kg'],
        [90, '60–90 kg'],
        [null, '≥ 90 kg'],
    ],
];
