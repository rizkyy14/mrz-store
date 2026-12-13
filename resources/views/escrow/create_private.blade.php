<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buat Room Private Rekber — MRZ Store</title>
  @include('partials.mrz-theme')
</head>
<body class="min-h-screen antialiased">
  <main class="max-w-2xl mx-auto px-4 py-8 sm:py-12">
    <div class="flex items-center justify-between gap-3 mb-6">
      <div>
        <p class="text-[11px] uppercase tracking-wider mrz-muted font-semibold">Private Escrow</p>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight mt-0.5">Buat Room Private Rekber</h1>
      </div>
      <a href="{{ route('member.dashboard') }}" class="px-3.5 py-2 rounded-lg mrz-soft text-xs font-semibold">
        Kembali ke Dashboard
      </a>
    </div>

    @if ($errors->any())
      <div class="mb-5 p-3.5 rounded-xl border border-rose-500/40 bg-rose-500/10 text-rose-200 text-xs space-y-1">
        @foreach ($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    @if (session('error'))
      <div class="mb-5 p-3.5 rounded-xl border border-rose-500/40 bg-rose-500/10 text-rose-200 text-xs">
        {{ session('error') }}
      </div>
    @endif

    @php
      $gameList = $games ?? \App\Models\Game::where('is_active', true)->orderBy('name')->get();
    @endphp

    <form method="POST" action="{{ route('escrow.private.store') }}" class="mrz-card rounded-2xl p-5 sm:p-6 space-y-4">
      @csrf

      <div>
        <label for="game_id" class="block text-xs font-semibold mb-1.5">Game</label>
        <select id="game_id" name="game_id" required class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs">
          @foreach ($gameList as $game)
            <option value="{{ $game->id }}" @selected(old('game_id') == $game->id)>{{ $game->name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label for="title" class="block text-xs font-semibold mb-1.5">Judul Akun / Transaksi</label>
        <input
          id="title"
          type="text"
          name="title"
          value="{{ old('title') }}"
          required
          placeholder="Contoh: Akun FF Old Vault 350+ Bind Google"
          class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs"
        >
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label for="price" class="block text-xs font-semibold mb-1.5">Harga Kesepakatan (Rp)</label>
          <input
            id="price"
            type="number"
            name="price"
            value="{{ old('price') }}"
            min="10000"
            required
            placeholder="250000"
            class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs"
          >
        </div>

        <div>
          <label for="login_method" class="block text-xs font-semibold mb-1.5">Metode Login / Bind</label>
          <input
            id="login_method"
            type="text"
            name="login_method"
            value="{{ old('login_method', 'Akun Google') }}"
            placeholder="Google / Moonton / FB"
            class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs"
          >
        </div>
      </div>

      <div>
        <label for="notes" class="block text-xs font-semibold mb-1.5">Catatan Bind &amp; Ketentuan</label>
        <textarea
          id="notes"
          name="notes"
          rows="3"
          placeholder="Tulis status email pemulihan, garansi, atau detail serah terima..."
          class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs"
        >{{ old('notes') }}</textarea>
      </div>

      <div class="pt-2 flex items-center justify-end gap-2">
        <a href="{{ route('member.dashboard') }}" class="px-4 py-2.5 rounded-lg mrz-soft text-xs font-semibold">
          Batal
        </a>
        <button type="submit" class="px-5 py-2.5 rounded-lg mrz-btn-mint text-xs font-bold">
          Buat Room &amp; Ambil Link Undangan
        </button>
      </div>
    </form>
  </main>
</body>
</html>