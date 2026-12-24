<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ 'KHIDMA Admin' }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-[#112e29]">
            <div>
                <a href="/">
                    <div class="flex items-center justify-center gap-3 text-white"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-300 text-2xl font-bold text-emerald-950">K</span><span class="text-xl font-semibold tracking-wider">KHIDMA<span class="mt-1 block text-[10px] font-medium tracking-widest text-emerald-200">ADMIN WORKSPACE</span></span></div>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
