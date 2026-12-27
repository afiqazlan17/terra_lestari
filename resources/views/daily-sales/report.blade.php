@php
    $max = max((float) $days->max('total'), 1);
    $balance = $sales - $goods - $expenses;
    $range = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
@endphp
<x-app-layout>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold text-gray-900">Laporan</h1>
            <nav class="inline-flex rounded-lg bg-gray-200 p-1" aria-label="Tempoh">
                @foreach (['week' => 'Minggu', 'month' => 'Bulan'] as $key => $label)
                    <a href="{{ route('daily-sales.report', ['view' => $key]) }}" @if ($view === $key) aria-current="page" @endif
                        class="rounded-md px-4 py-2 font-medium {{ $view === $key ? 'bg-white shadow-sm text-gray-900' : 'text-gray-700' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <section class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('daily-sales.report', ['view' => $view, 'date' => $previous->toDateString()]) }}" class="py-2 text-brand underline">Sebelum</a>
                <span class="font-medium text-gray-900">{{ $view === 'month' ? $from->translatedFormat('F Y') : $from->translatedFormat($from->isSameMonth($to) ? 'j' : 'j M').' – '.$to->translatedFormat('j M') }}</span>
                @if ($hasNext)
                    <a href="{{ route('daily-sales.report', ['view' => $view, 'date' => $next->toDateString()]) }}" class="py-2 text-brand underline">Seterusnya</a>
                @else
                    <span class="py-2 text-gray-400">Seterusnya</span>
                @endif
            </div>

            <p class="mt-4 text-gray-600">Jualan</p>
            <p class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums">RM {{ number_format($sales, 2) }}</p>
            <p class="mt-1 text-gray-600 tabular-nums">Tunai RM {{ number_format($cash, 2) }}, QR RM {{ number_format($qr, 2) }}</p>

            <ul class="mt-6 space-y-1">
                @foreach ($days as $day)
                    <li class="grid grid-cols-[4.5rem_1fr_6rem] items-center gap-3 min-h-[2.25rem]">
                        <span class="text-gray-700">{{ $day['date']->translatedFormat($view === 'month' ? 'j D' : 'D j') }}</span>
                        @if ($day['total'] !== null)
                            <span class="h-3.5 rounded-r {{ $day['state'] === 'running' ? 'bg-brand/50' : 'bg-brand' }}" style="width: {{ max(round($day['total'] / $max * 100, 1), 0.5) }}%"></span>
                            <span class="text-right font-medium tabular-nums">{{ number_format($day['total'], 2) }}</span>
                        @else
                            <span class="{{ $day['state'] === 'missing' ? 'text-red-700 font-medium' : 'text-gray-500' }}">{{ ['holiday' => 'Cuti', 'missing' => 'Belum diisi', 'today' => 'Hari ini, belum diisi', 'none' => 'Tiada rekod'][$day['state']] ?? '' }}</span>
                            <span class="text-right">
                                @if (in_array($day['state'], ['missing', 'today']))
                                    <a href="{{ route('daily-sales.edit', $day['date']->toDateString()) }}" class="py-2 font-semibold text-brand underline">Isi</a>
                                @endif
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="font-semibold text-gray-900">Duit keluar</h2>
            <dl class="mt-2 divide-y divide-gray-100 tabular-nums">
                <div class="flex justify-between gap-3 py-3"><dt><a class="underline text-brand" href="{{ route('purchases.index') }}">Beli barang</a></dt><dd class="font-medium">RM {{ number_format($goods, 2) }}</dd></div>
                <div class="flex justify-between gap-3 py-3"><dt><a class="underline text-brand" href="{{ route('expenses.index') }}">Belanja lain</a></dt><dd class="font-medium">RM {{ number_format($expenses, 2) }}</dd></div>
            </dl>
            <div class="flex items-baseline justify-between gap-3 border-t-2 border-gray-900 pt-3 tabular-nums">
                <span>Baki</span>
                <span class="text-2xl font-bold {{ $balance < 0 ? 'text-red-700' : '' }}">{{ $balance < 0 ? '−' : '' }}RM {{ number_format(abs($balance), 2) }}</span>
            </div>
            <a href="{{ route('receipts.bulk.create') }}" class="mt-5 block rounded-xl bg-brand hover:bg-brand-dark px-4 py-3.5 text-center text-lg font-semibold text-white">Snap resit</a>
        </section>

        <p class="text-gray-600">
            <a class="underline text-brand" href="{{ route('reports.performance', $range) }}" target="_blank">Laporan penuh untuk cetak</a>
            @if ($hasArchive)
                <span class="block mt-2">Arkib sistem lama:
                    <a class="underline text-brand" href="{{ route('finance.sales', $range) }}">Jualan POS</a>,
                    <a class="underline text-brand" href="{{ route('daily-session.reports.index') }}">Tutup Hari</a>
                </span>
            @endif
        </p>
    </div>
</x-app-layout>
