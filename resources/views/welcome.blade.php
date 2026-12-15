<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SportBooking - Booking Lapangan Jadi Mudah</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="antialiased bg-white text-gray-800">

    <nav class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center">
                    <span class="text-2xl font-bold text-green-600">Sport<span class="text-gray-900">Booking</span></span>
                </div>

                <div class="hidden md:flex items-center space-x-4">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ route('member.dashboard') }}" class="text-gray-600 hover:text-green-600 font-medium">Dashboard Member</a>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="text-gray-600 hover:text-green-600 font-medium">Logout</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="text-gray-600 hover:text-green-600 font-medium">Masuk Member</a>
                        @endauth
                    @endif
                    
                    <span class="text-gray-300">|</span>
                    
                    <a href="{{ url('admin/login') }}" class="text-sm font-semibold text-gray-500 hover:text-green-600 border border-gray-300 px-3 py-1 rounded-md">
                        Admin Portal
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <section class="relative bg-green-50 py-20 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center">
            <div class="md:w-1/2 mb-10 md:mb-0">
                <h1 class="text-4xl md:text-6xl font-extrabold text-gray-900 leading-tight mb-6">
                    Booking Lapangan Olahraga <span class="text-green-600">Tanpa Ribet!</span>
                </h1>
                <p class="text-lg text-gray-600 mb-8">
                    Cari, pilih jadwal, dan bayar lapangan favoritmu hanya dalam hitungan detik. Tersedia Futsal, Badminton, Basket, Tenis dan banyak lagi!.
                </p>
                
                <div class="flex flex-wrap gap-4">
                    @auth
                        <a href="{{ route('member.dashboard') }}" class="bg-green-600 text-white px-8 py-4 rounded-xl font-bold text-lg shadow-lg shadow-green-200 hover:bg-green-700 transition transform hover:-translate-y-1">
                            Buka Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="bg-green-600 text-white px-8 py-4 rounded-xl font-bold text-lg shadow-lg shadow-green-200 hover:bg-green-700 transition transform hover:-translate-y-1">
                            Gabung Jadi Member
                        </a>
                    @endauth
                </div>
            </div>
            
            <div class="md:w-1/2 relative">
                <div class="absolute -top-10 -right-10 w-64 h-64 bg-green-200 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob"></div>
                <div class="absolute -bottom-10 -left-10 w-64 h-64 bg-green-100 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob animation-delay-2000"></div>
                
            <img src="{{ asset('storage/images/LP_Lapangan.png') }}" 
                alt="Sports Court" 
                class="relative rounded-3xl shadow-2xl">
            </div>
        </div>
    </section>

    <section class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl font-bold mb-12">Kenapa Memilih SportCenter?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="p-8 bg-white rounded-2xl border border-gray-100 hover:border-green-500 transition shadow-sm">
                    <div class="w-14 h-14 bg-green-100 rounded-lg flex items-center justify-center text-green-600 mb-6 mx-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Real-time Jadwal</h3>
                    <p class="text-gray-500">Cek ketersediaan lapangan secara langsung tanpa perlu telepon owner.</p>
                </div>

                <div class="p-8 bg-white rounded-2xl border border-gray-100 hover:border-green-500 transition shadow-sm">
                    <div class="w-14 h-14 bg-green-100 rounded-lg flex items-center justify-center text-green-600 mb-6 mx-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Pembayaran Mudah</h3>
                    <p class="text-gray-500">Mendukung berbagai metode pembayaran mulai dari QRIS hingga Transfer Bank.</p>
                </div>

                <div class="p-8 bg-white rounded-2xl border border-gray-100 hover:border-green-500 transition shadow-sm">
                    <div class="w-14 h-14 bg-green-100 rounded-lg flex items-center justify-center text-green-600 mb-6 mx-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04 inter 0 00-7.39 10.392 11.955 11.955 0 0112 21.02a11.955 11.955 0 018.618-3.034L21.382 4z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Sistem Terpercaya</h3>
                    <p class="text-gray-500">Konfirmasi booking instan dan data pesanan tersimpan aman di akun Anda.</p>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-gray-50 py-12 border-t border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-gray-500 text-sm">
            &copy; {{ date('Y') }} SportBooking Indonesia. 
        </div>
    </footer>

</body>
</html>