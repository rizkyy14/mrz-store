<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MRZ Store — Top-Up Instan &amp; Rekber Akun Game</title>
  @include('partials.mrz-theme')
</head>
<body class="mrz-body antialiased min-h-screen flex flex-col">
    @include('partials.mrz-covers')
@include('partials.mrz-covers')
  @php
    $gamesCollection = collect($topupGames ?? []);
    $listingsCollection = collect($listings ?? []);
    $etalaseUrl = route('listings.index');
    $cmsPromo = class_exists(\App\Models\StoreSetting::class)
      ? \App\Models\StoreSetting::getValue('promo_text', 'Promo Akhir Pekan: Bonus nominal UID · Cooling period 3 hari')
      : 'Promo Akhir Pekan: Bonus nominal UID · Cooling period 3 hari';
    $cmsHeroTitle = class_exists(\App\Models\StoreSetting::class)
      ? \App\Models\StoreSetting::getValue('hero_title', 'Top-Up Instan & Rekber Akun Game yang Nyaman.')
      : 'Top-Up Instan & Rekber Akun Game yang Nyaman.';
    $cmsHeroSubtitle = class_exists(\App\Models\StoreSetting::class)
      ? \App\Models\StoreSetting::getValue('hero_subtitle', 'Isi ulang nominal game langsung ke UID atau transaksi akun eFootball, Free Fire, dan MLBB dengan penahanan dana terverifikasi admin.')
      : 'Isi ulang nominal game langsung ke UID atau transaksi akun eFootball, Free Fire, dan MLBB dengan penahanan dana terverifikasi admin.';
  @endphp

  <!-- Promo Bar Lembut -->
  <div class="mrz-soft border-x-0 border-t-0">
    <div class="max-w-[1280px] mx-auto px-6 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
      <div class="flex items-center gap-2 font-medium">
        <span class="material-symbols-outlined text-[16px]" style="color: var(--gold);">local_fire_department</span>
        <span>Promo Akhir Pekan: Bonus nominal di paket UID terpilih · Cooling period rekber 3 hari</span>
      </div>
      <span id="flash-timer" class="font-mono-code px-2.5 py-0.5 rounded-sm mrz-card tabular-nums" style="color: var(--gold);">02:14:38</span>
    </div>
  </div>

  <!-- Header -->
  <header class="sticky top-0 z-30 mrz-card border-x-0 border-t-0">
    <div class="max-w-[1280px] mx-auto px-6 h-16 flex items-center justify-between gap-4">
      <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
        <img src="{{ asset('images/logo.png') }}" alt="MRZ Store" class="mrz-logo h-7 w-auto">
      </a>

      <nav class="hidden md:flex items-center gap-1 text-sm font-semibold">
        <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-md mrz-soft" style="color: var(--primary-text);">Storefront</a>
        <a href="#games" class="px-3.5 py-2 rounded-md mrz-muted hover:opacity-80">Top-Up</a>
        <a href="{{ $etalaseUrl }}" class="px-3.5 py-2 rounded-md mrz-muted hover:opacity-80">Etalase Akun</a>
        <a href="{{ route('listings.create') }}" class="px-3.5 py-2 rounded-md mrz-muted hover:opacity-80">Jual Akun</a>
      </nav>

      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="window.mrzToggleTheme()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold">
          <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
          <span data-theme-label class="hidden sm:inline">Terang</span>
        </button>
