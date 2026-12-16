<?php

namespace App\Http\Controllers;

use App\Models\EscrowTransaction;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $isSeller = $user->listings()->exists()
            || EscrowTransaction::where('seller_id', $user->id)->exists()
            || (float) $user->balance > 0
            || $user->withdrawals()->exists();

        if (! $isSeller) {
            return redirect()->route('home');
        }

        $myListings = $user->listings()->with('game')->latest()->get();

        $escrows = EscrowTransaction::with(['listing.game', 'seller', 'buyer'])
            ->where('seller_id', $user->id)
            ->latest()
            ->get();

        $inquiries = \App\Models\ListingInquiry::with(['listing.game', 'buyer'])
            ->where('seller_id', $user->id)
            ->where('status', 'new')
            ->latest()
            ->get();

        $topupOrders = collect();
        $withdrawals = $user->withdrawals()->latest()->get();

        return view('member.dashboard', compact('user', 'myListings', 'escrows', 'inquiries', 'topupOrders', 'withdrawals'));
    }

    public function liveStamp()
    {
        $userId = Auth::id();

        $parts = [
            \App\Models\ListingInquiry::where('seller_id', $userId)->count() . ':' . (\App\Models\ListingInquiry::where('seller_id', $userId)->max('updated_at') ?? '0'),
            EscrowTransaction::where('seller_id', $userId)->count() . ':' . (EscrowTransaction::where('seller_id', $userId)->max('updated_at') ?? '0'),
            Withdrawal::where('user_id', $userId)->count() . ':' . (Withdrawal::where('user_id', $userId)->max('updated_at') ?? '0'),
        ];

        return response()->json([
            'stamp' => md5(implode('|', $parts)),
        ]);
    }

    public function dismissInquiry(\App\Models\ListingInquiry $inquiry)
    {
        if ((int) $inquiry->seller_id === (int) Auth::id()) {
            $inquiry->update(['status' => 'contacted']);
        }

        return back()->with('success', 'Notifikasi minat pembeli ditandai sudah dihubungi.');
    }

    public function requestWithdraw(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:20000', 'max:' . $user->balance],
            'bank_name' => ['required', 'string', 'max:50'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->decrement('balance', $data['amount']);
            $user->update([
                'bank_name' => $data['bank_name'],
                'account_number' => $data['account_number'],
                'account_holder' => $data['account_holder'],
            ]);

            Withdrawal::create([
                'wd_code' => 'MRZ-WD-' . now()->format('Ymd') . strtoupper(Str::random(4)),
                'user_id' => $user->id,
                'amount' => $data['amount'],
                'bank_name' => $data['bank_name'],
                'account_number' => $data['account_number'],
                'account_holder' => $data['account_holder'],
                'status' => 'pending',
            ]);
        });

        return back()->with('success', 'Permintaan penarikan saldo berhasil diajukan dan sedang diproses Admin.');
    }
}