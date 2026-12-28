<x-guest-layout>
    <h1 class="text-center text-xl font-bold text-gray-900">Set PIN untuk {{ $user->name }}</h1>
    <p class="mt-1 text-center text-gray-600">Sekali je. Sahkan dengan kata laluan akaun, lepas tu pilih PIN 6 angka.</p>

    <form method="POST" action="{{ route('login.pin.update', $user) }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="password" value="Kata laluan akaun" />
            <x-password-input id="password" class="mt-1 block w-full" name="password" required autofocus autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="pin" value="PIN baru (6 angka)" />
            <x-text-input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="off" class="mt-1 block w-full" />
            <x-input-error :messages="$errors->get('pin')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="pin_confirmation" value="Ulang PIN baru" />
            <x-text-input id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="off" class="mt-1 block w-full" />
        </div>
        <button type="submit" class="block w-full rounded-2xl bg-brand py-3.5 text-lg font-bold text-white hover:bg-brand-dark">Simpan PIN dan log masuk</button>
    </form>

    <p class="mt-6 flex justify-center gap-6">
        <a href="{{ route('login') }}" class="py-2 text-gray-700 underline">Tukar nama</a>
        <a href="{{ route('password.request') }}" class="py-2 text-gray-700 underline">Lupa kata laluan</a>
    </p>
</x-guest-layout>
