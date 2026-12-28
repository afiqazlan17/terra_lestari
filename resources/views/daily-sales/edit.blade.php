<x-app-layout>
    {{-- Values are read back from the inputs so digits typed before Alpine loads on a slow phone aren't wiped. --}}
    <div class="max-w-xl mx-auto px-4 sm:px-6 py-6"
        x-data="{
            float: document.getElementById('opening_float').value,
            drawer: document.getElementById('drawer_cash').value,
            taken: document.getElementById('cash_taken').value,
            qr: document.getElementById('qr_sales').value,
            previous: {{ $isToday && $sale ? $sale->total() : 0 }},
            num(v) { return parseFloat(String(v).replace(/[, ]/g, '')) || 0 },
            rm(v) { return 'RM ' + v.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
            get cash() { return this.num(this.drawer) + this.num(this.taken) - this.num(this.float) },
            get ready() { return this.drawer !== '' && this.qr !== '' },
            get total() { return this.cash + this.num(this.qr) },
        }">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 py-2 font-medium text-brand">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l-5 5 5 5"/></svg>
            Kembali
        </a>

        <form method="POST" action="{{ route('daily-sales.update', $date->toDateString()) }}" class="mt-2 overflow-hidden rounded-3xl bg-white shadow-lg shadow-brand/10">
            @csrf
            @method('PUT')

            <div class="night px-6 py-5 text-white">
                <h1 class="text-2xl font-extrabold tracking-tight">{{ $date->translatedFormat('l, d F') }}</h1>
                <p class="mt-1 text-white/85">
                    {{ $isToday ? 'Isi jumlah setakat ini. Tak perlu kira berapa yang bertambah sejak tadi.' : 'Isi jumlah masa kedai tutup hari tu.' }}
                </p>
            </div>

            <div class="p-6">

            <label for="drawer_cash" class="block font-semibold text-gray-900">Duit dalam laci</label>
            <div class="relative mt-2">
                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-2xl font-semibold text-brand/70">RM</span>
                <input id="drawer_cash" name="drawer_cash" value="{{ old('drawer_cash', $sale ? number_format($sale->drawer_cash, 2, '.', '') : '') }}" x-model="drawer" type="text" inputmode="decimal" autocomplete="off" required autofocus
                    class="block w-full rounded-2xl border-2 border-gray-300 bg-cream/60 py-4 pl-16 text-3xl font-bold tabular-nums focus:border-brand focus:bg-white focus:ring-brand">
            </div>
            <x-input-error :messages="$errors->get('drawer_cash')" class="mt-2" />
            <p class="mt-2 text-gray-600" x-show="drawer !== '' && cash >= 0">
                Tolak duit mula <span x-text="rm(num(float))"></span>, jualan tunai <span class="font-semibold" x-text="rm(cash)"></span>
            </p>
            <p class="mt-2 text-red-700" x-show="drawer !== '' && cash < 0" x-cloak>Kurang dari duit mula <span x-text="rm(num(float))"></span>. Semak kiraan laci.</p>

            <details class="mt-3" @if ($errors->hasAny(['opening_float', 'cash_taken']) || ($sale && $sale->cash_taken > 0)) open @endif>
                <summary class="cursor-pointer py-2 text-brand underline">Ada ambil duit laci, atau duit mula lain?</summary>
                <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="cash_taken" class="block text-gray-900">Duit diambil dari laci (RM)</label>
                        <input id="cash_taken" name="cash_taken" value="{{ old('cash_taken', $sale && $sale->cash_taken > 0 ? number_format($sale->cash_taken, 2, '.', '') : '') }}" x-model="taken" type="text" inputmode="decimal" autocomplete="off" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand focus:ring-brand">
                        <x-input-error :messages="$errors->get('cash_taken')" class="mt-1" />
                    </div>
                    <div>
                        <label for="opening_float" class="block text-gray-900">Duit mula (RM)</label>
                        <input id="opening_float" name="opening_float" value="{{ old('opening_float', number_format($openingFloat, 2, '.', '')) }}" x-model="float" type="text" inputmode="decimal" autocomplete="off" required class="mt-1 block w-full rounded-lg border-gray-300 focus:border-brand focus:ring-brand">
                        <x-input-error :messages="$errors->get('opening_float')" class="mt-1" />
                    </div>
                </div>
            </details>

            <label for="qr_sales" class="mt-5 block font-semibold text-gray-900">QR masuk dalam app bank</label>
            <div class="relative mt-2">
                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-2xl font-semibold text-brand/70">RM</span>
                <input id="qr_sales" name="qr_sales" value="{{ old('qr_sales', $sale ? number_format($sale->qr_sales, 2, '.', '') : '') }}" x-model="qr" type="text" inputmode="decimal" autocomplete="off" required
                    class="block w-full rounded-2xl border-2 border-gray-300 bg-cream/60 py-4 pl-16 text-3xl font-bold tabular-nums focus:border-brand focus:bg-white focus:ring-brand">
            </div>
            <x-input-error :messages="$errors->get('qr_sales')" class="mt-2" />

            <div class="night mt-6 rounded-2xl px-5 py-4 text-white" aria-live="polite">
                <span class="block text-white/85">{{ $isToday ? 'Jualan setakat ini' : 'Jualan hari tu' }}</span>
                <span class="block whitespace-nowrap text-4xl font-extrabold tracking-tight tabular-nums text-gold" x-text="ready ? rm(total) : 'RM –'">RM –</span>
            </div>
            <p class="mt-3 rounded-lg bg-amber-50 border border-amber-200 p-3 text-amber-900" x-show="ready && total < previous" x-cloak>
                Ni kurang dari kemas kini tadi (<span x-text="rm(previous)"></span>). Pastikan awak isi jumlah semua, bukan yang bertambah sahaja.
            </p>

            <div class="mt-6 space-y-3">
                <button type="submit" class="block w-full rounded-2xl bg-brand px-4 py-4 text-lg font-bold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark active:scale-[0.99]">Simpan</button>
                @if ($isToday && ! $sale?->isClosed())
                    <button type="submit" name="close" value="1" onclick="return confirm('Tutup hari ini? Laporan akan dihantar kepada owner.')"
                        class="block w-full rounded-2xl border-2 border-brand px-4 py-3.5 text-lg font-bold text-brand transition hover:bg-cream">Simpan dan tutup hari ini</button>
                @endif
            </div>
            </div>
        </form>
    </div>
</x-app-layout>
