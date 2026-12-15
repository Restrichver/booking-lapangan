@extends('layouts.member')

@section('content')
    <div class="container">
        <h2 class="text-2xl font-bold text-white mb-6">
        Riwayat Booking
        </h2>

            @forelse ($bookings as $booking)
        <div class="bg-gray-100 rounded-xl shadow p-5 mb-4 hover:shadow-md transition">

            <h3 class="text-lg font-bold text-gray-800">
                {{ $booking->court->name ?? '-' }}
            </h3>

            <p class="text-sm text-gray-500 mt-1">
                {{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}
                • {{ $booking->timeSlot->start_time ?? '' }} - {{ $booking->timeSlot->end_time ?? '' }}
            </p>

            <p class="mt-2 text-gray-700">
                <strong>Harga:</strong> Rp {{ number_format($booking->total_price, 0, ',', '.') }}
            </p>

            <p class="mt-2">
                <strong>Status:</strong>
                <span class="
                    px-3 py-1 text-xs rounded-full font-semibold
                    {{ $booking->payment_status == 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}
                ">
                    {{ ucfirst($booking->payment_status) }}
                </span>
            </p>

            @if ($booking->payment_status == 'paid')
                <button onclick="openTicket({{ $booking->id }})"
                    class="mt-4 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm">
                    🎟️ Lihat Tiket
                </button>
            @endif

            </div>
        @empty
            <p class="text-gray-500">Tidak ada riwayat booking.</p>
        @endforelse

        {{ $bookings->links() }}
    </div>

    {{-- 🔥 MODAL E-TICKET --}}
    <div id="ticketModal"
        style="
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.6);
    justify-content:center;
    align-items:center;
    z-index:999;
">

        <div id="ticketContent"
            style="
        background:white;
        width:350px;
        border-radius:15px;
        overflow:hidden;
        font-family:sans-serif;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    ">
        </div>

    </div>

    {{-- 🔥 SCRIPT --}}
    <script>
        function openTicket(id) {
            const bookings = @json($bookings->items());
            const booking = bookings.find(b => b.id == id);

            if (!booking) return;

            let html = `
        <div style="
            background:linear-gradient(135deg, #28a745, #20c997);
            color:white;
            padding:15px;
            text-align:center;
        ">
            <h3 style="margin:0;">🎟️ E-Ticket</h3>
            <small>SportBooking</small>
        </div>

        <div style="padding:20px; border-bottom:2px dashed #ccc;">
            <h4>${booking.court?.name ?? '-'}</h4>
            <p>${booking.booking_date}</p>
            <p>${booking.time_slot?.start_time ?? ''} - ${booking.time_slot?.end_time ?? ''}</p>
        </div>

        <div style="padding:20px;">

            <p><strong>Nama:</strong><br>
            <span style="
                background:#f0f0f0;
                padding:5px 10px;
                border-radius:8px;
                display:inline-block;
            ">
                ${booking.member?.user?.name ?? 'Member'}
            </span></p>

            <p><strong>Harga:</strong><br>
            Rp ${parseInt(booking.total_price).toLocaleString()}</p>

            <p><strong>Status:</strong><br>
            <span style="
                background:#d4edda;
                color:#155724;
                padding:5px 10px;
                border-radius:20px;
                font-weight:bold;
            ">PAID</span></p>

<p><strong>Kode Booking:</strong><br>
<span style="
    display:inline-block;
    margin-top:5px;
    background:#e6f7ff;
    padding:8px 12px;
    border-radius:10px;
    font-weight:bold;
">
    ${booking.booking_code ?? 'BOOK-'+booking.id}
</span></p>
        </div>

        <div style="
            padding:15px;
            text-align:center;
            border-top:2px dashed #ccc;
        ">
            <button onclick="closeTicket()" style="
                background:#333;
                color:white;
                border:none;
                padding:8px 15px;
                border-radius:8px;
                cursor:pointer;
            ">
                Tutup
            </button>
        </div>
    `;

            document.getElementById('ticketContent').innerHTML = html;
            document.getElementById('ticketModal').style.display = 'flex';
        }

        function closeTicket() {
            document.getElementById('ticketModal').style.display = 'none';
        }
    </script>
@endsection
