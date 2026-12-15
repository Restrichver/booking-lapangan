@extends('layouts.member')

@section('content')
    <div class="mb-6">
        <a href="{{ route('member.booking.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke booking</a>
        <h1 class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">Detail Booking</h1>
    </div>

    <article class="max-w-3xl rounded-xl bg-white p-6 shadow-sm dark:bg-gray-800">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-5 dark:border-gray-700">
            <div>
                <p class="text-sm text-gray-500">Kode booking</p>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">{{ $booking->booking_code }}</h2>
            </div>
            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">{{ ucfirst($booking->booking_status) }}</span>
        </div>

        <dl class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div><dt class="text-sm text-gray-500">Lapangan</dt><dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $booking->court?->name ?? '-' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Jenis lapangan</dt><dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $booking->court?->courtType?->name ?? '-' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Tanggal</dt><dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $booking->booking_date?->format('d M Y') ?? '-' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Jam</dt><dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $booking->timeSlot?->formatted_slot ?? '-' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Status pembayaran</dt><dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ ucfirst($booking->payment_status) }}</dd></div>
            <div><dt class="text-sm text-gray-500">Metode pembayaran</dt><dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $booking->payment_method ?: 'Belum dibayar' }}</dd></div>
        </dl>

        <div class="mt-6 rounded-lg bg-gray-50 p-4 dark:bg-gray-700">
            <div class="flex justify-between text-sm"><span>Harga dasar</span><span>Rp {{ number_format((float) $booking->base_price, 0, ',', '.') }}</span></div>
            <div class="mt-2 flex justify-between text-sm"><span>Biaya tambahan</span><span>Rp {{ number_format((float) $booking->additional_charges, 0, ',', '.') }}</span></div>
            <div class="mt-2 flex justify-between text-sm"><span>Diskon</span><span>Rp {{ number_format((float) $booking->discount, 0, ',', '.') }}</span></div>
            <div class="mt-3 flex justify-between border-t border-gray-200 pt-3 font-bold dark:border-gray-600"><span>Total</span><span>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</span></div>
        </div>

        @can('cancel', $booking)
            <form method="POST" action="{{ route('member.booking.cancel', $booking) }}" class="mt-6 space-y-3">
                @csrf
                <label for="reason" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Alasan pembatalan</label>
                <textarea id="reason" name="reason" rows="2" required maxlength="500" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500" placeholder="Tuliskan alasan pembatalan"></textarea>
                @error('reason')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700" onclick="return confirm('Batalkan booking ini?')">Batalkan Booking</button>
            </form>
        @endcan
    </article>
@endsection
