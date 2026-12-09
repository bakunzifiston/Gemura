<?php

/*
 * The documented walk-in milk convention of the old system. GAHENGERI recorded milk from people who were not registered against two
 * placeholder accounts named "System" (no members): 598 purchases from "System" and 115 sales to "System", all imported from the old
 * system on 2025-08-25 (legacy ids), all accepted (evidence: docs/database-recovery/DATA_QUALITY_REPORT.md section 2).
 *
 * A sale is marked "Legacy" (and left out of the attention count) ONLY when ALL of these hold:
 *   1. the other party is a placeholder account named below with no members;
 *   2. one party is an account listed here (verified, by id);
 *   3. the sale was imported from the old system (it has a legacy id);
 *   4. it is accepted.
 * Anything else involving a "System" account (for example the 6 sales to KOPERATIVE KOZAMGI) stays flagged until someone verifies it
 * and adds the account here. Nothing is stored or changed on the sales.
 */
return [
    'placeholder_name' => 'System',

    // Verified accounts that used the convention (id => name, for people reading this file).
    'accounts' => [
        'd0fd05c3-868f-42df-b0a9-f51257cba91c' => 'GAHENGERI',
    ],
];
