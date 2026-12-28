@php $rm = fn ($amount) => 'RM '.number_format((float) $amount, 2); @endphp
<x-app-layout>
    <div class="max-w-md mx-auto px-4 sm:px-6 py-6">
        <a href="{{ route('dashboard') }}" class="inline-flex min-h-[2.75rem] items-center gap-1 font-semibold text-brand print:hidden">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l-5 5 5 5"/></svg>
            Kembali
        </a>

        <article class="mt-2 overflow-hidden rounded-t-3xl shadow-lg shadow-brand/10">
            <header class="night px-6 py-5 text-white">
                <p class="text-white/80">{{ config('shop.name') }}</p>
                <h1 class="mt-1 flex flex-wrap items-center gap-3 text-3xl font-extrabold tracking-tight">
                    Laporan {{ $type }}
                    <span class="sr-only">,</span>
                    <span class="rounded-full px-3 py-1 text-sm font-semibold tracking-normal {{ $type === 'Z' ? 'bg-emerald-400/20 text-emerald-100' : 'bg-white/15 text-white' }}">{{ $type === 'Z' ? 'Hari ditutup' : 'Setakat ini' }}</span>
                </h1>
                <p class="mt-1 text-white/90">{{ $sale->business_date->translatedFormat('l, d F Y') }}</p>
            </header>

            <div class="bg-white p-6 tabular-nums">
                <dl class="space-y-3">
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">Jualan tunai</dt><dd class="font-semibold">{{ $rm($sale->cash_sales) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">Jualan QR</dt><dd class="font-semibold">{{ $rm($sale->qr_sales) }}</dd></div>
                </dl>
                <div class="my-4 flex items-baseline justify-between gap-3 border-y-2 border-dashed border-gray-300 py-4">
                    <span class="font-semibold text-gray-900">Jumlah jualan</span>
                    <span class="text-3xl font-extrabold text-brand">{{ $rm($sale->total()) }}</span>
                </div>
                <dl class="space-y-3">
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">Duit mula laci</dt><dd>{{ $rm($sale->opening_float) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">Duit dalam laci</dt><dd>{{ $rm($sale->drawer_cash) }}</dd></div>
                    @if ($sale->cash_taken > 0)
                        <div class="flex justify-between gap-3"><dt class="text-gray-600">Duit diambil dari laci</dt><dd>{{ $rm($sale->cash_taken) }}</dd></div>
                    @endif
                </dl>
                <p class="mt-5 border-t border-gray-100 pt-4 text-sm text-gray-600">
                    {{ $type === 'Z' ? 'Ditutup' : 'Dikemas kini' }} {{ $sale->updated_at->translatedFormat('d M, g:i A') }}{{ $sale->updatedBy ? ' oleh '.$sale->updatedBy->name : '' }}.
                    {{ $updateCount }} kemas kini hari ini.
                    @if ($type === 'X')
                        Angka boleh berubah sampai hari ditutup.
                    @endif
                </p>
            </div>
            <div class="receipt-edge" aria-hidden="true"></div>
        </article>

        <div class="mt-5 space-y-3 print:hidden">
            <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
                class="flex items-center justify-center gap-2 rounded-2xl bg-brand px-4 py-4 text-lg font-bold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark">Hantar ke WhatsApp</a>
            <button type="button" onclick="window.print()" class="block w-full rounded-2xl border-2 border-brand px-4 py-3.5 text-lg font-bold text-brand hover:bg-cream">Cetak</button>
        </div>
    </div>
</x-app-layout>
