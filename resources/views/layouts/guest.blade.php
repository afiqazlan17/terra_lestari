<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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
    <body class="font-sans text-gray-900 antialiased">
        <div class="night min-h-screen flex flex-col sm:justify-center items-center px-4 pt-10 sm:pt-0">
            <a href="/" class="flex flex-col items-center text-center">
                <svg class="h-10 w-10 text-gold" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                <span class="mt-3 text-3xl font-extrabold tracking-tight text-white">{{ config('shop.name') }}</span>
                <span class="mt-1 text-white/70">Duit masuk dan akaun harian</span>
            </a>

            <div class="w-full sm:max-w-md mt-8 px-6 py-6 bg-white shadow-2xl shadow-black/30 overflow-hidden rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
