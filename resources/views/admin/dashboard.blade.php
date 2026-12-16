<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MRZ Store — Admin Console</title>
  @include('partials.mrz-theme')
  <style>
    @keyframes mrzEnterUp {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: none; }
    }
    @keyframes mrzTabEnter {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: none; }
    }
    @keyframes mrzScaleBarY {
      from { opacity: 0; transform: scaleY(0.05); }
      to { opacity: 1; transform: scaleY(1); }
    }
    @keyframes mrzScaleBarX {
      from { opacity: 0; transform: scaleX(0.05); }
      to { opacity: 1; transform: scaleX(1); }
    }
    .anim-enter { animation: mrzEnterUp 300ms cubic-bezier(0.2, 0, 0, 1) backwards; }
    .anim-delay-1 { animation-delay: 40ms; }
    .anim-delay-2 { animation-delay: 80ms; }
    .anim-delay-3 { animation-delay: 120ms; }
    .anim-delay-4 { animation-delay: 160ms; }
    .tab-panel-enter { animation: mrzTabEnter 260ms cubic-bezier(0.22, 1, 0.36, 1) backwards; }
    .bar-y { transform-origin: bottom; animation: mrzScaleBarY 440ms cubic-bezier(0.2, 0, 0, 1) backwards; }
    .bar-x { transform-origin: left; animation: mrzScaleBarX 480ms cubic-bezier(0.2, 0, 0, 1) backwards; }
    .admin-nav-btn,
    .qtab-btn,
    .range-btn {
      transition:
        background-color 220ms ease,
        color 220ms ease,
        border-color 220ms ease,
        transform 180ms cubic-bezier(0.22, 1, 0.36, 1);
    }
    .admin-nav-btn:active,
    .qtab-btn:active,
    .range-btn:active {
      transform: scale(0.98);
    }
    @media (prefers-reduced-motion: reduce) {
      .anim-enter, .tab-panel-enter, .bar-y, .bar-x { animation: none !important; }
    }
  </style>
