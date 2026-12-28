@php
    $hour = now()->hour;
    $greeting = match (true) {
        $hour < 12 => 'Selamat pagi',
        $hour < 15 => 'Selamat tengah hari',
        $hour < 19 => 'Selamat petang',
        default => 'Selamat malam',
    };
    $updates = $sale && ! $sale->isHoliday()
        ? $sale->updates->where('status', '!=', \App\Models\DailySale::STATUS_HOLIDAY)->values()
        : collect();
    // Count up from the previous figure only right after a save, so the new total lands with a little weight.
    $countFrom = session()->has('success') && $updates->isNotEmpty() && $updates->first()->created_at->gt(now()->subSeconds(15))
        ? ($updates->get(1)?->total() ?? 0)
        : null;
@endphp
<x-app-layout>
    <div class="max-w-xl mx-auto px-4 sm:px-6 py-6 space-y-5">
        <p class="text-gray-600">{{ $greeting }}, <span class="font-semibold text-gray-900">{{ auth()->user()->name }}</span></p>

        <section class="night night-stars relative overflow-hidden rounded-3xl p-6 sm:p-7 text-white shadow-xl shadow-brand/25">
            <svg class="pointer-events-none absolute -top-5 -right-5 h-32 w-32 text-gold/25" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>

            <div class="relative">
                <h1 class="font-medium text-white/80">Duit masuk</h1>
                <p class="text-white/90">{{ $date->translatedFormat('l, d F') }}</p>

                @if ($sale?->isHoliday())
                    <p class="mt-4 text-5xl font-extrabold tracking-tight">Cuti</p>
                    <p class="mt-2 text-white/80">Kalau buka juga, terus isi duit masuk.</p>
                @elseif ($sale)
                    <p class="mt-4 flex items-start gap-2 font-extrabold tracking-tight tabular-nums">
                        <span class="mt-1.5 text-2xl font-bold text-gold">RM</span>
                        <span class="text-6xl"
                            @if ($countFrom !== null) x-data="countUp({{ $countFrom }}, {{ $sale->total() }})" x-text="text" @endif>{{ number_format($sale->total(), 2) }}</span>
                    </p>
                    <p class="mt-3 inline-flex items-center gap-2 rounded-full px-3 py-1 text-sm {{ $sale->isClosed() ? 'bg-emerald-400/20 text-emerald-100' : 'bg-white/10 text-white/90' }}">
                        <span class="h-2 w-2 rounded-full {{ $sale->isClosed() ? 'bg-emerald-300' : 'bg-gold' }}" aria-hidden="true"></span>
                        {{ $sale->isClosed() ? 'Ditutup' : 'Dikemas kini' }} {{ $sale->updated_at->format('g:i A') }}{{ $sale->updatedBy ? ' oleh '.$sale->updatedBy->name : '' }}
                    </p>
                    @if ($yesterday && ! $yesterday->isHoliday() && $yesterday->total() > 0)
                        @php $share = min($sale->total() / $yesterday->total() * 100, 100); $ahead = $sale->total() - $yesterday->total(); @endphp
                        <div class="mt-5">
                            <div class="h-2.5 overflow-hidden rounded-full bg-white/15" role="img" aria-label="{{ round($share) }} peratus daripada jualan semalam">
                                <span class="bar-grow block h-full rounded-full bg-gold" style="width: {{ max(round($share, 1), 2) }}%"></span>
                            </div>
                            <p class="mt-2 text-white/90 tabular-nums">
                                @if ($ahead >= 0)
                                    <span class="font-semibold text-gold">Lepas semalam.</span> Lebih RM {{ number_format($ahead, 2) }}.
                                @else
                                    Semalam RM {{ number_format($yesterday->total(), 2) }}. Lagi RM {{ number_format(-$ahead, 2) }} nak sama.
                                @endif
                            </p>
                        </div>
                    @endif
                    <dl class="mt-5 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15">
                            <dt class="flex items-center gap-2 text-white/80">
                                <svg class="h-5 w-5 text-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v.01M18 14.5v.01"/></svg>
                                Tunai
                            </dt>
                            <dd class="mt-1 text-xl font-bold tabular-nums">RM {{ number_format($sale->cash_sales, 2) }}</dd>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15">
                            <dt class="flex items-center gap-2 text-white/80">
                                <svg class="h-5 w-5 text-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M20 20v.01M17 20v.01M20 17v.01"/></svg>
                                QR
                            </dt>
                            <dd class="mt-1 text-xl font-bold tabular-nums">RM {{ number_format($sale->qr_sales, 2) }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-4 text-5xl font-extrabold tracking-tight">Belum diisi</p>
                    <p class="mt-2 text-lg text-white/90">Bila dah kira duit laci dan QR, tekan butang di bawah. Ada 3 langkah je.</p>
                @endif

                @if ($sale?->isClosed() && ! auth()->user()->canManageOperations())
                    <p class="mt-6 rounded-2xl bg-white/10 p-4 ring-1 ring-white/15">Hari ini dah ditutup. Kalau ada silap, minta owner atau manager betulkan.</p>
                @else
                    <a href="{{ route('daily-sales.edit', $date->toDateString()) }}"
                        class="mt-6 flex items-center justify-center gap-2 rounded-2xl bg-gold px-4 py-5 text-xl font-extrabold text-brand-deep shadow-lg shadow-black/25 transition hover:brightness-105 active:scale-[0.99]">
                        {{ $sale?->isClosed() ? 'Betulkan' : ($sale && ! $sale->isHoliday() ? 'Kemas kini duit masuk' : 'Isi duit masuk') }}
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    @unless ($sale)
                        <form method="POST" action="{{ route('daily-sales.holiday', $date->toDateString()) }}" class="mt-2 text-center">
                            @csrf
                            <button class="min-h-[2.75rem] px-4 text-white underline">Hari ini kedai cuti</button>
                        </form>
                    @endunless
                @endif

                @if ($sale && ! $sale->isHoliday())
                    <a href="{{ route('daily-sales.slip', $date->toDateString()) }}"
                        class="mt-3 flex items-center justify-center gap-2 rounded-2xl px-4 py-3.5 font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/10">
                        <svg class="h-5 w-5 text-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg>
                        {{ $sale->isClosed() ? 'Laporan Z (tutup hari)' : 'Laporan X (setakat ini)' }}
                    </a>
                @endif
            </div>
        </section>

        @if ($missing->isNotEmpty())
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-amber-300" aria-labelledby="missing-title">
                <h2 id="missing-title" class="flex items-center gap-2 font-semibold text-amber-900">
                    <svg class="h-5 w-5 text-amber-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.5 2.8a1.75 1.75 0 0 1 3 0l6.2 10.6a1.75 1.75 0 0 1-1.5 2.6H3.8a1.75 1.75 0 0 1-1.5-2.6L8.5 2.8ZM10 7a.75.75 0 0 1 .75.75v3a.75.75 0 0 1-1.5 0v-3A.75.75 0 0 1 10 7Zm0 6.5a.9.9 0 1 0 0-1.8.9.9 0 0 0 0 1.8Z" clip-rule="evenodd"/></svg>
                    {{ $missing->count() }} hari belum diisi
                </h2>
                <ul class="mt-2 divide-y divide-gray-100">
                    @foreach ($missing as $day)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span class="text-gray-900">{{ $day->translatedFormat('l, d M') }}</span>
                            <span class="flex items-center gap-2">
                                <form method="POST" action="{{ route('daily-sales.holiday', $day->toDateString()) }}">
                                    @csrf
                                    <button class="min-h-[2.75rem] rounded-full border-2 border-gray-300 px-4 font-semibold text-gray-900 hover:bg-cream">Cuti</button>
                                </form>
                                <a href="{{ route('daily-sales.edit', $day->toDateString()) }}" class="inline-flex min-h-[2.75rem] items-center rounded-full bg-brand px-5 font-bold text-white hover:bg-brand-dark">Isi</a>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($updates->isNotEmpty())
            <section class="rounded-2xl bg-white px-6 py-5 shadow-sm">
                <h2 class="font-semibold text-gray-900">Kemas kini hari ini</h2>
                <ol class="mt-4">
                    @foreach ($updates as $update)
                        <li class="relative flex justify-between gap-3 pb-5 pl-7 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute left-[5px] top-3 h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                            @endunless
                            <span class="absolute left-0 top-1.5 h-3 w-3 rounded-full ring-4 ring-white {{ $loop->first ? 'bg-brand' : 'bg-gray-300' }}" aria-hidden="true"></span>
                            <span class="{{ $loop->first ? 'text-gray-900' : 'text-gray-600' }}">{{ $update->created_at->format('g:i A') }}{{ $update->user ? ', '.$update->user->name : '' }}</span>
                            <span class="tabular-nums {{ $loop->first ? 'font-bold text-gray-900' : 'text-gray-600' }}">RM {{ number_format($update->total(), 2) }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>

    @if ($countFrom !== null)
        <script>
            function countUp(from, to) {
                const fmt = (v) => v.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                return {
                    text: fmt(to),
                    init() {
                        if (from === to || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                        const start = performance.now();
                        const step = (now) => {
                            const t = Math.min((now - start) / 700, 1);
                            this.text = fmt(from + (to - from) * (1 - Math.pow(1 - t, 3)));
                            if (t < 1) requestAnimationFrame(step);
                        };
                        this.text = fmt(from);
                        requestAnimationFrame(step);
                    },
                };
            }
        </script>
    @endif
</x-app-layout>
