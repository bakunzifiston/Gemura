<?php

return [
    'app_name' => 'Gemura',
    'language' => 'Language',
    'login' => [
        'title' => 'Sign in',
        'subtitle' => 'Use your phone number or e-mail address.',
        'identifier' => 'Phone number or e-mail',
        'password' => 'Password',
        'submit' => 'Sign in',
        'forgot' => 'Forgot your password?',
    ],
    'forgot' => [
        'title' => 'Reset your password',
        'subtitle' => 'Enter the e-mail address of your account and we will send you a reset link.',
        'email' => 'E-mail address',
        'submit' => 'Send reset link',
        'back' => 'Back to sign in',
    ],
    'reset' => [
        'title' => 'Choose a new password',
        'password' => 'New password',
        'confirm' => 'Confirm new password',
        'hint' => 'At least 8 characters, with letters and numbers.',
        'submit' => 'Save password',
        'link_sent' => 'If an account with that e-mail address exists, a reset link has been sent.',
        'invalid_token' => 'This reset link is invalid or has expired. Please request a new one.',
        'expired' => 'This reset link is invalid or has expired.',
        'request_new' => 'Request a new link',
        'done' => 'Your password has been changed. You can now sign in.',
    ],
    'home' => [
        'title' => 'Signed in',
        'welcome' => 'Welcome, :name',
        'logout' => 'Sign out',
        'last_login' => 'Last sign-in',
        'never' => 'First sign-in',
    ],
    'mail' => [
        'subject' => 'Reset your Gemura password',
        'greeting' => 'Hello :name,',
        'body' => 'We received a request to reset your password. The link below is valid for :minutes minutes.',
        'action' => 'Reset password',
        'ignore' => 'If you did not request this, you can safely ignore this e-mail.',
    ],
];
