<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="font-sans text-gray-900 antialiased bg-green-50">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
            <div class="mb-6 transform transition hover:scale-105">
                <a href="/" class="flex flex-col items-center">
                    <div class="w-20 h-20 bg-white rounded-2xl shadow-sm flex items-center justify-center border border-green-100 mb-2 overflow-hidden">
                        <img src="{{ asset('storage/images/logo.png') }}" 
                            alt="Logo SportCenter" 
                            class="w-full h-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-green-600">Sport<span class="text-gray-900">Booking</span></span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-2 px-8 py-10 bg-white shadow-2xl shadow-green-200/50 overflow-hidden sm:rounded-3xl border border-white relative">
                <div class="absolute top-0 right-0 -mr-4 -mt-4 w-16 h-16 bg-green-500/10 rounded-full blur-xl"></div>
                <div class="absolute bottom-0 left-0 -ml-4 -mb-4 w-12 h-12 bg-green-500/10 rounded-full blur-lg"></div>

                <div class="relative">
                    {{ $slot }}
                </div>
            </div>

            <div class="mt-8 text-center text-gray-400 text-sm">
                <a href="/" class="hover:text-green-600 transition">&larr; Kembali ke Beranda</a>
            </div>
        </div>
    </body>
</html>