<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran Booking - SportBooking</title>
    <script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}"></script>
    <style>
        body { font-family: Arial, sans-serif; display: grid; place-items: center; min-height: 100vh; margin: 0; background: #f3f4f6; }
        .card { width: min(420px, calc(100% - 40px)); box-sizing: border-box; background: #fff; padding: 30px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,.08); text-align: center; }
        button { background: #16a34a; color: #fff; border: 0; border-radius: 10px; padding: 13px 22px; font-size: 16px; font-weight: 700; cursor: pointer; }
        button:disabled { opacity: .6; cursor: wait; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <main class="card">
        <h2>💳 Pembayaran Booking</h2>
        <p class="muted">Pastikan detail transaksi sudah benar sebelum melanjutkan.</p>
        @if (isset($transaction))
            <p><strong>Kode transaksi:</strong> {{ $transaction->transaction_code }}</p>
            <p><strong>Total:</strong> Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</p>
        @elseif (isset($booking))
            <p><strong>Kode booking:</strong> {{ $booking->booking_code }}</p>
            <p><strong>Total:</strong> Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
        @endif
        <button id="pay-button" type="button">Bayar Sekarang</button>
        <p id="payment-message" class="muted" role="status" aria-live="polite"></p>
    </main>

    <script>
        const payButton = document.getElementById('pay-button');
        const message = document.getElementById('payment-message');

        payButton.addEventListener('click', function () {
            if (typeof window.snap === 'undefined') {
                message.textContent = 'Midtrans Snap gagal dimuat. Periksa koneksi dan konfigurasi client key.';
                return;
            }

            payButton.disabled = true;
            window.snap.pay(@json($snapToken), {
                onSuccess: function () {
                    message.textContent = 'Pembayaran diterima. Status booking akan diperbarui oleh notifikasi Midtrans.';
                    window.location.href = @json(route('member.booking.history'));
                },
                onPending: function () {
                    message.textContent = 'Pembayaran masih menunggu. Kamu dapat memeriksa statusnya di riwayat booking.';
                    payButton.disabled = false;
                },
                onError: function () {
                    message.textContent = 'Pembayaran gagal. Silakan coba kembali atau pilih metode lain.';
                    payButton.disabled = false;
                },
                onClose: function () {
                    message.textContent = 'Jendela pembayaran ditutup. Transaksi tetap dapat dilanjutkan selama belum kedaluwarsa.';
                    payButton.disabled = false;
                }
            });
        });
    </script>
</body>
</html>
