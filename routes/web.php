<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\BankAccountController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\CourseClassController;
use App\Http\Controllers\Admin\CourseMaterialController;
use App\Http\Controllers\Admin\CourseScheduleController;
use App\Http\Controllers\Admin\FinalProjectController;
use App\Http\Controllers\Admin\LandingContentController;
use App\Http\Controllers\Admin\LandingMediaController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\RegistrationTemplateController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Peserta\AttendanceController as PesertaAttendanceController;
use App\Http\Controllers\Peserta\ClassAccessController;
use App\Http\Controllers\Peserta\ProfileController as PesertaProfileController;
use App\Http\Controllers\Peserta\RegistrationController as PesertaRegistrationController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\RegistrationFileController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('kelas', [PublicPageController::class, 'classes'])->name('classes.index');
Route::get('kelas/{slug}', [PublicPageController::class, 'classDetail'])->name('classes.show');
Route::get('jadwal', [PublicPageController::class, 'schedules'])->name('schedules.index');
Route::get('tentang', [PublicPageController::class, 'about'])->name('about.index');
Route::get('berita', [PublicPageController::class, 'blog'])->name('berita.index');
Route::get('berita/{slug}', [BlogController::class, 'show'])->name('berita.show');
Route::get('faq', [PublicPageController::class, 'faq'])->name('faq.index');
Route::get('privacy-policy', [PublicPageController::class, 'privacyPolicy'])->name('privacy.index');
Route::get('terms-of-service', [PublicPageController::class, 'termsOfService'])->name('terms.index');

