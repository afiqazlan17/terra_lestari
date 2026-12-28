<x-guest-layout>
    <div x-data="{
            pin: '',
            press(digit) {
                if (this.pin.length >= 6) return;
                this.pin += digit;
                if (this.pin.length === 6) this.$nextTick(() => this.$refs.form.submit());
            },
        }">
        <h1 class="text-center text-2xl font-extrabold tracking-tight text-gray-900">Hai, {{ $user->name }}</h1>
        <p class="mt-1 text-center text-lg text-gray-700">Masukkan PIN awak.</p>

        <x-input-error :messages="$errors->get('pin')" class="mt-4 text-center" />

        <form method="POST" action="{{ route('login.pin', $user) }}" x-ref="form" class="mt-5">
            @csrf
            <input type="hidden" name="pin" x-model="pin">

            <div class="flex justify-center gap-3" role="status" :aria-label="pin.length + ' angka dimasukkan'">
                <template x-for="i in 6" :key="i">
                    <span class="h-4 w-4 rounded-full border-2 border-brand" :class="pin.length >= i ? 'bg-brand' : 'bg-transparent'"></span>
                </template>
            </div>

            <div class="mx-auto mt-7 grid max-w-xs grid-cols-3 gap-3">
                <template x-for="digit in [1,2,3,4,5,6,7,8,9]" :key="digit">
                    <button type="button" @click="press(digit)" x-text="digit"
                        class="h-16 rounded-2xl bg-cream text-3xl font-bold text-gray-900 transition hover:bg-gray-200 active:scale-95"></button>
                </template>
                <button type="button" @click="pin = ''" class="rounded-2xl py-4 font-medium text-gray-700 hover:bg-cream">Padam</button>
                <button type="button" @click="press(0)" class="h-16 rounded-2xl bg-cream text-3xl font-bold text-gray-900 transition hover:bg-gray-200 active:scale-95">0</button>
                <button type="button" @click="pin = pin.slice(0, -1)" aria-label="Padam satu angka" class="flex items-center justify-center rounded-2xl py-4 text-gray-700 hover:bg-cream">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5h11v14H9l-6-7zM13 9.5l4 5M17 9.5l-4 5"/></svg>
                </button>
            </div>

            <button type="submit" x-show="pin.length >= 4 && pin.length < 6" x-cloak
                class="mx-auto mt-5 block w-full max-w-xs rounded-2xl bg-brand py-3.5 text-lg font-bold text-white hover:bg-brand-dark">Log masuk</button>
        </form>

        <p class="mt-6 flex justify-center gap-6">
            <a href="{{ route('login') }}" class="inline-flex min-h-[2.75rem] items-center text-gray-900 underline">Bukan {{ $user->name }}</a>
            <a href="{{ route('login.pin.edit', $user) }}" class="inline-flex min-h-[2.75rem] items-center text-gray-900 underline">Lupa PIN</a>
        </p>
    </div>
</x-guest-layout>
