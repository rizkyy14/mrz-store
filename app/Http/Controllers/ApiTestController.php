<?php

namespace App\Http\Controllers;

use App\Models\AccountListing;
use App\Models\EscrowTransaction;
use App\Models\Game;
use App\Models\TopupOrder;
use App\Models\TopupProduct;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiTestController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        $token = $user->createToken('postman-test')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->only(['id', 'name', 'username', 'email', 'role', 'balance']),
        ]);
    }

    public function catalog()
    {
        return response()->json([
            'topup_games' => Game::whereIn('category', ['topup', 'both'])
                ->with('topupProducts')
                ->get(),
            'listings' => AccountListing::with(['game', 'seller:id,name,username'])
                ->where('status', 'available')
                ->get(),
        ]);
    }

    public function orderTopup(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:topup_products,id'],
            'target_user_id' => ['required', 'string', 'max:80'],
            'target_server' => ['nullable', 'string', 'max:50'],
            'payment_method' => ['required', 'in:QRIS,VA_BCA,DANA,MRZ_BALANCE'],
        ]);

        $product = TopupProduct::with('game')->findOrFail($data['product_id']);
        if ($product->game->requires_server && empty($data['target_server'])) {
            return response()->json([
                'message' => 'Wajib mengisi ' . ($product->game->server_label ?? 'Server/Zone ID'),
            ], 422);
        }

        $user = $request->user();
        if ($data['payment_method'] === 'MRZ_BALANCE' && $user->balance < $product->selling_price) {
            return response()->json(['message' => 'Saldo MRZ tidak mencukupi.'], 422);
        }

        $order = DB::transaction(function () use ($data, $product, $user) {
            if ($data['payment_method'] === 'MRZ_BALANCE') {
                $user->decrement('balance', $product->selling_price);
            }

            return TopupOrder::create([
                'trx_code' => 'MRZ-TU-' . now()->format('Ymd') . strtoupper(Str::random(4)),
                'user_id' => $user->id,
                'product_id' => $product->id,
                'target_user_id' => $data['target_user_id'],
                'target_server' => $data['target_server'] ?? null,
                'customer_whatsapp' => $user->phone,
                'payment_method' => $data['payment_method'],
                'total_paid' => $product->selling_price,
                'profit' => $product->selling_price - $product->base_price,
                'status' => 'success',
            ]);
        });

        return response()->json([
            'order' => $order,
            'remaining_balance' => (float) $user->fresh()->balance,
        ], 201);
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

        return response()->json($escrow, 201);
    }

    public function joinEscrow(Request $request, string $token)
    {
        $escrow = EscrowTransaction::where('invite_token', $token)->firstOrFail();
        $user = $request->user();

        if ($escrow->seller_id === $user->id) {
            return response()->json(['message' => 'Penjual tidak bisa join sebagai pembeli.'], 422);
        }

        if (is_null($escrow->buyer_id)) {
            $escrow->update(['buyer_id' => $user->id]);
        }

        return response()->json($escrow->fresh());
    }

    public function escrowAction(Request $request, string $trx_code, string $action)
    {
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        $user = $request->user();

        return match ($action) {
            'pay' => tap(response(), function () use ($escrow, $user, $request) {
                abort_unless($escrow->buyer_id === $user->id && $escrow->status === 'pending_payment', 422, 'Status/user tidak valid untuk pay.');
                if ($request->input('payment_method', 'MRZ_BALANCE') === 'MRZ_BALANCE') {
                    abort_if($user->balance < $escrow->total_paid, 422, 'Saldo MRZ kurang.');
                    $user->decrement('balance', $escrow->total_paid);
                }
                $escrow->update(['paid_at' => now(), 'status' => 'funds_held']);
            })->json($escrow->fresh()),

            'handover' => tap(response(), function () use ($escrow, $user, $request) {
                abort_unless($escrow->seller_id === $user->id && $escrow->status === 'funds_held', 422, 'Status/user tidak valid untuk handover.');
                $data = $request->validate(['credentials_data' => ['required', 'string', 'min:5']]);
                $escrow->update([
                    'credentials_data' => $data['credentials_data'],
                    'handover_at' => now(),
                    'status' => 'handover',
                ]);
            })->json($escrow->fresh()),

            'confirm' => tap(response(), function () use ($escrow, $user) {
                abort_unless($escrow->buyer_id === $user->id && $escrow->status === 'handover', 422, 'Status/user tidak valid untuk confirm.');
                $escrow->update(['cooling_ends_at' => now()->addDays(3), 'status' => 'cooling_period']);
            })->json($escrow->fresh()),

            'finish' => tap(response(), function () use ($escrow, $user) {
                abort_unless($escrow->buyer_id === $user->id && in_array($escrow->status, ['handover', 'cooling_period']), 422, 'Status/user tidak valid untuk finish.');
                app(EscrowController::class)->releaseFundsToSeller($escrow);
            })->json([
                'escrow' => $escrow->fresh(),
                'seller_balance' => (float) $escrow->seller()->first()->balance,
            ]),

            'dispute' => tap(response(), function () use ($escrow, $user, $request) {
                abort_unless($escrow->buyer_id === $user->id && in_array($escrow->status, ['handover', 'cooling_period']), 422, 'Status/user tidak valid untuk dispute.');
                $data = $request->validate(['dispute_reason' => ['required', 'string', 'min:10']]);
                $escrow->update(['dispute_reason' => $data['dispute_reason'], 'status' => 'disputed']);
            })->json($escrow->fresh()),

            default => response()->json(['message' => 'Aksi tidak dikenal.'], 404),
        };
    }

    public function adminResolve(Request $request, string $trx_code)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Khusus Admin.');
        $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
        $decision = $request->validate(['decision' => ['required', 'in:release_seller,refund_buyer']])['decision'];

        if ($decision === 'release_seller') {
            app(EscrowController::class)->releaseFundsToSeller($escrow);
        } else {
            DB::transaction(function () use ($escrow) {
                $escrow->update(['status' => 'refunded']);
                if ($escrow->buyer) {
                    $escrow->buyer->increment('balance', $escrow->total_paid);
                }
            });
        }

        return response()->json($escrow->fresh());
    }

    public function requestWithdraw(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:20000', 'max:' . $user->balance],
            'bank_name' => ['required', 'string', 'max:50'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder' => ['required', 'string', 'max:100'],
        ]);

        $wd = DB::transaction(function () use ($user, $data) {
            $user->decrement('balance', $data['amount']);
            return Withdrawal::create([
                'wd_code' => 'MRZ-WD-' . now()->format('Ymd') . strtoupper(Str::random(4)),
                'user_id' => $user->id,
                'amount' => $data['amount'],
                'bank_name' => $data['bank_name'],
                'account_number' => $data['account_number'],
                'account_holder' => $data['account_holder'],
                'status' => 'pending',
            ]);
        });

        return response()->json($wd, 201);
    }

    public function uploadPaymentProof(Request $request, string $trx_code, \App\Services\SupabaseStorageService $storage)
{
    $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
    $user = $request->user();

    abort_unless(
        $escrow->buyer_id === $user->id && $escrow->status === 'pending_payment',
        422,
        'Hanya pembeli pada status pending_payment yang dapat mengunggah bukti transfer.'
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

    return response()->json($escrow->fresh());
}

public function adminVerifyPayment(Request $request, string $trx_code)
{
    abort_unless($request->user()->isAdmin(), 403, 'Khusus Admin.');

    $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
    abort_unless($escrow->status === 'awaiting_verification', 422, 'Transaksi belum menunggu verifikasi.');

    $decision = $request->validate([
        'decision' => ['required', 'in:approve,reject'],
    ])['decision'];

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

    return response()->json($escrow->fresh());
}

public function adminRefundWithProof(Request $request, string $trx_code, \App\Services\SupabaseStorageService $storage)
{
    abort_unless($request->user()->isAdmin(), 403, 'Khusus Admin.');

    $escrow = EscrowTransaction::where('trx_code', $trx_code)->firstOrFail();
    abort_unless($escrow->status === 'disputed', 422, 'Transaksi tidak dalam status sengketa.');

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

    return response()->json($escrow->fresh());
}
}