<?php

use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CourseClassController;
use App\Http\Controllers\Admin\CourseMaterialController;
use App\Http\Controllers\Admin\CourseScheduleController;
use App\Http\Controllers\Admin\LandingContentController;
use App\Http\Controllers\Admin\LandingMediaController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('kelas', [PublicPageController::class, 'classes'])->name('classes.index');
Route::get('kelas/{slug}', [PublicPageController::class, 'classDetail'])->name('classes.show');
Route::get('jadwal', [PublicPageController::class, 'schedules'])->name('schedules.index');
Route::get('tentang', [PublicPageController::class, 'about'])->name('about.index');
Route::get('berita', [PublicPageController::class, 'blog'])->name('berita.index');
Route::get('berita/{slug}', [BlogController::class, 'show'])->name('berita.show');
Route::get('faq', [PublicPageController::class, 'faq'])->name('faq.index');

Route::middleware('guest')->group(function () {
    Route::get('admin/login', fn (Request $request) => Inertia::render('auth/AdminLogin', [
        'canResetPassword' => Features::enabled(Features::resetPasswords()),
        'status' => $request->session()->get('status'),
        'turnstileSiteKey' => config('services.turnstile.site_key'),
    ]))->name('admin.login');

    Route::prefix('auth/google')->name('auth.google.')->group(function () {
        Route::get('redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
        Route::get('callback', [GoogleAuthController::class, 'callback'])->name('callback');
    });
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('landing', [LandingContentController::class, 'index'])->name('landing.index');
        Route::put('landing/{section}', [LandingContentController::class, 'update'])->name('landing.update');
        Route::post('landing/{section}/reset', [LandingContentController::class, 'reset'])->name('landing.reset');
        Route::post('landing/media', [LandingMediaController::class, 'store'])->name('landing.media.store');

        Route::get('classes', [CourseClassController::class, 'index'])->name('classes.index');
        Route::post('classes', [CourseClassController::class, 'store'])->name('classes.store');
        Route::put('classes/{courseClass}', [CourseClassController::class, 'update'])->name('classes.update');
        Route::delete('classes/{courseClass}', [CourseClassController::class, 'destroy'])->name('classes.destroy');

        Route::post('classes/{courseClass}/materials', [CourseMaterialController::class, 'store'])->name('classes.materials.store');
        Route::put('materials/{courseMaterial}', [CourseMaterialController::class, 'update'])->name('materials.update');
        Route::delete('materials/{courseMaterial}', [CourseMaterialController::class, 'destroy'])->name('materials.destroy');
        Route::get('materials/{courseMaterial}/download/{type?}', [CourseMaterialController::class, 'download'])->name('materials.download');

        Route::post('classes/{courseClass}/schedules', [CourseScheduleController::class, 'store'])->name('classes.schedules.store');
        Route::put('schedules/{courseSchedule}', [CourseScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('schedules/{courseSchedule}', [CourseScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('berita', [BlogPostController::class, 'index'])->name('berita.index');
        Route::post('berita', [BlogPostController::class, 'store'])->name('berita.store');
        Route::put('berita/{blogPost}', [BlogPostController::class, 'update'])->name('berita.update');
        Route::delete('berita/{blogPost}', [BlogPostController::class, 'destroy'])->name('berita.destroy');
    });

require __DIR__.'/settings.php';
