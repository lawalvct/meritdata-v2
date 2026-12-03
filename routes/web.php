<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileSignatureController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\Site;
use App\Http\Controllers\Staff;
use Illuminate\Support\Facades\Route;

/*
| Public website (REBUILD_PLAN §10). Everything after this block needs a login.
*/
Route::view('/', 'site.home')->name('site.home');
Route::view('/about', 'site.about')->name('site.about');
Route::get('/admissions', [Site\PageController::class, 'admissions'])->name('site.admissions');
Route::get('/gallery', [Site\PageController::class, 'gallery'])->name('site.gallery');
Route::get('/contact', [Site\PageController::class, 'contact'])->name('site.contact');
Route::get('/sitemap.xml', [Site\PageController::class, 'sitemap'])->name('site.sitemap');
Route::post('/enquiries', [Site\EnquiryController::class, 'store'])->middleware('throttle:5,1')->name('site.enquiries.store');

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

    Route::get('report-cards/{termResult}', [ReportCardController::class, 'show'])->name('report-cards.show');
    Route::get('report-cards/{termResult}/pdf', [ReportCardController::class, 'pdf'])->name('report-cards.pdf');
    Route::get('report-cards/class/{term}/{schoolClass}', [ReportCardController::class, 'classPdf'])->name('report-cards.class');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile/signature', [ProfileSignatureController::class, 'update'])->name('profile.signature.update');
    Route::delete('profile/signature', [ProfileSignatureController::class, 'destroy'])->name('profile.signature.destroy');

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

        Route::put('settings/branding', [Admin\BrandingController::class, 'update'])->name('settings.branding.update');
        Route::delete('settings/branding/stamp', [Admin\BrandingController::class, 'destroyStamp'])->name('settings.branding.stamp.destroy');
        Route::put('settings/sections/{section}/signature', [Admin\SectionSignatureController::class, 'update'])->name('settings.sections.signature.update');
        Route::delete('settings/sections/{section}/signature', [Admin\SectionSignatureController::class, 'destroy'])->name('settings.sections.signature.destroy');

        // People
        Route::get('students/export', [Admin\StudentController::class, 'export'])->name('students.export');
        Route::get('students/import', [Admin\StudentImportController::class, 'create'])->name('students.import.create');
        Route::get('students/import/template', [Admin\StudentImportController::class, 'template'])->name('students.import.template');
        Route::post('students/import/preview', [Admin\StudentImportController::class, 'preview'])->name('students.import.preview');
        Route::post('students/import', [Admin\StudentImportController::class, 'store'])->name('students.import.store');
        Route::resource('students', Admin\StudentController::class);
        Route::put('students/{student}/password', [Admin\StudentController::class, 'resetPassword'])->name('students.password');

        Route::resource('staff', Admin\StaffController::class)->except(['show'])->parameters(['staff' => 'staff']);
        Route::put('staff/{staff}/password', [Admin\StaffController::class, 'resetPassword'])->name('staff.password');
        Route::get('staff/{staff}/login-slip', [Admin\StaffController::class, 'showLoginSlip'])->name('staff.slips.show');
        Route::post('staff/{staff}/login-slip', [Admin\StaffController::class, 'storeLoginSlip'])->name('staff.slips.store');
        Route::post('staff/{staff}/subjects', [Admin\StaffAssignmentController::class, 'storeSubject'])->name('staff.subjects.store');
        Route::delete('staff/{staff}/subjects/{classSubject}', [Admin\StaffAssignmentController::class, 'destroySubject'])->name('staff.subjects.destroy');
        Route::post('staff/{staff}/class', [Admin\StaffAssignmentController::class, 'storeClass'])->name('staff.class.store');
        Route::delete('staff/{staff}/class/{schoolClass}', [Admin\StaffAssignmentController::class, 'destroyClass'])->name('staff.class.destroy');
        Route::put('staff/{staff}/signature', [Admin\StaffSignatureController::class, 'update'])->name('staff.signature.update');
        Route::delete('staff/{staff}/signature', [Admin\StaffSignatureController::class, 'destroy'])->name('staff.signature.destroy');

        Route::get('classes/{schoolClass}/electives', [Admin\ElectiveController::class, 'edit'])->name('classes.electives.edit');
        Route::put('classes/{schoolClass}/electives', [Admin\ElectiveController::class, 'update'])->name('classes.electives.update');

        Route::get('results/{term?}', [Admin\ResultController::class, 'index'])->name('results.index');
        Route::put('results/{term}/visibility', [Admin\ResultController::class, 'termVisibility'])->name('results.term-visibility');
        Route::put('results/{term}/{schoolClass}/visibility', [Admin\ResultController::class, 'classVisibility'])->name('results.class-visibility');
        Route::put('results/{term}/{schoolClass}/lock', [Admin\ResultController::class, 'lock'])->name('results.lock');
        Route::post('results/{term}/{schoolClass}/recalculate', [Admin\ResultController::class, 'recalculate'])->name('results.recalculate');
        Route::get('results/{term}/{schoolClass}/broadsheet', [Admin\BroadsheetController::class, 'show'])->name('results.broadsheet');
        Route::get('results/{term}/{schoolClass}/broadsheet/pdf', [Admin\BroadsheetController::class, 'pdf'])->name('results.broadsheet.pdf');
        Route::get('results/{term}/{schoolClass}/broadsheet/export', [Admin\BroadsheetController::class, 'export'])->name('results.broadsheet.export');
        Route::get('results/{term}/{schoolClass}/head-remarks', [Admin\HeadRemarkController::class, 'edit'])->name('results.head-remarks.edit');
        Route::put('results/{term}/{schoolClass}/head-remarks', [Admin\HeadRemarkController::class, 'update'])->name('results.head-remarks.update');

        Route::get('promotion/{session?}', [Admin\PromotionController::class, 'index'])->name('promotion.index')->whereNumber('session');
        Route::post('promotion/{session}', [Admin\PromotionController::class, 'store'])->name('promotion.store');

        Route::get('enquiries', [Admin\EnquiryController::class, 'index'])->name('enquiries.index');
        Route::put('enquiries/{enquiry}', [Admin\EnquiryController::class, 'update'])->name('enquiries.update');

        Route::put('classes/{schoolClass}/lock', [Admin\ClassLockController::class, 'update'])->name('classes.lock');
        Route::get('classes/{schoolClass}/slips', [Admin\LoginSlipController::class, 'show'])->name('classes.slips.show');
        Route::post('classes/{schoolClass}/slips', [Admin\LoginSlipController::class, 'store'])->name('classes.slips.store');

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
        Route::get('subjects', [Staff\ScoreSheetController::class, 'index'])->name('subjects.index');
        Route::get('scores/{classSubject}', [Staff\ScoreSheetController::class, 'edit'])->name('scores.edit');
        Route::put('scores/{classSubject}', [Staff\ScoreSheetController::class, 'update'])->name('scores.update');
        Route::get('scores/{classSubject}/export', [Staff\ScoreSheetController::class, 'export'])->name('scores.export');
        Route::post('scores/{classSubject}/import', [Staff\ScoreSheetController::class, 'import'])->name('scores.import');
        Route::get('my-class', [Staff\ClassTeacherController::class, 'edit'])->name('my-class.edit');
        Route::put('my-class', [Staff\ClassTeacherController::class, 'update'])->name('my-class.update');
    });

    Route::prefix('portal')->middleware('role:student,parent')->name('portal.')->group(function () {
        Route::get('/', Portal\DashboardController::class)->name('dashboard');
        Route::get('results', [Portal\ResultController::class, 'index'])->name('results.index');
    });
});
