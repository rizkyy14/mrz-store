<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MRZ Store — Invoice &amp; Bukti Transaksi</title>
  @include('partials.mrz-theme')
  <style>
    @keyframes mrzFadeSlide {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: none; }
    }
    .anim-in {
      animation: mrzFadeSlide 240ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
    }
    @media print {
      header, .no-print, #mrzLoader { display: none !important; }
      body.mrz-body { background: #FFFFFF !important; color: #111827 !important; }
      .mrz-card, .mrz-soft {
        background: #FFFFFF !important;
        color: #111827 !important;
        border: 1px solid #CBD5E1 !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
      }
      .mrz-muted { color: #475569 !important; }
    }
  </style>
</head>
<body class="mrz-body antialiased min-h-screen flex flex-col">
  @include('partials.mrz-covers')
  @php
    $inv = $order ?? $topupOrder ?? $invoice ?? null;
    $trxCode = $inv->trx_code ?? ($trx_code ?? '-');
    $gameObj = $inv->game ?? ($inv->product->game ?? null);
    $gameName = $gameObj->name ?? 'Game';
    $gameCover = mrzResolveGameImage($gameObj ?? $gameName);
    $gameFallback = mrzFallbackByGame($gameName);

    $productName = $inv->product->name ?? ($inv->product_name ?? 'Paket Nominal Top-Up');
    $targetUid = $inv->target_user_id ?? ($inv->user_game_id ?? '-');
    $targetZone = $inv->target_server ?? ($inv->target_zone_id ?? ($inv->zone_id ?? null));

    $buyerName = $inv->user->username ?? $inv->user->name ?? (auth()->user()->username ?? auth()->user()->name ?? 'Pembeli Tamu');
    $buyerEmail = $inv->user->email ?? (auth()->user()->email ?? 'Checkout UID Langsung');

    $paymentMethod = $inv->payment_method ?? 'Transfer Manual (m-Banking / e-Wallet)';
    $paymentRef = $inv->payment_reference ?? $trxCode;

    $subtotal = (float) ($inv->subtotal ?? $inv->product->selling_price ?? $inv->total_paid ?? $inv->amount ?? 0);
    $discount = (float) ($inv->discount ?? 0);
    $fee = (float) ($inv->admin_fee ?? $inv->fee ?? 0);
    $totalPaid = (float) ($inv->total_paid ?? $inv->amount ?? max(0, $subtotal - $discount + $fee));

    $statusRaw = strtolower((string) ($inv->status ?? 'pending'));
    $isSuccess = in_array($statusRaw, ['success', 'paid', 'completed'], true);
    $isFailed = in_array($statusRaw, ['failed', 'expired', 'cancelled', 'refunded'], true);
    $statusBg = $isSuccess ? 'var(--mint-soft)' : ($isFailed ? 'var(--danger-soft)' : 'var(--primary-soft)');
    $statusColor = $isSuccess ? 'var(--mint)' : ($isFailed ? 'var(--danger)' : 'var(--primary-text)');
    $statusIcon = $isSuccess ? 'check_circle' : ($isFailed ? 'cancel' : 'schedule');

    $issuedAt = isset($inv->created_at)
      ? $inv->created_at->format('d M Y · H:i') . ' WIB'
      : now()->format('d M Y · H:i') . ' WIB';

    $proofHash = substr(hash('sha256', $trxCode . '|' . $targetUid . '|' . $totalPaid), 0, 16);

    $backUrl = auth()->check()
      ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('member.dashboard'))
      : route('home');
    $backLabel = auth()->check()
      ? (auth()->user()->isAdmin() ? 'Dashboard Admin' : 'Dashboard Member')
      : 'Beranda';
  @endphp

  <!-- Header -->
  <header class="sticky top-0 z-30 mrz-card border-x-0 border-t-0 no-print">
    <div class="max-w-[1160px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5 min-w-0">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold shrink-0">
          <span class="material-symbols-outlined text-[16px]">arrow_back</span>
          <span class="hidden sm:inline">{{ $backLabel }}</span>
        </a>
        <div class="flex items-center gap-2 min-w-0">
          <span class="w-8 h-8 rounded-md mrz-btn-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
          </span>
          <span class="font-headline text-sm sm:text-base font-bold truncate">Invoice &amp; Bukti</span>
        </div>
      </div>

      <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <button type="button" onclick="window.mrzToggleTheme()" aria-label="Ganti tema" class="inline-flex items-center justify-center w-9 h-9 rounded-md mrz-soft">
          <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
        </button>
        <button id="copy-id-btn" type="button" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md mrz-soft text-xs font-semibold">
          <span class="material-symbols-outlined text-[16px]">content_copy</span>
          <span class="hidden sm:inline">Salin Kode</span>
        </button>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md mrz-btn-mint text-xs font-semibold">
          <span class="material-symbols-outlined text-[16px]">print</span>
          <span class="hidden sm:inline">Cetak / PDF</span>
        </button>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-[1040px] w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-5">
    @if(session('success'))
      <div class="no-print px-4 py-3 rounded-md text-xs font-semibold" style="background: var(--mint-soft); color: var(--mint); border: 1px solid var(--border);">{{ session('success') }}</div>
    @endif
    @if(session('error') || $errors->any())
      <div class="no-print px-4 py-3 rounded-md text-xs font-semibold" style="background: var(--danger-soft); color: var(--danger); border: 1px solid var(--border);">{{ session('error') ?? $errors->first() }}</div>
    @endif

    <div id="inv-toast" hidden class="no-print anim-in px-4 py-2.5 rounded-md text-xs font-semibold inline-flex items-center gap-2" style="background: var(--mint-soft); color: var(--mint); border: 1px solid var(--border);">
      <span class="material-symbols-outlined text-[16px]">check_circle</span>
      <span id="inv-toast-msg">Kode invoice disalin.</span>
    </div>

    <article class="anim-in mrz-card rounded-xl overflow-hidden">
      <!-- Banner Atas Invoice -->
      <div class="p-5 sm:p-8 border-b mrz-border flex flex-col sm:flex-row sm:items-center justify-between gap-5" style="background: linear-gradient(125deg, var(--primary-soft), var(--mint-soft));">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="w-12 h-12 rounded-lg mrz-btn-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[24px]">diamond</span>
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-headline text-xl sm:text-2xl font-bold tracking-tight">MRZ STORE</span>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold" style="background: var(--primary-soft); color: var(--primary-text);">TOP-UP UID</span>
            </div>
            <p class="text-xs mrz-muted pt-0.5">Bukti Resmi Top-Up Instan &amp; Rekber Akun Game</p>
          </div>
        </div>

        <div class="sm:text-right space-y-1.5 shrink-0">
          <div class="text-[11px] font-semibold mrz-muted uppercase tracking-wider">Nomor Invoice</div>
          <div class="font-mono-code text-xl sm:text-2xl font-bold tabular-nums">{{ $trxCode }}</div>
          <div>
            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold" style="background: {{ $statusBg }}; color: {{ $statusColor }};">
              <span class="material-symbols-outlined text-[14px]">{{ $statusIcon }}</span>
              {{ strtoupper(str_replace('_', ' ', $statusRaw)) }}
            </span>
          </div>
        </div>
      </div>

      <!-- 3 Kartu Metadata -->
      <div class="p-5 sm:p-8 grid grid-cols-1 md:grid-cols-3 gap-4 border-b mrz-border">
        <div class="mrz-soft rounded-lg p-4 space-y-1">
          <div class="text-[11px] font-semibold" style="color: var(--primary-text);">DITAGIHKAN KEPADA</div>
          <div class="font-headline text-sm font-bold truncate">{{ '@' . ltrim($buyerName, '@') }}</div>
          <div class="text-xs mrz-muted truncate">{{ $buyerEmail }}</div>
          <div class="font-mono-code text-xs pt-1" style="color: var(--mint);">
            UID: {{ $targetUid }}{{ $targetZone ? ' (' . $targetZone . ')' : '' }}
          </div>
        </div>

        <div class="mrz-soft rounded-lg p-4 space-y-1">
          <div class="text-[11px] font-semibold" style="color: var(--primary-text);">DITERBITKAN OLEH</div>
          <div class="font-headline text-sm font-bold">MRZ Store</div>
          <div class="text-xs mrz-muted">Top-Up &amp; Rekber Terverifikasi</div>
          <div class="font-mono-code text-xs mrz-muted pt-1">{{ $issuedAt }}</div>
        </div>

        <div class="mrz-soft rounded-lg p-4 space-y-1">
          <div class="text-[11px] font-semibold" style="color: var(--primary-text);">METODE PEMBAYARAN</div>
          <div class="font-headline text-sm font-bold truncate">{{ $paymentMethod }}</div>
          <div class="font-mono-code text-xs mrz-muted truncate">REF: {{ $paymentRef }}</div>
          <div class="text-xs pt-1" style="color: {{ $isSuccess ? 'var(--mint)' : 'var(--gold)' }};">
            {{ $isSuccess ? 'Dikonfirmasi oleh admin' : 'Menunggu konfirmasi admin' }}
          </div>
        </div>
      </div>

      <!-- Sorotan Game + Rincian Item + Total -->
      <div class="p-5 sm:p-8 space-y-6">
        <div class="mrz-soft rounded-lg p-4 flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-3.5 min-w-0">
            <img src="{{ $gameCover }}" onerror="this.onerror=null;this.src='{{ $gameFallback }}';" alt="{{ $gameName }}" class="w-16 h-12 rounded-md object-cover border mrz-border shrink-0">
            <div class="min-w-0">
              <div class="font-headline text-base font-bold truncate">{{ $gameName }}</div>
              <div class="text-xs mrz-muted truncate">Pengiriman langsung ke UID {{ $targetUid }}</div>
            </div>
          </div>
          <span class="font-mono-code text-xs px-3 py-1.5 rounded-md mrz-card" style="color: var(--gold);">
            {{ $productName }}
          </span>
        </div>

        <div class="overflow-x-auto rounded-lg border mrz-border">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="mrz-soft border-b mrz-border mrz-muted">
                <th class="py-3 px-4">Deskripsi Item</th>
                <th class="py-3 px-4 text-right">Qty</th>
                <th class="py-3 px-4 text-right">Harga Satuan</th>
                <th class="py-3 px-4 text-right">Jumlah</th>
              </tr>
            </thead>
            <tbody class="divide-y mrz-border">
              <tr>
                <td class="py-3.5 px-4 font-semibold min-w-[200px]">{{ $gameName }} — {{ $productName }}</td>
                <td class="py-3.5 px-4 text-right font-mono-code">1</td>
                <td class="py-3.5 px-4 text-right font-mono-code whitespace-nowrap">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                <td class="py-3.5 px-4 text-right font-mono-code whitespace-nowrap">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
          <div class="md:col-span-7 mrz-soft rounded-lg p-4 flex items-start gap-3">
            <span class="material-symbols-outlined text-[22px] shrink-0" style="color: var(--mint);">verified_user</span>
            <div class="space-y-1">
              <div class="text-xs font-semibold">Bukti Pengiriman &amp; Keamanan Akun</div>
              <p class="text-xs mrz-muted leading-relaxed">
                Pesanan diproses langsung menggunakan Player UID {{ $targetUid }}{{ $targetZone ? ' (Zone ' . $targetZone . ')' : '' }} tanpa meminta password akun game pembeli.
              </p>
              <div class="font-mono-code text-[11px] pt-1" style="color: var(--primary-text);">SHA256: {{ $proofHash }}</div>
            </div>
          </div>

          <div class="md:col-span-5 mrz-soft rounded-lg p-5 space-y-2.5 text-xs">
            <div class="flex items-center justify-between">
              <span class="mrz-muted">Subtotal</span>
              <span class="font-mono-code tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>
            @if($discount > 0)
              <div class="flex items-center justify-between">
                <span class="mrz-muted">Diskon Promo</span>
                <span class="font-mono-code tabular-nums" style="color: var(--mint);">-Rp {{ number_format($discount, 0, ',', '.') }}</span>
              </div>
            @endif
            <div class="flex items-center justify-between">
              <span class="mrz-muted">Biaya Layanan</span>
              <span class="font-mono-code tabular-nums">Rp {{ number_format($fee, 0, ',', '.') }}</span>
            </div>
            <div class="pt-2.5 border-t mrz-border flex items-baseline justify-between gap-2">
              <span class="font-headline text-sm font-bold">Total Bayar</span>
              <span class="font-mono-code text-xl font-bold tabular-nums" style="color: var(--mint);">Rp {{ number_format($totalPaid, 0, ',', '.') }}</span>
            </div>
          </div>
        </div>

        <div class="no-print flex flex-wrap items-center justify-between gap-2 pt-3 border-t mrz-border">
          <a href="{{ $backUrl }}" class="px-4 py-2 rounded-md mrz-soft text-xs font-semibold">← Kembali ke {{ $backLabel }}</a>
          <a href="{{ route('home') }}#games" class="px-4 py-2 rounded-md mrz-btn-primary text-xs font-semibold">Top-Up Lagi</a>
        </div>
      </div>
    </article>
  </main>

<script>
    (function () {
      const trxCode = @json($trxCode);
      const initialStatus = @json($statusRaw);
      const statusUrl = @json(route('topup.invoice.status', $trxCode));
      const finalStatuses = ['success', 'paid', 'completed', 'failed', 'expired', 'cancelled', 'refunded'];

      const toast = document.getElementById('inv-toast');
      const toastMsg = document.getElementById('inv-toast-msg');
      document.getElementById('copy-id-btn')?.addEventListener('click', () => {
        navigator.clipboard?.writeText(trxCode).finally(() => {
          toastMsg.textContent = `Kode invoice ${trxCode} disalin.`;
          toast.hidden = false;
        });
      });

      if (trxCode && trxCode !== '-' && !finalStatuses.includes(initialStatus)) {
        const pollTimer = setInterval(async () => {
          if (document.hidden) return;
          try {
            const res = await fetch(statusUrl, {
              headers: { 'Accept': 'application/json' },
              cache: 'no-store',
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.status && data.status !== initialStatus) {
              clearInterval(pollTimer);
              window.location.reload();
            }
          } catch (_) {
            // Abaikan gangguan jaringan sementara, coba lagi di interval berikutnya
          }
        }, 4000);
      }
    })();
  </script>
</body>
</html>