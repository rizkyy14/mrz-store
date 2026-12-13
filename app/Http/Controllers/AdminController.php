<?php

namespace App\Http\Controllers;

use App\Models\AccountListing;
use App\Models\EscrowTransaction;
use App\Models\Game;
use App\Models\TopupOrder;
use App\Models\TopupProduct;
use App\Models\Withdrawal;
use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    private function ensureAdmin(): void
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Akses khusus Admin MRZ Store.');
        }
    }

    public function index()
    {
        $this->ensureAdmin();

        $stats = [
            'topup_revenue' => TopupOrder::where('status', 'success')->sum('total_paid'),
            'topup_profit' => TopupOrder::where('status', 'success')->sum('profit'),
            'escrow_held' => EscrowTransaction::whereIn('status', ['awaiting_verification', 'funds_held', 'handover', 'cooling_period', 'disputed'])->sum('amount'),
            'escrow_fee_profit' => EscrowTransaction::where('status', 'completed')->sum('admin_fee'),
            'pending_verify_count' => EscrowTransaction::where('status', 'awaiting_verification')->count(),
            'dispute_count' => EscrowTransaction::where('status', 'disputed')->count(),
            'pending_wd_count' => Withdrawal::where('status', 'pending')->count(),
        ];

        $escrows = EscrowTransaction::with(['listing.game', 'seller', 'buyer'])->latest()->get();
        $products = TopupProduct::with('game')->orderBy('game_id')->orderBy('selling_price')->get();
        $games = Game::whereIn('category', ['topup', 'both'])->get();
        $listings = AccountListing::with(['game', 'seller'])->latest()->get();
        $withdrawals = Withdrawal::with('user')->latest()->get();
        $topupOrders = TopupOrder::with(['product.game', 'user'])->latest()->limit(20)->get();

        return view('admin.dashboard', compact(
            'stats',
            'escrows',
            'products',
            'games',
            'listings',
            'withdrawals',
            'topupOrders'
        ));
    }

    public function verifyPayment(Request $request, string $trx_code)
    {
        $this->ensureAdmin();

        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        if ($escrow->status !== 'awaiting_verification') {
            return back()->with('error', 'Transaksi ini tidak sedang menunggu verifikasi pembayaran.');
        }

        $decision = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ])['decision'];

        if ($decision === 'approve') {
            $escrow->update([
                'verified_by' => Auth::id(),
                'status' => 'funds_held',
            ]);

            return back()->with('success', "Pembayaran {$escrow->trx_code} diverifikasi. Dana berstatus funds_held.");
        }

        $escrow->update([
            'payment_proof_url' => null,
            'paid_at' => null,
            'status' => 'pending_payment',
        ]);

        return back()->with('error', "Bukti transfer {$escrow->trx_code} ditolak. Pembeli dapat mengunggah ulang.");
    }

    public function refundWithProof(Request $request, string $trx_code, SupabaseStorageService $storage)
    {
        $this->ensureAdmin();

        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        if ($escrow->status !== 'disputed') {
            return back()->with('error', 'Transaksi tidak dalam status sengketa.');
        }

        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $url = $storage->uploadProof($request->file('proof'), 'refunds');

        DB::transaction(function () use ($escrow, $url) {
            $escrow->update([
                'refund_proof_url' => $url,
                'verified_by' => Auth::id(),
                'status' => 'refunded',
            ]);

            if ($escrow->listing) {
                $escrow->listing->update(['status' => 'available']);
            }
        });

        return back()->with('success', "Refund manual {$escrow->trx_code} selesai dan bukti transfer tersimpan.");
    }

    public function resolveDispute(Request $request, string $trx_code)
    {
        $this->ensureAdmin();
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();

        $action = $request->validate([
            'decision' => ['required', 'in:release_seller,refund_buyer'],
        ])['decision'];

        if ($action === 'release_seller') {
            app(EscrowController::class)->releaseFundsToSeller($escrow);
            return back()->with('success', "Keputusan Admin: Dana {$escrow->trx_code} dicairkan ke penjual.");
        }

        DB::transaction(function () use ($escrow) {
            $escrow->update(['status' => 'refunded']);
            if ($escrow->buyer) {
                $escrow->buyer->increment('balance', $escrow->total_paid);
            }
            if ($escrow->listing) {
                $escrow->listing->update(['status' => 'available']);
            }
        });

        return back()->with('success', "Keputusan Admin: Dana {$escrow->trx_code} dikembalikan (Refund) ke saldo pembeli.");
    }

    public function storeTopupProduct(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'game_id' => ['required', 'exists:games,id'],
            'sku_code' => ['required', 'string', 'max:50', 'unique:topup_products,sku_code'],
            'name' => ['required', 'string', 'max:120'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
        ]);

        TopupProduct::create($data + ['is_active' => true]);

        return back()->with('success', 'Paket Top-Up baru berhasil ditambahkan.');
    }

    public function updateTopupProduct(Request $request, TopupProduct $product)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'base_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $product->update([
            'base_price' => $data['base_price'],
            'selling_price' => $data['selling_price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Harga paket {$product->name} berhasil diperbarui.");
    }

    public function toggleListingStatus(Request $request, AccountListing $listing)
    {
        $this->ensureAdmin();

        $status = $request->validate([
            'status' => ['required', 'in:available,suspended'],
        ])['status'];

        $listing->update(['status' => $status]);

        return back()->with('success', "Status listing {$listing->code} diubah menjadi {$status}.");
    }

    public function processWithdraw(Request $request, Withdrawal $withdrawal)
    {
        $this->ensureAdmin();

        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'Penarikan ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($withdrawal, $data) {
            $withdrawal->update([
                'status' => $data['status'],
                'admin_note' => $data['admin_note'] ?? null,
            ]);

            if ($data['status'] === 'rejected') {
                $withdrawal->user->increment('balance', $withdrawal->amount);
            }
        });

        return back()->with('success', "Pengajuan withdraw {$withdrawal->wd_code} telah di-{$data['status']}.");
    }
}