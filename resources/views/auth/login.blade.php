<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk &amp; Daftar — MRZ Store</title>
  @include('partials.mrz-theme')
  <style>
    @keyframes spinSlow {
      from { transform: translate(-50%, -50%) rotate(0deg); }
      to { transform: translate(-50%, -50%) rotate(360deg); }
    }
    .orbit-ring { animation: spinSlow 40s linear infinite; }
    .flip-scene { perspective: 1400px; }
    .flip-card {
      position: relative;
      display: grid;
      transform-style: preserve-3d;
      transition: transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .flip-scene[data-mode="register"] .flip-card { transform: rotateY(180deg); }
    .flip-face { grid-area: 1 / 1; backface-visibility: hidden; -webkit-backface-visibility: hidden; }
    .flip-back { transform: rotateY(180deg); }
  </style>
</head>
<body class="mrz-body antialiased min-h-screen overflow-x-hidden">
  @php
    $mode = (($initialMode ?? null) === 'register' || request()->routeIs('register') || old('_auth_tab') === 'register') ? 'register' : 'login';
  @endphp

  <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
    <canvas id="bgNodes" class="w-full h-full block"></canvas>
    <div class="orbit-ring fixed top-1/2 left-1/2 w-[520px] h-[520px] sm:w-[660px] sm:h-[660px] rounded-full border border-dashed mrz-border opacity-60"></div>
  </div>

  <main class="relative z-10 min-h-screen px-4 py-10 flex flex-col items-center justify-center gap-5">
    <div class="w-full max-w-md flex items-center justify-between">
      <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
        <img src="{{ asset('images/logo.png') }}" alt="MRZ Store" class="mrz-logo h-7 w-auto">
      </a>
      <button type="button" onclick="window.mrzToggleTheme()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md mrz-card text-xs font-semibold">
        <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
        <span data-theme-label>Terang</span>
      </button>
    </div>

    <div id="authScene" data-mode="{{ $mode }}" class="flip-scene w-full max-w-md">
      <div class="flip-card">
        <section class="flip-face mrz-card rounded-xl p-6 sm:p-8 flex flex-col justify-between gap-5">
          <div class="space-y-4">
            <h1 class="font-headline text-2xl font-bold">Masuk ke MRZ Store</h1>
            @if($errors->any() && $mode === 'login')
              <div class="px-3.5 py-2 rounded-md text-xs" style="background: var(--danger-soft); color: var(--danger);">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('login.post') }}" class="space-y-3.5">
              @csrf
              <input type="hidden" name="_auth_tab" value="login">
              <input type="email" name="email" value="{{ $mode === 'login' ? old('email') : '' }}" required placeholder="Email" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              <input type="password" name="password" required placeholder="Password" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              <button type="submit" class="w-full py-2.5 rounded-md mrz-btn-primary text-sm font-semibold">Masuk</button>
            </form>
          </div>
          <div class="pt-4 border-t mrz-border flex justify-between text-xs mrz-muted">
            <a href="{{ route('home') }}" class="hover:underline">← Beranda</a>
            <button type="button" data-flip="register" class="font-semibold" style="color: var(--mint);">Daftar ↻</button>
          </div>
        </section>

        <section class="flip-face flip-back mrz-card rounded-xl p-6 sm:p-8 flex flex-col justify-between gap-5">
          <div class="space-y-4">
            <h1 class="font-headline text-2xl font-bold">Buat Akun Rekber</h1>
            @if($errors->any() && $mode === 'register')
              <div class="px-3.5 py-2 rounded-md text-xs" style="background: var(--danger-soft); color: var(--danger);">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('register.post') }}" class="space-y-3">
              @csrf
              <input type="hidden" name="_auth_tab" value="register">
              <input type="text" name="name" value="{{ $mode === 'register' ? old('name') : '' }}" required placeholder="Nama Lengkap" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              <input type="email" name="email" value="{{ $mode === 'register' ? old('email') : '' }}" required placeholder="Email" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              <div class="space-y-1">
  <label for="register_phone" class="block text-xs font-semibold">No. WhatsApp / HP</label>
  <input id="register_phone" type="tel" name="phone" value="{{ old('phone') }}" required
         placeholder="0812xxxxxxxx"
         class="w-full px-3 py-2 rounded-md mrz-input text-xs">
</div>
              <input type="password" name="password" required placeholder="Password" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              <input type="password" name="password_confirmation" required placeholder="Ulangi Password" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
              <button type="submit" class="w-full py-2.5 rounded-md mrz-btn-mint text-sm font-semibold">Daftar Sekarang</button>
            </form>
          </div>
          <div class="pt-4 border-t mrz-border flex justify-between text-xs mrz-muted">
            <a href="{{ route('home') }}" class="hover:underline">← Beranda</a>
            <button type="button" data-flip="login" class="font-semibold" style="color: var(--primary-text);">Masuk ↻</button>
          </div>
        </section>
      </div>
    </div>
  </main>

  <script>
    (function () {
      const scene = document.getElementById('authScene');
      document.querySelectorAll('[data-flip]').forEach((b) => {
        b.addEventListener('click', () => {
          const target = b.dataset.flip;
          scene.dataset.mode = target;
          history.replaceState({}, '', target === 'register' ? '{{ route('register') }}' : '{{ route('login') }}');
        });
      });
      const c = document.getElementById('bgNodes');
      const ctx = c.getContext('2d');
      let w = (c.width = innerWidth);
      let h = (c.height = innerHeight);
      addEventListener('resize', () => { w = c.width = innerWidth; h = c.height = innerHeight; });
      const pts = Array.from({ length: 28 }, () => ({
        x: Math.random() * w, y: Math.random() * h,
        vx: (Math.random() - 0.5) * 0.35, vy: (Math.random() - 0.5) * 0.35,
      }));
      (function loop() {
        ctx.clearRect(0, 0, w, h);
        const light = document.documentElement.dataset.theme === 'light';
        ctx.fillStyle = light ? 'rgba(79,70,229,0.28)' : 'rgba(199,210,254,0.28)';
        ctx.strokeStyle = light ? 'rgba(79,70,229,0.11)' : 'rgba(99,102,241,0.14)';
        pts.forEach((p, i) => {
          p.x += p.vx; p.y += p.vy;
          if (p.x < 0 || p.x > w) p.vx *= -1;
          if (p.y < 0 || p.y > h) p.vy *= -1;
          ctx.beginPath(); ctx.arc(p.x, p.y, 1.8, 0, Math.PI * 2); ctx.fill();
          for (let j = i + 1; j < pts.length; j++) {
            if (Math.hypot(p.x - pts[j].x, p.y - pts[j].y) < 140) {
              ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(pts[j].x, pts[j].y); ctx.stroke();
            }
          }
        });
        requestAnimationFrame(loop);
      })();
    })();
  </script>
</body>
</html>