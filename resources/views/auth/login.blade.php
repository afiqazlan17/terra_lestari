@php
    $hour = now()->hour;
    $greeting = match (true) {
        $hour < 12 => 'Selamat pagi',
        $hour < 15 => 'Selamat tengah hari',
        $hour < 19 => 'Selamat petang',
        default => 'Selamat malam',
    };
@endphp
<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h1 class="text-center text-2xl font-extrabold tracking-tight text-gray-900">{{ $greeting }}</h1>
    <p class="mt-1 text-center text-lg text-gray-700">Tekan nama awak.</p>

    <ul class="mt-6 grid grid-cols-2 gap-3">
        @forelse ($users as $user)
            <li>
                <a href="{{ route('login.pin', $user) }}"
                    class="flex flex-col items-center gap-3 rounded-3xl border-2 border-gray-200 px-3 py-5 transition hover:border-brand hover:bg-cream active:scale-[0.98]">
                    <span class="night flex h-16 w-16 items-center justify-center rounded-full text-3xl font-extrabold text-gold shadow-md shadow-brand/30" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="text-xl font-bold text-gray-900">{{ $user->name }}</span>
                </a>
            </li>
        @empty
            <li class="col-span-2 text-center text-gray-700">Tiada akaun aktif.</li>
        @endforelse
    </ul>
</x-guest-layout>
