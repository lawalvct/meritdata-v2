<?php

use Illuminate\Support\Facades\Route;

/*
| Public website (REBUILD_PLAN §10). Every other route goes behind `auth`
| plus role middleware (Phase 1 onward).
*/
Route::view('/', 'site.home')->name('site.home');
