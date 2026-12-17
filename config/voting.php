<?php

return [

    /*
    | Organisation shown in the header, footer and chatbot.
    */
    'organization' => env('VOTING_ORGANIZATION', 'Student Council'),
    'commission' => env('VOTING_COMMISSION', 'Commission on Elections (COMELEC)'),

    /*
    | Let people on the voter whitelist create their own account.
    | Admin-created and CSV-imported accounts work either way.
    */
    'self_registration' => (bool) env('VOTING_SELF_REGISTRATION', true),

    /*
    | Two-tone "school colors" background theme for the platform viewer.
    */
    'school_colors' => [
        'primary' => env('VOTING_SCHOOL_PRIMARY', '#0b6b3a'),
        'secondary' => env('VOTING_SCHOOL_SECONDARY', '#f4b000'),
    ],

    /*
    | Upload limits in kilobytes. Allowed types are images only; SVG is
    | deliberately excluded because it can carry scripts.
    */
    'uploads' => [
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'photo_max_kb' => 2048,
        'stance_max_kb' => 4096,
        'background_max_kb' => 4096,
        'csv_max_kb' => 2048,
    ],

    /*
    | Receipt hashes are shown in groups of this many characters.
    */
    'receipt_group_size' => 8,

    /*
    | Length of generated temporary passwords for imported voters.
    */
    'temp_password_length' => 10,

];
