@php $focus = request()->routeIs('daily-sales.edit'); @endphp
<nav class="night shadow-md print:hidden {{ $focus ? 'hidden lg:block' : '' }}">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex min-h-[2.75rem] items-center gap-2 text-lg font-bold text-white"><svg class="h-5 w-5 text-gold" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>{{ config('shop.short_name') }}</a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 lg:-my-px lg:ms-10 lg:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('daily-sales.edit')">Duit Masuk</x-nav-link>
                    @if (Auth::user()->canManageOperations())
                        <x-nav-link :href="route('daily-sales.report')" :active="request()->routeIs('daily-sales.report') || request()->routeIs('daily-session.*') || request()->routeIs('finance.sales')">Laporan</x-nav-link>
                        <x-nav-dropdown :active="request()->routeIs('purchases.*') || request()->routeIs('nbk.*')">
                            Belian
                            <x-slot name="content">
                                <x-dropdown-link :href="route('purchases.index')">Senarai Belian</x-dropdown-link>
                                <x-dropdown-link :href="route('nbk.index')">NBK</x-dropdown-link>
                            </x-slot>
                        </x-nav-dropdown>
                        <x-nav-dropdown :active="request()->routeIs('expenses.*')">
                            Perbelanjaan
                            <x-slot name="content">
                                <x-dropdown-link :href="route('expenses.index')">Senarai Perbelanjaan</x-dropdown-link>
                                <x-dropdown-link :href="route('expenses.gaji')">Gaji</x-dropdown-link>
                            </x-slot>
                        </x-nav-dropdown>
                        <x-nav-link :href="route('finance.index')" :active="request()->routeIs('finance.index') || request()->routeIs('finance.cashbook')">Akaun</x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden lg:flex lg:items-center lg:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white/80 bg-transparent hover:text-white focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>
                        @if (Auth::user()->hasFullAccess())
                            <x-dropdown-link :href="route('staff.index')">
                                {{ __('Staff') }}
                            </x-dropdown-link>
                        @endif
                        <x-dropdown-link :href="route('settings.index')">
                            {{ __('Settings') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
    </div>
</nav>

@unless ($focus)
    {{-- Phones: a labelled tab bar instead of a hidden menu. Everything else lives behind "Lagi". --}}
    <nav class="bottom-bar fixed inset-x-0 bottom-0 z-40 grid border-t border-gray-200 bg-white/95 shadow-[0_-6px_20px_rgba(60,14,8,0.08)] backdrop-blur lg:hidden print:hidden {{ Auth::user()->canManageOperations() ? 'grid-cols-4' : 'grid-cols-2' }}" aria-label="Menu utama">
        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif
            class="relative flex min-h-[3.75rem] flex-col items-center justify-center gap-0.5 text-sm {{ request()->routeIs('dashboard') ? 'font-bold text-brand' : 'font-medium text-gray-600' }}">
            @if (request()->routeIs('dashboard'))<span class="absolute top-0 h-1 w-10 rounded-b-full bg-gold" aria-hidden="true"></span>@endif
            <svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11.5 12 4l8 7.5"/><path d="M6 10v10h12V10"/><path d="M10 20v-5h4v5"/></svg>
            Utama
        </a>
        @if (Auth::user()->canManageOperations())
    <a href="{{ route('daily-sales.report') }}" @if (request()->routeIs('daily-sales.report')) aria-current="page" @endif
                class="relative flex min-h-[3.75rem] flex-col items-center justify-center gap-0.5 text-sm {{ request()->routeIs('daily-sales.report') ? 'font-bold text-brand' : 'font-medium text-gray-600' }}">
                @if (request()->routeIs('daily-sales.report'))<span class="absolute top-0 h-1 w-10 rounded-b-full bg-gold" aria-hidden="true"></span>@endif
                <svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/></svg>
                Laporan
            </a>
        <a href="{{ route('receipts.bulk.create') }}" @if (request()->routeIs('receipts.*')) aria-current="page" @endif
            class="relative flex min-h-[3.75rem] flex-col items-center justify-center gap-0.5 text-sm {{ request()->routeIs('receipts.*') ? 'font-bold text-brand' : 'font-medium text-gray-600' }}">
            @if (request()->routeIs('receipts.*'))<span class="absolute top-0 h-1 w-10 rounded-b-full bg-gold" aria-hidden="true"></span>@endif
            <svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
            Resit
        </a>
        @endif
        <button type="button" onclick="document.getElementById('more-sheet').showModal()"
            class="flex min-h-[3.75rem] flex-col items-center justify-center gap-0.5 text-sm font-medium text-gray-600">
            <svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
            Lagi
        </button>
    </nav>

    <dialog id="more-sheet" class="sheet lg:hidden" aria-labelledby="more-sheet-title" onclick="if (event.target === this) this.close()">
        <div class="p-5">
            <div class="flex items-center justify-between">
                <h2 id="more-sheet-title" class="text-xl font-bold text-gray-900">{{ Auth::user()->name }}</h2>
                <button type="button" onclick="this.closest('dialog').close()" class="min-h-[2.75rem] rounded-full bg-cream px-5 font-semibold text-gray-900">Tutup</button>
            </div>
            <ul class="mt-3">
                @if (Auth::user()->canManageOperations())
                <li><a href="{{ route('purchases.index') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.5 11h10L20 7H6.5"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></svg></span>Beli barang</a></li>
                <li><a href="{{ route('expenses.index') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M16 12.5h2M3 10h18"/></svg></span>Belanja lain</a></li>
                <li><a href="{{ route('expenses.gaji') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6M18 14.5a6 6 0 0 1 3 5.5"/></svg></span>Gaji</a></li>
                <li><a href="{{ route('nbk.index') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/></svg></span>NBK</a></li>
                <li><a href="{{ route('finance.index') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M9 9h6M9 13h6"/></svg></span>Akaun</a></li>
                @endif
                @if (Auth::user()->hasFullAccess())
                <li><a href="{{ route('staff.index') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6M18 14.5a6 6 0 0 1 3 5.5"/></svg></span>Staff</a></li>
                @endif
                <li><a href="{{ route('settings.index') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/></svg></span>Tetapan</a></li>
                <li><a href="{{ route('profile.edit') }}" class="flex min-h-[3.5rem] items-center gap-4 rounded-2xl px-3 text-lg font-medium text-gray-900 hover:bg-cream"><span class="text-brand"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>Profil</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="flex min-h-[3.5rem] w-full items-center gap-4 rounded-2xl px-3 text-lg font-medium text-red-700 hover:bg-red-50"><svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h5v16h-5"/><path d="M10 8l-4 4 4 4M6 12h10"/></svg>Log keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </dialog>
@endunless
