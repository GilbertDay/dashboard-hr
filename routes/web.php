<?php

use App\Http\Controllers\DashboardController;
use App\Support\SampleData;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('page.dashboard'));

Route::view('/login', 'pages.login')->name('page.login');

Route::get('/dashboard', DashboardController::class)->name('page.dashboard');

Route::get('/ranking-awal', fn () => view('pages.ranking-awal', [
    'groupedCandidates' => SampleData::groupedCandidates(),
    'positions' => SampleData::positions(),
]))->name('page.ranking-awal');

Route::get('/asesmen', fn () => view('pages.asesmen', [
    'groupedCandidates' => SampleData::groupedCandidates(),
    'positions' => SampleData::positions(),
]))->name('page.asesmen');

Route::get('/ranking-akhir', fn () => view('pages.ranking-akhir', [
    'groupedCandidates' => SampleData::groupedCandidates(),
    'positions' => SampleData::positions(),
]))->name('page.ranking-akhir');

Route::get('/rekap', fn () => view('pages.rekap', [
    'candidates' => SampleData::candidates(),
    'positions' => SampleData::positions(),
]))->name('page.rekap');

Route::get('/knowledge-base', fn () => view('pages.knowledge-base', [
    'knowledgeBase' => SampleData::knowledgeBase(),
    'positions' => SampleData::positions(),
]))->name('page.knowledge-base');

Route::get('/posisi', fn () => view('pages.posisi', [
    'positions' => SampleData::positions(),
]))->name('page.posisi');

Route::get('/pengguna', fn () => view('pages.pengguna', [
    'users' => SampleData::users(),
]))->name('page.pengguna');
