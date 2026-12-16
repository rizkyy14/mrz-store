<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal — MRZ Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.mrz-theme')
</head>
<body class="min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md mrz-card rounded-2xl p-6 sm:p-8 shadow-2xl space-y-6">
        <div class="flex items-center justify-between border-b mrz-border pb-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="MRZ Store" class="mrz-logo h-9 w-auto object-contain">
                <div>
                    <span class="inline-block rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-amber-500/15 text-amber-300 border border-amber-400/30">
                        Restricted Access
                    </span>
                    <h1 class="font-headline text-lg font-bold mt-1">Login Administrator</h1>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-rose-500/15 border border-rose-400/40 px-4 py-3 text-xs font-semibold text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="admin_email" class="block text-xs font-semibold">Email Administrator</label>
                <input id="admin_email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="admin@mrzstore.id"
                       class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs">
            </div>

            <div class="space-y-1.5">
                <label for="admin_password" class="block text-xs font-semibold">Kata Sandi</label>
                <input id="admin_password" type="password" name="password" required
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs">
            </div>

            <label class="inline-flex items-center gap-2 text-xs mrz-muted cursor-pointer">
                <input type="checkbox" name="remember" class="rounded">
                <span>Pertahankan sesi admin</span>
            </label>

            <button type="submit"
                    class="w-full py-2.5 rounded-lg mrz-btn-primary text-xs font-bold tracking-wide transition cursor-pointer">
                Masuk ke Panel Admin
            </button>
        </form>

        <div class="pt-3 border-t mrz-border flex items-center justify-between text-[11px] mrz-muted">
            <span>Hanya untuk pengelola MRZ Store</span>
            <a href="{{ route('home') }}" class="font-semibold hover:underline">← Kembali ke Storefront</a>
        </div>
    </div>
</body>
</html>