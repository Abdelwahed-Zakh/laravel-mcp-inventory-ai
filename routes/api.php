<?php

use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::prefix('ai')->controller(ChatController::class)->group(function () {
    Route::post('/chat', 'chat')->middleware('throttle:10,1');
    Route::get('/conversations', 'index');
    Route::get('/conversations/{conversation}', 'show');
    Route::delete('/conversations/{conversation}', 'destroy');
});
