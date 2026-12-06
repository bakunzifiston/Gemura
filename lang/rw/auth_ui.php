<?php

// Kinyarwanda. Terminology follows common usage in Rwandan public services:
// "ijambo ry'ibanga" (password), "imeyili" (e-mail), "telefoni" (phone).
return [
    'app_name' => 'Gemura',
    'language' => 'Ururimi',
    'login' => [
        'title' => 'Injira',
        'subtitle' => 'Koresha nimero yawe ya telefoni cyangwa imeyili.',
        'identifier' => 'Nimero ya telefoni cyangwa imeyili',
        'password' => 'Ijambo ry\'ibanga',
        'submit' => 'Injira',
        'forgot' => 'Wibagiwe ijambo ry\'ibanga?',
    ],
    'forgot' => [
        'title' => 'Ongera ushyireho ijambo ry\'ibanga',
        'subtitle' => 'Andika imeyili ya konti yawe, maze tukohereze umurongo wo gushyiraho irindi jambo ry\'ibanga.',
        'email' => 'Imeyili',
        'submit' => 'Ohereza umurongo',
        'back' => 'Garuka ku kwinjira',
    ],
    'reset' => [
        'title' => 'Hitamo ijambo ry\'ibanga rishya',
        'password' => 'Ijambo ry\'ibanga rishya',
        'confirm' => 'Ongera wandike ijambo ry\'ibanga rishya',
        'hint' => 'Nibura inyuguti 8, zirimo inyuguti n\'imibare.',
        'submit' => 'Bika ijambo ry\'ibanga',
        'link_sent' => 'Niba imeyili wanditse ihuye na konti, twohereje umurongo wo gushyiraho irindi jambo ry\'ibanga.',
        'invalid_token' => 'Uyu murongo ntukora cyangwa igihe cyawo cyarangiye. Saba undi mushya.',
        'expired' => 'Uyu murongo ntukora cyangwa igihe cyawo cyarangiye.',
        'request_new' => 'Saba umurongo mushya',
        'done' => 'Ijambo ry\'ibanga ryawe ryahinduwe. Ubu ushobora kwinjira.',
    ],
    'home' => [
        'title' => 'Wamaze kwinjira',
        'welcome' => 'Murakaza neza, :name',
        'logout' => 'Sohoka',
        'last_login' => 'Ubwa nyuma winjiye',
        'never' => 'Ni ubwa mbere winjiye',
    ],
    'mail' => [
        'subject' => 'Ongera ushyireho ijambo ry\'ibanga rya Gemura',
        'greeting' => 'Muraho :name,',
        'body' => 'Twakiriye ubusabe bwo gusubiza ijambo ry\'ibanga ryawe. Umurongo ukurikira umara iminota :minutes.',
        'action' => 'Shyiraho ijambo ry\'ibanga rishya',
        'ignore' => 'Niba utabisabye, ushobora kwirengagiza iyi imeyili.',
    ],
];