</head>
<body class="mrz-body antialiased min-h-screen">
  @include('partials.mrz-covers')
  @php
    $adminGames = collect($games ?? $topupGames ?? \App\Models\Game::query()->orderBy('name')->get());
    $adminListings = collect($listings ?? $accountListings ?? \App\Models\Listing::with(['game', 'seller'])->latest()->get());
    $adminEscrows = collect($escrows ?? $escrowTransactions ?? []);
    $adminTopups = collect($topupOrders ?? $recentTopups ?? []);
    $adminWithdrawals = collect($withdrawals ?? []);
    $adminProducts = collect($topupProducts ?? $products ?? \App\Models\TopupProduct::with('game')->orderBy('game_id')->orderBy('selling_price')->get());

    $grossRevenue = (float) ($totalRevenue ?? ($adminTopups->where('status', 'success')->sum('total_paid') + $adminEscrows->where('status', 'completed')->sum('admin_fee')));
    $topupCount = (int) ($topupSuccessCount ?? $adminTopups->where('status', 'success')->count());
    $activeEscrowCount = (int) ($pendingEscrowCount ?? $adminEscrows->whereIn('status', ['awaiting_verification', 'funds_held', 'handover', 'cooling_period', 'disputed'])->count());
    $availableListingsCount = $adminListings->where('status', 'available')->count();

    $cmsAll = \App\Models\StoreSetting::allCached();
    $promoText = $cmsAll['promo_text'] ?? 'Promo Akhir Pekan: Bonus nominal UID · Cooling period 3 hari';
    $heroTitle = $cmsAll['hero_title'] ?? 'Top-Up Instan & Rekber Akun Game yang Nyaman.';
    $heroSubtitle = $cmsAll['hero_subtitle'] ?? 'Isi ulang nominal game langsung ke UID atau transaksi akun eFootball, Free Fire, dan MLBB dengan penahanan dana terverifikasi admin.';

    $queueRows = collect();
    foreach ($adminEscrows->take(10) as $esc) {
      $statusRaw = strtolower((string) ($esc->status ?? 'awaiting_verification'));
      $queueRows->push([
        'id' => $esc->trx_code ?? ('ESC-' . $esc->id),
        'type' => 'escrow',
        'typeLabel' => 'Rekber',
        'detail' => ($esc->listing->title ?? $esc->custom_title ?? 'Transaksi Rekber'),
        'amount' => (float) ($esc->amount ?? 0),
        'status' => strtoupper(str_replace('_', ' ', $statusRaw)),
        'done' => $statusRaw === 'completed',
        'url' => isset($esc->trx_code) ? route('escrow.room', $esc->trx_code) : null,
        'verifyUrl' => ($statusRaw === 'awaiting_verification' && isset($esc->trx_code))
          ? route('admin.escrow.verify_payment', $esc->trx_code)
          : null,
        'proofUrl' => $esc->payment_proof_url ?? null,
      ]);
    }
    foreach ($adminTopups->take(10) as $ord) {
      $statusRaw = strtolower((string) ($ord->status ?? 'pending'));
      $queueRows->push([
        'id' => $ord->trx_code ?? ('TOP-' . $ord->id),
        'type' => 'topup',
        'typeLabel' => 'Top-Up UID',
        'detail' => ($ord->product->game->name ?? 'Game') . ' · ' . ($ord->product->name ?? 'Paket Nominal') . (isset($ord->target_user_id) ? ' (UID ' . $ord->target_user_id . ')' : ''),
        'amount' => (float) ($ord->total_paid ?? 0),
        'status' => $statusRaw === 'awaiting_verification' ? 'BUKTI TERKIRIM' : strtoupper(str_replace('_', ' ', $statusRaw)),
        'done' => $statusRaw === 'success',
        'url' => isset($ord->trx_code) ? route('topup.invoice', $ord->trx_code) : null,
        'confirmUrl' => ($statusRaw !== 'success' && isset($ord->trx_code)) ? route('admin.topup.confirm', $ord->trx_code) : null,
        'proofUrl' => $ord->payment_proof_url ?? null,
      ]);
    }
    foreach ($adminWithdrawals->take(20) as $wd) {
      $statusRaw = strtolower((string) ($wd->status ?? 'pending'));
      $queueRows->push([
        'id' => $wd->wd_code ?? ('WD-' . $wd->id),
        'type' => 'withdraw',
        'typeLabel' => 'Withdraw',
        'detail' => ($wd->user->name ?? 'Member') . ' · ' . $wd->bank_name . ' ' . $wd->account_number . ' (' . $wd->account_holder . ')',
        'amount' => (float) ($wd->amount ?? 0),
        'status' => strtoupper($statusRaw),
        'done' => $statusRaw === 'approved',
        'url' => null,
        'withdrawUrl' => $statusRaw === 'pending' ? route('admin.withdraw.process', $wd->id) : null,
      ]);
    }
    foreach ($adminListings->take(10) as $lst) {
      $queueRows->push([
        'id' => $lst->code,
        'type' => 'listing',
        'typeLabel' => 'Etalase',
        'detail' => ($lst->game->name ?? 'Game') . ' · ' . $lst->title,
        'amount' => (float) $lst->price,
        'status' => strtoupper($lst->status),
        'done' => $lst->status === 'available',
        'url' => route('listings.show', $lst->code),
      ]);
    }

    $gameShareData = $adminGames->take(5)->values()->map(function ($g, $idx) {
      $presets = [36, 24, 18, 13, 9];
      return [
        'name' => $g->name,
        'pct' => $presets[$idx] ?? 8,
      ];
    })->all();
  @endphp

  <div class="min-h-screen flex flex-col lg:flex-row">
    <aside class="lg:w-64 lg:min-h-screen mrz-card border-t-0 border-l-0 border-b lg:border-b-0 lg:border-r flex flex-col justify-between shrink-0">
      <div class="p-4 sm:p-5 flex flex-col gap-5">
        <div class="flex items-center justify-between gap-2">

          <button type="button" data-menu-toggle="adminMobileNav" aria-label="Buka menu" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-md mrz-soft">
            <span class="material-symbols-outlined text-[20px]">menu</span>
          </button>
        </div>

        <nav aria-label="Menu Admin" class="hidden lg:flex flex-col gap-1.5">
          <button type="button" data-admin-tab="overview" class="flex items-center gap-2.5 text-left cursor-pointer">
            <span>
              <img src="{{ asset('images/logo.png') }}" alt="MRZ Store" class="mrz-logo h-8 w-auto object-contain">
              <span class="block text-[11px] font-semibold pt-1" style="color: var(--mint);">Admin Console</span>
            </span>
          </button>
          <button type="button" data-admin-tab="overview" class="admin-nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-md text-xs font-semibold text-left mrz-btn-primary cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">dashboard</span>
            <span>Ringkasan</span>
          </button>
          <button type="button" data-admin-tab="queue" class="admin-nav-btn w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md text-xs font-semibold text-left mrz-soft">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-[18px]">bolt</span>
              <span>Antrean &amp; Order</span>
            </span>
            <span class="font-mono-code text-[11px] px-1.5 py-0.5 rounded-sm mrz-card">{{ $queueRows->count() }}</span>
          </button>
          <button type="button" data-admin-tab="listings" class="admin-nav-btn w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md text-xs font-semibold text-left mrz-soft">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-[18px]">inventory_2</span>
              <span>Etalase Akun</span>
            </span>
            <span class="font-mono-code text-[11px] px-1.5 py-0.5 rounded-sm mrz-card">{{ $adminListings->count() }}</span>
          </button>
          <button type="button" data-admin-tab="cms" class="admin-nav-btn w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-md text-xs font-semibold text-left mrz-soft">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-[18px]">palette</span>
              <span>CMS &amp; Top-Up</span>
            </span>
            <span class="font-mono-code text-[11px] px-1.5 py-0.5 rounded-sm mrz-card">{{ $adminProducts->count() }}</span>
          </button>
        </nav>

        <nav id="adminMobileNav" hidden class="lg:hidden grid grid-cols-2 gap-2 text-xs font-semibold">
          <button type="button" data-admin-tab="overview" class="admin-nav-btn px-3 py-2.5 rounded-md mrz-btn-primary text-center">Ringkasan</button>
          <button type="button" data-admin-tab="queue" class="admin-nav-btn px-3 py-2.5 rounded-md mrz-soft text-center">Antrean</button>
          <button type="button" data-admin-tab="listings" class="admin-nav-btn px-3 py-2.5 rounded-md mrz-soft text-center">Etalase Akun</button>
          <button type="button" data-admin-tab="cms" class="admin-nav-btn px-3 py-2.5 rounded-md mrz-soft text-center">CMS &amp; Top-Up</button>
        </nav>

        <div class="hidden lg:flex flex-col gap-1.5 pt-4 border-t mrz-border">
          <div class="text-[11px] font-semibold mrz-muted px-1 pb-0.5">Buka di Tab Baru</div>
          <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex items-center justify-between px-3 py-2 rounded-md mrz-soft text-xs hover:opacity-90">
            <span>Storefront Home</span>
            <span class="material-symbols-outlined text-[15px]">open_in_new</span>
          </a>
          <a href="{{ route('listings.index') }}" target="_blank" rel="noopener" class="flex items-center justify-between px-3 py-2 rounded-md mrz-soft text-xs hover:opacity-90">
            <span>Etalase Publik</span>
            <span class="material-symbols-outlined text-[15px]">open_in_new</span>
          </a>
        </div>
      </div>

      <div class="hidden lg:block p-4 border-t mrz-border space-y-2.5">
        <div class="p-3 rounded-md mrz-soft flex items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-full mrz-btn-primary text-xs font-bold flex items-center justify-center shrink-0">
              {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
            </span>
            <div class="min-w-0">
              <div class="text-xs font-semibold truncate">{{ '@' . (auth()->user()->username ?? auth()->user()->name ?? 'admin') }}</div>
              <div class="text-[11px]" style="color: var(--mint);">Administrator</div>
            </div>
          </div>
          <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: var(--mint);" title="Sesi Aktif"></span>
        </div>

        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit"
                  class="w-full py-2 px-3 rounded-md bg-rose-500/15 border border-rose-400/35 text-rose-200 hover:bg-rose-500/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">logout</span>
            <span>Logout Admin</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
      <header class="sticky top-0 z-20 mrz-card border-x-0 border-t-0">
        <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <h1 id="adminPageTitle" class="font-headline text-base sm:text-lg font-bold truncate">Ringkasan Operasional</h1>
            <span class="hidden xl:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full mrz-soft font-mono-code text-[11px]" style="color: var(--mint);">
              <span class="material-symbols-outlined text-[14px]">speed</span>
              Supabase SG
            </span>
          </div>

          <div class="flex items-center gap-2 shrink-0">
            <div role="tablist" aria-label="Rentang waktu" class="hidden sm:inline-flex p-1 mrz-soft rounded-md gap-1 text-[11px] font-semibold">
              <button type="button" data-range="today" class="range-btn px-2.5 py-1 rounded-sm mrz-btn-primary">Hari Ini</button>
              <button type="button" data-range="7d" class="range-btn px-2.5 py-1 rounded-sm mrz-muted">7H</button>
              <button type="button" data-range="30d" class="range-btn px-2.5 py-1 rounded-sm mrz-muted">30H</button>
            </div>

            <button type="button" id="quickAddListingBtn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md mrz-btn-mint text-xs font-semibold">
              <span class="material-symbols-outlined text-[16px]">add_circle</span>
              <span class="hidden sm:inline">Tambah Akun</span>
            </button>

            <button type="button" onclick="window.mrzToggleTheme()" aria-label="Ganti tema" class="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-md mrz-soft text-xs font-semibold">
              <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
            </button>
          </div>
        </div>
      </header>

      <main class="flex-1 p-4 sm:p-6 space-y-6">
        @if(session('success'))
          <div class="px-4 py-3 rounded-md text-xs font-semibold" style="background: var(--mint-soft); color: var(--mint); border: 1px solid var(--border);">{{ session('success') }}</div>
        @endif
        @if(session('error') || $errors->any())
          <div class="px-4 py-3 rounded-md text-xs font-semibold" style="background: var(--danger-soft); color: var(--danger); border: 1px solid var(--border);">{{ session('error') ?? $errors->first() }}</div>
        @endif

        <section data-admin-panel="overview" class="space-y-6">
          <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <article class="anim-enter anim-delay-1 mrz-card rounded-lg p-5 space-y-1.5">
              <div class="flex items-center justify-between text-xs mrz-muted">
                <span>Omzet Tercatat</span>
                <span class="material-symbols-outlined text-[18px]" style="color: var(--mint);">trending_up</span>
              </div>
              <div id="kpi-revenue" class="font-headline text-2xl font-bold tabular-nums">Rp {{ number_format($grossRevenue, 0, ',', '.') }}</div>
              <div class="font-mono-code text-[11px]" style="color: var(--mint);">Top-Up &amp; Fee Rekber</div>
            </article>

            <article class="anim-enter anim-delay-2 mrz-card rounded-lg p-5 space-y-1.5">
              <div class="flex items-center justify-between text-xs mrz-muted">
                <span>Top-Up Sukses</span>
                <span class="material-symbols-outlined text-[18px]" style="color: var(--primary-text);">bolt</span>
              </div>
              <div id="kpi-orders" class="font-headline text-2xl font-bold tabular-nums">{{ number_format($topupCount, 0, ',', '.') }}</div>
              <div class="font-mono-code text-[11px] mrz-muted">Pengiriman UID otomatis</div>
            </article>

            <article class="anim-enter anim-delay-3 mrz-card rounded-lg p-5 space-y-1.5">
              <div class="flex items-center justify-between text-xs mrz-muted">
                <span>Rekber Berjalan</span>
                <span class="material-symbols-outlined text-[18px]" style="color: var(--gold);">shield</span>
              </div>
              <div id="kpi-escrow" class="font-headline text-2xl font-bold tabular-nums">{{ $activeEscrowCount }}</div>
              <div class="font-mono-code text-[11px]" style="color: var(--gold);">Cooling period 3 hari</div>
            </article>

            <article class="anim-enter anim-delay-4 mrz-card rounded-lg p-5 space-y-1.5">
              <div class="flex items-center justify-between text-xs mrz-muted">
                <span>Akun Siap Jual</span>
                <span class="material-symbols-outlined text-[18px]" style="color: var(--mint);">inventory_2</span>
              </div>
              <div id="kpi-listings" class="font-headline text-2xl font-bold tabular-nums">{{ $availableListingsCount }}</div>
              <div class="font-mono-code text-[11px] mrz-muted">Total {{ $adminListings->count() }} listing</div>
            </article>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-8 mrz-card rounded-lg p-5 flex flex-col justify-between gap-4">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <h2 class="font-headline text-base font-bold">Volume Top-Up &amp; Rekber</h2>
                  <p class="text-xs mrz-muted">Arahkan kursor ke batang untuk melihat rincian slot waktu</p>
                </div>
                <div class="flex items-center gap-4 text-[11px] mrz-muted">
                  <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm inline-block" style="background: var(--primary);"></span>
                    Top-Up UID
                  </span>
                  <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm inline-block" style="background: var(--mint);"></span>
                    Rekber Akun
                  </span>
                </div>
              </div>

              <div id="revenue-chart" class="h-52 pt-4 flex items-end justify-between gap-2 border-b mrz-border pb-2"></div>
              <div id="chart-hover-readout" class="font-mono-code text-xs" style="color: var(--mint);">Pilih atau arahkan ke batang grafik</div>
            </div>

            <div class="lg:col-span-4 mrz-card rounded-lg p-5 flex flex-col justify-between gap-4">
              <div>
                <h2 class="font-headline text-base font-bold">Porsi per Game</h2>
                <p class="text-xs mrz-muted">Distribusi katalog game aktif</p>
              </div>
              <div id="game-share-list" class="flex flex-col gap-3.5"></div>
            </div>
          </div>
        </section>

        <section data-admin-panel="queue" hidden class="mrz-card rounded-lg p-5 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="font-headline text-lg font-bold">Antrean Operasional</h2>
              <div class="inline-flex p-1 mrz-soft rounded-md gap-1 text-xs font-semibold">
                <button type="button" data-qtab="all" class="qtab-btn px-2.5 py-1 rounded-sm mrz-btn-primary">Semua</button>
                <button type="button" data-qtab="topup" class="qtab-btn px-2.5 py-1 rounded-sm mrz-muted">Top-Up</button>
                <button type="button" data-qtab="escrow" class="qtab-btn px-2.5 py-1 rounded-sm mrz-muted">Rekber</button>
                <button type="button" data-qtab="listing" class="qtab-btn px-2.5 py-1 rounded-sm mrz-muted">Etalase</button>
                <button type="button" data-qtab="withdraw" class="qtab-btn px-2.5 py-1 rounded-sm mrz-muted">Withdraw</button>
              </div>
            </div>
            <input id="queue-search" type="search" placeholder="Cari kode, game, atau judul..." class="w-full sm:w-64 px-3.5 py-2 rounded-md mrz-input text-xs">
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b mrz-border mrz-muted">
                  <th class="py-2.5 pr-4">Kode</th>
                  <th class="py-2.5 pr-4">Jenis</th>
                  <th class="py-2.5 pr-4">Detail</th>
                  <th class="py-2.5 pr-4">Nominal</th>
                  <th class="py-2.5 pr-4">Status</th>
                  <th class="py-2.5 text-right">Buka</th>
                </tr>
              </thead>
              <tbody id="queue-tbody" class="divide-y mrz-border"></tbody>
            </table>
          </div>
        </section>

        <section data-admin-panel="listings" hidden class="space-y-4">
          <div id="listingListView" class="mrz-card rounded-lg p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 class="font-headline text-lg font-bold">Kelola Etalase Akun</h2>
                <p class="text-xs mrz-muted">Tambah atau cek akun jualan tanpa meninggalkan dashboard admin.</p>
              </div>
              <button type="button" id="openInlineCreateBtn" class="px-4 py-2 rounded-md mrz-btn-mint text-xs font-semibold">+ Tambah Akun Baru</button>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="border-b mrz-border mrz-muted">
                    <th class="py-2.5 pr-4">Kode</th>
                    <th class="py-2.5 pr-4">Judul Akun</th>
                    <th class="py-2.5 pr-4">Game</th>
                    <th class="py-2.5 pr-4">Harga</th>
                    <th class="py-2.5 pr-4">Status</th>
                    <th class="py-2.5 text-right">Preview</th>
                  </tr>
                </thead>
                <tbody class="divide-y mrz-border">
                  @forelse($adminListings as $item)
                    <tr>
                      <td class="py-3 pr-4 font-mono-code whitespace-nowrap">{{ $item->code }}</td>
                      <td class="py-3 pr-4 font-semibold min-w-[200px]">{{ $item->title }}</td>
                      <td class="py-3 pr-4 whitespace-nowrap mrz-muted">{{ $item->game->name ?? '-' }}</td>
                      <td class="py-3 pr-4 font-mono-code whitespace-nowrap" style="color: var(--mint);">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                      <td class="py-3 pr-4 whitespace-nowrap">{{ strtoupper($item->status) }}</td>
                      <td class="py-3 text-right whitespace-nowrap">
                        <a href="{{ route('listings.show', $item->code) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md mrz-soft font-semibold">
                          <span>Lihat</span>
                          <span class="material-symbols-outlined text-[13px]">open_in_new</span>
                        </a>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="py-6 text-center mrz-muted">Belum ada listing akun.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <form id="inlineCreateListingForm" hidden method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="mrz-card rounded-lg p-5 space-y-4">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-2 border-b mrz-border pb-3">
              <div>
                <h2 class="font-headline text-lg font-bold">Tambah Akun ke Etalase</h2>
                <p class="text-xs mrz-muted">Akun langsung masuk ke tabel <span class="font-mono-code">account_listings</span>.</p>
              </div>
              <button type="button" id="closeInlineCreateBtn" class="px-3.5 py-2 rounded-md mrz-soft text-xs font-semibold">← Kembali ke Daftar</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="space-y-1">
                <label class="block text-xs font-semibold">Pilih Game</label>
                <select name="game_id" required class="w-full px-3 py-2.5 rounded-md mrz-input text-sm">
                  @foreach($adminGames as $g)
                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="space-y-1">
                <label class="block text-xs font-semibold">Harga Akun (Rp)</label>
                <input type="number" name="price" min="10000" required placeholder="450000" class="w-full px-3.5 py-2.5 rounded-md mrz-input font-mono-code text-sm">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="space-y-1">
                <label class="block text-xs font-semibold">Judul Listing</label>
                <input type="text" name="title" required placeholder="Akun eFootball Divisi 1 Full Booster" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              </div>
              <div class="space-y-1">
                <label class="block text-xs font-semibold">Metode Login / Bind</label>
                <input type="text" name="login_method" placeholder="Konami ID (Single Bind)" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              </div>
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-semibold">Deskripsi &amp; Spesifikasi</label>
              <textarea name="description" rows="3" required placeholder="Tuliskan detail akun, bind, dan kondisi minus/aman." class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm"></textarea>
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-semibold">Screenshot Akun (opsional, bisa lebih dari 1)</label>
              <input type="file" name="screenshots[]" multiple accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-md mrz-input text-xs">
            </div>

            <div class="flex flex-wrap justify-end gap-2 pt-2 border-t mrz-border">
              <button type="button" id="cancelInlineCreateBtn" class="px-4 py-2 rounded-md mrz-soft text-xs font-semibold">Batal</button>
              <button type="submit" class="px-5 py-2 rounded-md mrz-btn-mint text-xs font-semibold">Terbitkan Akun</button>
            </div>
          </form>
        </section>

        <section data-admin-panel="cms" hidden>
          <form method="POST" action="{{ route('admin.cms.update') }}" enctype="multipart/form-data" class="mrz-card rounded-lg p-5 space-y-6">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3 border-b mrz-border pb-4">
              <div>
                <h2 class="font-headline text-lg font-bold">CMS Storefront, Cover Game &amp; Paket Top-Up</h2>
                <p class="text-xs mrz-muted">Ubah teks storefront, cover game, serta nama dan harga paket top-up dari satu form.</p>
              </div>
              <button type="submit" class="px-4 py-2 rounded-md mrz-btn-mint text-xs font-semibold">Simpan Semua Perubahan</button>
            </div>

            <div class="grid grid-cols-1 gap-3.5">
              <div class="space-y-1">
                <label for="promo_text" class="block text-xs font-semibold">Teks Promo Bar Atas</label>
                <input id="promo_text" type="text" name="promo_text" value="{{ old('promo_text', $promoText) }}" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              </div>
              <div class="space-y-1">
                <label for="hero_title" class="block text-xs font-semibold">Judul Utama Hero</label>
                <input id="hero_title" type="text" name="hero_title" value="{{ old('hero_title', $heroTitle) }}" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              </div>
              <div class="space-y-1">
                <label for="hero_subtitle" class="block text-xs font-semibold">Subjudul Hero</label>
                <textarea id="hero_subtitle" name="hero_subtitle" rows="2" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">{{ old('hero_subtitle', $heroSubtitle) }}</textarea>
              </div>
            </div>

            <div class="space-y-3 pt-2 border-t mrz-border">
              <div>
                <h3 class="font-headline text-base font-bold">Menu &amp; Harga Paket Top-Up ({{ $adminProducts->count() }})</h3>
                <p class="text-xs mrz-muted">Langsung ubah nama paket, harga jual, harga modal, atau status aktif di tabel <span class="font-mono-code">topup_products</span>.</p>
              </div>

              <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                  <thead>
                    <tr class="border-b mrz-border mrz-muted">
                      <th class="py-2 pr-3">Game</th>
                      <th class="py-2 pr-3">Nama Paket</th>
                      <th class="py-2 pr-3">Harga Jual (Rp)</th>
                      <th class="py-2 pr-3">Modal (Rp)</th>
                      <th class="py-2">Aktif</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y mrz-border">
                    @foreach($adminProducts as $prod)
                      <tr>
                        <td class="py-2.5 pr-3 whitespace-nowrap mrz-muted">{{ $prod->game->name ?? ('Game #' . $prod->game_id) }}</td>
                        <td class="py-2.5 pr-3 min-w-[180px]">
                          <input type="text" name="topup_products[{{ $prod->id }}][name]" value="{{ $prod->name }}" required class="w-full px-2.5 py-1.5 rounded-md mrz-input text-xs">
                        </td>
                        <td class="py-2.5 pr-3 min-w-[130px]">
                          <input type="number" name="topup_products[{{ $prod->id }}][selling_price]" value="{{ (int) $prod->selling_price }}" min="0" required class="w-full px-2.5 py-1.5 rounded-md mrz-input font-mono-code text-xs">
                        </td>
                        <td class="py-2.5 pr-3 min-w-[120px]">
                          <input type="number" name="topup_products[{{ $prod->id }}][cost_price]" value="{{ (int) ($prod->cost_price ?? 0) }}" min="0" class="w-full px-2.5 py-1.5 rounded-md mrz-input font-mono-code text-xs">
                        </td>
                        <td class="py-2.5">
                          <input type="checkbox" name="topup_products[{{ $prod->id }}][is_active]" value="1" {{ ($prod->is_active ?? true) ? 'checked' : '' }} class="rounded border-slate-500">
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>

              <div class="mrz-soft rounded-lg p-3.5 space-y-2.5">
                <div class="text-xs font-semibold">Tambah Paket Top-Up Baru (opsional)</div>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                  <select name="new_topup[game_id]" class="px-3 py-2 rounded-md mrz-input text-xs">
                    <option value="">-- Pilih Game --</option>
                    @foreach($adminGames as $g)
                      <option value="{{ $g->id }}">{{ $g->name }}</option>
                    @endforeach
                  </select>
                  <input type="text" name="new_topup[name]" placeholder="Nama paket (mis. 140 Diamonds)" class="px-3 py-2 rounded-md mrz-input text-xs">
                  <input type="number" name="new_topup[selling_price]" min="0" placeholder="Harga jual (Rp)" class="px-3 py-2 rounded-md mrz-input font-mono-code text-xs">
                  <input type="number" name="new_topup[cost_price]" min="0" placeholder="Harga modal (Rp)" class="px-3 py-2 rounded-md mrz-input font-mono-code text-xs">
                </div>
              </div>
            </div>

            <div class="space-y-3 pt-2 border-t mrz-border">
              <h3 class="font-headline text-base font-bold">Cover Kartu Game</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($adminGames as $game)
                  @php
                    $currentCover = mrzResolveGameImage($game);
                    $fallbackCover = mrzFallbackByGame($game->name);
                    $savedUrl = $cmsAll['game_cover_' . $game->id] ?? '';
                    $urlInputVal = (is_string($savedUrl) && (str_starts_with($savedUrl, 'http://') || str_starts_with($savedUrl, 'https://'))) ? $savedUrl : '';
                  @endphp
                  <div class="mrz-soft rounded-lg p-3.5 space-y-2.5">
                    <div class="flex items-center gap-3">
                      <img id="cmsPreview_{{ $game->id }}" src="{{ $currentCover }}" onerror="this.onerror=null;this.src='{{ $fallbackCover }}';" alt="{{ $game->name }}" class="w-24 h-14 rounded-md object-cover border mrz-border shrink-0">
                      <div class="min-w-0">
                        <div class="font-headline text-sm font-semibold truncate">{{ $game->name }}</div>
                        <div class="font-mono-code text-[11px] mrz-muted">ID #{{ $game->id }}</div>
                      </div>
                    </div>
                    <input type="url" name="game_cover_urls[{{ $game->id }}]" value="{{ $urlInputVal }}" placeholder="Tempel URL https://... (opsional)" class="w-full px-3 py-2 rounded-md mrz-input text-xs">
                    <input type="file" name="game_cover_files[{{ $game->id }}]" accept="image/png,image/jpeg,image/webp" data-cms-file="{{ $game->id }}" class="w-full px-3 py-1.5 rounded-md mrz-input text-xs">
                    <label class="inline-flex items-center gap-2 text-[11px] mrz-muted cursor-pointer">
                      <input type="checkbox" name="reset_game_ids[]" value="{{ $game->id }}" class="rounded border-slate-500">
                      <span>Reset ke SVG default</span>
                    </label>
                  </div>
                @endforeach
              </div>
            </div>

            <div class="flex justify-end pt-2 border-t mrz-border">
              <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-md mrz-btn-mint text-xs font-semibold">Simpan Semua Perubahan</button>
            </div>
          </form>
        </section>
      </main>
    </div>
  </div>

  <!-- Modal Pratinjau Bukti Pembayaran -->
  <div id="proofPreviewModal" hidden class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs">
    <div class="mrz-card rounded-xl max-w-lg w-full p-5 space-y-4 shadow-2xl">
      <div class="flex items-start justify-between gap-3 border-b mrz-border pb-3">
        <div>
          <span id="proofModalType" class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full" style="background: var(--primary-soft); color: var(--primary-text);">Transaksi</span>
          <h3 id="proofModalTitle" class="font-headline text-base font-bold mt-1">Bukti Pembayaran</h3>
          <p id="proofModalAmount" class="font-mono-code text-xs mt-0.5" style="color: var(--mint);"></p>
        </div>
        <button type="button" onclick="closeProofModal()" class="w-8 h-8 rounded-md mrz-soft flex items-center justify-center cursor-pointer">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <div class="rounded-lg mrz-soft p-2 border mrz-border flex items-center justify-center max-h-[65vh] overflow-auto">
        <img id="proofModalImg" src="" alt="Bukti Pembayaran" class="max-h-[60vh] w-auto rounded-md object-contain">
      </div>

      <div class="flex items-center justify-between gap-2 pt-1">
        <a id="proofModalOpenTab" href="#" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-md mrz-soft text-xs font-semibold">
          Buka Ukuran Penuh ↗
        </a>
        <button type="button" onclick="closeProofModal()" class="px-4 py-2 rounded-md mrz-btn-primary text-xs font-semibold cursor-pointer">
          Tutup
        </button>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const TITLES = {
        overview: 'Ringkasan Operasional',
        queue: 'Antrean & Order Live',
        listings: 'Kelola Etalase Akun',
        cms: 'CMS Storefront & Paket Top-Up',
      };
      const panels = document.querySelectorAll('[data-admin-panel]');
      const navBtns = document.querySelectorAll('.admin-nav-btn[data-admin-tab]');
      const titleEl = document.getElementById('adminPageTitle');

      function replayPanelAnim(el) {
        if (!el) return;
        el.classList.remove('tab-panel-enter');
        void el.offsetWidth;
        el.classList.add('tab-panel-enter');
      }

      function switchTab(tabName) {
        panels.forEach((p) => {
          const isTarget = p.dataset.adminPanel === tabName;
          p.hidden = !isTarget;
          if (isTarget) replayPanelAnim(p);
        });
        navBtns.forEach((b) => {
          const active = b.dataset.adminTab === tabName;
          b.classList.toggle('mrz-btn-primary', active);
          b.classList.toggle('mrz-soft', !active);
        });
        if (titleEl && TITLES[tabName]) titleEl.textContent = TITLES[tabName];
        history.replaceState(null, '', '#' + tabName);
      }

      navBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          switchTab(btn.dataset.adminTab);
          const mobileNav = document.getElementById('adminMobileNav');
          if (mobileNav && mobileNav.classList.contains('is-open')) {
            document.querySelector('[data-menu-toggle="adminMobileNav"]')?.click();
          }
        });
      });

      const listView = document.getElementById('listingListView');
      const createForm = document.getElementById('inlineCreateListingForm');
      function toggleCreateForm(show) {
        listView.hidden = show;
        createForm.hidden = !show;
        replayPanelAnim(show ? createForm : listView);
      }
      document.getElementById('openInlineCreateBtn')?.addEventListener('click', () => toggleCreateForm(true));
      document.getElementById('closeInlineCreateBtn')?.addEventListener('click', () => toggleCreateForm(false));
      document.getElementById('cancelInlineCreateBtn')?.addEventListener('click', () => toggleCreateForm(false));
      document.getElementById('quickAddListingBtn')?.addEventListener('click', () => {
        switchTab('listings');
        toggleCreateForm(true);
      });

      const initialHash = (window.location.hash || '').replace('#', '');
      if (['overview', 'queue', 'listings', 'cms'].includes(initialHash)) {
        switchTab(initialHash);
      }

      const CHART_SERIES = {
        today: [
          { label: '08:00', topup: 42, escrow: 18, note: '08:00 · 14 transaksi' },
          { label: '10:00', topup: 58, escrow: 24, note: '10:00 · 19 transaksi' },
          { label: '12:00', topup: 74, escrow: 30, note: '12:00 · 25 transaksi' },
          { label: '14:00', topup: 68, escrow: 26, note: '14:00 · 22 transaksi' },
          { label: '16:00', topup: 88, escrow: 35, note: '16:00 · 29 transaksi' },
          { label: '18:00', topup: 100, escrow: 42, note: '18:00 · 34 transaksi' },
          { label: '20:00', topup: 84, escrow: 34, note: '20:00 · 28 transaksi' },
        ],
        '7d': [
          { label: 'Sen', topup: 62, escrow: 25, note: 'Senin · 92 transaksi' },
          { label: 'Sel', topup: 70, escrow: 28, note: 'Selasa · 104 transaksi' },
          { label: 'Rab', topup: 66, escrow: 22, note: 'Rabu · 98 transaksi' },
          { label: 'Kam', topup: 82, escrow: 34, note: 'Kamis · 118 transaksi' },
          { label: 'Jum', topup: 94, escrow: 40, note: 'Jumat · 139 transaksi' },
          { label: 'Sab', topup: 100, escrow: 46, note: 'Sabtu · 152 transaksi' },
          { label: 'Min', topup: 88, escrow: 38, note: 'Minggu · 131 transaksi' },
        ],
        '30d': [
          { label: 'M1', topup: 72, escrow: 28, note: 'Minggu 1 · 640 transaksi' },
          { label: 'M2', topup: 80, escrow: 32, note: 'Minggu 2 · 710 transaksi' },
          { label: 'M3', topup: 88, escrow: 38, note: 'Minggu 3 · 790 transaksi' },
          { label: 'M4', topup: 100, escrow: 44, note: 'Minggu 4 · 860 transaksi' },
        ],
      };

      function renderChart(rangeKey) {
        const chart = document.getElementById('revenue-chart');
        const readout = document.getElementById('chart-hover-readout');
        const bars = CHART_SERIES[rangeKey] || CHART_SERIES.today;
        chart.innerHTML = '';
        bars.forEach((b, i) => {
          const col = document.createElement('div');
          col.className = 'flex-1 flex flex-col items-center gap-1.5 h-full justify-end cursor-pointer';
          col.innerHTML = `
            <div class="w-full max-w-[46px] h-36 flex items-end gap-1 justify-center">
              <div class="bar-y w-1/2 rounded-t-sm" style="height:${b.topup}%; background:var(--primary); animation-delay:${i * 40}ms;"></div>
              <div class="bar-y w-1/2 rounded-t-sm" style="height:${b.escrow}%; background:var(--mint); animation-delay:${i * 40 + 50}ms;"></div>
            </div>
            <span class="font-mono-code text-[11px] mrz-muted">${b.label}</span>
          `;
          col.addEventListener('mouseenter', () => { readout.textContent = b.note; });
          chart.appendChild(col);
        });
      }

      document.querySelectorAll('.range-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('.range-btn').forEach((b) => {
            b.classList.remove('mrz-btn-primary');
            b.classList.add('mrz-muted');
          });
          btn.classList.add('mrz-btn-primary');
          btn.classList.remove('mrz-muted');
          renderChart(btn.dataset.range);
        });
      });

      const shares = @json($gameShareData);
      const shareBox = document.getElementById('game-share-list');
      shares.forEach((g, idx) => {
        const row = document.createElement('div');
        row.className = 'space-y-1';
        row.innerHTML = `
          <div class="flex items-center justify-between text-xs gap-2">
            <span class="truncate">${g.name}</span>
            <span class="font-mono-code mrz-muted">${g.pct}%</span>
          </div>
          <div class="w-full h-2 rounded-full mrz-soft overflow-hidden">
            <div class="bar-x h-full rounded-full" style="width:${g.pct}%; background:${idx % 2 === 0 ? 'var(--primary)' : 'var(--mint)'}; animation-delay:${idx * 60}ms;"></div>
          </div>
        `;
        shareBox.appendChild(row);
      });

      const queueRows = @json($queueRows->values());
      let activeQTab = 'all';
      let qText = '';
      const rp = (n) => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');

      window.openProofModal = function (trxId, typeLabel, amountText, url) {
        const modal = document.getElementById('proofPreviewModal');
        if (!modal) return;
        document.getElementById('proofModalType').textContent = typeLabel;
        document.getElementById('proofModalTitle').textContent = 'Bukti Transfer · ' + trxId;
        document.getElementById('proofModalAmount').textContent = 'Nominal: ' + amountText;
        document.getElementById('proofModalImg').src = url;
        document.getElementById('proofModalOpenTab').href = url;
        modal.hidden = false;
      };

      window.closeProofModal = function () {
        const modal = document.getElementById('proofPreviewModal');
        if (modal) modal.hidden = true;
      };

      document.getElementById('proofPreviewModal')?.addEventListener('click', (e) => {
        if (e.target.id === 'proofPreviewModal') window.closeProofModal();
      });

      function renderQueue() {
        const tbody = document.getElementById('queue-tbody');
        const list = queueRows.filter((item) =>
          (activeQTab === 'all' || item.type === activeQTab) &&
          (!qText || item.id.toLowerCase().includes(qText) || item.detail.toLowerCase().includes(qText) || item.typeLabel.toLowerCase().includes(qText))
        );
        tbody.innerHTML = list.length ? list.map((item) => `
          <tr>
            <td class="py-3 pr-4 font-mono-code whitespace-nowrap" style="color:var(--primary-text)">${item.id}</td>
            <td class="py-3 pr-4 whitespace-nowrap font-semibold">${item.typeLabel}</td>
            <td class="py-3 pr-4 mrz-muted min-w-[200px]">${item.detail}</td>
            <td class="py-3 pr-4 font-mono-code whitespace-nowrap">${rp(item.amount)}</td>
            <td class="py-3 pr-4 whitespace-nowrap">
              <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:${item.done ? 'var(--mint-soft)' : 'var(--primary-soft)'}; color:${item.done ? 'var(--mint)' : 'var(--primary-text)'}">${item.status}</span>
            </td>
            <td class="py-3 text-right whitespace-nowrap">
              <div class="inline-flex items-center gap-1.5">
                ${item.proofUrl ? `<button type="button" onclick="openProofModal('${item.id}', '${item.typeLabel}', '${rp(item.amount)}', '${item.proofUrl}')" class="px-2.5 py-1 rounded-md mrz-soft font-semibold cursor-pointer" style="color:var(--mint); border:1px solid var(--border)">Lihat Bukti</button>` : ''}
                ${item.verifyUrl ? `
                  <form method="POST" action="${item.verifyUrl}" class="inline">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="decision" value="approve">
                    <button type="submit" class="px-2.5 py-1 rounded-md mrz-btn-mint font-semibold cursor-pointer">Verifikasi</button>
                  </form>
                ` : ''}
                ${item.confirmUrl ? `
                  <form method="POST" action="${item.confirmUrl}" class="inline">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <button type="submit" class="px-2.5 py-1 rounded-md mrz-btn-mint font-semibold cursor-pointer">Konfirmasi</button>
                  </form>
                ` : ''}
                ${item.withdrawUrl ? `
                  <form method="POST" action="${item.withdrawUrl}" class="inline">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="status" value="approved">
                    <button type="submit" class="px-2.5 py-1 rounded-md mrz-btn-mint font-semibold cursor-pointer">Setujui</button>
                  </form>
                  <form method="POST" action="${item.withdrawUrl}" class="inline">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="status" value="rejected">
                    <button type="submit" class="px-2.5 py-1 rounded-md mrz-soft font-semibold cursor-pointer" style="color: var(--danger);">Tolak</button>
                  </form>
                ` : ''}
                ${item.url ? `<a href="${item.url}" target="_blank" rel="noopener" class="px-2.5 py-1 rounded-md mrz-soft font-semibold">Buka</a>` : '-'}
              </div>
            </td>
          </tr>
        `).join('') : '<tr><td colspan="6" class="py-6 text-center mrz-muted">Tidak ada item yang cocok.</td></tr>';
      }

      document.querySelectorAll('.qtab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          activeQTab = btn.dataset.qtab;
          document.querySelectorAll('.qtab-btn').forEach((b) => {
            b.classList.toggle('mrz-btn-primary', b === btn);
            b.classList.toggle('mrz-muted', b !== btn);
          });
          renderQueue();
          replayPanelAnim(document.getElementById('queue-tbody'));
        });
      });
      document.getElementById('queue-search')?.addEventListener('input', (e) => {
        qText = e.target.value.toLowerCase();
        renderQueue();
      });

      document.querySelectorAll('[data-cms-file]').forEach((input) => {
        input.addEventListener('change', () => {
          const file = input.files && input.files[0];
          const preview = document.getElementById('cmsPreview_' + input.dataset.cmsFile);
          if (file && preview) preview.src = URL.createObjectURL(file);
        });
      });

      renderChart('today');
      renderQueue();
      const liveStampUrl = @json(route('admin.live_stamp'));
      let currentStamp = null;

      function isAdminBusy() {
        const el = document.activeElement;
        if (el && ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName)) return true;
        const inlineForm = document.getElementById('inlineCreateListingForm');
        if (inlineForm && !inlineForm.hidden) return true;
        return document.hidden;
      }

      async function syncAdminInBackground() {
        const res = await fetch(window.location.pathname, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          cache: 'no-store',
        });
        if (!res.ok) return;

        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');

        ['kpi-revenue', 'kpi-orders', 'kpi-escrow', 'kpi-listings'].forEach((id) => {
          const fresh = doc.getElementById(id);
          const target = document.getElementById(id);
          if (fresh && target) target.textContent = fresh.textContent;
        });

        const match = html.match(/const queueRows = (\[[\s\S]*?\]);/);
        if (match) {
          const latestRows = JSON.parse(match[1]);
          queueRows.splice(0, queueRows.length, ...latestRows);
          renderQueue();
        }
      }

      async function checkLiveUpdates() {
        if (isAdminBusy()) return;
        try {
          const res = await fetch(liveStampUrl, {
            headers: { 'Accept': 'application/json' },
            cache: 'no-store',
          });
          if (!res.ok) return;
          const data = await res.json();
          if (!data.stamp) return;

          if (currentStamp === null) {
            currentStamp = data.stamp;
          } else if (data.stamp !== currentStamp) {
            currentStamp = data.stamp;
            await syncAdminInBackground();
          }
        } catch (_) {
          // Abaikan gangguan jaringan sesaat
        }
      }

      checkLiveUpdates();
      setInterval(checkLiveUpdates, 5000);
    })();
  </script>
</body>
</html>