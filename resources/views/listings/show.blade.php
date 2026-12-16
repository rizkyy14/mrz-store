<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ isset($listing) ? $listing->title . ' — ' : '' }}Etalase Akun — MRZ Store</title>
  @include('partials.mrz-theme')
</head>
<body class="mrz-body antialiased min-h-screen flex flex-col">
  @include('partials.mrz-covers')
  @php
    $csrfToken = csrf_token();
    $pool = isset($listings) ? collect($listings) : (isset($listing) ? collect([$listing]) : collect());
    $serialized = $pool->map(function ($i) {
      $gameName = $i->game->name ?? 'Game';
      $shots = mrzResolveScreenshots($i);
      return [
        'title' => $i->title,
        'game' => $gameName,
        'slug' => \Illuminate\Support\Str::slug($gameName),
        'desc' => $i->description ?? '',
        'seller' => '@' . ($i->seller->username ?? $i->seller->name ?? 'seller'),
        'price' => (float) $i->price,
        'status' => $i->status,
        'detailUrl' => route('listings.show', $i->code),
        'notifyUrl' => route('listings.notify_seller', $i->id),
        'checkoutUrl' => route('escrow.checkout', $i->id),
        'status' => $i->status,
        'thumb' => $shots[0],
        'shotCount' => count($shots),
        'fallback' => mrzFallbackByGame($gameName),
      ];
    })->values();
  @endphp

  <header class="sticky top-0 z-30 mrz-card border-x-0 border-t-0">
    <div class="max-w-[1280px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
      <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
        <img src="{{ asset('images/logo.png') }}" alt="MRZ Store" class="mrz-logo h-7 w-auto">
      </a>

      <div class="hidden md:flex items-center gap-2">
        <button type="button" onclick="window.mrzToggleTheme()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold">
          <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
          <span data-theme-label>Terang</span>
        </button>
        <a href="{{ route('listings.create') }}" class="px-3.5 py-1.5 rounded-md mrz-btn-primary text-xs font-semibold">+ Jual Akun</a>
        <a href="{{ route('listings.index') }}" class="px-3.5 py-1.5 rounded-md mrz-soft text-xs font-semibold">Etalase</a>
        <a href="{{ route('home') }}" class="px-3.5 py-1.5 rounded-md mrz-soft text-xs font-semibold">← Beranda</a>
      </div>

      <div class="flex md:hidden items-center gap-1.5">
        <button type="button" onclick="window.mrzToggleTheme()" aria-label="Ganti tema" class="inline-flex items-center justify-center w-9 h-9 rounded-md mrz-soft">
          <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
        </button>
        <button type="button" data-menu-toggle="listingMobileNav" aria-label="Buka menu" class="inline-flex items-center justify-center w-9 h-9 rounded-md mrz-soft">
          <span class="material-symbols-outlined text-[20px]">menu</span>
        </button>
      </div>
    </div>

    <nav id="listingMobileNav" hidden class="md:hidden border-t mrz-border px-4 py-3 grid grid-cols-3 gap-2 text-xs font-semibold">
      <a href="{{ route('home') }}" class="px-2.5 py-2.5 rounded-md mrz-soft text-center">Beranda</a>
      <a href="{{ route('listings.index') }}" class="px-2.5 py-2.5 rounded-md mrz-soft text-center">Etalase</a>
      <a href="{{ route('listings.create') }}" class="px-2.5 py-2.5 rounded-md mrz-btn-primary text-center">+ Jual</a>
    </nav>
  </header>

  <main class="flex-1 max-w-[1280px] w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
    @if(isset($listing))
      @php
        $detailShots = mrzResolveScreenshots($listing);
        $detailFallback = mrzFallbackByGame($listing->game->name ?? '');
        $detailSpecs = is_array($listing->specs ?? null) ? $listing->specs : [];
      @endphp
      <section class="mrz-card rounded-xl p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
        <div class="lg:col-span-6 space-y-3">
          <button type="button" id="openLightboxBtn" class="block w-full overflow-hidden rounded-lg border mrz-border">
            <img id="activeShot" src="{{ $detailShots[0] }}" onerror="this.onerror=null;this.src='{{ $detailFallback }}';" alt="Screenshot {{ $listing->title }}" class="w-full h-56 sm:h-80 object-cover">
          </button>
          <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
            @foreach($detailShots as $idx => $shotUrl)
              <button type="button" data-shot="{{ $shotUrl }}" class="shot-thumb overflow-hidden rounded-md border {{ $idx === 0 ? 'border-indigo-400' : 'mrz-border' }}">
                <img src="{{ $shotUrl }}" onerror="this.onerror=null;this.src='{{ $detailFallback }}';" alt="SS {{ $idx + 1 }}" class="w-full h-16 object-cover">
              </button>
            @endforeach
          </div>
        </div>

        <div class="lg:col-span-6 flex flex-col justify-between gap-5">
          <div class="space-y-3">
            <div class="text-xs font-semibold" style="color: var(--primary-text);">
              {{ $listing->game->name ?? 'Game' }} · <span class="font-mono-code">{{ $listing->code }}</span>
              @if(!empty($listing->login_method))
                · <span>{{ $listing->login_method }}</span>
              @endif
            </div>
            <h1 class="font-headline text-xl sm:text-3xl font-bold">{{ $listing->title }}</h1>
            <p class="text-xs sm:text-sm mrz-muted whitespace-pre-line">{{ $listing->description }}</p>

            @if(count($detailSpecs))
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                @foreach($detailSpecs as $specKey => $specVal)
                  <div class="mrz-soft rounded-md px-3 py-2">
                    <div class="text-[11px] mrz-muted">{{ $specKey }}</div>
                    <div class="text-xs font-semibold">{{ $specVal }}</div>
                  </div>
                @endforeach
              </div>
            @endif

            <p class="font-mono-code text-xs" style="color: var(--mint);">
              Penjual: {{ '@' . ($listing->seller->username ?? $listing->seller->name ?? '-') }} · {{ count($detailShots) }} foto
            </p>
          </div>

          <div class="pt-4 border-t mrz-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <div class="text-xs mrz-muted">Harga Akun</div>
              <div class="font-mono-code text-xl sm:text-2xl font-bold" style="color: var(--mint);">Rp {{ number_format($listing->price, 0, ',', '.') }}</div>
            </div>
            @if($listing->status === 'available')
              @auth
                @if((int) $listing->seller_id === (int) auth()->id())
                  <span class="px-4 py-2.5 rounded-md mrz-soft text-xs font-semibold">Iklan Akun Anda</span>
                @else
                  <form method="POST" action="{{ route('listings.notify_seller', $listing->id) }}" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-md mrz-btn-mint text-sm font-semibold cursor-pointer">
                      <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                      <span>Beritahu Penjual</span>
                    </button>
                  </form>
                @endif
              @else
                <a href="{{ route('login') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-md mrz-btn-mint text-sm font-semibold text-center">
                  Login untuk Beritahu Penjual
                </a>
              @endauth
            @elseif($listing->status === 'in_escrow')
              <span class="px-4 py-2.5 rounded-md text-xs font-semibold" style="background: rgba(251,191,36,0.16); color: var(--gold);">
                Sedang Dalam Proses Rekber
              </span>
            @else
              <span class="px-4 py-2.5 rounded-md text-xs font-semibold" style="background: var(--danger-soft); color: var(--danger);">
                Akun Sudah Terjual
              </span>
            @endif
          </div>
        </div>
      </section>
    @endif

    <div class="mrz-card rounded-lg p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <input id="searchBox" type="search" placeholder="Cari akun atau game..." class="px-3.5 py-2 rounded-md mrz-input text-sm w-full sm:w-72">
      <div class="flex flex-wrap gap-2" id="filterRow">
        <button type="button" data-f="all" class="px-3 py-1.5 rounded-full text-xs font-semibold mrz-btn-primary">Semua</button>
        @foreach($serialized->pluck('game', 'slug')->unique() as $slug => $label)
          <button type="button" data-f="{{ $slug }}" class="px-3 py-1.5 rounded-full text-xs font-semibold mrz-soft">{{ $label }}</button>
        @endforeach
      </div>
    </div>

    <div id="grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"></div>
  </main>

  <div id="shotLightbox" hidden class="fixed inset-0 z-50 bg-black/80 p-4 flex items-center justify-center">
    <button type="button" id="closeLightboxBtn" class="absolute top-4 right-4 px-3 py-1.5 rounded-md mrz-card text-xs font-semibold">Tutup ✕</button>
    <img id="lightboxImg" src="" alt="Preview penuh screenshot akun" class="max-w-full max-h-[88vh] rounded-lg object-contain">
  </div>

  <script>
    (function () {
      const activeShot = document.getElementById('activeShot');
      const lightbox = document.getElementById('shotLightbox');
      const lightboxImg = document.getElementById('lightboxImg');
      document.querySelectorAll('.shot-thumb').forEach((btn) => {
        btn.addEventListener('click', () => {
          activeShot.src = btn.dataset.shot;
          document.querySelectorAll('.shot-thumb').forEach((b) => b.classList.remove('border-indigo-400'));
          btn.classList.add('border-indigo-400');
        });
      });
      document.getElementById('openLightboxBtn')?.addEventListener('click', () => {
        lightboxImg.src = activeShot.src;
        lightbox.hidden = false;
      });
      document.getElementById('closeLightboxBtn')?.addEventListener('click', () => {
        lightbox.hidden = true;
      });

      const data = @json($serialized);
      const token = @json($csrfToken);
      const grid = document.getElementById('grid');
      let filter = 'all';
      let q = '';
      const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

      function draw() {
        const list = data.filter((x) =>
          (filter === 'all' || x.slug === filter) &&
          (!q || x.title.toLowerCase().includes(q) || x.desc.toLowerCase().includes(q) || x.game.toLowerCase().includes(q))
        );
        grid.innerHTML = list.map((x) => `
          <article class="mrz-card rounded-lg overflow-hidden flex flex-col justify-between">
            <div>
              <a href="${x.detailUrl}" class="block relative">
                <img src="${x.thumb}" onerror="this.onerror=null;this.src='${x.fallback}';" alt="${x.title}" class="w-full h-40 object-cover">
                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-sm bg-black/65 text-white font-mono-code text-[11px]">${x.shotCount} SS</span>
              </a>
              <div class="p-4 sm:p-5 space-y-1.5">
                <div class="text-xs font-semibold" style="color:var(--primary-text)">${x.game}</div>
                <a href="${x.detailUrl}" class="block font-headline text-sm sm:text-base font-semibold hover:underline">${x.title}</a>
                <p class="text-xs mrz-muted line-clamp-2">${x.desc}</p>
                <div class="font-mono-code text-xs mrz-muted">${x.seller}</div>
              </div>
            </div>
            <div class="px-4 sm:px-5 py-3.5 border-t mrz-border flex flex-wrap items-center justify-between gap-2">
              <span class="font-mono-code text-sm font-semibold" style="color:var(--mint)">${rp(x.price)}</span>
              <div class="flex items-center gap-1.5">
                <a href="${x.detailUrl}" class="px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold">Lihat SS</a>
                ${x.status === 'available' ? `
                  <form method="POST" action="${x.checkoutUrl}">
                    <input type="hidden" name="_token" value="${token}">
                    <button type="submit" class="px-3 py-1.5 rounded-md mrz-btn-primary text-xs font-semibold cursor-pointer">Checkout</button>
                  </form>
                ` : `
                  <span class="px-3 py-1.5 rounded-md text-xs font-semibold" style="background:rgba(251,191,36,0.16); color:var(--gold);">Dalam Rekber</span>
                `}
              </div>
            </div>
          </article>
        `).join('');
      }
      document.getElementById('searchBox').addEventListener('input', (e) => { q = e.target.value.toLowerCase(); draw(); });
      document.querySelectorAll('#filterRow button').forEach((b) => {
        b.addEventListener('click', () => {
          filter = b.dataset.f;
          document.querySelectorAll('#filterRow button').forEach((x) => {
            x.className = 'px-3 py-1.5 rounded-full text-xs font-semibold mrz-soft';
          });
          b.className = 'px-3 py-1.5 rounded-full text-xs font-semibold mrz-btn-primary';
          draw();
        });
      });
      draw();
    })();
  </script>
</body>
</html>