<?php

namespace App\Http\Controllers;

use App\Models\AccountListing;
use App\Models\EscrowTransaction;
use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EscrowController extends Controller
{
    public function checkoutListing(AccountListing $listing)
    {
        $user = Auth::user();

        if ($listing->status !== 'available') {
            return back()->with('error', 'Akun ini sudah terjual atau sedang dalam transaksi rekber lain.');
        }

        if ((int) $listing->seller_id === (int) $user->id) {
            return back()->with('error', 'Anda tidak dapat membeli akun milik sendiri.');
        }

        $escrow = DB::transaction(function () use ($listing, $user) {
            $listing->update(['status' => 'in_escrow']);

            $fee = EscrowTransaction::calculateAdminFee((float) $listing->price);

            return EscrowTransaction::create([
                'trx_code' => 'MRZ-RB-' . now()->format('Ymd') . strtoupper(Str::random(4)),
                'invite_token' => Str::random(32),
                'listing_id' => $listing->id,
                'seller_id' => (int) $listing->seller_id,
                'buyer_id' => (int) $user->id,
                'amount' => $listing->price,
                'admin_fee' => $fee,
                'total_paid' => $listing->price + $fee,
                'status' => 'pending_payment',
            ]);
        });

        return redirect()->route('escrow.room', $escrow->trx_code)
            ->with('success', 'Room Rekber dibuat! Silakan transfer dan unggah bukti pembayaran agar dana diamankan sistem.');
    }

    public function createPrivate()
    {
        return view('escrow.create_private');
    }

    public function storePrivate(Request $request)
    {
        $data = $request->validate([
            'custom_title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:10000'],
            'custom_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $fee = EscrowTransaction::calculateAdminFee((float) $data['amount']);

        $escrow = EscrowTransaction::create([
            'trx_code' => 'MRZ-RB-' . now()->format('Ymd') . strtoupper(Str::random(4)),
            'invite_token' => Str::random(32),
            'seller_id' => (int) Auth::id(),
            'custom_title' => $data['custom_title'],
            'custom_notes' => $data['custom_notes'] ?? null,
            'amount' => $data['amount'],
            'admin_fee' => $fee,
            'total_paid' => $data['amount'] + $fee,
            'status' => 'pending_payment',
        ]);

        return redirect()->route('escrow.room', $escrow->trx_code)
            ->with('success', 'Room Private Rekber berhasil dibuat! Bagikan tautan undangan kepada pembeli.');
    }

    public function joinPrivate(string $token)
    {
        $escrow = EscrowTransaction::where('invite_token', $token)->firstOrFail();
        $user = Auth::user();

        if ((int) $escrow->seller_id !== (int) $user->id && is_null($escrow->buyer_id)) {
            $escrow->update(['buyer_id' => (int) $user->id]);
        }

        return redirect()->route('escrow.room', $escrow->trx_code);
    }

    public function room(string $trx_code)
    {
        $escrow = EscrowTransaction::with(['listing.game', 'seller', 'buyer'])
            ->where('trx_code', $trx_code)
            ->firstOrFail();

        $user = Auth::user();
        $isParticipant = $user->isAdmin()
            || (int) $escrow->seller_id === (int) $user->id
            || (int) $escrow->buyer_id === (int) $user->id;

        if (! $isParticipant) {
            abort(403, 'Anda tidak memiliki akses ke ruang rekber ini.');
        }

        // Auto-release jika masa cooling period 3 hari sudah terlewati tanpa sengketa
        if ($escrow->status === 'cooling_period' && $escrow->cooling_ends_at && now()->greaterThanOrEqualTo($escrow->cooling_ends_at)) {
            $this->releaseFundsToSeller($escrow);
            $escrow->refresh();
        }

        return view('escrow.room', compact('escrow'));
    }

    public function cancel(string $trx_code)
    {
        $escrow = EscrowTransaction::with('listing')->where('trx_code', $trx_code)->firstOrFail();
        $user = Auth::user();

        if ((int) $escrow->buyer_id !== (int) $user->id && ! $user->isAdmin()) {
            return back()->with('error', 'Hanya pembeli atau admin yang dapat membatalkan pesanan ini.');
        }

        if ($escrow->status !== 'pending_payment') {
            return back()->with('error', 'Transaksi yang sudah dibayar tidak dapat dibatalkan sepihak.');
        }

        DB::transaction(function () use ($escrow) {
            $escrow->update(['status' => 'cancelled']);
            if ($escrow->listing && $escrow->listing->status === 'in_escrow') {
                $escrow->listing->update(['status' => 'available']);
            }
        });

        return redirect()->route('listings.index')
            ->with('success', 'Pesanan rekber dibatalkan. Status akun telah dikembalikan ke etalase.');
    }

    public function uploadPaymentProof(Request $request, string $trx_code, SupabaseStorageService $storage)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();

        if ((int) $escrow->buyer_id !== (int) Auth::id() || $escrow->status !== 'pending_payment') {
            return back()->with('error', 'Unggah bukti transfer hanya tersedia untuk pembeli pada status pending_payment.');
        }

        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $url = $storage->uploadProof($request->file('proof'), 'payments');

        $escrow->update([
            'payment_proof_url' => $url,
            'paid_at' => now(),
            'status' => 'awaiting_verification',
        ]);

        return back()->with('success', 'Bukti transfer terkirim! Menunggu verifikasi mutasi oleh Admin MRZ Store.');
    }

    public function pay(Request $request, string $trx_code)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        $user = Auth::user();

        if ((int) $escrow->buyer_id !== (int) $user->id || $escrow->status !== 'pending_payment') {
            return back()->with('error', 'Pembayaran tidak valid untuk status transaksi ini.');
        }

        if ($request->input('payment_method') !== 'MRZ_BALANCE') {
            return back()->with('error', 'Untuk transfer bank atau e-wallet, silakan unggah bukti pembayaran agar diverifikasi Admin.');
        }

        if ((float) $user->balance < (float) $escrow->total_paid) {
            return back()->with('error', 'Saldo MRZ Anda tidak mencukupi. Silakan bayar via transfer bank / e-wallet.');
        }

        DB::transaction(function () use ($user, $escrow) {
            $user->decrement('balance', $escrow->total_paid);

            $escrow->update([
                'paid_at' => now(),
                'status' => 'funds_held',
            ]);
        });

        return back()->with('success', 'Pembayaran via Saldo MRZ berhasil! Dana ditahan sistem (Funds Held), menunggu penjual menyerahkan data akun.');
    }

    public function handover(Request $request, string $trx_code)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();

        if ((int) $escrow->seller_id !== (int) Auth::id() || $escrow->status !== 'funds_held') {
            return back()->with('error', 'Aksi penyerahan akun tidak diizinkan.');
        }

        $data = $request->validate([
            'credentials_data' => ['required', 'string', 'min:5'],
        ]);

        $escrow->update([
            'credentials_data' => $data['credentials_data'],
            'handover_at' => now(),
            'status' => 'handover',
        ]);

        return back()->with('success', 'Data akun terkirim terenkripsi! Menunggu pembeli mengecek & mengamankan akun.');
    }

    public function confirmReceive(string $trx_code)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();

        if ((int) $escrow->buyer_id !== (int) Auth::id() || $escrow->status !== 'handover') {
            return back()->with('error', 'Konfirmasi penerimaan tidak valid.');
        }

        $escrow->update([
            'cooling_ends_at' => now()->addDays(3),
            'status' => 'cooling_period',
        ]);

        return back()->with('success', 'Akun dikonfirmasi valid! Masa pengamanan anti-hackback (Cooling Period 3 hari) dimulai.');
    }

    public function finishEarly(string $trx_code)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();

        if ((int) $escrow->buyer_id !== (int) Auth::id() || !in_array($escrow->status, ['handover', 'cooling_period'])) {
            return back()->with('error', 'Transaksi belum bisa diselesaikan.');
        }

        $this->releaseFundsToSeller($escrow);

        return back()->with('success', 'Transaksi selesai! Dana telah diteruskan ke saldo penjual.');
    }

    public function dispute(Request $request, string $trx_code)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();

        if ((int) $escrow->buyer_id !== (int) Auth::id() || !in_array($escrow->status, ['handover', 'cooling_period'])) {
            return back()->with('error', 'Komplain hanya dapat diajukan saat tahap serah terima atau cooling period.');
        }

        $data = $request->validate([
            'dispute_reason' => ['required', 'string', 'min:10'],
            'dispute_proof_url' => ['nullable', 'url'],
            'refund_bank_info' => ['nullable', 'string', 'max:150'],
        ]);

        $escrow->update([
            'dispute_reason' => $data['dispute_reason'],
            'dispute_proof_url' => $data['dispute_proof_url'] ?? null,
            'refund_bank_info' => $data['refund_bank_info'] ?? null,
            'status' => 'disputed',
        ]);

        return back()->with('error', 'Status sengketa aktif! Dana dibekukan untuk mediasi Admin MRZ Store.');
    }

    public function releaseFundsToSeller(EscrowTransaction $escrow): void
    {
        DB::transaction(function () use ($escrow) {
            if ($escrow->status === 'completed') {
                return;
            }

            $escrow->update([
                'completed_at' => now(),
                'status' => 'completed',
            ]);

            $escrow->seller()->increment('balance', $escrow->amount);

            if ($escrow->listing) {
                $escrow->listing->update(['status' => 'sold']);
            }
        });
    }
}