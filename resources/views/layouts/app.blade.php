<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script>
            // iOS Safari ignores user-scalable=no in the viewport meta tag -
            // this Safari-only gesture API is the only way left to block
            // pinch-zoom there. Standards-based browsers already respect the
            // meta tag above, so this is a no-op elsewhere.
            document.addEventListener('gesturestart', (e) => e.preventDefault());
            document.addEventListener('gesturechange', (e) => e.preventDefault());
        </script>

        <title>{{ config('shop.name') }}</title>

        @include('partials.pwa-head')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-cream">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="{{ request()->routeIs('daily-sales.edit') ? '' : 'pb-28 lg:pb-0' }}">
                @if (session('success'))
                    <div class="mx-auto mt-4 max-w-xl px-4 sm:px-6" role="status">
                        <div class="flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-sm ring-1 ring-emerald-200">
                            <span class="pop-in flex h-9 w-9 flex-none items-center justify-center rounded-full bg-emerald-600 text-white" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 10.5l3.5 3.5 7.5-8"/></svg>
                            </span>
                            <p class="font-medium text-gray-900">{{ session('success') }}</p>
                        </div>
                    </div>
                @endif
                @if (session('error'))
                    <div class="mx-auto mt-4 max-w-xl px-4 sm:px-6" role="alert">
                        <div class="flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-sm ring-1 ring-red-300">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-red-600 text-lg font-bold text-white" aria-hidden="true">!</span>
                            <p class="font-medium text-gray-900">{{ session('error') }}</p>
                        </div>
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
