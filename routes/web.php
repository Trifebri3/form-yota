<?php

use App\Http\Controllers\Auth\FormSsoController;
use App\Http\Controllers\FormStudioController;
use App\Http\Controllers\PublicFormController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Fallback handler untuk file di storage/app/public jika symlink public/storage tidak terbaca web server
Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
    if ($cleanPath === '' || Str::contains($cleanPath, ['..', "\0"])) {
        abort(404);
    }

    $publicStorageRoot = realpath(storage_path('app/public'));
    $targetFile = $publicStorageRoot ? realpath($publicStorageRoot.DIRECTORY_SEPARATOR.$cleanPath) : false;

    if (! $publicStorageRoot || ! $targetFile || ! str_starts_with($targetFile, $publicStorageRoot.DIRECTORY_SEPARATOR) || ! is_file($targetFile)) {
        abort(404);
    }

    return response()->file($targetFile);
})->where('path', '.*')->name('form.storage.fallback');

Route::get('/auth/login', [FormSsoController::class, 'redirect'])->name('form.login');
Route::get('/auth/callback', [FormSsoController::class, 'callback'])->name('form.callback');
Route::post('/auth/backchannel-logout', [FormSsoController::class, 'backchannelLogout'])->name('form.backchannel-logout');
Route::post('/auth/logout', [FormSsoController::class, 'logout'])->name('form.logout');
Route::post('/auth/demo-login', [FormSsoController::class, 'demoLogin'])->name('form.demo-login');

// Public Form, Multi-Stage Continuation, Silent/Explicit Drafts & Package-Style Tracking
Route::get('/f/{slug}', [PublicFormController::class, 'show'])->name('form.public.show');
Route::post('/f/{slug}', [PublicFormController::class, 'submit'])->middleware('throttle:15,1')->name('form.public.submit');
Route::post('/f/{slug}/draft', [PublicFormController::class, 'saveDraft'])->middleware('throttle:30,1')->name('form.public.draft');
Route::get('/s/{submissionCode}/{token}', [PublicFormController::class, 'showContinuation'])->name('form.continuation.show');
Route::post('/s/{submissionCode}/{token}', [PublicFormController::class, 'submitContinuation'])->middleware('throttle:15,1')->name('form.continuation.submit');
Route::match(['get', 'post'], '/track', [PublicFormController::class, 'trackLookup'])->middleware('throttle:30,1')->name('form.track.lookup');
Route::get('/track/{submissionCode}/{token}', [PublicFormController::class, 'track'])->name('form.track.show');
Route::delete('/track/{submissionCode}/{token}', [PublicFormController::class, 'destroySelf'])->middleware('throttle:10,1')->name('form.track.destroy');

// Internal Form Studio & Workflow Management
Route::get('/', [FormStudioController::class, 'dashboard'])->name('form.dashboard');

Route::middleware('auth')->group(function (): void {
    Route::post('/forms', [FormStudioController::class, 'createFromTemplate'])->name('form.store');
    Route::delete('/forms/{form}', [FormStudioController::class, 'destroyForm'])->name('form.destroy');
    Route::get('/studio/{form}', [FormStudioController::class, 'studio'])->name('form.studio');
    Route::patch('/studio/{form}/settings', [FormStudioController::class, 'updateSettings'])->name('form.settings.update');
    Route::post('/studio/{form}/versions', [FormStudioController::class, 'publishVersion'])->name('form.versions.store');
    Route::post('/studio/{form}/stages', [FormStudioController::class, 'addStage'])->name('form.stages.store');
    Route::patch('/studio/{form}/stages/{stage}', [FormStudioController::class, 'updateStage'])->name('form.stages.update');
    Route::patch('/studio/{form}/stages/{stage}/toggle', [FormStudioController::class, 'toggleStage'])->name('form.stages.toggle');
    Route::delete('/studio/{form}/stages/{stage}', [FormStudioController::class, 'deleteStage'])->name('form.stages.destroy');
    Route::post('/studio/{form}/media', [FormStudioController::class, 'uploadMedia'])->name('form.media.upload');
    Route::post('/studio/{form}/broadcast-email', [FormStudioController::class, 'sendBroadcastEmail'])->name('form.broadcast.send');
    Route::post('/studio/{form}/email-templates', [FormStudioController::class, 'saveEmailTemplates'])->name('form.broadcast.templates');
    Route::post('/studio/{form}/short-link', [FormStudioController::class, 'generateShortLink'])->name('form.shortlink');
    Route::get('/studio/{form}/export', [FormStudioController::class, 'exportCsv'])->name('form.export');
    Route::get('/studio/{form}/export-excel', [FormStudioController::class, 'exportExcel'])->name('form.export.excel');
    Route::get('/submissions/{submission}/pdf-bundle', [FormStudioController::class, 'downloadPdfBundle'])->withTrashed()->name('form.submissions.pdf');
    Route::post('/submissions/{submission}/review', [FormStudioController::class, 'reviewSubmission'])->withTrashed()->name('form.submissions.review');
});