@auth
          @php
            $isSellerUser = auth()->user()->listings()->exists()
              || \App\Models\EscrowTransaction::where('seller_id', auth()->id())->exists()
              || (float) (auth()->user()->balance ?? 0) > 0;
          @endphp
          @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold">
              <span class="w-6 h-6 rounded-full mrz-btn-primary inline-flex items-center justify-center text-[11px] font-bold">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
              </span>
              <span>Admin Console</span>
            </a>
          @elseif($isSellerUser)
            <a href="{{ route('member.dashboard') }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold">
              <span class="w-6 h-6 rounded-full mrz-btn-primary inline-flex items-center justify-center text-[11px] font-bold">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
              </span>
              <span>Dashboard</span>
            </a>
          @endif

          <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold cursor-pointer" style="color: var(--danger);">
              <span class="material-symbols-outlined text-[16px]">logout</span>
              <span>Logout</span>
            </button>
          </form>
        @else
          <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-md mrz-soft text-xs font-semibold">Masuk</a>
          <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-md mrz-btn-primary text-xs font-semibold">Daftar</a>
        @endauth
      </div>
    </div>
  </header>

  <main class="flex-1">
    <div class="max-w-[1280px] mx-auto px-6 py-10 flex flex-col gap-12">
      @if(session('success'))
        <div class="px-4 py-3 rounded-md text-xs font-semibold" style="background: var(--mint-soft); color: var(--mint); border: 1px solid var(--border);">{{ session('success') }}</div>
      @endif
      @if(session('error') || $errors->any())
        <div class="px-4 py-3 rounded-md text-xs font-semibold" style="background: var(--danger-soft); color: var(--danger); border: 1px solid var(--border);">{{ session('error') ?? $errors->first() }}</div>
      @endif

      <!-- Hero & Express Drop Desk -->
      <section class="mrz-card rounded-xl p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-7 space-y-5">
          <div class="flex flex-wrap gap-2 text-xs font-semibold">
            <span class="px-3 py-1 rounded-full" style="background: var(--primary-soft); color: var(--primary-text);">Verifikasi Bukti Transfer Manual</span>
            <span class="px-3 py-1 rounded-full" style="background: var(--mint-soft); color: var(--mint);">Cooling Period 3 Hari</span>
          </div>

          <h1 class="font-headline text-3xl sm:text-5xl font-bold leading-tight tracking-tight">
            Top-Up Instan &amp; Rekber Akun Game yang Nyaman.
          </h1>
          <p class="text-sm sm:text-base mrz-muted max-w-xl leading-relaxed">
            Isi ulang nominal game langsung ke UID atau transaksi akun eFootball, Free Fire, dan MLBB dengan penahanan dana terverifikasi admin.
          </p>

          <div class="flex flex-wrap gap-3 pt-1">
            <a href="#games" class="px-5 py-3 rounded-md mrz-btn-primary text-sm font-semibold">Top-Up Sekarang</a>
            <a href="{{ $etalaseUrl }}" class="px-5 py-3 rounded-md mrz-soft text-sm font-semibold">Buka Etalase Akun →</a>
          </div>
        </div>

        <div class="lg:col-span-5 mrz-soft rounded-lg p-5 space-y-4">
          <div class="flex items-center justify-between">
            <span class="font-headline text-sm font-bold">Top-Up Cepat</span>
            <span class="text-[11px] font-semibold" style="color: var(--mint);">Proses Instan</span>
          </div>

          <form id="panel-quick-topup" method="POST" action="{{ route('topup.store') }}" class="space-y-3">
            @csrf
            <select id="quick-game-select" class="w-full px-3 py-2.5 rounded-md mrz-input text-sm">
              @foreach($gamesCollection as $game)
                <option value="{{ $game->id }}">{{ $game->name }}</option>
              @endforeach
            </select>
            <div class="grid grid-cols-2 gap-2.5">
              <input type="text" name="target_user_id" required placeholder="Player UID" class="w-full px-3 py-2 rounded-md mrz-input font-mono-code text-xs">
              <input type="text" name="target_zone_id" placeholder="Zone / Server" class="w-full px-3 py-2 rounded-md mrz-input font-mono-code text-xs">
            </div>
            <input type="hidden" name="product_id" id="selected-product-id" value="">
            <div id="quick-pack-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-2"></div>
            <select name="payment_method" required class="w-full px-3 py-2.5 rounded-md mrz-input text-xs">
              <option value="Mandiri">Transfer m-Banking — Mandiri</option>
              <option value="BRI">Transfer m-Banking — BRI</option>
              <option value="BCA">Transfer m-Banking — BCA</option>
              <option value="QRIS">QRIS — Semua Bank &amp; e-Wallet</option>
              <option value="DANA">e-Wallet — DANA</option>
              <option value="OVO">e-Wallet — OVO</option>
              <option value="GoPay">e-Wallet — GoPay</option>
              <option value="ShopeePay">e-Wallet — ShopeePay</option>
              @auth
                <option value="MRZ_BALANCE">Saldo MRZ (Rp {{ number_format(auth()->user()->balance ?? 0, 0, ',', '.') }})</option>
              @endauth
            </select>
            <button type="submit" id="quick-checkout-label" class="w-full py-2.5 rounded-md mrz-btn-primary text-sm font-semibold">Lanjut Checkout</button>
          </form>
        </div>
      </section>

      <!-- Game Top-Up -->
      <section id="games" class="space-y-5">
        <div>
          <h2 class="font-headline text-2xl sm:text-3xl font-bold">Pilih Game Top-Up</h2>
          <p class="text-sm mrz-muted">Klik kartu untuk langsung memuat paket nominal di panel atas.</p>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
         @foreach($gamesCollection as $game)
  @php
    $minPrice = $game->topupProducts->min('selling_price') ?? 0;
    $gameImg = mrzResolveGameImage($game);
    $gameFallback = mrzFallbackByGame($game->name);
  @endphp
  <button type="button" data-select-game="{{ $game->id }}" class="game-cover-card text-left mrz-card rounded-lg overflow-hidden flex flex-col justify-between hover:opacity-95 transition-opacity">
    <img src="{{ $gameImg }}" onerror="this.onerror=null;this.src='{{ $gameFallback }}';" alt="{{ $game->name }}" class="w-full h-36 object-cover">
    <div class="p-3.5 space-y-1">
      <div class="font-headline text-sm font-semibold truncate">{{ $game->name }}</div>
      <div class="font-mono-code text-xs" style="color: var(--mint);">Mulai Rp {{ number_format($minPrice, 0, ',', '.') }}</div>
    </div>
  </button>
