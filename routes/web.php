<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/resit/{order:code}', OrderReceiptController::class)
    ->middleware('signed')
    ->name('orders.receipt');
