<?php

namespace App\Http\Controllers;

use App\Models\AccountListing;
use App\Models\EscrowTransaction;
use App\Models\Game;
use App\Models\TopupProduct;
use App\Models\Withdrawal;
use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebController extends Controller
{
    public function home()
    {
        $topupGames = Game::whereIn('category', ['topup', 'both'])
            ->with('topupProducts')
            ->get();

        $listings = AccountListing::with(['game', 'seller'])
            ->where('status', 'available')
            ->latest()
            ->get();

        return view('home', compact('topupGames', 'listings'));
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return $request->user()->isAdmin()
            ? redirect('/admin/dashboard')
            : redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function createPrivateEscrow(Request $request)
    {
        $data = $request->validate([
            'custom_title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:10000'],
            'custom_notes' => ['nullable', 'string'],
        ]);

        $fee = EscrowTransaction::calculateAdminFee((float) $data['amount']);

        $escrow = EscrowTransaction::create([
            'trx_code' => 'MRZ-RB-' . now()->format('Ymd') . strtoupper(Str::random(4)),
            'invite_token' => Str::random(32),
            'seller_id' => $request->user()->id,
            'custom_title' => $data['custom_title'],
            'custom_notes' => $data['custom_notes'] ?? null,
            'amount' => $data['amount'],
            'admin_fee' => $fee,
            'total_paid' => $data['amount'] + $fee,
            'status' => 'pending_payment',
        ]);

        return redirect("/escrow/{$escrow->trx_code}");
    }

    public function buyListing(Request $request, AccountListing $listing)
    {
        abort_unless($listing->status === 'available', 422, 'Akun sudah tidak tersedia.');
        abort_if($listing->seller_id === $request->user()->id, 422, 'Tidak bisa membeli akun sendiri.');

        $fee = EscrowTransaction::calculateAdminFee((float) $listing->price);

        $escrow = DB::transaction(function () use ($listing, $request, $fee) {
            $listing->update(['status' => 'reserved']);

            return EscrowTransaction::create([
                'trx_code' => 'MRZ-RB-' . now()->format('Ymd') . strtoupper(Str::random(4)),
                'invite_token' => Str::random(32),
                'listing_id' => $listing->id,
                'seller_id' => $listing->seller_id,
                'buyer_id' => $request->user()->id,
                'custom_title' => $listing->title,
                'amount' => $listing->price,
                'admin_fee' => $fee,
                'total_paid' => $listing->price + $fee,
                'status' => 'pending_payment',
            ]);
        });

        return redirect("/escrow/{$escrow->trx_code}");
    }

    public function joinEscrow(Request $request, string $token)
    {
        $escrow = EscrowTransaction::where('invite_token', $token)->firstOrFail();

        if (is_null($escrow->buyer_id) && $escrow->seller_id !== $request->user()->id) {
            $escrow->update(['buyer_id' => $request->user()->id]);
        }

        return redirect("/escrow/{$escrow->trx_code}");
    }

    public function showRoom(Request $request, string $trx_code)
    {
        $escrow = EscrowTransaction::with(['listing', 'seller', 'buyer'])
            ->where('trx_code', $trx_code)
            ->firstOrFail();

        $user = $request->user();
        abort_unless(
            $user->isAdmin() || $user->id === $escrow->seller_id || $user->id === $escrow->buyer_id,
            403,
            'Kamu tidak memiliki akses ke room ini.'
        );

        return view('escrow.room', compact('escrow'));
    }

    public function uploadPaymentProof(Request $request, string $trx_code, SupabaseStorageService $storage)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        abort_unless(
            $escrow->buyer_id === $request->user()->id && $escrow->status === 'pending_payment',
            422
        );

        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $url = $storage->uploadProof($request->file('proof'), 'payments');

        $escrow->update([
            'payment_proof_url' => $url,
            'paid_at' => now(),
            'status' => 'awaiting_verification',
        ]);

        return back()->with('success', 'Bukti transfer terkirim, menunggu verifikasi admin.');
    }

    public function escrowAction(Request $request, string $trx_code, string $action)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        $user = $request->user();

        match ($action) {
            'handover' => (function () use ($escrow, $user, $request) {
                abort_unless($escrow->seller_id === $user->id && $escrow->status === 'funds_held', 422);
                $data = $request->validate(['credentials_data' => ['required', 'string', 'min:5']]);
                $escrow->update([
                    'credentials_data' => $data['credentials_data'],
                    'handover_at' => now(),
                    'status' => 'handover',
                ]);
            })(),
            'confirm' => (function () use ($escrow, $user) {
                abort_unless($escrow->buyer_id === $user->id && $escrow->status === 'handover', 422);
                $escrow->update([
                    'cooling_ends_at' => now()->addDays(3),
                    'status' => 'cooling_period',
                ]);
            })(),
            'finish' => (function () use ($escrow, $user) {
                abort_unless($escrow->buyer_id === $user->id && in_array($escrow->status, ['handover', 'cooling_period']), 422);
                DB::transaction(function () use ($escrow) {
                    $escrow->update(['completed_at' => now(), 'status' => 'completed']);
                    $escrow->seller()->increment('balance', $escrow->amount);
                    if ($escrow->listing) {
                        $escrow->listing->update(['status' => 'sold']);
                    }
                });
            })(),
            'dispute' => (function () use ($escrow, $user, $request) {
                abort_unless($escrow->buyer_id === $user->id && in_array($escrow->status, ['handover', 'cooling_period']), 422);
                $data = $request->validate([
                    'dispute_reason' => ['required', 'string', 'min:10'],
                    'refund_bank_info' => ['nullable', 'string', 'max:150'],
                ]);
                $escrow->update([
                    'dispute_reason' => $data['dispute_reason'],
                    'refund_bank_info' => $data['refund_bank_info'] ?? null,
                    'status' => 'disputed',
                ]);
            })(),
            default => abort(404),
        };

        return back()->with('success', 'Status transaksi diperbarui.');
    }

    public function adminDashboard(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $pendingVerifications = EscrowTransaction::with(['listing', 'buyer', 'seller'])
            ->where('status', 'awaiting_verification')
            ->latest()
            ->get();

        $disputedEscrows = EscrowTransaction::with(['listing', 'buyer', 'seller'])
            ->where('status', 'disputed')
            ->latest()
            ->get();

        $topupProducts = TopupProduct::with('game')->orderBy('game_id')->get();
        $listings = AccountListing::with(['game', 'seller'])->latest()->get();
        $withdrawals = Withdrawal::where('status', 'pending')->latest()->get();

        return view('admin.dashboard', compact(
            'pendingVerifications',
            'disputedEscrows',
            'topupProducts',
            'listings',
            'withdrawals'
        ));
    }

    public function adminVerifyPayment(Request $request, string $trx_code)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        $decision = $request->validate(['decision' => ['required', 'in:approve,reject']])['decision'];

        if ($decision === 'approve') {
            $escrow->update([
                'verified_by' => $request->user()->id,
                'status' => 'funds_held',
            ]);
        } else {
            $escrow->update([
                'payment_proof_url' => null,
                'paid_at' => null,
                'status' => 'pending_payment',
            ]);
        }

        return back();
    }

    public function adminRefundWithProof(Request $request, string $trx_code, SupabaseStorageService $storage)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $url = $storage->uploadProof($request->file('proof'), 'refunds');

        DB::transaction(function () use ($escrow, $url, $request) {
            $escrow->update([
                'refund_proof_url' => $url,
                'verified_by' => $request->user()->id,
                'status' => 'refunded',
            ]);
            if ($escrow->listing) {
                $escrow->listing->update(['status' => 'available']);
            }
        });

        return back();
    }

    public function adminResolve(Request $request, string $trx_code)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        if ($request->input('decision') === 'release_seller') {
            DB::transaction(function () use ($escrow) {
                $escrow->update(['completed_at' => now(), 'status' => 'completed']);
                $escrow->seller()->increment('balance', $escrow->amount);
                if ($escrow->listing) {
                    $escrow->listing->update(['status' => 'sold']);
                }
            });
        }

        return back();
    }

    public function updateTopupPrice(Request $request, TopupProduct $product)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['selling_price' => ['required', 'numeric', 'min:1000']]);
        $product->update($data);

        return back();
    }

    public function toggleListingStatus(Request $request, AccountListing $listing)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $listing->update([
            'status' => $listing->status === 'available' ? 'hidden' : 'available',
        ]);

        return back();
    }

    public function approveWithdrawal(Request $request, Withdrawal $withdrawal)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $withdrawal->update(['status' => 'approved']);

        return back();
    }
}