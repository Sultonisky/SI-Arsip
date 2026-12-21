<?php

use App\Http\Controllers\ArchiveFileController;
use App\Http\Controllers\ArchiveYearController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleDriveOAuthController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/google/drive/redirect', [GoogleDriveOAuthController::class, 'redirect'])
        ->name('google-drive.redirect');
    Route::get('/google/drive/callback', [GoogleDriveOAuthController::class, 'callback'])
        ->name('google-drive.callback');
    Route::get('/panduan', [GuideController::class, 'index'])->name('guide');
    Route::get('/panduan/download', [GuideController::class, 'download'])->name('guide.download');
    Route::get('/audit-logs/export', [AuditLogController::class, 'export'])
        ->middleware('can:view_audit_logs')
        ->name('audit-logs.export');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('can:view_audit_logs')
        ->name('audit-logs.index');
});

Route::get('/faq', function () {
    return redirect()->route('guide');
})->middleware('auth')->name('faq');

Route::middleware('auth')->group(function () {
    Route::get('/arsip', [ArchiveYearController::class, 'index'])->name('arsip.index');
    Route::post('/arsip', [ArchiveYearController::class, 'store'])->name('arsip.store');
    Route::put('/arsip/{archiveYear}', [ArchiveYearController::class, 'update'])->name('arsip.update');
    Route::put('/arsip/{archiveYear}/status', [ArchiveYearController::class, 'updateStatus'])->name('arsip.status');
    Route::get('/arsip/{year}', [ArchiveYearController::class, 'show'])->name('arsip.year');

    Route::get('/arsip/{year}/{type}', [ArchiveFileController::class, 'classificationSelection'])
        ->name('arsip.year.type');

    Route::get('/arsip/{year}/{type}/{classification}', [ArchiveFileController::class, 'index'])
        ->name('arsip.show');

    Route::get('/arsip/file/{id}/stream/{year}/{type}/{classification}', [ArchiveFileController::class, 'stream'])
        ->name('arsip.file.stream');

    Route::put('/arsip/file/{id}', [ArchiveFileController::class, 'update'])
        ->name('arsip.file.update');

    Route::put('/arsip/file/{id}/status', [ArchiveFileController::class, 'updateStatus'])
        ->name('arsip.file.status');
});

// Upload routes — Admin only
Route::middleware('auth')->group(function () {
    Route::get('/upload', [UploadController::class, 'index'])->name('upload.index');
    Route::get('/upload/create', [UploadController::class, 'create'])->name('upload.create');
    Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');
    Route::post('/upload/{upload}/approve', [UploadController::class, 'approve'])->name('upload.approve');
    Route::post('/upload/{upload}/reject', [UploadController::class, 'reject'])->name('upload.reject');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.update-status');
    Route::put('/users/{user}/access', [UserController::class, 'updateAccess'])->name('users.update-access');
    Route::get('/permissions', [UserController::class, 'permissions'])->name('permissions.index');
    Route::put('/permissions/{user}', [UserController::class, 'updatePermissions'])->name('permissions.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
