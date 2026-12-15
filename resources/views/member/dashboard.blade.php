@extends('layouts.member')
@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
            Selamat Datang, {{ $member->name }}! 👋
        </h1>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 bg-emerald-100 dark:bg-emerald-900 rounded-full">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                        </path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Booking</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_bookings'] }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 dark:bg-blue-900 rounded-full">
                    <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Pengeluaran</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rp
                        {{ number_format($stats['total_spent'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 bg-yellow-100 dark:bg-yellow-900 rounded-full">
                    <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z">
                        </path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Membership</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white capitalize">{{ $stats['membership_type'] }}
                    </p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 bg-purple-100 dark:bg-purple-900 rounded-full">
                    <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z">
                        </path>
                    </svg>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Diskon Member</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['discount_percentage'] }}%</p>
                </div>
            </div>
        </div>
    </div>


    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
        
        <!-- KOLOM KIRI: Booking Mendatang -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Booking Mendatang</h2>
                    <a href="{{ route('member.booking.create') }}"
                        class="text-sm text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 font-medium">
                        + Booking Baru
                    </a>
                </div>
            </div>
            <div class="p-6">
                @forelse($transactions as $transaction)
                    <div class="py-6 border-b border-gray-100 dark:border-gray-700 last:border-0">
                        <div class="flex items-start gap-4">
                            <!-- Icon Box -->
                            <div class="flex-shrink-0 w-12 h-12 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center">
                                <span class="text-xl">🎾</span>
                            </div>

                            <!-- Informasi Booking (Tengah) -->
                            <div class="flex-1">
                                @foreach($transaction->bookings as $booking)
                                    <div class="mb-2">
                                        <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-tight">
                                            {{ $booking->court->name }}
                                        </h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $booking->booking_date->format('D, d M Y') }} • {{ $booking->timeSlot->formatted_slot }}
                                        </p>
                                    </div>
                                @endforeach

                                {{-- Button Bayar --}}
                                @if(in_array($transaction->payment_status, ['pending', 'failed'], true))
                                    <div class="mt-3">
                                        <a href="{{ route('member.transaction.payment', $transaction->id) }}"
                                        class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-1.5 rounded-lg text-xs font-semibold transition">
                                            {{ $transaction->payment_status === 'failed' ? 'Coba Bayar Lagi' : 'Bayar' }}
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <!-- Bagian Kanan (Status, Timer, & Harga) -->
                            <div class="text-right flex flex-col items-end">
                            {{-- Status Badge --}}
                                <span class="inline-block text-[10px] px-2 py-0.5 rounded-md font-bold uppercase tracking-wider
                                    {{ $transaction->payment_status == 'failed' ? 'bg-red-100 text-red-700' : ($transaction->payment_status == 'pending' ? 'bg-orange-100 text-orange-600' : 'bg-green-100 text-green-700') }}">
                                    {{ $transaction->payment_status == 'failed' ? 'Gagal' : ($transaction->payment_status == 'pending' ? 'Pending' : 'Lunas') }}
                                </span>

                                {{-- Timer (Hanya muncul jika pending) --}}
                                @if($transaction->payment_status == 'pending')
                                    <div class="mt-2">
                                        <p class="text-[10px] text-gray-400 dark:text-gray-500 uppercase">Sisa waktu</p>
                                        <!-- Class .timer dan data-expired digunakan oleh script -->
                                        <span class="timer text-sm font-bold text-red-600 dark:text-red-400" 
                                            data-expired="{{ $transaction->created_at->addMinutes(10)->toIso8601String() }}">
                                            00m 00s
                                        </span>
                                    </div>
                                @endif
                                
                                {{-- Harga --}}
                                <div class="mt-2">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">
                                        Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8">
                        <p class="text-sm text-gray-500">Tidak ada transaksi pending</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM KANAN: Recent Activity -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Aktivitas Terakhir</h2>
                    <a href="{{ route('member.booking.history') }}"
                        class="text-sm text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 font-medium">
                        Lihat Semua
                    </a>
                </div>
            </div>
            <div class="p-6">
                @forelse($recentBookings as $booking)
                    <div class="flex items-center justify-between py-3 {{ !$loop->last ? 'border-b border-gray-100 dark:border-gray-700' : '' }}">
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $booking->booking_code }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $booking->created_at->diffForHumans() }}</p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                            @if ($booking->booking_status === 'confirmed') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                            @elseif($booking->booking_status === 'pending') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                            @elseif($booking->booking_status === 'completed') bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200
                            @elseif($booking->booking_status === 'cancelled') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                            @else bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200 @endif">
                            {{ ucfirst($booking->booking_status) }}
                        </span>
                    </div>
                @empty
                    <div class="text-center py-8">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada aktivitas</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>

 <script>
    document.addEventListener("DOMContentLoaded", function() {
        function updateTimers() {
            const timers = document.querySelectorAll(".timer");

            timers.forEach(el => {
                const expiredAt = el.dataset.expired;
                if (!expiredAt) return;

                const expiredTime = new Date(expiredAt).getTime();
                const now = new Date().getTime();
                const diff = expiredTime - now;

                if (diff <= 0) {
                    el.innerText = "Expired";
                    el.classList.remove('text-red-600');
                    el.classList.add('text-gray-400');
                    return;
                }

                const minutes = Math.floor(diff / 1000 / 60);
                const seconds = Math.floor((diff / 1000) % 60);

                // Format agar selalu 2 digit (contoh: 09m 45s)
                const mDisplay = minutes < 10 ? '0' + minutes : minutes;
                const sDisplay = seconds < 10 ? '0' + seconds : seconds;

                el.innerText = `${mDisplay}m ${sDisplay}s`;
            });
        }

        updateTimers();
        setInterval(updateTimers, 1000);
    });
</script>
@endsection
