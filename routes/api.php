<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProdutoController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\PedidoController;

Route::middleware(['token'])->group(function () {
    Route::post('/produtos', [ProdutoController::class, 'store']);
});

Route::middleware(['token'])->group(function () {
    Route::put('/estoque/atualizar', [ProdutoController::class, 'stockUpdate']);
});

Route::middleware(['token'])->group(function () {
    Route::put('/produtos/atualizar', [ProdutoController::class, 'update']);
});

Route::middleware(['token'])->group(function () {
    Route::post('/pedidos/{order_id}/documentos', [DocumentController::class, 'store']);
});

Route::middleware(['token'])->group(function () {
    Route::get('/pedidos', [PedidoController::class, 'index']);
});

Route::middleware(['token'])->group(function () {
    Route::get('/categorias', [ProdutoController::class, 'getCategory']);
});