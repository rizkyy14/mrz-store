<?php

use App\Http\Controllers\AdminCmsController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EscrowController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\TopupController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/live-stamp', function () {
    abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);

    $parts = [
        \App\Models\TopupOrder::count() . ':' . (\App\Models\TopupOrder::max('updated_at') ?? '0'),
        \App\Models\EscrowTransaction::count() . ':' . (\App\Models\EscrowTransaction::max('updated_at') ?? '0'),
        \App\Models\Withdrawal::count() . ':' . (\App\Models\Withdrawal::max('updated_at') ?? '0'),
        \App\Models\AccountListing::count() . ':' . (\App\Models\AccountListing::max('updated_at') ?? '0'),
    ];

    return response()->json([
        'stamp' => md5(implode('|', $parts)),
    ]);
})->name('admin.live_stamp');

// Halaman Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/etalase', [ListingController::class, 'index'])->name('listings.index');
Route::get('/akun/{listing:code}', [MarketplaceController::class, 'show'])->name('listings.show');
Route::post('/topup/order', [TopupController::class, 'store'])->name('topup.store');
Route::get('/topup/invoice/{trx_code}', [TopupController::class, 'invoice'])->name('topup.invoice');
Route::get('/topup/invoice/{trx_code}/status', [TopupController::class, 'status'])->name('topup.invoice.status');
Route::post('/topup/invoice/{trx_code}/payment-proof', [TopupController::class, 'uploadPaymentProof'])->name('topup.invoice.proof');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    // Login Admin Terpisah (URL Khusus)
    Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Fitur Member & Transaksi Rekber (Wajib Login)
Route::middleware('auth')->group(function () {
    // Dashboard Member & Withdraw
    Route::get('/dashboard', [MemberController::class, 'index'])->name('member.dashboard');
    Route::post('/withdraw', [MemberController::class, 'requestWithdraw'])->name('member.withdraw');

    // Notifikasi Minat Beli ke Penjual & Live-Stamp Seller
    Route::post('/akun/{listing}/beritahu-penjual', [ListingController::class, 'notifySeller'])->name('listings.notify_seller');
    Route::post('/seller/inquiry/{inquiry}/dismiss', [MemberController::class, 'dismissInquiry'])->name('seller.inquiry.dismiss');
    Route::get('/seller/live-stamp', [MemberController::class, 'liveStamp'])->name('seller.live_stamp');

    // Jual Akun (C2C Listing)
    Route::get('/jual-akun', [MarketplaceController::class, 'create'])->name('listings.create');
    Route::post('/jual-akun', [MarketplaceController::class, 'store'])->name('listings.store');

    // Rekber (Escrow) & Private Rekber Link
    Route::post('/rekber/checkout/{listing}', [EscrowController::class, 'checkoutListing'])->name('escrow.checkout');
    Route::get('/rekber/buat-privat', [EscrowController::class, 'createPrivate'])->name('escrow.private.create');
    Route::post('/rekber/buat-privat', [EscrowController::class, 'storePrivate'])->name('escrow.private.store');
    Route::get('/rekber/join/{token}', [EscrowController::class, 'joinPrivate'])->name('escrow.private.join');

    // Room Transaksi Rekber & State Transitions
    Route::post('/rekber/room/{trx_code}/cancel', [EscrowController::class, 'cancel'])->name('escrow.cancel');
    Route::get('/rekber/room/{trx_code}', [EscrowController::class, 'room'])->name('escrow.room');
    Route::post('/rekber/room/{trx_code}/payment-proof', [EscrowController::class, 'uploadPaymentProof'])->name('escrow.payment_proof');
    Route::post('/rekber/room/{trx_code}/pay', [EscrowController::class, 'pay'])->name('escrow.pay');
    Route::post('/rekber/room/{trx_code}/handover', [EscrowController::class, 'handover'])->name('escrow.handover');
    Route::post('/rekber/room/{trx_code}/confirm-receive', [EscrowController::class, 'confirmReceive'])->name('escrow.confirm_receive');
    Route::post('/rekber/room/{trx_code}/finish', [EscrowController::class, 'finishEarly'])->name('escrow.finish');
    Route::post('/rekber/room/{trx_code}/dispute', [EscrowController::class, 'dispute'])->name('escrow.dispute');
});

// Dashboard Admin MRZ Store
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/cms', [AdminCmsController::class, 'update'])->name('cms.update');
    Route::post('/escrow/{trx_code}/verify-payment', [AdminController::class, 'verifyPayment'])->name('escrow.verify_payment');
    Route::post('/escrow/{trx_code}/refund-proof', [AdminController::class, 'refundWithProof'])->name('escrow.refund_proof');
    Route::post('/escrow/{trx_code}/resolve', [AdminController::class, 'resolveDispute'])->name('escrow.resolve');
    Route::post('/topup-product', [AdminController::class, 'storeTopupProduct'])->name('topup.store');
    Route::put('/topup-product/{product}', [AdminController::class, 'updateTopupProduct'])->name('topup.update');
    Route::post('/topup-order/{trx_code}/confirm', [TopupController::class, 'confirm'])->name('topup.confirm');
    Route::post('/listing/{listing}/status', [AdminController::class, 'toggleListingStatus'])->name('listing.status');
    Route::post('/withdraw/{withdrawal}/process', [AdminController::class, 'processWithdraw'])->name('withdraw.process');
});