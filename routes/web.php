<?php

use App\Http\Controllers\Auth\FormSsoController;
use App\Http\Controllers\FormStudioController;
use App\Http\Controllers\PublicFormController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/login', [FormSsoController::class, 'redirect'])->name('form.login');
Route::get('/auth/callback', [FormSsoController::class, 'callback'])->name('form.callback');
Route::post('/auth/backchannel-logout', [FormSsoController::class, 'backchannelLogout'])->name('form.backchannel-logout');
Route::post('/auth/logout', [FormSsoController::class, 'logout'])->name('form.logout');
Route::post('/auth/demo-login', [FormSsoController::class, 'demoLogin'])->name('form.demo-login');

// Public Form & Multi-Stage Continuation (Tanpa isi ulang identitas)
Route::get('/f/{slug}', [PublicFormController::class, 'show'])->name('form.public.show');
Route::post('/f/{slug}', [PublicFormController::class, 'submit'])->name('form.public.submit');
Route::get('/s/{submissionCode}/{token}', [PublicFormController::class, 'showContinuation'])->name('form.continuation.show');
Route::post('/s/{submissionCode}/{token}', [PublicFormController::class, 'submitContinuation'])->name('form.continuation.submit');

// Internal Form Studio & Workflow Management
Route::get('/', [FormStudioController::class, 'dashboard'])->name('form.dashboard');

Route::middleware('auth')->group(function (): void {
    Route::post('/forms', [FormStudioController::class, 'createFromTemplate'])->name('form.store');
    Route::get('/studio/{form}', [FormStudioController::class, 'studio'])->name('form.studio');
    Route::post('/studio/{form}/versions', [FormStudioController::class, 'publishVersion'])->name('form.versions.store');
    Route::post('/studio/{form}/stages', [FormStudioController::class, 'addStage'])->name('form.stages.store');
    Route::post('/studio/{form}/short-link', [FormStudioController::class, 'generateShortLink'])->name('form.shortlink');
    Route::get('/studio/{form}/export', [FormStudioController::class, 'exportCsv'])->name('form.export');
    Route::post('/submissions/{submission}/review', [FormStudioController::class, 'reviewSubmission'])->name('form.submissions.review');
});
