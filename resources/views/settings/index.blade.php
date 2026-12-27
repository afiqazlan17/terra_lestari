<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Settings') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-sm font-semibold text-gray-500 uppercase mb-4">{{ __('Language') }}</h3>
                <form method="POST" action="{{ route('settings.locale') }}" class="flex items-center gap-3">
                    @csrf
                    <select name="locale" class="rounded-md border-gray-300 shadow-sm text-sm" onchange="this.form.submit()">
                        <option value="ms" @selected($user->locale === 'ms')>Bahasa Melayu</option>
                        <option value="en" @selected($user->locale === 'en')>English</option>
                    </select>
                    <noscript><x-primary-button type="submit">{{ __('Save') }}</x-primary-button></noscript>
                </form>
            </div>

            @if ($user->hasFullAccess())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-sm font-semibold text-gray-500 uppercase mb-1">PIN Log Masuk</h3>
                    <p class="text-xs text-gray-400 mb-4">
                        Set PIN 6-digit untuk log masuk pantas (halaman "Log masuk guna PIN"), tanpa perlu taip emel &amp; kata laluan setiap kali.
                        @if ($user->pin)
                            <span class="text-green-600 font-medium">PIN sudah ditetapkan.</span>
                        @else
                            <span class="text-amber-600 font-medium">Belum ada PIN ditetapkan.</span>
                        @endif
                    </p>
                    <form method="POST" action="{{ route('settings.pin') }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">PIN Baru (6 digit)</label>
                            <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="6" name="pin" required
                                class="rounded-md border-gray-300 shadow-sm text-sm w-32">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Sahkan PIN</label>
                            <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="6" name="pin_confirmation" required
                                class="rounded-md border-gray-300 shadow-sm text-sm w-32">
                        </div>
                        <x-primary-button type="submit">Simpan PIN</x-primary-button>
                    </form>
                    <x-input-error :messages="$errors->get('pin')" class="mt-2" />
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6" x-data x-show="typeof Passkeys !== 'undefined' && Passkeys.isSupported()" x-cloak>
                <h3 class="text-sm font-semibold text-gray-500 uppercase mb-1">Face ID / Passkey</h3>
                <p class="text-xs text-gray-400 mb-4">Log masuk terus guna Face ID, Touch ID atau kunci skrin telefon/komputer ini, tanpa perlu taip emel &amp; kata laluan setiap kali.</p>

                <ul class="divide-y divide-gray-100 mb-4" id="passkey-list">
                    @forelse ($passkeys as $passkey)
                        <li class="flex items-center justify-between py-2 text-sm" data-passkey-id="{{ $passkey->id }}">
                            <span class="text-gray-700">
                                {{ $passkey->name }}
                                <span class="text-xs text-gray-400 block">
                                    @if ($passkey->last_used_at)
                                        Kali terakhir digunakan: {{ $passkey->last_used_at->format('d/m/Y H:i') }}
                                    @else
                                        Belum pernah digunakan
                                    @endif
                                </span>
                            </span>
                            <button type="button" class="text-red-500 hover:underline text-xs" data-passkey-delete="{{ $passkey->id }}">Padam</button>
                        </li>
                    @empty
                        <li class="py-2 text-sm text-gray-400" id="passkey-empty-state">Tiada passkey didaftarkan lagi.</li>
                    @endforelse
                </ul>

                <button type="button" id="passkey-register-button"
                    class="inline-flex items-center gap-2 rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    + Daftar Face ID / Passkey
                </button>
                <p id="passkey-register-error" class="text-sm text-red-600 mt-2" x-cloak></p>
            </div>

            @if ($user->hasFullAccess())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-sm font-semibold text-gray-500 uppercase mb-4">Tetapan Kedai</h3>
                    <form method="POST" action="{{ route('settings.shop') }}" class="space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="opening_float" value="Duit mula dalam laci (RM)" />
                            <x-text-input id="opening_float" name="opening_float" type="number" step="0.01" min="0" required class="mt-1 block w-40"
                                :value="old('opening_float', $project->opening_float)" />
                            <p class="text-xs text-gray-500 mt-1">Ditolak secara automatik bila kira jualan tunai.</p>
                            <x-input-error :messages="$errors->get('opening_float')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="day_starts_at" value="Hari niaga baru bermula pukul" />
                            <select id="day_starts_at" name="day_starts_at" class="mt-1 rounded-md border-gray-300 shadow-sm">
                                @foreach (range(0, 23) as $hour)
                                    <option value="{{ $hour }}" @selected((int) old('day_starts_at', $project->day_starts_at) === $hour)>{{ \Illuminate\Support\Carbon::createFromTime($hour)->format('g:i A') }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Sebelum waktu ni, jualan masih dikira malam semalam. Pilih waktu selepas tutup dan sebelum buka.</p>
                        </div>
                        <x-primary-button type="submit">Simpan</x-primary-button>
                    </form>
                </div>
            @endif

            @if ($user->isSuperuser())
                <div class="bg-white shadow-sm sm:rounded-lg p-6 border border-red-200" x-data="{ open: false, selected: [] }">
                    <h3 class="text-sm font-semibold text-red-600 uppercase mb-2">{{ __('Danger Zone') }}</h3>
                    <p class="text-sm text-gray-600 mb-4">
                        {{ __('Reset selected transaction data. Menu and staff accounts are always kept, regardless of what you select.') }}
                    </p>

                    <button type="button" @click="open = true" x-show="! open"
                        class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">
                        {{ __('Reset Data') }}
                    </button>

                    <form x-show="open" x-cloak method="POST" action="{{ route('settings.reset-data') }}"
                        onsubmit="return selected.length > 0 && confirm('{{ __('Are you absolutely sure? This cannot be undone.') }}')">
                        @csrf

                        <p class="text-sm text-gray-700 mb-2">{{ __('Pilih data yang nak direset:') }}</p>
                        <div class="space-y-2 mb-4">
                            <label class="flex items-center justify-between gap-3 border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="categories[]" value="daily_sales" x-model="selected" class="rounded border-gray-300">
                                    Duit masuk harian
                                </span>
                                <span class="text-gray-400">{{ number_format($counts['daily_sales']) }} rekod</span>
                            </label>
                            <label class="flex items-center justify-between gap-3 border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="categories[]" value="orders" x-model="selected" class="rounded border-gray-300">
                                    Arkib order POS lama
                                </span>
                                <span class="text-gray-400">{{ number_format($counts['orders']) }} rekod</span>
                            </label>
                            <label class="flex items-center justify-between gap-3 border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="categories[]" value="belian" x-model="selected" class="rounded border-gray-300">
                                    Belian (Bahan Mentah)
                                </span>
                                <span class="text-gray-400">{{ number_format($counts['belian']) }} rekod</span>
                            </label>
                            <label class="flex items-center justify-between gap-3 border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="categories[]" value="perbelanjaan" x-model="selected" class="rounded border-gray-300">
                                    Perbelanjaan
                                </span>
                                <span class="text-gray-400">{{ number_format($counts['perbelanjaan']) }} rekod</span>
                            </label>
                            <label class="flex items-center justify-between gap-3 border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="categories[]" value="capital_injections" x-model="selected" class="rounded border-gray-300">
                                    Modal Awal
                                </span>
                                <span class="text-gray-400">{{ number_format($counts['capital_injections']) }} rekod</span>
                            </label>
                            <label class="flex items-center justify-between gap-3 border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="categories[]" value="daily_sessions" x-model="selected" class="rounded border-gray-300">
                                    Arkib Tutup Hari lama
                                </span>
                                <span class="text-gray-400">{{ number_format($counts['daily_sessions']) }} rekod</span>
                            </label>
                        </div>
                        <x-input-error :messages="$errors->get('categories')" class="mb-2" />

                        <label class="block text-sm text-gray-700 mb-2">
                            {{ __('Type RESET to confirm') }}
                        </label>
                        <div class="flex items-center gap-3 flex-wrap">
                            <input type="text" name="confirm" required placeholder="RESET"
                                class="rounded-md border-gray-300 shadow-sm text-sm">
                            <button type="submit" :disabled="selected.length === 0"
                                class="bg-red-600 hover:bg-red-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-sm font-semibold px-4 py-2 rounded-lg">
                                {{ __('Confirm Reset') }}
                            </button>
                            <button type="button" @click="open = false; selected = []" class="text-sm text-gray-500 hover:underline">
                                {{ __('Cancel') }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <script>
        document.getElementById('passkey-register-button')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const errorEl = document.getElementById('passkey-register-error');
            errorEl.textContent = '';

            const name = prompt('Nama untuk peranti ini (contoh: iPhone Afiq):', 'iPhone');
            if (! name) {
                return;
            }

            button.disabled = true;
            try {
                await Passkeys.register({ name });
                window.location.reload();
            } catch (e) {
                console.error('Passkey registration error:', e);
                errorEl.textContent = 'Pendaftaran gagal: ' + (e?.message || e?.name || String(e));
                button.disabled = false;
            }
        });

        document.getElementById('passkey-list')?.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-passkey-delete]');
            if (! button) {
                return;
            }

            if (! confirm('Padam passkey ini?')) {
                return;
            }

            const id = button.dataset.passkeyDelete;
            const response = await fetch(`/user/passkeys/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            });

            if (response.ok) {
                window.location.reload();
            } else {
                alert('Gagal padam passkey.');
            }
        });
    </script>
</x-app-layout>
