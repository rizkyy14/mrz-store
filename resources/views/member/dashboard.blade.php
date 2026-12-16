@php
    $activeEscrows = $escrows->whereIn('status', [
        'pending_payment',
        'awaiting_verification',
        'funds_held',
        'handover',
        'cooling_period',
        'disputed',
    ]);

    $coolingEscrows = $escrows->where('status', 'cooling_period')->values();
    $coolingEscrow = $coolingEscrows->first();
    $remainingHours = $coolingEscrow && $coolingEscrow->cooling_ends_at
        ? max(0, round(now()->floatDiffInHours($coolingEscrow->cooling_ends_at, false), 1))
        : 0;

    $today = now();
    $calParam = request('cal');
    try {
        $calDate = $calParam ? \Carbon\Carbon::createFromFormat('Y-m', $calParam)->startOfMonth() : $today->copy()->startOfMonth();
    } catch (\Throwable $e) {
        $calDate = $today->copy()->startOfMonth();
    }
    $daysInMonth = $calDate->daysInMonth;
    $startWeekday = $calDate->copy()->startOfMonth()->dayOfWeekIso;
    $prevCal = $calDate->copy()->subMonth()->format('Y-m');
    $nextCal = $calDate->copy()->addMonth()->format('Y-m');

    $soldEscrows = $escrows->filter(function ($e) use ($user) {
        return $e->seller_id === $user->id && in_array($e->status, ['completed', 'cooling_period'], true);
    });

    $soldByDay = [];
    foreach ($soldEscrows as $item) {
        $soldAt = $item->completed_at ?? $item->updated_at ?? $item->created_at;
        if ($soldAt && $soldAt->format('Y-m') === $calDate->format('Y-m')) {
            $dayNum = (int) $soldAt->day;
            $soldByDay[$dayNum][] = [
                'code' => $item->trx_code,
                'title' => $item->item_title,
                'amount' => (float) ($item->seller_payout ?? $item->amount ?? 0),
                'status' => $item->status,
                'time' => $soldAt->format('d M Y H:i'),
            ];
        }
    }

    $gameList = $games ?? \App\Models\Game::where('is_active', true)->orderBy('name')->get();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — MRZ Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.mrz-theme')
    @include('partials.mrz-covers')
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 100vh;
            background: var(--mrz-bg, #0B1117);
            color: var(--mrz-text, #F1F5F9);
        }
        .member-ink {
            color: var(--mrz-text, #F8FAFC);
        }
        .member-subtext {
            color: #CBD5E1;
        }
        .member-accent-text {
            color: #6EE7B7;
        }
        .font-editorial {
            font-weight: 800;
            letter-spacing: -0.025em;
        }
        .bento-card {
            border-radius: 22px;
            transition: transform 0.22s ease, border-color 0.22s ease;
        }
        .bento-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="w-full min-h-screen antialiased member-ink">

<div class="w-full min-h-screen mrz-card p-3 md:p-5 flex flex-col md:flex-row gap-4">

    {{-- SIDEBAR IKON RAMPING --}}
    <aside class="w-full md:w-[68px] shrink-0 mrz-soft rounded-[22px] py-3 px-4 md:py-5 md:px-0 flex md:flex-col items-center justify-between gap-4">
        <a href="{{ route('home') }}" title="Beranda MRZ Store"
           class="flex items-center gap-2 shrink-0">
            <img src="{{ asset('images/logo.png') }}" alt="MRZ Store" class="mrz-logo h-9 w-auto object-contain">
        </a>

        <nav class="flex md:flex-col items-center gap-2">
            <button type="button" data-tab-btn="overview" onclick="switchTab('overview')" title="Ringkasan"
                    class="tab-nav w-10 h-10 rounded-full flex items-center justify-center transition mrz-btn-mint shadow cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
            </button>
            <button type="button" data-tab-btn="profile" onclick="switchTab('profile')" title="Profil & Withdraw"
                    class="tab-nav w-10 h-10 rounded-full flex items-center justify-center transition member-subtext hover:bg-white/10 hover:text-white cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.1a7.5 7.5 0 0 1 15 0"/></svg>
            </button>
            <button type="button" data-tab-btn="library" onclick="switchTab('library')" title="Iklan Akun & Riwayat"
                    class="tab-nav w-10 h-10 rounded-full flex items-center justify-center transition member-subtext hover:bg-white/10 hover:text-white cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6.5h6.5v6.5H4V6.5Zm9.5 0H20v6.5h-6.5V6.5ZM4 16h6.5v4H4v-4Zm9.5 0H20v4h-6.5v-4Z"/></svg>
            </button>
            <button type="button" onclick="openPrivateModal()" title="Buat Room Private Rekber"
                    class="w-10 h-10 rounded-full flex items-center justify-center transition member-subtext hover:bg-white/10 hover:text-white cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7a4.5 4.5 0 1 0-9 0v3.5m-1.5 0h12A1.5 1.5 0 0 1 19.5 12v7.5A1.5 1.5 0 0 1 18 21H6a1.5 1.5 0 0 1-1.5-1.5V12A1.5 1.5 0 0 1 6 10.5Z"/></svg>
            </button>
            <a href="{{ route('listings.create') }}" title="Jual Akun Game"
               class="w-10 h-10 rounded-full flex items-center justify-center transition member-subtext hover:bg-white/10 hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            </a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button type="submit" title="Logout Akun"
                    class="px-3 py-2 md:px-2 md:py-2 rounded-xl flex items-center justify-center gap-1.5 text-[11px] font-bold bg-rose-500/15 text-rose-200 border border-rose-400/30 hover:bg-rose-500/25 transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                <span class="md:hidden">Logout</span>
            </button>
        </form>
    </aside>

    {{-- KONTEN UTAMA --}}
    <main class="flex-1 min-w-0">
        @if (session('success'))
            <div class="mb-3 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 px-4 py-3 text-xs font-semibold text-emerald-100">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error') || $errors->any())
            <div class="mb-3 rounded-2xl bg-rose-500/20 border border-rose-400/40 px-4 py-3 text-xs font-semibold text-rose-100">
                {{ session('error') ?? $errors->first() }}
            </div>
        @endif

        {{-- TAB 1: RINGKASAN BENTO --}}
        <section id="tab-overview" class="tab-panel grid grid-cols-1 xl:grid-cols-12 gap-4">
            <div class="xl:col-span-8 flex flex-col gap-4">
                {{-- Hero Banner --}}
                <div class="relative overflow-hidden rounded-[24px] mrz-soft p-7 md:p-8">
                    <div class="absolute -right-10 -top-10 w-52 h-52 rounded-full bg-emerald-400/10 blur-2xl pointer-events-none"></div>
                    <p class="text-[11px] uppercase tracking-[0.16em] member-subtext font-semibold">MRZ Store Seller Hub</p>
                    <h1 class="font-editorial member-ink text-4xl md:text-5xl leading-[1.05] mt-2">
                        Trade safer <span class="italic member-accent-text">together</span>
                    </h1>
                    <p class="text-xs member-subtext mt-2.5 max-w-md leading-relaxed">
                        Halo, <strong class="member-ink">{{ $user->name }}</strong>. Saldo penjualan tersedia sebesar
                        <strong class="member-ink">Rp{{ number_format($user->balance, 0, ',', '.') }}</strong>, siap ditarik kapan saja.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <button type="button" onclick="openPrivateModal()"
                                class="rounded-full mrz-btn-mint px-4 py-2 text-xs font-bold transition cursor-pointer">
                            + Private Rekber
                        </button>
                        <a href="{{ route('listings.create') }}"
                           class="rounded-full mrz-card member-ink px-4 py-2 text-xs font-semibold hover:opacity-90 transition">
                            Pasang Iklan Akun
                        </a>
                    </div>
                </div>

                {{-- Notifikasi Minat Pembeli Masuk (Real-Time) --}}
                @if(isset($inquiries) && $inquiries->count())
                    <div class="bento-card mrz-card p-5 space-y-3" style="border-color: var(--mint);">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full animate-ping" style="background: var(--mint);"></span>
                                <span class="text-xs font-extrabold member-ink">Pembeli Tertarik ({{ $inquiries->count() }})</span>
                            </div>
                            <span class="text-[11px] member-subtext">Hubungi WA pembeli lalu buat Room Rekber</span>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($inquiries as $inq)
                                @php
                                    $rawWa = preg_replace('/[^0-9]/', '', (string) ($inq->buyer_whatsapp ?: $inq->buyer->phone ?? ''));
                                    if (str_starts_with($rawWa, '0')) {
                                        $rawWa = '62' . substr($rawWa, 1);
                                    }
                                    $waMsg = rawurlencode("Halo {$inq->buyer->name}, saya penjual akun \"{$inq->listing->title}\" ({$inq->listing->code}) di MRZ Store. Apakah masih berminat lanjut transaksi via Rekber MRZ Store?");
                                @endphp
                                <div class="rounded-2xl mrz-soft p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="space-y-0.5 min-w-0">
                                        <div class="text-xs font-bold member-ink">
                                            {{ $inq->buyer->name }} <span class="font-mono-code member-subtext">({{ '@' . ($inq->buyer->username ?? 'buyer') }})</span>
                                        </div>
                                        <div class="text-[11px] member-subtext truncate">
                                            Tertarik: <strong class="member-ink">{{ $inq->listing->title }}</strong> · Rp{{ number_format($inq->listing->price, 0, ',', '.') }}
                                        </div>
                                        <div class="font-mono-code text-[11px]" style="color: var(--mint);">
                                            WA: {{ $inq->buyer_whatsapp ?: ($inq->buyer->phone ?? 'Belum dicantumkan') }} · {{ $inq->created_at->diffForHumans() }}
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        @if($rawWa !== '')
                                            <a href="https://wa.me/{{ $rawWa }}?text={{ $waMsg }}" target="_blank" rel="noopener"
                                               class="px-3 py-1.5 rounded-full mrz-btn-mint text-[11px] font-bold">
                                                Chat WA Pembeli ↗
                                            </a>
                                        @endif
                                        <button type="button" onclick="openPrivateModal({{ json_encode($inq->listing->title . ' (' . $inq->listing->code . ')') }}, {{ (float) $inq->listing->price }})"
                                                class="px-3 py-1.5 rounded-full mrz-btn-primary text-[11px] font-bold cursor-pointer">
                                            + Buat Room Rekber
                                        </button>
                                        <form method="POST" action="{{ route('seller.inquiry.dismiss', $inq->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-full mrz-card text-[11px] member-subtext cursor-pointer">
                                                Selesai
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Baris Tengah: Transaksi Rekber Aktif & Timer Cooling Period --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bento-card mrz-card p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold member-ink">Rekber Penjualan Aktif</span>
                            <span class="rounded-full mrz-soft member-accent-text px-2.5 py-0.5 text-[11px] font-bold">{{ $activeEscrows->count() }}</span>
                        </div>
                        <div class="mt-4 space-y-2.5">
                            @forelse ($activeEscrows as $escrow)
                                @php
                                    $statusInfo = match ($escrow->status) {
                                        'pending_payment' => ['label' => 'Menunggu Pembeli Transfer', 'color' => 'var(--primary-text)'],
                                        'awaiting_verification' => ['label' => 'Sudah Ditransfer · Dicek Admin', 'color' => 'var(--gold)'],
                                        'funds_held' => ['label' => 'Dana Terverifikasi · Kirim Data Akun', 'color' => '#6EE7B7'],
                                        'handover' => ['label' => 'Akun Terkirim · Menunggu Pembeli', 'color' => '#6EE7B7'],
                                        'cooling_period' => ['label' => 'Cooling Period 3 Hari', 'color' => 'var(--gold)'],
                                        'disputed' => ['label' => 'Dalam Sengketa · Mediasi Admin', 'color' => 'var(--danger)'],
                                        default => ['label' => strtoupper(str_replace('_', ' ', $escrow->status)), 'color' => '#CBD5E1'],
                                    };
                                @endphp
                                <a href="{{ route('escrow.room', $escrow->trx_code) }}"
                                   class="flex items-center gap-3 rounded-2xl mrz-soft p-2.5 hover:opacity-90 transition">
                                    <div class="w-9 h-9 rounded-full mrz-btn-mint text-xs font-bold flex items-center justify-center shrink-0">
                                        JL
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold member-ink truncate">{{ $escrow->item_title }}</p>
                                        <p class="text-[11px] member-subtext">Penjualan • {{ $escrow->trx_code }}</p>
                                        <p class="text-[11px] font-semibold mt-0.5" style="color: {{ $statusInfo['color'] }};">{{ $statusInfo['label'] }}</p>
                                    </div>
                                </a>
                            @empty
                                <p class="text-xs member-subtext py-5 text-center">Belum ada transaksi rekber berjalan.</p>
                            @endforelse
                        </div>
                    </div>
{{-- 
                    <div class="bento-card mrz-card p-5 flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold member-ink">Hari Tenang (Cooling Period)</span>
                            <span class="text-[11px] member-subtext">3 Hari / 72 Jam</span>
                        </div>
                        @if ($coolingEscrows->isNotEmpty())
                            @php
                                $endsAt = $coolingEscrow->cooling_ends_at;
                                $remMins = $endsAt ? max(0, (int) now()->diffInMinutes($endsAt, false)) : 0;
                                $remDays = intdiv($remMins, 1440);
                                $remHrs = intdiv($remMins % 1440, 60);
                                $pct = min(100, max(8, round(((72 - $remainingHours) / 72) * 100)));
                            @endphp
                            <div class="my-3">
                                <p class="text-3xl font-extrabold tracking-tight member-ink">
                                    {{ $remDays }}h {{ $remHrs }}j
                                    <span class="text-xs font-semibold member-subtext">({{ number_format($remainingHours, 1, ',', '.') }} jam)</span>
                                </p>
                                <p class="text-[11px] member-subtext mt-1">
                                    Cair otomatis: <strong class="member-ink">{{ $endsAt ? $endsAt->format('d M Y, H:i') . ' WIB' : '-' }}</strong>
                                </p>
                            </div>
                            <div class="space-y-1.5 mb-3">
                                @foreach ($coolingEscrows as $ce)
                                    @php
                                        $ceHours = $ce->cooling_ends_at ? max(0, round(now()->floatDiffInHours($ce->cooling_ends_at, false), 1)) : 0;
                                    @endphp
                                    <a href="{{ route('escrow.room', $ce->trx_code) }}" class="flex items-center justify-between rounded-xl mrz-soft px-3 py-1.5 text-[11px] hover:opacity-90">
                                        <span class="truncate font-semibold member-ink">{{ $ce->trx_code }} · {{ $ce->item_title }}</span>
                                        <span class="shrink-0 font-mono-code font-bold member-accent-text ml-2">Sisa {{ number_format($ceHours, 1, ',', '.') }}j</span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="w-full h-2.5 rounded-full mrz-soft overflow-hidden">
                                <div class="h-full rounded-full bg-emerald-400" style="width: {{ $pct }}%"></div>
                            </div>
                        @else
                            <div class="my-3">
                                <p class="text-3xl font-extrabold tracking-tight member-ink">0h 0j</p>
                                <p class="text-[11px] member-subtext mt-1">Tidak ada penjualan dalam masa hari tenang 3 hari.</p>
                            </div>
                            <div class="w-full h-2.5 rounded-full mrz-soft overflow-hidden">
                                <div class="h-full rounded-full bg-emerald-400" style="width: 0%"></div>
                            </div>
                        @endif
                    </div> --}}
                </div>

                {{-- Baris Bawah: Statistik Seller & Kartu Saldo --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="bento-card mrz-card md:col-span-7 p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold member-ink">Statistik Penjual</span>
                            <span class="text-[11px] member-subtext">Ringkasan</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 mt-4">
                            <div>
                                <p class="text-2xl font-extrabold member-ink">{{ $myListings->count() }}</p>
                                <p class="text-[11px] member-subtext">Iklan Akun</p>
                            </div>
                            <div>
                                <p class="text-2xl font-extrabold member-ink">{{ $escrows->where('status', 'completed')->count() }}</p>
                                <p class="text-[11px] member-subtext">Akun Terjual</p>
                            </div>
                            <div>
                                <p class="text-2xl font-extrabold member-ink">{{ isset($inquiries) ? $inquiries->count() : 0 }}</p>
                                <p class="text-[11px] member-subtext">Minat Masuk</p>
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-5 rounded-[22px] mrz-soft p-5 flex flex-col justify-between">
                        <p class="text-[11px] uppercase tracking-wider member-subtext font-semibold">Saldo Penjualan</p>
                        <p class="text-2xl font-extrabold member-ink mt-2">Rp{{ number_format($user->balance, 0, ',', '.') }}</p>
                        <button type="button" onclick="switchTab('profile')"
                                class="mt-4 w-fit rounded-full mrz-btn-mint px-3.5 py-1.5 text-[11px] font-bold transition cursor-pointer">
                            Tarik Saldo &rarr;
                        </button>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Kalender & Aktivitas Penjualan --}}
            <div class="xl:col-span-4 flex flex-col gap-4">
                <div class="bento-card mrz-card p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h3 class="font-editorial member-ink text-xl">{{ $calDate->translatedFormat('F Y') }}</h3>
                            <p class="text-[10px] member-subtext">Titik hijau = tanggal akun laku terjual</p>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('member.dashboard', ['cal' => $prevCal]) }}" title="Bulan Sebelumnya"
                               class="w-7 h-7 rounded-lg mrz-soft flex items-center justify-center text-xs font-bold member-ink hover:opacity-80">&lsaquo;</a>
                            <a href="{{ route('member.dashboard') }}" title="Bulan Ini"
                               class="px-2 h-7 rounded-lg mrz-soft flex items-center justify-center text-[10px] font-semibold member-subtext hover:opacity-80">Ini</a>
                            <a href="{{ route('member.dashboard', ['cal' => $nextCal]) }}" title="Bulan Berikutnya"
                               class="w-7 h-7 rounded-lg mrz-soft flex items-center justify-center text-xs font-bold member-ink hover:opacity-80">&rsaquo;</a>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold member-subtext mb-1.5">
                        <span>S</span><span>S</span><span>R</span><span>K</span><span>J</span><span>S</span><span>M</span>
                    </div>
                    <div class="grid grid-cols-7 gap-1 text-center text-xs">
                        @for ($i = 1; $i < $startWeekday; $i++)
                            <span></span>
                        @endfor
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $isTodayCell = $calDate->isSameMonth($today) && $d === $today->day;
                                $hasSold = isset($soldByDay[$d]);
                            @endphp
                            <button type="button"
                                    onclick="showSoldOnDay({{ $d }})"
                                    class="relative h-8 flex flex-col items-center justify-center rounded-full transition cursor-pointer {{ $isTodayCell ? 'mrz-btn-mint font-bold' : ($hasSold ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-200 font-bold' : 'member-subtext hover:bg-white/5') }}">
                                <span>{{ $d }}</span>
                                @if ($hasSold)
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isTodayCell ? 'bg-slate-950' : 'bg-emerald-400' }} -mt-0.5"></span>
                                @endif
                            </button>
                        @endfor
                    </div>

                    <div id="sold-day-detail" class="mt-3 pt-3 border-t border-white/10 text-[11px] member-subtext">
                        @if (count($soldByDay) > 0)
                            Klik tanggal bertanda hijau untuk melihat akun yang laku pada tanggal tersebut ({{ collect($soldByDay)->flatten(1)->count() }} transaksi bulan ini).
                        @else
                            Belum ada akun laku pada bulan {{ $calDate->translatedFormat('F Y') }}.
                        @endif
                    </div>
                </div>

                <div class="bento-card mrz-card p-5 flex-1">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold member-ink">Aktivitas Penjualan</span>
                        <span class="text-[11px] member-subtext">Auto-Sync</span>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($escrows->take(4) as $esc)
                            <a href="{{ route('escrow.room', $esc->trx_code) }}" class="block rounded-2xl mrz-soft p-3 hover:opacity-90 transition">
                                <p class="text-xs font-bold member-ink truncate">{{ $esc->item_title }}</p>
                                <p class="text-[11px] member-subtext mt-0.5">{{ $esc->trx_code }} • Rp{{ number_format($esc->amount, 0, ',', '.') }}</p>
                            </a>
                        @empty
                            <p class="text-xs member-subtext py-6 text-center">Belum ada aktivitas penjualan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 2: PROFIL & FORM WITHDRAW --}}
        <section id="tab-profile" class="tab-panel hidden space-y-4">
            <div class="rounded-[24px] mrz-soft p-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full mrz-btn-mint font-extrabold text-xl flex items-center justify-center">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div>
                        <h2 class="text-xl font-extrabold member-ink">{{ $user->name }}</h2>
                        <p class="text-xs member-subtext">{{ '@' . $user->username }} • {{ $user->email }}</p>
                    </div>
                </div>
                <div class="rounded-2xl mrz-card px-5 py-3 text-right">
                    <p class="text-[11px] member-subtext">Saldo Tersedia</p>
                    <p class="text-2xl font-extrabold member-ink">Rp{{ number_format($user->balance, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="bento-card mrz-card lg:col-span-5 p-6">
                    <h3 class="text-sm font-extrabold member-ink mb-1">Ajukan Pencairan Saldo</h3>
                    <p class="text-xs member-subtext mb-4">Minimal penarikan Rp20.000 ke rekening bank atau e-wallet.</p>

                    <form method="POST" action="{{ route('member.withdraw') }}" class="space-y-3">
                        @csrf
                        <input type="number" name="amount" min="20000" max="{{ (int) $user->balance }}" required placeholder="Nominal (Rp)"
                               class="w-full rounded-xl mrz-input px-3.5 py-2.5 text-xs focus:outline-none">
                        <input type="text" name="bank_name" value="{{ old('bank_name', $user->bank_name) }}" required placeholder="Bank / E-Wallet (BCA, DANA, Mandiri)"
                               class="w-full rounded-xl mrz-input px-3.5 py-2.5 text-xs focus:outline-none">
                        <input type="text" name="account_number" value="{{ old('account_number', $user->account_number) }}" required placeholder="Nomor Rekening / HP"
                               class="w-full rounded-xl mrz-input px-3.5 py-2.5 text-xs focus:outline-none">
                        <input type="text" name="account_holder" value="{{ old('account_holder', $user->account_holder) }}" required placeholder="Atas Nama Pemilik"
                               class="w-full rounded-xl mrz-input px-3.5 py-2.5 text-xs focus:outline-none">
                        <button type="submit"
                                class="w-full rounded-xl mrz-btn-mint py-2.5 text-xs font-bold transition cursor-pointer">
                            Kirim Pengajuan Withdraw
                        </button>
                    </form>
                </div>

                <div class="bento-card mrz-card lg:col-span-7 p-6">
                    <h3 class="text-sm font-extrabold member-ink mb-3">Riwayat Penarikan Saldo</h3>
                    <div class="space-y-2.5">
                        @forelse ($withdrawals as $wd)
                            <div class="flex items-center justify-between rounded-2xl mrz-soft px-4 py-3 text-xs">
                                <div>
                                    <p class="font-bold member-ink">{{ $wd->wd_code }} — {{ $wd->bank_name }} ({{ $wd->account_number }})</p>
                                    <p class="text-[11px] member-subtext">{{ $wd->account_holder }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-extrabold member-ink">Rp{{ number_format($wd->amount, 0, ',', '.') }}</p>
                                    <span class="text-[10px] font-bold uppercase member-accent-text">{{ $wd->status }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs member-subtext py-8 text-center">Belum ada riwayat penarikan saldo.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 3: GRID IKLAN AKUN SAYA --}}
        <section id="tab-library" class="tab-panel hidden space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-editorial member-ink text-3xl">Iklan Akun <span class="italic member-accent-text">Saya</span></h2>
                <a href="{{ route('listings.create') }}"
                   class="rounded-full mrz-btn-mint px-4 py-2 text-xs font-bold transition">
                    + Tambah Listing
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse ($myListings as $item)
                    <a href="{{ route('listings.show', $item->code) }}" class="bento-card mrz-card overflow-hidden flex flex-col">
                        <img src="{{ mrzResolveScreenshots($item)[0] }}"
                             alt="{{ $item->title }}" class="w-full h-36 object-cover">
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider member-accent-text">{{ $item->game->name }} • {{ $item->status }}</span>
                                <h3 class="text-xs font-bold member-ink mt-1 line-clamp-2">{{ $item->title }}</h3>
                            </div>
                            <p class="text-sm font-extrabold member-ink mt-3">Rp{{ number_format($item->price, 0, ',', '.') }}</p>
                        </div>
                    </a>
                @empty
                    <div class="bento-card mrz-card md:col-span-3 p-10 text-center text-xs member-subtext">
                        Kamu belum memasang iklan akun game.
                    </div>
                @endforelse
            </div>
        </section>
    </main>
</div>

{{-- MODAL POPUP BUAT ROOM PRIVATE REKBER --}}
<div id="private-rekber-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="modal-private-title">
    <div class="w-full max-w-lg mrz-card rounded-2xl p-5 sm:p-6 shadow-2xl border border-white/10">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <p class="text-[11px] uppercase tracking-wider member-subtext font-semibold">Private Escrow</p>
                <h2 id="modal-private-title" class="text-lg font-extrabold member-ink mt-0.5">Buat Room Private Rekber</h2>
            </div>
            <button type="button" onclick="closePrivateModal()" aria-label="Tutup"
                    class="w-8 h-8 rounded-lg mrz-soft member-ink text-sm font-bold flex items-center justify-center cursor-pointer">
                &times;
            </button>
        </div>

        <form method="POST" action="{{ route('escrow.private.store') }}" class="space-y-3.5">
            @csrf

            <div>
                <label for="modal_game_id" class="block text-xs font-semibold member-ink mb-1">Game</label>
                <select id="modal_game_id" name="game_id" required class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs">
                    @foreach ($gameList as $game)
                        <option value="{{ $game->id }}" @selected(old('game_id') == $game->id)>{{ $game->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="modal_custom_title" class="block text-xs font-semibold member-ink mb-1">Judul Akun / Transaksi</label>
                <input id="modal_custom_title" type="text" name="custom_title" value="{{ old('custom_title') }}" required
                       placeholder="Contoh: Akun FF Old Vault 350+ Bind Google"
                       class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs">
            </div>

            <div>
                    <label for="modal_amount" class="block text-xs font-semibold member-ink mb-1">Harga Kesepakatan (Rp)</label>
                    <input id="modal_amount" type="number" name="amount" value="{{ old('amount') }}" min="10000" required
                           placeholder="250000"
                           class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs">
                </div>

            <div>
                <label for="modal_notes" class="block text-xs font-semibold member-ink mb-1">Catatan Bind &amp; Ketentuan</label>
                <textarea id="modal_notes" name="notes" rows="3"
                          placeholder="Tulis status email pemulihan, garansi, atau detail serah terima..."
                          class="w-full px-3.5 py-2.5 rounded-lg mrz-input text-xs">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closePrivateModal()"
                        class="px-4 py-2.5 rounded-lg mrz-soft member-ink text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-lg mrz-btn-mint text-xs font-bold cursor-pointer">
                    Buat Room &amp; Ambil Link
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function switchTab(target) {
        document.querySelectorAll('.tab-panel').forEach(el => el.classList.add('hidden'));
        document.getElementById('tab-' + target).classList.remove('hidden');

        document.querySelectorAll('.tab-nav').forEach(btn => {
            const active = btn.dataset.tabBtn === target;
            btn.classList.toggle('mrz-btn-mint', active);
            btn.classList.toggle('shadow', active);
            btn.classList.toggle('member-subtext', !active);
            btn.classList.toggle('hover:bg-white/10', !active);
            btn.classList.toggle('hover:text-white', !active);
        });
    }

    const privateModal = document.getElementById('private-rekber-modal');

    function openPrivateModal(prefillTitle = '', prefillPrice = '') {
        if (!privateModal) return;
        if (prefillTitle) {
            const titleInput = privateModal.querySelector('input[name="custom_title"], input[name="title"]');
            if (titleInput) titleInput.value = prefillTitle;
        }
        if (prefillPrice) {
            const priceInput = privateModal.querySelector('input[name="amount"], input[name="price"]');
            if (priceInput) priceInput.value = Math.round(prefillPrice);
        }
        privateModal.classList.remove('hidden');
        privateModal.classList.add('flex');
    }

    function closePrivateModal() {
        if (!privateModal) return;
        privateModal.classList.add('hidden');
        privateModal.classList.remove('flex');
    }

    privateModal?.addEventListener('click', (e) => {
        if (e.target === privateModal) closePrivateModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && privateModal && !privateModal.classList.contains('hidden')) {
            closePrivateModal();
        }
    });

    const soldByDayMap = @json($soldByDay);

    function showSoldOnDay(day) {
        const box = document.getElementById('sold-day-detail');
        if (!box) return;
        const items = soldByDayMap[day] || [];
        if (!items.length) {
            box.innerHTML = `<p class="text-[11px] member-subtext">Tidak ada penjualan akun pada tanggal ${day}.</p>`;
            return;
        }
        box.innerHTML = items.map(item => `
            <a href="/rekber/room/${item.code}" class="block rounded-xl mrz-soft p-2.5 mb-1.5 hover:opacity-90">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold member-ink truncate">${item.title}</span>
                    <span class="font-mono-code font-bold member-accent-text shrink-0">Rp${Math.round(item.amount).toLocaleString('id-ID')}</span>
                </div>
                <p class="text-[10px] member-subtext mt-0.5">${item.code} • ${item.time} (${item.status === 'completed' ? 'Selesai' : 'Masa Tenang'})</p>
            </a>
        `).join('');
    }

    @if ($errors->hasAny(['game_id', 'title', 'custom_title', 'amount', 'price', 'login_method', 'notes']))
        openPrivateModal();
    @endif

    // Auto-Reload Cepat (2.5 Detik) saat ada Pembeli Tertarik atau Update Rekber
    (function () {
        const sellerStampUrl = @json(route('seller.live_stamp'));
        let sellerStamp = null;
        let pendingReload = false;

        function isSellerBusy() {
            const el = document.activeElement;
            if (el && ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName)) return true;
            if (privateModal && !privateModal.classList.contains('hidden')) return true;
            return false;
        }

        function triggerSellerReload() {
            if (isSellerBusy()) {
                pendingReload = true;
                return;
            }
            window.location.reload();
        }

        document.addEventListener('focusout', () => {
            if (pendingReload) {
                setTimeout(() => {
                    if (!isSellerBusy()) triggerSellerReload();
                }, 300);
            }
        });

        async function checkSellerLive() {
            try {
                const res = await fetch(sellerStampUrl, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.stamp) return;

                if (sellerStamp === null) {
                    sellerStamp = data.stamp;
                } else if (data.stamp !== sellerStamp) {
                    sellerStamp = data.stamp;
                    triggerSellerReload();
                }
            } catch (_) {}
        }

        checkSellerLive();
        setInterval(checkSellerLive, 2500);
    })();
</script>
</body>
</html>