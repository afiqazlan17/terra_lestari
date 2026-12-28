<nav x-data="{ open: false }" class="night shadow-md print:hidden">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-lg font-bold text-white"><svg class="h-5 w-5 text-gold" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>{{ config('shop.short_name') }}</a>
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

            <!-- Hamburger -->
            <div class="-me-2 flex items-center lg:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-white/80 hover:text-white hover:bg-white/10 focus:outline-none focus:bg-white/10 focus:text-white transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('daily-sales.edit')">Duit Masuk</x-responsive-nav-link>
            @if (Auth::user()->canManageOperations())
                <x-responsive-nav-link :href="route('daily-sales.report')" :active="request()->routeIs('daily-sales.report') || request()->routeIs('daily-session.*') || request()->routeIs('finance.sales')">Laporan</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('purchases.index')" :active="request()->routeIs('purchases.*')">Belian</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('nbk.index')" :active="request()->routeIs('nbk.*')" class="!ps-8 text-sm">NBK</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('expenses.index')" :active="request()->routeIs('expenses.*') && ! request()->routeIs('expenses.gaji')">Perbelanjaan</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('expenses.gaji')" :active="request()->routeIs('expenses.gaji')" class="!ps-8 text-sm">Gaji</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('finance.index')" :active="request()->routeIs('finance.index') || request()->routeIs('finance.cashbook')">Akaun</x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-white/15">
            <div class="px-4">
                <div class="font-medium text-base text-white">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-white/60">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>
                @if (Auth::user()->hasFullAccess())
                    <x-responsive-nav-link :href="route('staff.index')" :active="request()->routeIs('staff.*')">
                        {{ __('Staff') }}
                    </x-responsive-nav-link>
                @endif
                <x-responsive-nav-link :href="route('settings.index')">
                    {{ __('Settings') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
