<x-app-layout>
    <div class="max-w-xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        @if ($missing->isNotEmpty())
            <section class="rounded-xl bg-amber-50 border border-amber-200 p-4" aria-labelledby="missing-title">
                <h2 id="missing-title" class="font-semibold text-amber-900">{{ $missing->count() }} hari belum diisi</h2>
                <ul class="mt-2 divide-y divide-amber-200">
                    @foreach ($missing as $day)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="text-amber-900">{{ $day->translatedFormat('l, d M') }}</span>
                            <span class="flex items-center gap-4">
                                <form method="POST" action="{{ route('daily-sales.holiday', $day->toDateString()) }}">
                                    @csrf
                                    <button class="py-2 text-amber-900 underline">Cuti</button>
                                </form>
                                <a href="{{ route('daily-sales.edit', $day->toDateString()) }}" class="py-2 font-semibold text-brand underline">Isi</a>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-baseline justify-between gap-3 text-gray-600">
                <h1 class="font-medium">Duit masuk</h1>
                <span>{{ $date->translatedFormat('l, d M') }}</span>
            </div>

            @if ($sale?->isHoliday())
                <p class="mt-2 text-4xl font-bold text-gray-900">Cuti</p>
                <p class="mt-2 text-gray-600">Kalau buka juga, terus isi duit masuk.</p>
            @elseif ($sale)
                <p class="mt-1 text-5xl font-bold tracking-tight text-gray-900 tabular-nums">RM {{ number_format($sale->total(), 2) }}</p>
                <p class="mt-2 text-gray-600">
                    {{ $sale->isClosed() ? 'Ditutup' : 'Dikemas kini' }} {{ $sale->updated_at->format('g:i A') }}{{ $sale->updatedBy ? ' oleh '.$sale->updatedBy->name : '' }}
                </p>
                <dl class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-lg bg-gray-100 p-4">
                        <dt class="text-gray-600">Tunai</dt>
                        <dd class="mt-0.5 text-xl font-semibold tabular-nums">RM {{ number_format($sale->cash_sales, 2) }}</dd>
                    </div>
                    <div class="rounded-lg bg-gray-100 p-4">
                        <dt class="text-gray-600">QR</dt>
                        <dd class="mt-0.5 text-xl font-semibold tabular-nums">RM {{ number_format($sale->qr_sales, 2) }}</dd>
                    </div>
                </dl>
            @else
                <p class="mt-2 text-4xl font-bold text-gray-900">Belum diisi</p>
                <p class="mt-2 text-gray-600">Kira duit laci dan QR, lepas tu isi dua nombor tu.</p>
            @endif

            @if ($sale?->isClosed() && ! auth()->user()->canManageOperations())
                <p class="mt-6 rounded-lg bg-green-50 border border-green-200 p-4 text-green-800">Hari ini dah ditutup. Kalau ada silap, minta owner atau manager betulkan.</p>
            @else
                <a href="{{ route('daily-sales.edit', $date->toDateString()) }}"
                    class="mt-6 block rounded-xl bg-brand hover:bg-brand-dark px-4 py-4 text-center text-lg font-semibold text-white">
                    {{ $sale?->isClosed() ? 'Betulkan' : ($sale && ! $sale->isHoliday() ? 'Kemas kini duit masuk' : 'Isi duit masuk') }}
                </a>
                @unless ($sale)
                    <form method="POST" action="{{ route('daily-sales.holiday', $date->toDateString()) }}" class="mt-2 text-center">
                        @csrf
                        <button class="py-2 text-gray-600 underline">Hari ini cuti</button>
                    </form>
                @endunless
            @endif
        </section>

        @if ($sale && ! $sale->isHoliday() && $sale->updates->isNotEmpty())
            <section class="bg-white rounded-xl shadow-sm px-6 py-5">
                <h2 class="font-semibold text-gray-900">Kemas kini hari ini</h2>
                <ul class="mt-2 divide-y divide-gray-100">
                    @foreach ($sale->updates->where('status', '!=', \App\Models\DailySale::STATUS_HOLIDAY) as $update)
                        <li class="flex justify-between gap-3 py-3">
                            <span class="text-gray-600">{{ $update->created_at->format('g:i A') }}{{ $update->user ? ', '.$update->user->name : '' }}</span>
                            <span class="font-semibold tabular-nums">RM {{ number_format($update->total(), 2) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-app-layout>
