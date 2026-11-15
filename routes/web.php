<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff;
use Illuminate\Support\Facades\Route;

/*
| Public website (REBUILD_PLAN §10). Everything after this block needs a login.
*/
Route::view('/', 'site.home')->name('site.home');

/*
| Auth: no public registration; admins create every account.
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:30,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('password/change', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');
});

/*
| Portal: signed in, active, and no longer on a temporary password.
*/
Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::prefix('admin')->middleware('role:director,admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
    });

    Route::prefix('staff')->middleware('role:staff,admin,director')->name('staff.')->group(function () {
        Route::get('/', Staff\DashboardController::class)->name('dashboard');
    });

    Route::prefix('portal')->middleware('role:student,parent')->name('portal.')->group(function () {
        Route::get('/', Portal\DashboardController::class)->name('dashboard');
    });
});
