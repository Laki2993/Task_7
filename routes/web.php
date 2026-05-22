<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BugAnalyzerController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/bug-analyzer', [BugAnalyzerController::class, 'index']);
Route::post('/bug-analyzer', [BugAnalyzerController::class, 'analyze']);
