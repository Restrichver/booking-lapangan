@extends('layouts.member')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Booking Aktif</h1>
            <p class="mt-1 text-sm text-gray-500">Daftar booking mendatang milik akun Anda.</p>
        </div>
        <a href="{{ route('member.booking.create') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Booking Baru</a>
    </div>

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            <article class="rounded-xl bg-white p-5 shadow-sm dark:bg-gray-800">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $booking->court?->name ?? 'Lapangan' }}</h2>
                        <p class="mt-1 text-sm text-gray-500">{{ $booking->booking_code }}</p>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                            {{ $booking->booking_date?->format('d M Y') }} · {{ $booking->timeSlot?->formatted_slot ?? '-' }}
                        </p>
                        <p class="mt-2 font-semibold text-gray-900 dark:text-white">Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</p>
                    </div>
                    <div class="flex flex-col items-end gap-3">
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ ucfirst($booking->payment_status) }} / {{ ucfirst($booking->booking_status) }}</span>
                        <a href="{{ route('member.booking.show', $booking) }}" class="text-sm font-semibold text-emerald-700 hover:underline">Detail booking</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-xl bg-white p-8 text-center text-gray-500 shadow-sm dark:bg-gray-800">
                Belum ada booking aktif.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $bookings->links() }}</div>
@endsection
