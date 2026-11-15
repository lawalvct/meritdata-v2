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

        // Settings: school details, sections, grading scale, comment bank
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::resource('sections', Admin\SectionController::class)->only(['index', 'edit', 'update']);
            Route::get('grades', [Admin\GradeController::class, 'edit'])->name('grades.edit');
            Route::put('grades', [Admin\GradeController::class, 'update'])->name('grades.update');
            Route::get('comment-bank', [Admin\CommentBankController::class, 'edit'])->name('comments.edit');
            Route::put('comment-bank', [Admin\CommentBankController::class, 'update'])->name('comments.update');
        });

        Route::resource('subjects', Admin\SubjectController::class)->except(['show']);

        Route::resource('classes', Admin\ClassController::class)->except(['destroy'])->parameters(['classes' => 'schoolClass']);
        Route::put('classes/{schoolClass}/subjects', [Admin\ClassSubjectController::class, 'update'])->name('classes.subjects.update');

        Route::resource('sessions', Admin\SessionController::class)->except(['show', 'destroy'])->parameters(['sessions' => 'academicSession']);
        Route::put('active-term', [Admin\ActiveTermController::class, 'update'])->name('active-term.update');

        // Score formulas (REBUILD_PLAN §6.1)
        Route::resource('schemes', Admin\SchemeController::class)->except(['show']);
        Route::put('schemes/{scheme}/default', [Admin\DefaultSchemeController::class, 'update'])->name('schemes.default');
        Route::put('schemes/{scheme}/section', [Admin\SectionSchemeController::class, 'update'])->name('schemes.section');
    });

    Route::prefix('staff')->middleware('role:staff,admin,director')->name('staff.')->group(function () {
        Route::get('/', Staff\DashboardController::class)->name('dashboard');
    });

    Route::prefix('portal')->middleware('role:student,parent')->name('portal.')->group(function () {
        Route::get('/', Portal\DashboardController::class)->name('dashboard');
    });
});