Route::middleware('guest')->group(function () {
    Route::prefix('auth/google')->name('auth.google.')->group(function () {
        Route::get('redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
        Route::get('callback', [GoogleAuthController::class, 'callback'])->name('callback');
    });
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('registrations/{registration}/files/{type}', [RegistrationFileController::class, 'registrationFile'])
        ->name('registrations.files.download');
    Route::get('final-projects/{submission}/download', [RegistrationFileController::class, 'finalProject'])
        ->name('final-projects.download');
    Route::get('certificates/{certificate}/download', [RegistrationFileController::class, 'certificate'])
        ->name('certificates.download');
    Route::get('registration-templates/{type}', [RegistrationTemplateController::class, 'download'])
        ->name('registration-templates.download');
    Route::get('participant-photos/{user}', [RegistrationFileController::class, 'participantPhoto'])
        ->name('participant-photos.show');

    Route::get('notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
});

Route::middleware(['auth', 'verified', 'peserta'])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function () {
        Route::get('profil', [PesertaProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profil', [PesertaProfileController::class, 'update'])->name('profile.update');

        Route::middleware('profile.completed')->group(function () {
            Route::get('pendaftaran', [PesertaRegistrationController::class, 'index'])->name('registrations.index');
            Route::get('pendaftaran-status', [PesertaRegistrationController::class, 'statuses'])->name('registrations.statuses');
            Route::get('pendaftaran/baru', [PesertaRegistrationController::class, 'create'])->name('registrations.create');
            Route::post('pendaftaran', [PesertaRegistrationController::class, 'store'])->name('registrations.store');
            Route::get('pendaftaran/{registration}', [PesertaRegistrationController::class, 'show'])->name('registrations.show');
            Route::get('pendaftaran/{registration}/kwitansi', [PesertaRegistrationController::class, 'receipt'])->name('registrations.receipt');
            Route::post('pendaftaran/{registration}/resubmit', [PesertaRegistrationController::class, 'resubmit'])->name('registrations.resubmit');
            Route::post('pendaftaran/{registration}/payment', [PesertaRegistrationController::class, 'uploadPayment'])->name('registrations.payment');

            Route::get('kelas', [ClassAccessController::class, 'index'])->name('classes.index');
            Route::get('kelas/{courseClass}', [ClassAccessController::class, 'show'])->name('classes.show');
            Route::post('kelas/{courseClass}/tugas-akhir', [ClassAccessController::class, 'storeFinalProject'])->name('classes.final-project.store');
            Route::get('materi/{courseMaterial}/download/{type?}', [ClassAccessController::class, 'downloadMaterial'])->name('materials.download');
            Route::post('materi/{courseMaterial}/complete', [ClassAccessController::class, 'completeMaterial'])->name('materials.complete');

            Route::get('sertifikat', [ClassAccessController::class, 'certificates'])->name('certificates.index');

            Route::get('absensi', [PesertaAttendanceController::class, 'index'])->name('attendance.index');
            Route::post('absensi/token', [PesertaAttendanceController::class, 'storeToken'])->name('attendance.token');
            Route::get('absensi/status', [PesertaAttendanceController::class, 'tokenStatus'])->name('attendance.status');
        });
    });

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('landing', [LandingContentController::class, 'index'])->name('landing.index');
        Route::put('landing/{section}', [LandingContentController::class, 'update'])->name('landing.update');
        Route::post('landing/{section}/reset', [LandingContentController::class, 'reset'])->name('landing.reset');
        Route::post('landing/media', [LandingMediaController::class, 'store'])->name('landing.media.store');

        Route::get('classes', [CourseClassController::class, 'index'])->name('classes.index');
        Route::post('classes', [CourseClassController::class, 'store'])->name('classes.store');
        Route::put('classes/{courseClass}', [CourseClassController::class, 'update'])->name('classes.update');
        Route::delete('classes/{courseClass}', [CourseClassController::class, 'destroy'])->name('classes.destroy');
        Route::delete('classes/{courseClass}/cover-images', [CourseClassController::class, 'deleteCoverImage'])->name('classes.cover-images.destroy');

        Route::post('classes/{courseClass}/materials', [CourseMaterialController::class, 'store'])->name('classes.materials.store');
        Route::put('materials/{courseMaterial}', [CourseMaterialController::class, 'update'])->name('materials.update');
        Route::delete('materials/{courseMaterial}', [CourseMaterialController::class, 'destroy'])->name('materials.destroy');
        Route::get('materials/{courseMaterial}/download/{type?}', [CourseMaterialController::class, 'download'])->name('materials.download');
        Route::delete('materials/{courseMaterial}/files/{type}', [CourseMaterialController::class, 'deleteFile'])->name('materials.files.destroy');

        Route::post('classes/{courseClass}/schedules', [CourseScheduleController::class, 'store'])->name('classes.schedules.store');
        Route::put('schedules/{courseSchedule}', [CourseScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('schedules/{courseSchedule}', [CourseScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('berita', [BlogPostController::class, 'index'])->name('berita.index');
        Route::post('berita', [BlogPostController::class, 'store'])->name('berita.store');
        Route::put('berita/{blogPost}', [BlogPostController::class, 'update'])->name('berita.update');
        Route::delete('berita/{blogPost}', [BlogPostController::class, 'destroy'])->name('berita.destroy');

        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users/photos/download', [AdminUserController::class, 'downloadPhotos'])->name('users.photos.download');
        Route::post('users/{user}/photo', [AdminUserController::class, 'updatePhoto'])->name('users.photo.update');
        Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::get('templates', [RegistrationTemplateController::class, 'index'])->name('templates.index');
        Route::post('templates/{type}', [RegistrationTemplateController::class, 'update'])->name('templates.update');
        Route::get('registrations', [AdminRegistrationController::class, 'index'])->name('registrations.index');
        Route::post('dummy-participants', [AdminRegistrationController::class, 'generateDummyParticipant'])->name('dummy-participants.store');
        Route::get('registrations/{registration}', [AdminRegistrationController::class, 'show'])->name('registrations.show');
        Route::get('registrations/{registration}/receipt', [AdminRegistrationController::class, 'receipt'])->name('registrations.receipt');
        Route::delete('registrations/{registration}', [AdminRegistrationController::class, 'destroy'])->name('registrations.destroy');
        Route::post('registrations/{registration}/approve-documents', [AdminRegistrationController::class, 'approveDocuments'])->name('registrations.approve-documents');
        Route::post('registrations/{registration}/request-revision', [AdminRegistrationController::class, 'requestRevision'])->name('registrations.request-revision');
        Route::post('registrations/{registration}/verify-payment', [AdminRegistrationController::class, 'verifyPayment'])->name('registrations.verify-payment');
        Route::post('registrations/{registration}/reject-payment', [AdminRegistrationController::class, 'rejectPayment'])->name('registrations.reject-payment');

        Route::get('bank-accounts', [BankAccountController::class, 'index'])->name('bank-accounts.index');
        Route::post('bank-accounts', [BankAccountController::class, 'store'])->name('bank-accounts.store');
        Route::put('bank-accounts/{bankAccount}', [BankAccountController::class, 'update'])->name('bank-accounts.update');
        Route::delete('bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');

        Route::get('final-projects', [FinalProjectController::class, 'index'])->name('final-projects.index');
        Route::get('final-projects/report/export', [FinalProjectController::class, 'exportReport'])->name('final-projects.report.export');
        Route::post('final-projects/{submission}/review', [FinalProjectController::class, 'review'])->name('final-projects.review');

        Route::post('certificates', [CertificateController::class, 'store'])->name('certificates.store');
        Route::delete('certificates/{certificate}', [CertificateController::class, 'destroy'])->name('certificates.destroy');

        Route::get('absensi', [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('absensi/scan', [AdminAttendanceController::class, 'scan'])->name('attendance.scan');
    });

require __DIR__.'/settings.php';
