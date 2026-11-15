<?php

/*
|--------------------------------------------------------------------------
| School defaults
|--------------------------------------------------------------------------
|
| Defaults for every school setting. Rows in the `settings` table (edited in
| Admin → Settings) are laid over these at boot by App\Models\Setting, so code
| always reads config('school.*') and gets the saved value when there is one.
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
    'stamp' => null,
    'admission_prefix' => 'MSDL',

    // Results (REBUILD_PLAN §6.4)
    'show_position' => true,
    'promotion_pass_mark' => 40,

    // Set from the app, never by hand: Sessions & terms → Make active, Score formulas → Make default.
    'active_session_id' => null,
    'active_term_id' => null,
    'default_scheme_id' => null,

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
