<?php

use Illuminate\Support\Facades\Route;

Route::post('/orders',  [App\Http\Controllers\OrderController::class, 'saveOrder']);
Route::get('/orders',  [App\Http\Controllers\OrderController::class, 'listAllOrders']);
Route::get('/order/{id}',  [App\Http\Controllers\OrderController::class, 'getOrderById']);
Route::put('/order/{id}/status',  [App\Http\Controllers\OrderController::class, 'updateOrderStatus']);
Route::delete('/order/{id}',  [App\Http\Controllers\OrderController::class, 'deleteOrder']);
