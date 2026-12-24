<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Time Zone
    |--------------------------------------------------------------------------
    |
    | Branches work by this clock, while the application itself runs on UTC. It
    | decides when a new month starts and how times are written in emails and PDFs.
    |
    */

    'timezone' => 'Asia/Jakarta',

    /*
    |--------------------------------------------------------------------------
    | Royalty Rate
    |--------------------------------------------------------------------------
    |
    | The share of registration and course revenue that a branch pays, written as
    | text to keep it exact.
    |
    */

    'royalty_rate' => '0.10',

    /*
    |--------------------------------------------------------------------------
    | Starting Password of Copied Users
    |--------------------------------------------------------------------------
    |
    | Everyone who is copied from the old app gets this password, and must change
    | it at the first login. Choose another one for a site on the internet.
    |
    */

    'old_data_password' => env('OLD_DATA_PASSWORD', 'password'),

];
