<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jual Akun — MRZ Store</title>
  @include('partials.mrz-theme')
</head>
<body class="mrz-body antialiased min-h-screen flex flex-col">
  <header class="mrz-card border-x-0 border-t-0">
    <div class="max-w-3xl mx-auto px-6 h-16 flex items-center justify-between">
      <a href="{{ route('home') }}" class="font-headline text-lg font-bold">MRZ Store</a>
      <button type="button" onclick="window.mrzToggleTheme()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md mrz-soft text-xs font-semibold">
        <span data-theme-icon class="material-symbols-outlined text-[16px]">light_mode</span>
        <span data-theme-label>Terang</span>
      </button>
    </div>
  </header>

  <main class="flex-1 max-w-2xl w-full mx-auto px-6 py-10">
    <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="mrz-card rounded-xl p-6 sm:p-8 space-y-4">
  @csrf
  <h1 class="font-headline text-2xl font-bold">Pasang Akun di Etalase</h1>
  @if($errors->any())
    <div class="px-3.5 py-2.5 rounded-md text-xs" style="background: var(--danger-soft); color: var(--danger);">{{ $errors->first() }}</div>
  @endif
  <select name="game_id" required class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
    @foreach(($games ?? []) as $g)
      <option value="{{ $g->id }}">{{ $g->name }}</option>
    @endforeach
  </select>
  <input type="text" name="title" value="{{ old('title') }}" required placeholder="Judul akun (mis. eFootball Div 1 Single Bind)" class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">
  <input type="number" name="price" value="{{ old('price') }}" min="10000" required placeholder="Harga (Rp)" class="w-full px-3.5 py-2.5 rounded-md mrz-input font-mono-code text-sm">
  <textarea name="description" rows="4" required placeholder="Detail skin, rank, status bind, dan kelengkapan email..." class="w-full px-3.5 py-2.5 rounded-md mrz-input text-sm">{{ old('description') }}</textarea>

  <div>
  <label for="login_method" class="block text-xs font-semibold mb-1.5">Metode Login / Bind</label>
  <input
    id="login_method"
    type="text"
    name="login_method"
    value="{{ old('login_method', 'Akun Google') }}"
    required
    placeholder="Contoh: Google / Moonton / Konami ID"
    class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs"
  >
</div>

  <div class="space-y-2">
    <label for="screenshots" class="block text-xs font-semibold">Screenshot Akun (maks. 8 foto, JPG/PNG/WEBP)</label>
    <input id="screenshots" type="file" name="screenshots[]" accept="image/png,image/jpeg,image/webp" multiple class="w-full px-3 py-2 rounded-md mrz-input text-xs">
    <div id="ssPreview" class="grid grid-cols-3 sm:grid-cols-4 gap-2"></div>
  </div>

  <div class="flex items-center justify-between pt-2">
    <a href="{{ route('listings.index') }}" class="text-xs mrz-muted hover:underline">← Etalase</a>
    <button type="submit" class="px-5 py-2.5 rounded-md mrz-btn-primary text-sm font-semibold">Terbitkan Listing</button>
  </div>
</form>

<script>
  document.getElementById('screenshots')?.addEventListener('change', (e) => {
    const box = document.getElementById('ssPreview');
    box.innerHTML = '';
    Array.from(e.target.files).slice(0, 8).forEach((file) => {
      const img = document.createElement('img');
      img.src = URL.createObjectURL(file);
      img.className = 'w-full h-20 object-cover rounded-md border mrz-border';
      box.appendChild(img);
    });
  });
</script>
  </main>
</body>
</html>