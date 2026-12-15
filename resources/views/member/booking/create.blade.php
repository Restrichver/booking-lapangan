@extends('layouts.member')

@section('content')
    <style>
        .flatpickr-day.full-date {
            background: #fee2e2 !important;
            color: #dc2626 !important;
        }

        .flatpickr-day.almost-date {
            background: #fed7aa !important;
            color: #ea580c !important;
        }

        .flatpickr-day.available-date {
            background: #dcfce7 !important;
            color: #16a34a !important;
        }
    </style>

    <div class="min-h-screen bg-gray-100 py-10">
        <div class="max-w-6xl mx-auto px-4">

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">Booking Lapangan</h1>
                <p class="text-sm text-gray-500">Pilih lapangan dan jadwal</p>
            </div>

            <div class="bg-white rounded-2xl shadow-lg p-6 space-y-6 border">

                <form method="GET" class="flex items-center gap-3">
                    <input id="bookingDate" name="date" value="{{ $selectedDate }}"
                        class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-400">

                    <button type="button"
                        class="bg-emerald-500 text-white px-4 py-2 rounded-lg opacity-60 cursor-not-allowed">
                        Pilih Tanggal
                    </button>
                </form>

                <hr>

                <div class="grid md:grid-cols-2 gap-6">

                    @forelse ($courts as $court)
                        <div class="bg-white rounded-xl shadow border overflow-hidden">

                            <img src="{{ asset('storage/' . $court->image) }}" class="w-full h-40 object-cover">

                            <div class="p-4 space-y-3">

                                <div class="flex justify-between">
                                    <h2 class="font-bold text-lg">{{ $court->name }}</h2>

                                    <div class="text-right">
                                        <p class="text-xs text-gray-400">Total</p>
                                        <p id="totalPrice-{{ $court->id }}" class="text-emerald-600 font-bold">Rp 0</p>
                                    </div>
                                </div>

                                <div class="text-sm text-gray-500">
                                    <p>💰 Rp {{ number_format($court->price_per_hour) }}</p>
                                    <p>👥 {{ $court->capacity }} orang</p>
                                </div>

                                <div class="space-y-2 max-h-40 overflow-y-auto">

                                    @foreach ($timeSlots as $slot)
                                        @php
                                            $isBooked = \App\Models\Booking::where('court_id', $court->id)
                                                ->where('booking_date', $selectedDate)
                                                ->where('time_slot_id', $slot->id)
                                                ->where(function ($q) {
                                                    $q->where('booking_status', 'confirmed')->orWhere(function ($q2) {
                                                        $q2->where('booking_status', 'pending')->where(function ($q3) {
                                                            $q3->whereNull('expired_at')->orWhere(
                                                                'expired_at',
                                                                '>',
                                                                now(),
                                                            );
                                                        });
                                                    });
                                                })
                                                ->exists();
                                        @endphp

                                        <div onclick="toggleSlot(this, {{ $court->price_per_hour }}, {{ $court->id }})"
                                            data-slot="{{ $slot->id }}"
                                            class="slot-item flex justify-between items-center border rounded px-3 py-2 cursor-pointer
    {{ $isBooked ? 'bg-red-100 border-red-300 cursor-not-allowed' : '' }}">

                                            <div class="flex items-center gap-2">
                                                <input type="checkbox" class="slot-checkbox w-4 h-4"
                                                    {{ $isBooked ? 'disabled' : '' }}>
                                                <span class="{{ $isBooked ? 'text-red-600' : '' }}">
                                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}
                                                    -
                                                    {{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}
                                                </span>
                                            </div>

                                            @if ($isBooked)
                                                <span class="bg-red-500 text-white text-xs px-2 py-1 rounded">FULL</span>
                                            @endif

                                        </div>
                                    @endforeach

                                </div>

                                {{-- 🔥 BUTTON --}}
                                <button onclick="submitBooking({{ $court->id }})"
                                    class="w-full bg-emerald-500 hover:bg-emerald-600 text-white py-2 rounded-lg mt-3">
                                    Booking Sekarang
                                </button>

                            </div>
                        </div>
                    @empty
                        <p>Tidak ada lapangan</p>
                    @endforelse

                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedSlots = {};
        let totals = {};
        let activeCourt = null;

        function toggleSlot(el, price, courtId) {

            if (el.classList.contains('cursor-not-allowed')) return;

            const slotId = el.dataset.slot;
            const checkbox = el.querySelector('.slot-checkbox');

            if (activeCourt && activeCourt !== courtId) resetAll();

            activeCourt = courtId;

            if (!selectedSlots[courtId]) {
                selectedSlots[courtId] = [];
                totals[courtId] = 0;
            }

            if (selectedSlots[courtId].includes(slotId)) {
                selectedSlots[courtId] = selectedSlots[courtId].filter(id => id != slotId);
                el.classList.remove('bg-emerald-100');
                checkbox.checked = false;
                totals[courtId] -= price;
            } else {
                selectedSlots[courtId].push(slotId);
                el.classList.add('bg-emerald-100');
                checkbox.checked = true;
                totals[courtId] += price;
            }

            updateTotal(courtId);
        }

        function updateTotal(courtId) {
            document.getElementById('totalPrice-' + courtId).innerText =
                'Rp ' + (totals[courtId] || 0).toLocaleString('id-ID');
        }

        function resetAll() {
            document.querySelectorAll('.slot-item').forEach(el => {
                el.classList.remove('bg-emerald-100');
                const cb = el.querySelector('.slot-checkbox');
                if (cb) cb.checked = false;
            });

            selectedSlots = {};
            totals = {};
            activeCourt = null;

            document.querySelectorAll('[id^="totalPrice-"]').forEach(el => {
                el.innerText = 'Rp 0';
            });
        }

        function submitBooking(courtId) {

            if (!selectedSlots[courtId] || selectedSlots[courtId].length === 0) {
                alert('Pilih slot dulu!');
                return;
            }

            fetch("{{ route('member.booking.store') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    court_id: courtId,
                    date: document.getElementById('bookingDate').value,
                    slots: selectedSlots[courtId]
                })
            })
            .then(res => res.json())
            .then((data) => {

                if (data.error) {
                    alert(data.error);
                    return;
                }

                const lanjut = confirm("Booking berhasil!\n\nLanjut ke pembayaran?");

                if (lanjut) {

                    window.location.href = `/member/transaction/${data.transaction_id}/payment`;

                } else {

                    resetAll();

                }

            })
            .catch(() => {
                alert('Terjadi kesalahan!');
            });
        }

        // CALENDAR
        const dateStatus = @json($dateStatus);

        flatpickr("#bookingDate", {
            dateFormat: "Y-m-d",
            onChange: (s, d) => {
                if (d) window.location.replace(`?date=${d}`);
            },
            onReady: (s, d, i) => colorDates(i),
            onMonthChange: (s, d, i) => colorDates(i),
            onYearChange: (s, d, i) => colorDates(i)
        });

        function colorDates(instance) {
            const days = instance.calendarContainer.querySelectorAll(".flatpickr-day");

            days.forEach(day => {
                if (!day.dateObj) return;

                const y = day.dateObj.getFullYear();
                const m = String(day.dateObj.getMonth() + 1).padStart(2, '0');
                const d = String(day.dateObj.getDate()).padStart(2, '0');

                const fullDate = `${y}-${m}-${d}`;
                const status = dateStatus[fullDate] ?? 'available';

                day.classList.remove("full-date", "almost-date", "available-date");

                if (status === 'full') day.classList.add("full-date");
                else if (status === 'almost') day.classList.add("almost-date");
                else day.classList.add("available-date");
            });
        }
    </script>
@endsection
