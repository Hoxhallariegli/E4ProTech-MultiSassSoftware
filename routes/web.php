<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\UploadController;
use App\Http\Controllers\Auth\TwoFaController;
use App\Http\Controllers\WelcomeController;
use App\Livewire\Admin\AuditTrails;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Roles\Edit;
use App\Livewire\Admin\Roles\Roles;
use App\Livewire\Admin\Settings\Settings;
use App\Livewire\Admin\Users\EditUser;
use App\Livewire\Admin\Users\ShowUser;
use App\Livewire\Admin\Users\Users;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

Livewire::setUpdateRoute(function ($handle) {
    return Route::post('livewire/update', $handle);
});

Route::get('/', WelcomeController::class);
Route::get('krijo-sallonin', \App\Livewire\CreateSalonWizard::class)->name('krijo-sallonin');
Route::get('s/{slug}', [\App\Http\Controllers\ShopLandingController::class, 'show'])->name('shop.landing');
Route::get('m/{code}', [\App\Http\Controllers\PublicBookingController::class, 'showShort'])->name('public.booking.short');
Route::post('m/{code}/confirm', [\App\Http\Controllers\PublicBookingController::class, 'confirmShort'])->name('public.booking.confirm.short');
Route::post('m/{code}/cancel', [\App\Http\Controllers\PublicBookingController::class, 'cancelShort'])->name('public.booking.cancel.short');
Route::get('b/{slug}/{id}', [\App\Http\Controllers\PublicBookingController::class, 'show'])->name('public.booking.show');
Route::post('b/{slug}/{id}/confirm', [\App\Http\Controllers\PublicBookingController::class, 'confirm'])->name('public.booking.confirm');
Route::post('b/{slug}/{id}/cancel', [\App\Http\Controllers\PublicBookingController::class, 'cancel'])->name('public.booking.cancel');
Route::get('download/apk', [\App\Http\Controllers\Api\Mobile\AppVersionController::class, 'download'])->name('app.download.apk');
Route::get('language/{locale}', function ($locale) {
    session()->put('locale', $locale);
    return redirect()->back();
})->name('language.switch');

// PDF Processor Standalone Public Routes (No Login Required)
Route::get('pdf-processor', \App\Livewire\PdfProcessor::class)->name('pdf.processor');
Route::get('pdf-temp-download', function () {
    $file = request('file');
    if (!$file || !file_exists($file)) {
        abort(404);
    }
    return response()->download($file)->deleteFileAfterSend(true);
})->name('pdf.temp.download');

Route::prefix(config('admintw.prefix'))->middleware(['auth', 'verified', 'activeUser', 'ipCheckMiddleware'])->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::post('image-upload', UploadController::class)->name('image-upload');

    Route::view('developer-reference', 'developer-reference')
        ->name('developer-reference');

    Route::get('2fa', [TwoFaController::class, 'index'])->name('admin.2fa');
    Route::post('2fa', [TwoFaController::class, 'update'])->name('admin.2fa.update');
    Route::get('2fa-setup', [TwoFaController::class, 'setup'])->name('admin.2fa-setup');
    Route::post('2fa-setup', [TwoFaController::class, 'setupUpdate'])->name('admin.2fa-setup.update');

    Route::prefix('settings')->group(function () {
        Route::get('audit-trails', AuditTrails::class)->name('admin.settings.audit-trails.index');
        Route::get('system-settings', Settings::class)->name('admin.settings');
        Route::get('ai-assistant', \App\Livewire\Admin\AiAssistant::class)->name('admin.settings.ai-assistant');
        Route::get('languages', \App\Livewire\Admin\Settings\Languages::class)->name('admin.settings.languages.index');
        Route::get('notifications', \App\Livewire\Admin\Settings\NotificationSettings::class)->name('admin.settings.notifications');
        Route::get('roles', Roles::class)->name('admin.settings.roles.index');
        Route::get('roles/{role}/edit', Edit::class)->name('admin.settings.roles.edit');
    });

    Route::prefix('users')->group(function () {
        Route::get('/', Users::class)->name('admin.users.index');
        Route::get('{user}/edit', EditUser::class)->name('admin.users.edit');
        Route::get('{user}', ShowUser::class)->name('admin.users.show');
    });

    foreach (glob(__DIR__.'/admin/*.php') as $filename) {
        require $filename;
    }
});

require __DIR__.'/auth.php';
