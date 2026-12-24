<?php
use App\Http\Controllers\Api\{AuthController, PosController, ShiftController};
use App\Http\Controllers\KitchenController;
use App\Http\Middleware\ApiTokenAuth;
use Illuminate\Support\Facades\Route;

// Semua route di sini otomatis berawalan /api (lihat bootstrap/app.php).
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(ApiTokenAuth::class)->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/catalog', [PosController::class, 'catalog']);
    Route::get('/tables', [PosController::class, 'tables']);
    Route::get('/orders/open', [PosController::class, 'open']);
    Route::get('/orders/history', [PosController::class, 'history']);
    Route::post('/orders', [PosController::class, 'store']);
    Route::post('/orders/merge', [PosController::class, 'merge']);
    Route::get('/orders/{order}', [PosController::class, 'show'])->whereNumber('order');
    Route::post('/orders/{order}/pay', [PosController::class, 'pay'])->whereNumber('order');
    Route::post('/orders/{order}/split-items', [PosController::class, 'splitItems'])->whereNumber('order');
    Route::post('/orders/{order}/split-equal', [PosController::class, 'splitEqual'])->whereNumber('order');
    Route::post('/orders/{order}/discount', [PosController::class, 'discount'])->whereNumber('order');
    Route::post('/orders/{order}/void', [PosController::class, 'void'])->whereNumber('order');

    Route::get('/shift', [ShiftController::class, 'show']);
    Route::post('/shift/open', [ShiftController::class, 'open']);
    Route::post('/shift/close', [ShiftController::class, 'close']);

    Route::get('/kitchen', [KitchenController::class, 'data']);
    Route::post('/kitchen/items/{item}/advance', [KitchenController::class, 'advance']);
});
