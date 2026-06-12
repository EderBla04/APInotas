<?php

use App\Http\Controllers\NoteController;
use App\Http\Middleware\IdentifyUser;
use Illuminate\Support\Facades\Route;

Route::middleware(IdentifyUser::class)->group(function () {
    Route::get('/notes', [NoteController::class, 'index']);
    Route::post('/notes', [NoteController::class, 'store']);
    Route::get('/notes/{note}', [NoteController::class, 'show']);
    Route::patch('/notes/{note}', [NoteController::class, 'update']);
    Route::patch('/notes/{note}/status', [NoteController::class, 'updateStatus']);
    Route::delete('/notes/{note}', [NoteController::class, 'destroy']);
});
