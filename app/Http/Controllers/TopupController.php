<?php

namespace App\Http\Controllers;

use App\Models\TopupOrder;
use App\Models\TopupProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TopupController extends Controller
{
    public function store(Request $request)
    {
        if (! $request->filled('target_server') && $request->filled('target_zone_id')) {
            $request->merge(['target_server' => $request->input('target_zone_id')]);
        }

        $data = $request->validate([
            'product_id' => ['required', 'exists:topup_products,id'],
            'target_user_id' => ['required', 'string', 'max:80'],
            'target_server' => ['nullable', 'string', 'max:50'],
            'customer_whatsapp' => ['nullable', 'string', 'max:25'],
            'payment_method' => ['required', 'in:Mandiri,BRI,BCA,DANA,OVO,GoPay,ShopeePay,MRZ_BALANCE'],
        ]);

        $product = TopupProduct::with('game')->findOrFail($data['product_id']);

        if ($product->game->requires_server && empty($data['target_server'])) {
            return back()->withErrors([
                'target_server' => 'Game ' . $product->game->name . ' wajib mengisi ' . ($product->game->server_label ?? 'Server/Zone ID') . '.',
            ])->withInput();
        }

        $user = Auth::user();
        $basePrice = (float) ($product->base_price ?? $product->cost_price ?? 0);
        $useBalance = $data['payment_method'] === 'MRZ_BALANCE';

        if ($useBalance) {
            if (! $user) {
                return back()->withErrors(['payment_method' => 'Silakan login terlebih dahulu untuk membayar menggunakan Saldo MRZ.'])->withInput();
            }
            if ((float) $user->balance < (float) $product->selling_price) {
                return back()->withErrors(['payment_method' => 'Saldo MRZ Anda tidak mencukupi.'])->withInput();
            }
        }

        $order = DB::transaction(function () use ($data, $product, $user, $basePrice, $useBalance) {
            if ($useBalance && $user) {
                $user->decrement('balance', $product->selling_price);
            }

            return TopupOrder::create([
                'trx_code' => 'MRZ-TU-' . now()->format('Ymd') . strtoupper(Str::random(4)),
                'user_id' => $user?->id,
                'product_id' => $product->id,
                'target_user_id' => $data['target_user_id'],
                'target_server' => $data['target_server'] ?? null,
                'customer_whatsapp' => $data['customer_whatsapp'] ?? $user?->phone,
                'payment_method' => $data['payment_method'],
                'total_paid' => $product->selling_price,
                'profit' => $product->selling_price - $basePrice,
                'status' => $useBalance ? 'success' : 'pending',
            ]);
        });

        $msg = $useBalance
            ? 'Pembayaran via Saldo MRZ berhasil! Top-up sedang diproses.'
            : 'Pesanan dibuat! Silakan transfer via ' . $order->payment_method . ' lalu tunggu konfirmasi admin.';

        return redirect()->route('topup.invoice', $order->trx_code)->with('success', $msg);
    }

    public function invoice(string $trx_code)
    {
        $order = TopupOrder::with('product.game')->where('trx_code', $trx_code)->firstOrFail();

        return view('topup.invoice', compact('order'));
    }

    public function status(string $trx_code)
    {
        $status = TopupOrder::query()
            ->where('trx_code', $trx_code)
            ->value('status');

        abort_if($status === null, 404);

        return response()->json([
            'status' => strtolower((string) $status),
        ]);
    }

    public function confirm(string $trx_code)
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $order = TopupOrder::query()->where('trx_code', $trx_code)->firstOrFail();
        $order->update(['status' => 'success']);

        return back()->with('success', 'Pesanan top-up ' . $order->trx_code . ' dikonfirmasi sukses.');
    }
}