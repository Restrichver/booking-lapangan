<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Court Booking') }} - Member Area</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
</head>

<body class="font-sans antialiased h-full bg-gray-100 dark:bg-gray-900">
    <div class="min-h-full">
        <!-- Navigation -->
        <nav class="bg-emerald-600 dark:bg-emerald-800">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <span class="text-white text-xl font-bold">🎾 Court Booking</span>
                        </div>
                        <div class="hidden md:block">
                            <div class="ml-10 flex items-baseline space-x-4">
                                <a href="{{ route('member.dashboard') }}"
                                    class="{{ request()->routeIs('member.dashboard') ? 'bg-emerald-700 text-white' : 'text-emerald-100 hover:bg-emerald-500' }} rounded-md px-3 py-2 text-sm font-medium">
                                    Dashboard
                                </a>
                                <a href="{{ route('member.booking.create') }}"
                                    class="{{ request()->routeIs('member.booking.create') ? 'bg-emerald-700 text-white' : 'text-emerald-100 hover:bg-emerald-500' }} rounded-md px-3 py-2 text-sm font-medium">
                                    Booking Baru
                                </a>
                                <a href="{{ route('member.booking.history') }}"
                                    class="{{ request()->routeIs('member.booking.history') ? 'bg-emerald-700 text-white' : 'text-emerald-100 hover:bg-emerald-500' }} rounded-md px-3 py-2 text-sm font-medium">
                                    Riwayat Booking
                                </a>
                                <a href="{{ route('member.communities.index') }}"
                                    class="{{ request()->routeIs('member.communities.*') ? 'bg-emerald-700 text-white' : 'text-emerald-100 hover:bg-emerald-500' }} rounded-md px-3 py-2 text-sm font-medium">
                                    Komunitas
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="hidden md:block">
                        <div class="ml-4 flex items-center md:ml-6">
                            <div class="relative ml-3">
                                <div class="flex items-center space-x-4">
                                    <span class="text-white text-sm">{{ Auth::user()->name }}</span>
                                    <a href="{{ route('profile.edit') }}"
                                        class="text-emerald-100 hover:text-white text-sm">
                                        Profil
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-emerald-100 hover:text-white text-sm">
                                            Logout
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Header -->
        @if (isset($header))
            <header class="bg-white dark:bg-gray-800 shadow">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endif

        <!-- Main Content -->
        <main>
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                @yield('content')
            </div>
        </main>
    </div>
</body>

</html>
