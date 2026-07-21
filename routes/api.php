<?php

use App\Http\Controllers\PosisiController;
use Illuminate\Support\Facades\Route;

Route::get('/jobs', [PosisiController::class, 'activeJobs'])->name('api.jobs');
Route::get('/jobs/{slug}', [PosisiController::class, 'jobDetail'])->name('api.jobs.detail');
