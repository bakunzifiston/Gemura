<?php

return [
    'no_active_account' => 'No active account selected.',
    'not_a_member' => 'You do not have active access to that account.',
    'support_read_only' => 'Support access is read-only.',
    'support_expired' => 'The support session has expired. Start a new one with a reason.',
    'select' => [
        'title' => 'Choose an account',
        'current' => 'Current',
        'none' => 'You do not have access to any account.',
    ],
    'role' => [
        'missing_permission' => 'You are not allowed to manage members of this account.',
        'self_assignment' => 'You cannot change your own role.',
        'role_not_assignable' => 'That role cannot be assigned.',
        'system_role' => 'System roles cannot be assigned from an account.',
        'privilege_escalation' => 'You cannot grant permissions that you do not hold yourself.',
        'target_outranks_actor' => 'You cannot change a member who holds permissions that you do not have.',
    ],
];
