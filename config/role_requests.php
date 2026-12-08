<?php

/*
 * Roles a member can ASK for (never assigned automatically). A request is answered by someone who may assign roles in that account
 * (members page) or, for accounts without one, by a platform administrator (platform > role requests).
 */
return [
    'requestable' => ['farm_owner'],
    'note_max_length' => 300,
];
