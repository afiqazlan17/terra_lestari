@php
    $money = fn ($amount) => number_format((float) $amount, 2, '.', '');
    // A running day is re-counted from scratch each time; a closed or past day opens on its saved figures for correcting.
    $correcting = $sale && ! ($isToday && ! $sale->isClosed());
    $config = [
        'start' => $errors->any() || $correcting ? 'summary' : 'drawer',
        'drawer' => old('drawer_cash', $correcting ? $money($sale->drawer_cash) : ''),
        'qr' => old('qr_sales', $correcting ? $money($sale->qr_sales) : ''),
        'taken' => old('cash_taken', $sale && $sale->cash_taken > 0 ? $money($sale->cash_taken) : ''),
        'float' => old('opening_float', $money($openingFloat)),
        'previous' => $sale && ! $correcting ? ['drawer' => (float) $sale->drawer_cash, 'qr' => (float) $sale->qr_sales, 'total' => $sale->total()] : null,
        'isToday' => $isToday,
        'exitUrl' => route('dashboard'),
    ];
@endphp
<x-app-layout>
    <script>
        function takingsWizard(cfg) {
            const norm = (v) => {
                const n = parseFloat(String(v ?? '').replace(/[, ]/g, ''));
                return isNaN(n) ? '' : String(n);
            };

            return {
                screen: cfg.start,
                fromSummary: cfg.start === 'summary',
                previous: cfg.previous,
                v: { drawer: norm(cfg.drawer), qr: norm(cfg.qr), taken: norm(cfg.taken), float: norm(cfg.float) || '0' },
                meta: {
                    drawer: { step: 1, title: 'Berapa duit dalam laci?', hint: 'Kira semua duit kertas dan syiling dalam laci sekarang.' },
                    qr: { step: 2, title: cfg.isToday ? 'Berapa QR masuk hari ini?' : 'Berapa QR masuk hari tu?', hint: 'Buka app bank dan tengok jumlah QR.' },
                    taken: { step: 0, title: 'Berapa duit diambil dari laci?', hint: 'Contoh: duit laci dipakai beli barang. Kalau tiada, biar 0.' },
                    float: { step: 0, title: 'Berapa duit mula dalam laci?', hint: 'Duit yang memang ada dalam laci sebelum mula niaga.' },
                },
                num(key) { return parseFloat(this.v[key]) || 0; },
                rm(n) { return 'RM ' + n.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                shown(s) {
                    if (s === '') return '0';
                    const [whole, cents] = s.split('.');
                    const grouped = Number(whole || 0).toLocaleString('en-MY');
                    return cents === undefined ? grouped : grouped + '.' + cents;
                },
                get step() { return this.screen === 'summary' ? 3 : this.meta[this.screen].step; },
                get cash() { return Math.round((this.num('drawer') + this.num('taken') - this.num('float')) * 100) / 100; },
                get total() { return Math.round((this.cash + this.num('qr')) * 100) / 100; },
                get canNext() { return ! ['drawer', 'qr'].includes(this.screen) || this.v[this.screen] !== ''; },
                get canSave() { return this.v.drawer !== '' && this.v.qr !== '' && this.cash >= 0; },
                press(ch) {
                    let s = this.v[this.screen];
                    if (ch === '.') {
                        if (s.includes('.')) return;
                        s = s === '' ? '0.' : s + '.';
                    } else {
                        if (s.includes('.') && s.split('.')[1].length >= 2) return;
                        if (s.replace('.', '').length >= 7) return;
                        s = s === '0' ? String(ch) : s + ch;
                    }
                    this.v[this.screen] = s;
                },
                del() { this.v[this.screen] = this.v[this.screen].slice(0, -1); },
                next() {
                    if (! this.canNext) return;
                    this.v[this.screen] = norm(this.v[this.screen]) || (this.screen === 'float' ? '0' : '');
                    this.screen = this.fromSummary || this.screen === 'qr' ? 'summary' : 'qr';
                    this.fromSummary = this.fromSummary || this.screen === 'summary';
                    window.scrollTo(0, 0);
                },
                back() {
                    if (this.screen !== 'summary' && this.fromSummary) return this.screen = 'summary';
                    if (this.screen === 'qr') return this.screen = 'drawer';
                    window.location = cfg.exitUrl;
                },
                edit(key) { this.screen = key; this.fromSummary = true; window.scrollTo(0, 0); },
                key(e) {
                    if (this.screen === 'summary' || e.ctrlKey || e.metaKey || e.altKey) return;
                    if (/^[0-9]$/.test(e.key)) this.press(e.key);
                    else if (e.key === '.' || e.key === ',') this.press('.');
                    else if (e.key === 'Backspace') this.del();
                    else if (e.key === 'Enter') this.next();
                    else return;
                    e.preventDefault();
                },
            };
        }
    </script>

    <div class="mx-auto max-w-md px-4 pb-8 pt-3" x-data="takingsWizard(@js($config))" @keydown.window="key($event)">
        <form method="POST" action="{{ route('daily-sales.update', $date->toDateString()) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="opening_float" :value="v.float">
            <input type="hidden" name="drawer_cash" :value="v.drawer">
            <input type="hidden" name="cash_taken" :value="v.taken">
            <input type="hidden" name="qr_sales" :value="v.qr">

            <div class="flex items-center justify-between gap-3">
                <button type="button" @click="back()" class="-ml-2 inline-flex min-h-[2.75rem] items-center gap-1 rounded-full px-3 font-semibold text-brand">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l-5 5 5 5"/></svg>
                    <span x-text="screen === 'qr' || (screen !== 'summary' && fromSummary) ? 'Kembali' : 'Batal'">Batal</span>
                </button>
                <p class="font-semibold text-gray-900">{{ $date->translatedFormat('l, d M') }}</p>
            </div>

            <div class="mt-2 grid grid-cols-3 gap-2" role="img" :aria-label="'Langkah ' + (step || 3) + ' dari 3'">
                <template x-for="i in 3" :key="i">
                    <span class="h-2 rounded-full transition-colors" :class="(step || 3) >= i ? 'bg-brand' : 'bg-gray-400'"></span>
                </template>
            </div>

            {{-- One question per screen, answered on a keypad that never changes. --}}
            <section x-show="screen !== 'summary'" x-cloak class="mt-5 pb-24 [@media(max-height:720px)]:mt-3 [@media(max-height:600px)]:mt-2">
                <p class="font-semibold text-brand [@media(max-height:600px)]:hidden" x-text="step ? 'Langkah ' + step + ' dari 3' : 'Pembetulan'"></p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900" x-text="meta[screen]?.title"></h1>
                <p class="mt-1 text-gray-700 [@media(max-height:720px)]:hidden" x-text="meta[screen]?.hint"></p>

                <div class="night night-stars relative mt-4 overflow-hidden rounded-3xl px-6 py-5 text-white shadow-lg shadow-brand/25 [@media(max-height:720px)]:mt-3 [@media(max-height:720px)]:py-3">
                    <p class="relative flex items-start gap-2 font-extrabold tracking-tight tabular-nums" aria-live="polite">
                        <span class="mt-1 text-2xl font-bold text-gold">RM</span>
                        <span :class="[v[screen] === '' ? 'text-white/50' : 'text-white', shown(v[screen] ?? '').length > 7 ? 'text-5xl' : 'text-6xl']" x-text="shown(v[screen] ?? '')">0</span>
                    </p>
                    <p class="relative mt-1 text-white/85" x-show="previous && ['drawer', 'qr'].includes(screen)" x-text="previous ? 'Tadi: ' + rm(previous[screen] ?? 0) : ''"></p>
                </div>

                <p class="mt-3 rounded-2xl bg-amber-50 px-4 py-3 text-amber-900 ring-1 ring-amber-300" x-show="screen === 'drawer' && v.drawer !== '' && cash < 0" x-cloak>
                    Ni kurang dari duit mula (<span x-text="rm(num('float'))"></span>). Kira semula, atau teruskan dan betulkan di langkah 3.
                </p>

                <div class="mt-4 grid grid-cols-3 gap-2.5 [@media(max-height:720px)]:mt-3 [@media(max-height:720px)]:gap-2">
                    <template x-for="digit in ['1','2','3','4','5','6','7','8','9']" :key="digit">
                        <button type="button" @click="press(digit)" x-text="digit"
                            class="h-16 [@media(max-height:720px)]:h-[3.1rem] [@media(max-height:600px)]:!h-11 rounded-2xl bg-white text-3xl font-bold text-gray-900 shadow-sm ring-1 ring-gray-200 transition active:scale-95 active:bg-cream"></button>
                    </template>
                    <button type="button" @click="press('.')" aria-label="Titik perpuluhan" class="h-16 [@media(max-height:720px)]:h-[3.1rem] [@media(max-height:600px)]:!h-11 rounded-2xl bg-white text-3xl font-bold text-gray-900 shadow-sm ring-1 ring-gray-200 transition active:scale-95 active:bg-cream">.</button>
                    <button type="button" @click="press('0')" class="h-16 [@media(max-height:720px)]:h-[3.1rem] [@media(max-height:600px)]:!h-11 rounded-2xl bg-white text-3xl font-bold text-gray-900 shadow-sm ring-1 ring-gray-200 transition active:scale-95 active:bg-cream">0</button>
                    <button type="button" @click="del()" aria-label="Padam satu angka" class="flex h-16 [@media(max-height:720px)]:h-[3.1rem] [@media(max-height:600px)]:!h-11 items-center justify-center rounded-2xl bg-gray-200 text-gray-900 transition active:scale-95">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5h11v14H9l-6-7zM13 9.5l4 5M17 9.5l-4 5"/></svg>
                    </button>
                </div>

                {{-- Pinned to the bottom of the screen so it's reachable on short phones without scrolling. --}}
                <div class="bottom-bar fixed inset-x-0 bottom-0 z-30 bg-cream/95 px-4 pt-3 backdrop-blur">
                    <button type="button" @click="next()" :disabled="! canNext"
                        class="mx-auto mb-4 flex w-full max-w-md items-center justify-center gap-2 rounded-2xl bg-brand px-4 py-4 text-xl font-bold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark active:scale-[0.99] disabled:bg-gray-300 disabled:text-gray-700 disabled:shadow-none">
                        <span x-text="! canNext ? 'Taip jumlah dulu' : (fromSummary ? 'Siap' : 'Seterusnya')">Seterusnya</span>
                        <svg x-show="canNext" class="h-6 w-6" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </button>
                </div>
            </section>

            <section x-show="screen === 'summary'" x-cloak class="mt-5">
                <p class="font-semibold text-brand">Langkah 3 dari 3</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900">Semak dulu</h1>
                <p class="mt-1 text-gray-700">Kalau ada silap, tekan Tukar.</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-red-800 ring-1 ring-red-300" role="alert">
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif

                <dl class="mt-4 divide-y divide-gray-100 rounded-3xl bg-white px-5 shadow-sm">
                    @foreach (['drawer' => 'Duit dalam laci', 'qr' => 'QR masuk'] as $key => $label)
                        <div class="flex items-center justify-between gap-3 py-4">
                            <div>
                                <dt class="text-gray-700">{{ $label }}</dt>
                                <dd class="text-2xl font-extrabold tabular-nums text-gray-900" x-text="v.{{ $key }} === '' ? 'Belum diisi' : rm(num('{{ $key }}'))"></dd>
                            </div>
                            <button type="button" @click="edit('{{ $key }}')" class="min-h-[2.75rem] rounded-full border-2 border-brand px-5 font-bold text-brand hover:bg-cream">Tukar</button>
                        </div>
                    @endforeach
                    @foreach (['float' => 'Duit mula laci', 'taken' => 'Duit diambil dari laci'] as $key => $label)
                        <div class="flex items-center justify-between gap-3 py-3">
                            <dt class="text-gray-700">{{ $label }}</dt>
                            <dd class="flex flex-none items-center gap-3">
                                <span class="whitespace-nowrap font-semibold tabular-nums text-gray-900" x-text="rm(num('{{ $key }}'))"></span>
                                <button type="button" @click="edit('{{ $key }}')" aria-label="Tukar {{ mb_strtolower($label) }}" class="min-h-[2.75rem] px-2 font-semibold text-brand underline">Tukar</button>
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <div class="night night-stars relative mt-4 overflow-hidden rounded-3xl px-6 py-5 text-white shadow-lg shadow-brand/25" aria-live="polite">
                    <p class="relative text-white/90">{{ $isToday ? 'Jualan setakat ini' : 'Jualan hari tu' }}</p>
                    <p class="relative whitespace-nowrap text-5xl font-extrabold tracking-tight tabular-nums text-gold" x-text="canSave ? rm(total) : 'RM –'">RM –</p>
                    <p class="relative mt-1 text-white/90 tabular-nums" x-show="canSave">Tunai <span x-text="rm(cash)"></span>, QR <span x-text="rm(num('qr'))"></span></p>
                </div>

                <p class="mt-3 rounded-2xl bg-red-50 px-4 py-3 text-red-800 ring-1 ring-red-300" x-show="v.drawer !== '' && cash < 0" x-cloak>
                    Duit dalam laci kurang dari duit mula. Kira semula laci, atau isi duit yang diambil dari laci.
                </p>
                <p class="mt-3 rounded-2xl bg-amber-50 px-4 py-3 text-amber-900 ring-1 ring-amber-300" x-show="previous && canSave && total < previous.total" x-cloak>
                    Ni kurang dari tadi (<span x-text="previous ? rm(previous.total) : ''"></span>). Pastikan awak isi jumlah semua, bukan yang bertambah sahaja.
                </p>

                <div class="mt-5 space-y-3">
                    <button type="submit" :disabled="! canSave"
                        class="block w-full rounded-2xl bg-brand px-4 py-4 text-xl font-bold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-dark active:scale-[0.99] disabled:bg-gray-300 disabled:text-gray-600 disabled:shadow-none">Simpan</button>
                    @if ($isToday && ! $sale?->isClosed())
                        <button type="button" :disabled="! canSave" @click="$refs.closeDialog.showModal()"
                            class="block w-full rounded-2xl border-2 border-brand px-4 py-3.5 text-lg font-bold text-brand transition hover:bg-cream disabled:border-gray-300 disabled:text-gray-500">Simpan dan tutup hari</button>
                        <p class="text-center text-gray-700">Tutup hari bila kedai dah habis niaga.</p>
                    @endif
                </div>
            </section>

            <dialog x-ref="closeDialog" class="confirm" aria-labelledby="close-title">
                <h2 id="close-title" class="text-2xl font-extrabold tracking-tight text-gray-900">Tutup hari ini?</h2>
                <p class="mt-2 text-gray-700">Jualan <span class="font-bold text-gray-900" x-text="rm(total)"></span> akan disimpan dan laporan dihantar kepada owner. Lepas ni hanya owner boleh betulkan angka.</p>
                <div class="mt-5 space-y-3">
                    <button type="submit" name="close" value="1" class="block w-full rounded-2xl bg-brand px-4 py-4 text-lg font-bold text-white hover:bg-brand-dark">Tutup hari</button>
                    <button type="button" @click="$refs.closeDialog.close()" class="block w-full rounded-2xl border-2 border-gray-300 px-4 py-3.5 text-lg font-bold text-gray-900 hover:bg-cream">Belum lagi</button>
                </div>
            </dialog>
        </form>
    </div>
</x-app-layout>
