<?php

use App\Http\Controllers\DashboardTemplateController;
use App\Http\Controllers\RagTextUploadController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::view('/', 'foundation')->name('home');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest:web')
    ->name('login');

Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function (): void {
    Route::get('/dashboard', [DashboardTemplateController::class, 'overview'])->name('admin.overview');
    Route::view('/dashboard/overview', 'admin.overview')->name('dashboard.overview');
    Route::get('/dashboard/templates', [DashboardTemplateController::class, 'index'])->name('dashboard.templates.index');
    Route::post('/dashboard/templates/{slug}/favorite', [DashboardTemplateController::class, 'favorite'])->name('dashboard.templates.favorite');
    Route::post('/dashboard/templates/{slug}/apply', [DashboardTemplateController::class, 'apply'])->name('dashboard.templates.apply');
    Route::get('/dashboards/{slug}', [DashboardTemplateController::class, 'show'])->name('dashboards.show');
    Route::get('/dashboards/rag-llm/sources/{document}/{version}/{ordinal}', [DashboardTemplateController::class, 'ragSource'])
        ->where(['document' => '[1-9][0-9]{0,18}', 'version' => '[1-9][0-9]{0,9}', 'ordinal' => '[1-9][0-9]{0,9}'])
        ->name('dashboards.rag.source');
    Route::get('/dashboards/rag-llm/upload', [RagTextUploadController::class, 'show'])->name('dashboards.rag.upload');
    Route::post('/dashboards/rag-llm/upload', [RagTextUploadController::class, 'store'])->name('dashboards.rag.upload.store');
    Route::get('/dashboards/rag-llm/uploads', [RagTextUploadController::class, 'history'])->name('dashboards.rag.upload.history');
    Route::get('/dashboards/rag-llm/uploads/{upload}', [RagTextUploadController::class, 'show'])
        ->whereUuid('upload')->name('dashboards.rag.upload.preview');
    Route::post('/dashboards/custom/layout', [DashboardTemplateController::class, 'saveCustomLayout'])->name('dashboards.custom.layout');
    Route::view('/admin/access', 'admin.access')
        ->middleware('can:users.all-users.view')
        ->name('admin.access');
});
