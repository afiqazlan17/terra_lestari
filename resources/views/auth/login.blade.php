<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h1 class="text-center text-xl font-bold text-gray-900">Siapa ni?</h1>
    <p class="mt-1 text-center text-gray-600">Pilih nama, lepas tu masukkan PIN.</p>

    <ul class="mt-6 space-y-3">
        @forelse ($users as $user)
            <li>
                <a href="{{ route('login.pin', $user) }}"
                    class="flex items-center gap-4 rounded-2xl border-2 border-gray-200 px-4 py-3 transition hover:border-brand hover:bg-cream active:scale-[0.99]">
                    <span class="night flex h-12 w-12 flex-none items-center justify-center rounded-full text-xl font-bold text-gold" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="flex-1 text-lg font-semibold text-gray-900">{{ $user->name }}</span>
                    <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5"/></svg>
                </a>
            </li>
        @empty
            <li class="text-center text-gray-600">Tiada akaun aktif.</li>
        @endforelse
    </ul>
</x-guest-layout>
