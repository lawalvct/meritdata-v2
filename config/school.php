<?php

/*
|--------------------------------------------------------------------------
| School defaults
|--------------------------------------------------------------------------
|
| Fallback school details used until the `settings` table exists (Phase 2).
| SettingsSeeder copies these into `settings`; after that, admins edit them
| in Settings and views read from there instead.
|
*/

return [
    'name' => env('SCHOOL_NAME', 'Merit Datalight Schools'),
    'short_name' => env('SCHOOL_SHORT_NAME', 'Merit Datalight'),
    'motto' => 'Creating an Envious Legacy',
    'address' => 'Cadid Estate Phase II, Opposite Origan 2nd Bus Stop, Badagry Expressway, Lagos',
    'email' => 'datalight444@gmail.com',
    'phones' => ['07041112438', '07033056074', '08179531056'],
    'logo' => 'images/logo.png',
    'admission_prefix' => 'MSDL',

    /*
    | First Director account, created by DirectorSeeder. If no password is set,
    | the seeder generates one and prints it once. The director must change it
    | at first sign-in.
    */
    'director' => [
        'name' => env('DIRECTOR_NAME', 'School Director'),
        'username' => env('DIRECTOR_USERNAME', 'director'),
        'email' => env('DIRECTOR_EMAIL'),
        'password' => env('DIRECTOR_PASSWORD'),
    ],
];
