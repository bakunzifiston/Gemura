<?php

/*
 * Roles a member can ASK for (never assigned automatically). A request is answered by someone who may assign roles in that account
 * (members page) or, for accounts without one, by a platform administrator (platform > role requests).
 */
return [
    'requestable' => ['farm_owner', 'manager'],

    // Extra conditions for a requestable role, checked when the request is made AND again when it is answered.
    // manager: only inside an MCC (collection centre) account that has no admin, manager or system admin yet. A person who already
    // has the role manages members from the members page; nobody is ever promoted automatically.
    'rules' => [
        'manager' => ['collection_centre_only' => true, 'only_when_no_manager' => true],
    ],
    'note_max_length' => 300,
];
