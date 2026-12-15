# SportBooking — paket perbaikan

Paket ini mempertahankan kode project yang diunggah dan menerapkan perbaikan pada autentikasi, relasi member, booking, transaksi Midtrans, view booking, path aset, seeder, dan persiapan deployment.

## Perubahan utama

1. Tombol di homepage membedakan pengguna tamu dan pengguna yang sudah login. Pengguna yang sudah login diarahkan ke dashboard, bukan kembali ke `/login`.
2. Login, registrasi, dan Google Login memastikan akun memiliki data `members`. Record member lama dengan email sama akan ditautkan jika belum dimiliki user lain; jika tidak ada, dibuat profil member reguler.
3. Semua route member kembali dilindungi middleware `auth` dan `member.profile`. Dashboard tidak dibuka untuk publik. Middleware `verified` dilepas karena model User pada project belum menerapkan alur verifikasi email wajib dan notifikasi email belum dikonfigurasi. Route verifikasi email tetap tersedia.
4. `bookings.transaction_id` dipakai hanya untuk ID transaksi internal. ID eksternal Midtrans disimpan di `midtrans_transaction_id`. Migration perbaikan mempertahankan nilai eksternal yang sebelumnya tersimpan pada kolom lama jika memungkinkan.
5. Callback Midtrans memverifikasi signature, memeriksa nominal, dan memperbarui status dalam transaksi database. Halaman pembayaran juga memeriksa kepemilikan transaksi.
6. View `member.booking.index` dan `member.booking.show` ditambahkan. Pembuatan booking memvalidasi slot, mengunci record lapangan selama proses pembuatan, dan mengembalikan respons JSON jika slot tidak tersedia.
7. Folder aset `Images` diseragamkan menjadi `images` agar URL bekerja pada filesystem Linux yang case-sensitive.
8. Seeder role/permission dibuat idempotent. Akun demo bawaan hanya dibuat otomatis untuk local/testing; production memerlukan `ADMIN_EMAIL` dan `ADMIN_DEFAULT_PASSWORD`.
9. Booking kedaluwarsa tidak lagi mengunci slot walaupun scheduler terlambat, dan pembatalan mandiri dibatasi pada booking yang sudah dibayar agar nominal transaksi pending tidak berubah di tengah pembayaran.

## Menjalankan di Windows / Laragon

Pastikan PHP 8.2+, Composer, Node.js/npm, MySQL, dan ekstensi PHP yang dibutuhkan Laravel tersedia.

1. Ekstrak ZIP ke folder project.
2. Salin `.env.example` menjadi `.env`.
3. Buat database MySQL kosong, misalnya `booking_lapangan`, lalu sesuaikan `DB_*` pada `.env`.
4. Jalankan:

   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   php artisan storage:link
   npm ci
   npm run build
   php artisan optimize:clear
   php artisan serve --port=8000
   ```

5. Buka `http://127.0.0.1:8000`.
6. Untuk akun demo local, seeder memakai `admin@courtbooking.com` dengan password `password123`; ganti password tersebut sesudah pengujian. Akun tersebut adalah akun admin, bukan akun pelanggan/member khusus.
7. Buat akun member melalui halaman Register untuk menguji alur booking member. Login web juga akan menautkan record `members` yang memiliki email sama dan `user_id` masih kosong.

Jika sebelumnya sudah punya database, **backup database terlebih dahulu** sebelum menjalankan `php artisan migrate`. Migration baru menambah kolom ID Midtrans dan mengubah `bookings.transaction_id` menjadi referensi numerik internal. Nilai non-numerik yang sebelumnya tersimpan di kolom itu dipindahkan ke `midtrans_transaction_id`.

## Konfigurasi integrasi

- **Midtrans:** isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY`. Gunakan key sandbox dan `MIDTRANS_IS_PRODUCTION=false` untuk testing. Atur URL notifikasi Midtrans ke `https://DOMAIN-ANDA/midtrans/callback` ketika sudah dipublikasikan.
- **Google Login:** isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI`. URI callback harus didaftarkan persis di Google Cloud Console.
- **Community Service:** isi `COMMUNITY_SERVICE_URL` dan `COMMUNITY_INTERNAL_API_KEY` hanya jika service eksternal memang tersedia. Kegagalan koneksi normalnya tidak membatalkan proses login.
- **Email:** konfigurasi `MAIL_*` jika ingin mengaktifkan notifikasi email dan proses verifikasi email wajib. Pada paket ini akses member memerlukan login, tetapi tidak diwajibkan `verified` sampai mail flow disiapkan.

## Deployment Azure App Service

- Set document root / startup routing agar web server menyajikan folder `public`, bukan root project.
- Atur seluruh nilai `.env` melalui Application Settings Azure. Jangan unggah `.env` atau kunci rahasia ke repository.
- Gunakan database terkelola (misalnya Azure Database for MySQL) dan jalankan `php artisan migrate --force` setelah backup.
- Jalankan `php artisan storage:link` bila filesystem deployment mendukung symlink. Untuk instance yang tidak mempertahankan file lokal, pindahkan upload user ke object storage yang persisten.
- Jalankan `npm ci && npm run build` sebelum deployment, atau deploy hasil `public/build` yang sudah dibuat.
- Pastikan `storage` dan `bootstrap/cache` dapat ditulisi oleh proses PHP.
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke domain HTTPS, dan isi `ADMIN_EMAIL` serta `ADMIN_DEFAULT_PASSWORD` sebelum menjalankan seeder admin di production.
- Jangan jalankan Midtrans production sebelum key production dan URL callback production diverifikasi.

## Status pemeriksaan paket

- Pemeriksaan syntax PHP pada file aplikasi, route, migration, seeder, dan test berhasil.
- `php artisan route:list` berhasil dijalankan; route dashboard member tercatat dengan middleware `auth` dan `member.profile`.
- Migration dan Feature Test belum dapat dijalankan pada lingkungan pemeriksaan ini karena PHP yang tersedia tidak memiliki driver PDO SQLite/MySQL serta ekstensi PHPUnit seperti DOM, mbstring, XML, dan XMLWriter.
- Build Vite belum dapat dibuat ulang di lingkungan pemeriksaan karena folder `node_modules` dari arsip tidak memiliki binary Rollup untuk Linux. Jalankan `npm ci` lalu `npm run build` di komputer Windows kamu.

Kredensial Google, Midtrans, Community Service, konfigurasi mail, serta database MySQL milik pengguna tidak disertakan. Integrasi tersebut harus dites dengan kredensial dan endpoint milik pemilik project.
