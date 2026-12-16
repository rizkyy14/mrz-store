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
    $isAwaiting = $statusRaw === 'awaiting_verification';

    $stepIndex = $isSuccess ? 2 : ($isAwaiting ? 1 : 0);
    $timelineSteps = [
      ['no' => '01', 'title' => 'Buat Pesanan & Bayar', 'desc' => 'Transfer sesuai nominal invoice'],
      ['no' => '02', 'title' => 'Verifikasi Admin', 'desc' => 'Bukti dicek & mutasi dikonfirmasi'],
      ['no' => '03', 'title' => 'Top-Up Masuk UID', 'desc' => 'Item dikirim ke akun game'],
    ];

    $paymentChannels = [
      'Mandiri' => ['label' => 'Bank Mandiri', 'number' => '1060 0192 8374 6', 'holder' => 'a.n. MRZ Store'],
      'BRI' => ['label' => 'Bank BRI', 'number' => '0341 0100 9821 530', 'holder' => 'a.n. MRZ Store'],
      'BCA' => ['label' => 'Bank BCA', 'number' => '8290 1234 56', 'holder' => 'a.n. MRZ Store'],
      'DANA' => ['label' => 'e-Wallet DANA', 'number' => '0812 6000 1410', 'holder' => 'a.n. MRZ Store'],
      'OVO' => ['label' => 'e-Wallet OVO', 'number' => '0812 6000 1410', 'holder' => 'a.n. MRZ Store'],
      'GoPay' => ['label' => 'e-Wallet GoPay', 'number' => '0812 6000 1410', 'holder' => 'a.n. MRZ Store'],
      'ShopeePay' => ['label' => 'e-Wallet ShopeePay', 'number' => '0812 6000 1410', 'holder' => 'a.n. MRZ Store'],
      'QRIS' => ['label' => 'QRIS All Payment', 'number' => 'ID10260001410MRZ', 'holder' => 'MRZ Store Digital'],
    ];
    $activeChannel = $paymentChannels[$paymentMethod] ?? ['label' => $paymentMethod, 'number' => '0812 6000 1410', 'holder' => 'a.n. MRZ Store'];
    $proofUrl = $inv->payment_proof_url ?? null;

    $statusBg = $isSuccess ? 'var(--mint-soft)' : ($isFailed ? 'var(--danger-soft)' : ($isAwaiting ? 'rgba(251,191,36,0.16)' : 'var(--primary-soft)'));
    $statusColor = $isSuccess ? 'var(--mint)' : ($isFailed ? 'var(--danger)' : ($isAwaiting ? 'var(--gold)' : 'var(--primary-text)'));
    $statusIcon = $isSuccess ? 'check_circle' : ($isFailed ? 'cancel' : ($isAwaiting ? 'hourglass_top' : 'schedule'));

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

      <!-- Timeline Progress Top-Up -->
      <div class="p-5 sm:px-8 border-b mrz-border no-print space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
          @foreach($timelineSteps as $idx => $st)
            @php $done = ! $isFailed && $idx <= $stepIndex; @endphp
            <div class="rounded-lg p-3 border mrz-border {{ $done ? 'mrz-btn-primary' : 'mrz-soft mrz-muted' }}">
              <div class="flex items-center justify-between text-[11px] font-mono-code font-bold">
                <span>STEP {{ $st['no'] }}</span>
                @if($done)
                  <span class="material-symbols-outlined text-[15px]">check_circle</span>
                @endif
              </div>
              <div class="text-xs font-bold mt-1">{{ $st['title'] }}</div>
              <div class="text-[11px] opacity-85 mt-0.5">{{ $st['desc'] }}</div>
            </div>
          @endforeach
        </div>

        @if(! $isSuccess && ! $isFailed && $paymentMethod !== 'MRZ_BALANCE')
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 rounded-xl mrz-soft p-4 sm:p-5 border mrz-border">
            <div class="space-y-2.5">
              <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full" style="background: var(--primary-soft); color: var(--primary-text);">
                Tujuan Pembayaran
              </span>
              <h2 class="font-headline text-base font-bold">{{ $activeChannel['label'] }}</h2>
              <p class="text-xs mrz-muted">Transfer tepat sebesar <strong class="font-mono-code" style="color: var(--mint);">Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong> ke nomor berikut:</p>

              <div class="flex items-center justify-between gap-2 rounded-lg mrz-card px-3.5 py-2.5 border mrz-border">
                <div>
                  <div id="payTargetNumber" class="font-mono-code text-base font-extrabold tracking-wide">{{ $activeChannel['number'] }}</div>
                  <div class="text-[11px] mrz-muted">{{ $activeChannel['holder'] }}</div>
                </div>
                <button type="button" onclick="copyPayTarget()" class="px-3 py-1.5 rounded-md mrz-btn-primary text-xs font-semibold shrink-0 cursor-pointer">
                  Salin Nomor
                </button>
              </div>

              @if($isAwaiting)
                <p class="text-xs font-semibold" style="color: var(--gold);">
                  Bukti transfer sudah diterima. Halaman ini otomatis ter-update begitu Admin mengonfirmasi pesanan.
                </p>
              @endif
            </div>

            <form method="POST" action="{{ route('topup.invoice.proof', $trxCode) }}" enctype="multipart/form-data" class="space-y-3 border-t md:border-t-0 md:border-l mrz-border pt-3 md:pt-0 md:pl-5">
              @csrf
              <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full" style="background: var(--mint-soft); color: var(--mint);">
                Konfirmasi Bukti Bayar
              </span>
              <h3 class="font-headline text-base font-bold">{{ $proofUrl ? 'Perbarui Bukti Transfer' : 'Unggah Bukti Transfer' }}</h3>
              <p class="text-xs mrz-muted">Upload foto struk / screenshot mutasi transfer (JPG, PNG, WEBP, maks 4 MB).</p>
              <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required
                     class="w-full rounded-lg mrz-input p-2.5 text-xs">
              <button type="submit" class="w-full py-2.5 rounded-lg mrz-btn-mint text-xs font-bold cursor-pointer">
                {{ $proofUrl ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}
              </button>

              @if($proofUrl)
                <div class="pt-1">
                  <a href="{{ $proofUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:underline" style="color: var(--primary-text);">
                    <span class="material-symbols-outlined text-[15px]">image</span>
                    Lihat Bukti yang Sudah Diunggah
                  </a>
                </div>
              @endif
            </form>
          </div>
        @endif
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
    }
  )();

  function copyPayTarget() {
      const num = document.getElementById('payTargetNumber')?.textContent?.trim();
      if (!num) return;
      navigator.clipboard?.writeText(num).finally(() => {
        const toast = document.getElementById('inv-toast');
        const toastMsg = document.getElementById('inv-toast-msg');
        if (toast && toastMsg) {
          toastMsg.textContent = `Nomor tujuan ${num} berhasil disalin.`;
          toast.hidden = false;
        }
      });
    }
  </script>
</body>
</html>