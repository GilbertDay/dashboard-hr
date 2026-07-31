<?php

use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AsesmenController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PosisiController;
use App\Http\Controllers\PromoteToAssessmentController;
use App\Http\Controllers\RankingAkhirController;
use App\Http\Controllers\RankingAwalController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\PenggunaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('page.dashboard'));


Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('page.login');
    Route::post('/login', [LoginController::class, 'store'])->name('login');
});

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('page.dashboard');

    Route::get('/ranking-awal', RankingAwalController::class)->name('page.ranking-awal');
    Route::post('/applications/{applicationId}/loloskan', PromoteToAssessmentController::class)->name('applications.loloskan');

    Route::get('/asesmen', [AsesmenController::class, 'index'])->name('page.asesmen');
    Route::post('/asesmen/trigger-scoring', [AsesmenController::class, 'triggerScoring'])->name('asesmen.trigger-scoring');
    Route::post('/asesmen/{applicationId}/invalidate', [AsesmenController::class, 'invalidate'])->name('asesmen.invalidate');
    Route::post('/asesmen/{applicationId}', [AsesmenController::class, 'store'])->name('page.asesmen.store');

    Route::get('/ranking-akhir', RankingAkhirController::class)->name('page.ranking-akhir');

    Route::get('/rekap', RekapController::class)->name('page.rekap');

    Route::get('/knowledge-base', [KnowledgeBaseController::class, 'index'])->name('page.knowledge-base')->middleware('privilege:knowledge-base');
    Route::get('/knowledge-base/check', [KnowledgeBaseController::class, 'check'])->name('page.knowledge-base.check')->middleware('privilege:knowledge-base');
    Route::post('/knowledge-base', [KnowledgeBaseController::class, 'store'])->name('page.knowledge-base.store')->middleware('privilege:knowledge-base');

    Route::get('/posisi', [PosisiController::class, 'index'])->name('page.posisi')->middleware('privilege:posisi');
    Route::post('/posisi', [PosisiController::class, 'store'])->name('page.posisi.store')->middleware('privilege:posisi');
    Route::get('/posisi/{slug}', [PosisiController::class, 'show'])->name('page.posisi.show')->middleware('privilege:posisi');
    Route::put('/posisi/{slug}', [PosisiController::class, 'update'])->name('page.posisi.update')->middleware('privilege:posisi');
    Route::put('/posisi/{slug}/weights', [PosisiController::class, 'updateWeights'])->name('page.posisi.update-weights')->middleware('privilege:posisi');

    Route::get('/pengguna', PenggunaController::class)->name('page.pengguna')->middleware('privilege:pengguna');

    Route::get('/aktivitas', [AktivitasController::class, 'index'])->name('page.aktivitas');
});
