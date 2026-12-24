<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/ai/chat');

Route::view('/ai/chat', 'ai.chat')->name('ai.chat');
