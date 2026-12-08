<?php

/*
 * How test and demo records are recognised (see App\Services\Recovery\TestRecords). Nothing is stored or deleted: the
 * registry is computed from the data, and platform-wide statistics leave the flagged records out.
 *
 * A record is a test record only when it MATCHES a pattern AND shows no business activity, so a real farmer who happens to
 * have a placeholder e-mail address (supplier8@example.com) is never flagged.
 */
return [
    // Accounts of the demo seeder (DemoSeeder) are always demo records.
    'demo_account_codes' => ['DEMO-FARM', 'DEMO-MCC'],

    // Users of the demo seeder.
    'demo_user_email_pattern' => '%@demo.test',

    // Account names / user e-mails that look like test records. Flagged only when the record has no activity.
    'test_account_name_pattern' => '^Test( |$)',
    'test_user_email_pattern' => '^test@',

    // Explicit lists (ids) for anything the patterns cannot decide.
    'always_test_account_ids' => [],
    'always_test_user_ids' => [],
    'never_test_account_ids' => [],
    'never_test_user_ids' => [],
];
