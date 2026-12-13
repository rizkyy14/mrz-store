<?php

use App\Http\Controllers\ApiTestController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [ApiTestController::class, 'login']);
Route::get('/catalog', [ApiTestController::class, 'catalog']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/topup', [ApiTestController::class, 'orderTopup']);
    Route::post('/escrow/private', [ApiTestController::class, 'createPrivateEscrow']);
    Route::post('/escrow/join/{token}', [ApiTestController::class, 'joinEscrow']);
    Route::post('/escrow/{trx_code}/payment-proof', [ApiTestController::class, 'uploadPaymentProof']);
    Route::post('/escrow/{trx_code}/{action}', [ApiTestController::class, 'escrowAction']);
    Route::post('/admin/escrow/{trx_code}/verify-payment', [ApiTestController::class, 'adminVerifyPayment']);
    Route::post('/admin/escrow/{trx_code}/refund-proof', [ApiTestController::class, 'adminRefundWithProof']);
    Route::post('/admin/escrow/{trx_code}/resolve', [ApiTestController::class, 'adminResolve']);
    Route::post('/withdraw', [ApiTestController::class, 'requestWithdraw']);
});