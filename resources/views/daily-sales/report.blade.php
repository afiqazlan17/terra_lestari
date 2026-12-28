@php
    $max = max((float) $days->max('total'), 1);
    $best = $days->where('total', '>', 0)->sortByDesc('total')->first()['date'] ?? null;
    $balance = $sales - $goods - $expenses;
    $cashShare = $sales > 0 ? round($cash / $sales * 100, 1) : 0;
    $range = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
@endphp
<x-app-layout>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-extrabold tracking-tight text-gray-900">Laporan</h1>
            <nav class="inline-flex rounded-full bg-white p-1 shadow-sm ring-1 ring-gray-200" aria-label="Tempoh">
                @foreach (['week' => 'Minggu', 'month' => 'Bulan'] as $key => $label)
                    <a href="{{ route('daily-sales.report', ['view' => $key]) }}" @if ($view === $key) aria-current="page" @endif
                        class="inline-flex min-h-[2.75rem] items-center rounded-full px-5 font-semibold {{ $view === $key ? 'bg-brand text-white shadow' : 'text-gray-700 hover:text-gray-900' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <section class="night night-stars relative overflow-hidden rounded-3xl p-6 sm:p-7 text-white shadow-xl shadow-brand/25">
            <svg class="pointer-events-none absolute -top-5 -right-5 h-32 w-32 text-gold/20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>

            <div class="relative">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('daily-sales.report', ['view' => $view, 'date' => $previous->toDateString()]) }}" aria-label="Tempoh sebelum"
                        class="flex h-11 w-11 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/15 hover:bg-white/20">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l-5 5 5 5"/></svg>
                    </a>
                    <span class="font-semibold">{{ $view === 'month' ? $from->translatedFormat('F Y') : $from->translatedFormat($from->isSameMonth($to) ? 'j' : 'j M').' – '.$to->translatedFormat('j M') }}</span>
                    @if ($hasNext)
                        <a href="{{ route('daily-sales.report', ['view' => $view, 'date' => $next->toDateString()]) }}" aria-label="Tempoh seterusnya"
                            class="flex h-11 w-11 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/15 hover:bg-white/20">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5"/></svg>
                        </a>
                    @else
                        <span class="h-11 w-11" aria-hidden="true"></span>
                    @endif
                </div>

                <p class="mt-5 text-white/80">Jualan</p>
                <p class="flex items-start gap-2 font-extrabold tracking-tight tabular-nums">
                    <span class="mt-1.5 text-2xl font-bold text-gold">RM</span>
                    <span class="text-5xl sm:text-6xl">{{ number_format($sales, 2) }}</span>
                </p>

                @if ($sales > 0)
                    <div class="mt-5 flex h-3 overflow-hidden rounded-full bg-white/15" role="img" aria-label="Tunai {{ $cashShare }} peratus, QR {{ 100 - $cashShare }} peratus">
                        <span class="bg-gold" style="width: {{ $cashShare }}%"></span>
                        <span class="ml-0.5 flex-1 bg-white/70"></span>
                    </div>
                    <dl class="mt-3 flex flex-wrap justify-between gap-x-6 gap-y-1 tabular-nums">
                        <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-gold" aria-hidden="true"></span><dt class="text-white/80">Tunai</dt><dd class="font-semibold">RM {{ number_format($cash, 2) }}</dd></div>
                        <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-white/70" aria-hidden="true"></span><dt class="text-white/80">QR</dt><dd class="font-semibold">RM {{ number_format($qr, 2) }}</dd></div>
                    </dl>
                @endif
            </div>
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-gray-900">Jualan setiap hari</h2>
            <ul class="mt-3 space-y-1.5">
                @foreach ($days as $day)
                    @php $isBest = $best && $day['date']->isSameDay($best); @endphp
                    <li class="grid grid-cols-[4.25rem_1fr_5.5rem] items-center gap-3 min-h-[2.75rem]">
                        <span class="{{ $isBest ? 'font-bold text-gray-900' : 'text-gray-700' }}">{{ $day['date']->translatedFormat($view === 'month' ? 'j D' : 'D j') }}</span>
                        @if ($day['total'] !== null)
                            <span class="h-4 overflow-hidden rounded-full bg-cream">
                                <span class="bar-grow block h-full rounded-full {{ $isBest ? 'bg-gradient-to-r from-amber-500 to-gold' : 'bg-gradient-to-r from-brand to-[#c4553c]' }} {{ $day['state'] === 'running' && ! $isBest ? 'opacity-60' : '' }}"
                                    style="width: {{ max(round($day['total'] / $max * 100, 1), 2) }}%"></span>
                            </span>
                            @if ($day['hasSlip'])
                                <a href="{{ route('daily-sales.slip', $day['date']->toDateString()) }}" aria-label="Laporan {{ $day['date']->translatedFormat('l, j M') }}"
                                    class="flex min-h-[2.75rem] items-center justify-end tabular-nums underline decoration-gray-400 underline-offset-4 hover:decoration-brand {{ $isBest ? 'font-bold text-gray-900' : 'font-medium' }}">{{ number_format($day['total'], 2) }}</a>
                            @else
                                <span class="text-right tabular-nums {{ $isBest ? 'font-bold text-gray-900' : 'font-medium' }}">{{ number_format($day['total'], 2) }}</span>
                            @endif
                        @else
                            <span class="{{ $day['state'] === 'missing' ? 'font-semibold text-red-700' : 'text-gray-500' }}">{{ ['holiday' => 'Cuti', 'missing' => 'Belum diisi', 'today' => 'Hari ini, belum diisi', 'none' => 'Tiada rekod'][$day['state']] ?? '' }}</span>
                            <span class="text-right">
                                @if (in_array($day['state'], ['missing', 'today']))
                                    <a href="{{ route('daily-sales.edit', $day['date']->toDateString()) }}" class="inline-flex min-h-[2.75rem] items-center rounded-full bg-brand px-5 font-bold text-white hover:bg-brand-dark">Isi</a>
                                @endif
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($best)
                <p class="mt-4 flex items-center gap-2 text-sm text-gray-600"><span class="h-2.5 w-6 rounded-full bg-gradient-to-r from-amber-500 to-gold" aria-hidden="true"></span>Hari jualan tertinggi: {{ $best->translatedFormat('l, j M') }}</p>
                <p class="mt-1 text-sm text-gray-600">Tekan jumlah mana-mana hari untuk buka Laporan Z hari tu.</p>
            @endif
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-gray-900">Duit keluar</h2>
            <ul class="mt-2 divide-y divide-gray-100 tabular-nums">
                @foreach ([['purchases.index', 'Beli barang', $goods], ['expenses.index', 'Belanja lain', $expenses]] as [$routeName, $label, $amount])
                    <li>
                        <a href="{{ route($routeName) }}" class="flex min-h-[3.25rem] items-center justify-between gap-3">
                            <span class="font-semibold text-brand underline">{{ $label }}</span>
                            <span class="font-medium text-gray-900">RM {{ number_format($amount, 2) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-2 flex items-center justify-between gap-3 rounded-2xl px-5 py-4 tabular-nums {{ $balance < 0 ? 'bg-red-50 text-red-800' : 'bg-emerald-50 text-emerald-900' }}">
                <span class="font-medium">Baki</span>
                <span class="text-2xl font-extrabold">{{ $balance < 0 ? '−' : '' }}RM {{ number_format(abs($balance), 2) }}</span>
            </div>
            <a href="{{ route('receipts.bulk.create') }}" class="mt-5 flex items-center justify-center gap-2 rounded-2xl bg-brand px-4 py-4 text-lg font-bold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark active:scale-[0.99]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                Snap resit
            </a>
        </section>

        <p class="text-gray-600">
            <a class="inline-flex min-h-[2.75rem] items-center font-semibold text-brand underline" href="{{ route('reports.performance', $range) }}" target="_blank">Laporan penuh untuk cetak</a>
            @if ($hasArchive)
                <span class="mt-2 block">Arkib sistem lama:
                    <a class="inline-flex min-h-[2.75rem] items-center font-semibold text-brand underline" href="{{ route('finance.sales', $range) }}">Jualan POS</a>,
                    <a class="inline-flex min-h-[2.75rem] items-center font-semibold text-brand underline" href="{{ route('daily-session.reports.index') }}">Tutup Hari</a>
                </span>
            @endif
        </p>
    </div>
</x-app-layout>
