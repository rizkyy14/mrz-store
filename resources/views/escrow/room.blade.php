<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Rekber {{ $escrow->trx_code }} — MRZ Store</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.mrz-theme')
</head>
<body class="mrz-body min-h-screen py-8 antialiased">
    @php
        $steps = [
            'pending_payment' => 'Menunggu Transfer',
            'awaiting_verification' => 'Cek Mutasi Admin',
            'funds_held' => 'Dana Ditahan',
            'handover' => 'Serah Terima Akun',
            'cooling_period' => 'Cooling Period (3 Hari)',
            'completed' => 'Selesai',
        ];
        $statusKeys = array_keys($steps);
        $currentIndex = array_search($escrow->status, $statusKeys, true);
        $inviteUrl = $escrow->invite_token ? route('escrow.private.join', $escrow->invite_token) : null;
        $isBuyer = (int) auth()->id() === (int) $escrow->buyer_id;
        $isSeller = (int) auth()->id() === (int) $escrow->seller_id;
    @endphp

    <main class="mx-auto max-w-4xl space-y-5 px-4">
        @if(session('success'))
            <div class="rounded-lg border mrz-border px-4 py-3 text-xs font-semibold" style="background: var(--mint-soft); color: var(--mint);">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-lg border mrz-border px-4 py-3 text-xs font-semibold" style="background: var(--danger-soft); color: var(--danger);">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-lg border mrz-border px-4 py-3 text-xs font-semibold" style="background: var(--danger-soft); color: var(--danger);">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('home') }}" class="text-xs font-semibold mrz-muted hover:opacity-80">← Kembali ke Beranda</a>
                <h1 class="font-headline mt-1 text-2xl sm:text-3xl font-bold">{{ $escrow->custom_title ?? $escrow->listing->title ?? 'Transaksi Rekber' }}</h1>
                <p class="text-xs mrz-muted mt-0.5">Kode: <strong class="font-mono-code" style="color: var(--primary-text);">{{ $escrow->trx_code }}</strong></p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full px-3.5 py-1.5 font-mono-code text-[11px] font-semibold uppercase tracking-wide" style="background: var(--primary-soft); color: var(--primary-text);">
                    {{ str_replace('_', ' ', $escrow->status) }}
                </span>
                <button type="button" onclick="window.mrzToggleTheme()" aria-label="Ganti tema" class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-md mrz-soft text-xs font-semibold">
                    <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
                </button>
            </div>
        </div>

        <section class="grid grid-cols-2 gap-2 rounded-lg mrz-card p-4 sm:grid-cols-3 md:grid-cols-6">
            @foreach($steps as $key => $label)
                @php
                    $idx = array_search($key, $statusKeys, true);
                    $done = $currentIndex !== false && $idx <= $currentIndex;
                @endphp
                <div class="rounded-md p-2.5 text-center {{ $done ? 'mrz-btn-primary' : 'mrz-soft mrz-muted' }}">
                    <p class="font-mono-code text-[10px] font-bold">0{{ $idx + 1 }}</p>
                    <p class="mt-0.5 text-[11px] font-semibold leading-tight">{{ $label }}</p>
                </div>
            @endforeach
        </section>

        <section class="rounded-lg mrz-card p-5 text-sm space-y-2.5">
            <h2 class="font-headline text-base font-bold">Rincian Pembayaran</h2>
            <div class="flex justify-between text-xs">
                <span class="mrz-muted">Harga Akun</span>
                <span class="font-mono-code">Rp {{ number_format($escrow->amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-xs">
                <span class="mrz-muted">Biaya Admin Rekber</span>
                <span class="font-mono-code">Rp {{ number_format($escrow->admin_fee, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between border-t mrz-border pt-2.5 text-sm font-bold">
                <span>Total Pembayaran</span>
                <span class="font-mono-code" style="color: var(--mint);">Rp {{ number_format($escrow->total_paid, 0, ',', '.') }}</span>
            </div>
            @if($escrow->custom_notes)
                <p class="rounded-md mrz-soft p-3 text-xs mrz-muted">{{ $escrow->custom_notes }}</p>
            @endif
        </section>

        @if($isSeller && is_null($escrow->buyer_id) && $inviteUrl)
            @php
                $waShareText = rawurlencode("Halo, ini link Room Rekber MRZ Store untuk transaksi \"{$escrow->item_title}\" ({$escrow->trx_code}) sebesar Rp " . number_format($escrow->total_paid, 0, ',', '.') . ":\n{$inviteUrl}");
            @endphp
            <section class="rounded-lg mrz-card p-5 space-y-3" style="border-color: var(--mint);">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-headline text-base font-bold" style="color: var(--mint);">Tautan Undangan Pembeli (Private Rekber)</h2>
                    <span class="text-[11px] mrz-muted">Menunggu pembeli masuk room</span>
                </div>
                <p class="text-xs mrz-muted">
                    Salin tautan di bawah ini dan kirim ke WhatsApp pembeli. Begitu pembeli membuka link dan login, pembeli otomatis masuk ke room ini untuk mengunggah bukti transfer.
                </p>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input id="inviteInput" type="text" readonly value="{{ $inviteUrl }}"
                           class="flex-1 rounded-md mrz-input px-3.5 py-2 font-mono-code text-xs">
                    <button type="button" onclick="copyInvite()"
                            class="rounded-md mrz-btn-primary px-4 py-2 text-xs font-semibold cursor-pointer">
                        Salin Link
                    </button>
                    <a href="https://wa.me/?text={{ $waShareText }}" target="_blank" rel="noopener"
                       class="rounded-md mrz-btn-mint px-4 py-2 text-xs font-semibold text-center">
                        Bagikan ke WA ↗
                    </a>
                </div>
                <p id="copyNotice" class="hidden text-[11px] font-semibold" style="color: var(--mint);">
                    Tautan undangan berhasil disalin!
                </p>
            </section>
        @endif

        @if($escrow->status === 'pending_payment' && $isBuyer)
            <section class="grid gap-5 rounded-lg mrz-card p-6 md:grid-cols-2">
                <div class="space-y-3 text-sm">
                    <h2 class="font-headline text-lg font-bold">1. Transfer Bank / e-Wallet</h2>
                    <p class="text-xs mrz-muted">Transfer tepat sebesar <strong class="font-mono-code" style="color: var(--mint);">Rp {{ number_format($escrow->total_paid, 0, ',', '.') }}</strong> ke rekening resmi MRZ Store:</p>
                    <div class="space-y-1.5 rounded-md mrz-soft p-3.5 text-xs">
                        <p><strong>BCA:</strong> <span class="font-mono-code">8290 1234 56</span> a.n. MRZ Store</p>
                        <p><strong>Mandiri:</strong> <span class="font-mono-code">1060 0192 8374 6</span> a.n. MRZ Store</p>
                        <p><strong>DANA / OVO / GoPay:</strong> <span class="font-mono-code">0812 6000 1410</span> a.n. MRZ Store</p>
                    </div>

                    @if((float) auth()->user()->balance >= (float) $escrow->total_paid)
                        <form method="POST" action="{{ route('escrow.pay', $escrow->trx_code) }}" class="pt-2 border-t mrz-border space-y-2">
                            @csrf
                            <input type="hidden" name="payment_method" value="MRZ_BALANCE">
                            <p class="text-[11px] mrz-muted">Saldo MRZ Anda: <strong class="font-mono-code" style="color: var(--mint);">Rp {{ number_format(auth()->user()->balance, 0, ',', '.') }}</strong></p>
                            <button type="submit" class="w-full rounded-md mrz-btn-primary py-2.5 text-xs font-semibold cursor-pointer">
                                Bayar Instan dengan Saldo MRZ
                            </button>
                        </form>
                    @endif
                </div>

                <form method="POST" action="{{ route('escrow.payment_proof', $escrow->trx_code) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <h2 class="font-headline text-lg font-bold">2. Unggah Bukti Transfer</h2>
                    <label class="block text-xs mrz-muted">Unggah struk transfer / screenshot e-wallet (JPG/PNG/WEBP, maks 4 MB)</label>
                    <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required
                           class="w-full rounded-md mrz-input p-3 text-xs">
                    <button type="submit" class="w-full rounded-md mrz-btn-mint py-2.5 text-xs font-semibold cursor-pointer">
                        Kirim Bukti Transfer
                    </button>
                </form>
            </section>
        @endif

        @if($escrow->payment_proof_url)
            <section class="rounded-lg mrz-card p-5 space-y-3">
                <h2 class="font-headline text-sm font-bold">Bukti Transfer Pembeli</h2>
                <a href="{{ $escrow->payment_proof_url }}" target="_blank" rel="noopener" class="inline-block">
                    <img src="{{ $escrow->payment_proof_url }}" alt="Bukti transfer" class="max-h-64 rounded-md border mrz-border">
                </a>
            </section>
        @endif

        @if($escrow->status === 'funds_held' && $isSeller)
            <form method="POST" action="{{ route('escrow.handover', $escrow->trx_code) }}" class="space-y-3 rounded-lg mrz-card p-6">
                @csrf
                <h2 class="font-headline text-lg font-bold">Kirim Data Akun</h2>
                <textarea name="credentials_data" rows="3" required placeholder="Email / ID Login, Password, dan catatan pengamanan akun"
                          class="w-full rounded-md mrz-input p-3 text-sm"></textarea>
                <button type="submit" class="rounded-md mrz-btn-mint px-5 py-2.5 text-xs font-semibold cursor-pointer">
                    Kirim Kredensial ke Pembeli
                </button>
            </form>
        @endif

        @if($escrow->credentials_data && ($isBuyer || $isSeller || auth()->user()?->isAdmin()))
            <section class="space-y-2 rounded-lg mrz-card p-5">
                <h2 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--mint);">Data Akun Diserahkan</h2>
                <pre class="whitespace-pre-wrap rounded-md mrz-soft p-3 font-mono-code text-xs">{{ $escrow->credentials_data }}</pre>
            </section>
        @endif

        @if($escrow->status === 'cooling_period' && $isSeller)
            <section class="rounded-lg mrz-card p-5 space-y-2">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline text-base font-bold">Masa Hari Tenang (Cooling Period 3 Hari)</h2>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold" style="background: var(--gold-soft, rgba(251,191,36,0.15)); color: var(--gold);">Menunggu Selesai</span>
                </div>
                <p class="text-xs mrz-muted">
                    Pembeli sudah menerima data akun. Dana sebesar <strong class="font-mono-code" style="color: var(--mint);">Rp {{ number_format($escrow->amount, 0, ',', '.') }}</strong> otomatis masuk ke saldo Anda pada
                    <strong>{{ $escrow->cooling_ends_at ? $escrow->cooling_ends_at->format('d M Y, H:i') . ' WIB' : '3 hari setelah konfirmasi' }}</strong> jika tidak ada sengketa.
                </p>
                @if($escrow->cooling_ends_at)
                    <p class="font-mono-code text-xs font-bold" style="color: var(--gold);" id="coolingTimer" data-ends="{{ $escrow->cooling_ends_at->toIso8601String() }}">
                        Menghitung sisa waktu hari tenang...
                    </p>
                @endif
            </section>
        @endif

        @if(in_array($escrow->status, ['handover', 'cooling_period']) && $isBuyer)
            <section class="grid gap-5 rounded-lg mrz-card p-6 md:grid-cols-2">
                <div class="space-y-3">
                    <h2 class="font-headline text-lg font-bold">Konfirmasi &amp; Masa Cek</h2>
                    @if($escrow->cooling_ends_at)
                        <p class="font-mono-code text-xs font-semibold" style="color: var(--gold);" id="coolingTimer" data-ends="{{ $escrow->cooling_ends_at->toIso8601String() }}">
                            Menghitung sisa waktu cooling period...
                        </p>
                    @else
                        <form method="POST" action="{{ route('escrow.confirm_receive', $escrow->trx_code) }}">
                            @csrf
                            <button type="submit" class="w-full rounded-md mrz-soft py-2.5 text-xs font-semibold cursor-pointer">
                                Akun Diterima — Mulai Cooling Period 3 Hari
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('escrow.finish', $escrow->trx_code) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-md mrz-btn-mint py-2.5 text-xs font-semibold cursor-pointer">
                            Akun Aman — Selesaikan Transaksi
                        </button>
                    </form>
                </div>

                <form method="POST" action="{{ route('escrow.dispute', $escrow->trx_code) }}" class="space-y-2.5 border-t mrz-border pt-4 md:border-l md:border-t-0 md:pl-5 md:pt-0">
                    @csrf
                    <h3 class="text-sm font-bold" style="color: var(--danger);">Ajukan Sengketa</h3>
                    <textarea name="dispute_reason" rows="2" minlength="10" required placeholder="Jelaskan kendala (bind tertinggal, spesifikasi beda, dsb.)"
                              class="w-full rounded-md mrz-input p-2.5 text-xs"></textarea>
                    <input type="text" name="refund_bank_info" placeholder="Tujuan refund (contoh: BCA 8290123456 a.n. Nama)"
                           class="w-full rounded-md mrz-input px-3 py-2 text-xs">
                    <button type="submit" class="w-full rounded-md py-2 text-xs font-semibold cursor-pointer" style="background: var(--danger-soft); color: var(--danger); border: 1px solid var(--border);">
                        Bekukan Dana &amp; Minta Mediasi Admin
                    </button>
                </form>
            </section>
        @endif

        @if($escrow->refund_proof_url)
            <section class="rounded-lg mrz-card p-5 space-y-3">
                <h2 class="text-sm font-bold" style="color: var(--mint);">Bukti Transfer Refund Admin</h2>
                <a href="{{ $escrow->refund_proof_url }}" target="_blank" rel="noopener" class="inline-block">
                    <img src="{{ $escrow->refund_proof_url }}" alt="Bukti refund" class="max-h-64 rounded-md border mrz-border">
                </a>
            </section>
        @endif
    </main>

    <script>
        function copyInvite() {
            const input = document.getElementById('inviteInput');
            if (!input) return;
            navigator.clipboard.writeText(input.value).then(() => {
                document.getElementById('copyNotice')?.classList.remove('hidden');
            });
        }

        const timerEl = document.getElementById('coolingTimer');
        if (timerEl) {
            const endTime = new Date(timerEl.dataset.ends).getTime();
            const tick = () => {
                const diff = endTime - Date.now();
                if (diff <= 0) {
                    timerEl.textContent = 'Cooling period selesai — transaksi siap dicairkan.';
                    return;
                }
                const d = Math.floor(diff / 86400000);
                const h = Math.floor((diff % 86400000) / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                timerEl.textContent = `Sisa cooling period: ${d}h ${h}j ${m}m ${s}d`;
            };
            tick();
            setInterval(tick, 1000);
        }
    </script>
</body>
</html>