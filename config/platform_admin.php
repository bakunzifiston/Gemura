<?php

/*
 * Details of the FIRST platform administrator, read by `php artisan gemura:platform:bootstrap-admin` when the matching
 * command option is not given. Put them in the server's .env (never in Git). There is deliberately NO password setting:
 * the password is typed at the hidden prompt (or read from the environment variable named by --password-env) and is
 * never stored in configuration, logs or the audit trail.
 */
return [
    'first_name' => env('PLATFORM_ADMIN_FIRST_NAME'),
    'last_name' => env('PLATFORM_ADMIN_LAST_NAME'),
    'email' => env('PLATFORM_ADMIN_EMAIL'),
    'phone' => env('PLATFORM_ADMIN_PHONE'),
];