@endforeach
        </div>
      </section>

      <!-- Preview Etalase yang Terhubung ke View Listings -->
      <section id="etalase" class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
          <div>
            <h2 class="font-headline text-2xl sm:text-3xl font-bold">Etalase Akun Rekber</h2>
            <p class="text-sm mrz-muted">Klik kartu untuk membuka detail lengkap, filter game, dan checkout rekber.</p>
          </div>
          <div class="flex items-center gap-2">
            <a href="{{ route('listings.create') }}" class="px-4 py-2 rounded-md mrz-soft text-xs font-semibold">+ Jual Akun</a>
            <a href="{{ $etalaseUrl }}" class="px-4 py-2 rounded-md mrz-btn-primary text-xs font-semibold">Lihat Semua ({{ $listingsCollection->count() }}) →</a>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
@forelse($listingsCollection as $item)
@php
  $itemShots = mrzResolveScreenshots($item);
  $itemFallback = mrzFallbackByGame($item->game->name ?? '');
@endphp
  <a href="{{ route('listings.show', $item->code) }}" class="mrz-card rounded-lg overflow-hidden flex flex-col justify-between hover:opacity-95 transition-opacity">
    <div>
      <img src="{{ $itemShots[0] }}" onerror="this.onerror=null;this.src='{{ $itemFallback }}';" alt="{{ $item->title }}" class="w-full h-36 object-cover">
      <div class="p-5 space-y-1.5">
        <span class="text-xs font-semibold" style="color: var(--primary-text);">{{ $item->game->name ?? 'Game' }}</span>
        <h3 class="font-headline text-base font-semibold">{{ $item->title }}</h3>
        <p class="text-xs mrz-muted line-clamp-2">{{ $item->description }}</p>
      </div>
    </div>
    <div class="px-5 py-3.5 border-t mrz-border flex items-center justify-between text-xs">
      <span class="font-mono-code font-semibold" style="color: var(--mint);">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
      <span class="font-semibold" style="color: var(--primary-text);">Inspeksi &amp; Beli →</span>
    </div>
  </a>
@empty
  <p class="text-sm mrz-muted">Belum ada akun tersedia di etalase saat ini.</p>
@endforelse
        </div>
      </section>
    </div>
  </main>

  <footer class="mrz-card border-x-0 border-b-0 mt-auto">
    <div class="max-w-[1280px] mx-auto px-6 py-5 flex flex-wrap items-center justify-between gap-2 text-xs mrz-muted">
      <span>MRZ Store — Top-Up Instan &amp; Rekber Akun Game</span>
      <span class="font-semibold" style="color: var(--mint);">Cooling Period 3 Hari</span>
    </div>
  </footer>

@php
    $gameProductsMap = $gamesCollection->mapWithKeys(fn ($g) => [
      (string) $g->id => $g->topupProducts->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'price' => (float) $p->selling_price,
      ])->values(),
    ]);
  @endphp
  <script>
    (function () {
      const productsByGame = @json($gameProductsMap);

      const gameSelect = document.getElementById('quick-game-select');
      const packGrid = document.getElementById('quick-pack-grid');
      const productInput = document.getElementById('selected-product-id');
      const cta = document.getElementById('quick-checkout-label');
      const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

      function renderPacks(id) {
        if (!packGrid || !productInput || !cta) return;
        const list = productsByGame[String(id)] || [];
        packGrid.innerHTML = '';

        if (!list.length) {
          productInput.value = '';
          cta.textContent = 'Paket Belum Tersedia';
          packGrid.innerHTML = '<div class="col-span-full text-[11px] mrz-muted py-2">Belum ada paket top-up aktif untuk game ini.</div>';
          return;
        }

        list.forEach((p, idx) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'p-2.5 rounded-md text-left mrz-card text-xs transition cursor-pointer';
          if (idx === 0) b.style.borderColor = 'var(--primary)';
          b.innerHTML = `<div class="font-semibold truncate">${p.name}</div><div class="font-mono-code mt-0.5" style="color:var(--mint)">${rp(p.price)}</div>`;
          b.addEventListener('click', () => {
            packGrid.querySelectorAll('button').forEach((x) => (x.style.borderColor = 'var(--border)'));
            b.style.borderColor = 'var(--primary)';
            productInput.value = p.id;
            cta.textContent = `Lanjut Checkout (${rp(p.price)})`;
          });
          packGrid.appendChild(b);
        });

        productInput.value = list[0].id;
        cta.textContent = `Lanjut Checkout (${rp(list[0].price)})`;
      }

      if (gameSelect) {
        gameSelect.addEventListener('change', () => renderPacks(gameSelect.value));
        renderPacks(gameSelect.value);
      }

      document.querySelectorAll('.game-cover-card').forEach((card) => {
        card.addEventListener('click', () => {
          if (gameSelect && card.dataset.selectGame) {
            gameSelect.value = card.dataset.selectGame;
            renderPacks(gameSelect.value);
          }
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      });

      let sec = 2 * 3600 + 14 * 60 + 38;
      const timer = document.getElementById('flash-timer');
      if (timer) {
        setInterval(() => {
          if (sec > 0) sec--;
          timer.textContent = [Math.floor(sec / 3600), Math.floor((sec % 3600) / 60), sec % 60]
            .map((v) => String(v).padStart(2, '0')).join(':');
        }, 1000);
      }
    })();
  </script>
</body>
</html>