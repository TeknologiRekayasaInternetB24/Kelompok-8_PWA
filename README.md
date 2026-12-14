# Rumah Sarapan Pak Nardi

Aplikasi web pemesanan sarapan, menu harian, dan katering acara berbasis **Laravel** dan **Filament**.

## Tech Stack

- **PHP** `^8.3`
- **Laravel** `^13.17`
- **Filament** `^5.11` (Admin Panel)
- **Tailwind CSS** `^4.0` & **Vite** `^8.0`
- **Pest** `^4.7` (Testing)
- **SQLite** (konfigurasi default pada `.env.example`)

## Fitur Utama

### Sisi Pelanggan
- **Menu Harian (`/`)**: Menampilkan daftar menu berdasarkan hari dalam seminggu, kategori, dan kuota harian yang tersedia.
- **Pemesanan Reguler (`POST /order`)**: Pemesanan menu harian dengan pilihan waktu pengiriman dan metode pembayaran.
- **Pesanan Khusus / Katering Acara (`/pesanan-khusus`)**: Formulir pengajuan pesanan dalam jumlah besar atau kebutuhan acara khusus.
- **Pelacakan Pesanan (`/tracking`)**: Memantau status pesanan.
- **Autentikasi & Riwayat (`/login`, `/register`, `/pesanan-saya`)**: Login/registrasi pelanggan dan melihat daftar pesanan pribadi.

### Panel Admin (`/admin`)
Dikelola menggunakan Filament Admin Panel dengan resource berikut:
- **Manajemen Menu**: Kategori (`CategoryResource`), Daftar Makanan (`FoodItemResource`), dan Jadwal Menu Harian (`DailyMenuResource`).
- **Transaksi & Pesanan**: Pesanan Reguler (`OrderResource`) dan Pesanan Khusus (`SpecialOrderResource`).
- **Sistem**: Notifikasi Aplikasi (`AppNotificationResource`) dan Pengguna (`UserResource`).
- **Dashboard Widget**: Ringkasan statistik (`StatsOverview`).

## Cara Menjalankan di Lokal

1. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Siapkan Database & Seeder**
   Pastikan file `database/database.sqlite` tersedia (jika menggunakan SQLite), lalu jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   ```
   Seeder (`DatabaseSeeder`) menyediakan data awal kategori, menu makanan, jadwal menu harian, contoh pesanan, serta akun demo:
   - **Admin**: `admin@catering.test` / `password`
   - **Pelanggan**: `budi@gmail.com` / `password`

4. **Build Aset & Jalankan Server**
   ```bash
   npm run build
   php artisan serve
   ```
   Atau jalankan server, queue listener, dan Vite secara bersamaan:
   ```bash
   composer run dev
   ```

5. **Menjalankan Pengujian**
   ```bash
   php artisan test
   ```


## Keamanan Akun & Pengelolaan Cache

### Password dan autentikasi
- Password akun disimpan dalam bentuk hash menggunakan Laravel's hashed password cast, bukan plaintext.
- Password baru minimal 8 karakter dan wajib mengandung huruf serta angka.
- Endpoint login dibatasi maksimal 5 percobaan per menit untuk mengurangi risiko brute force.
- Autentikasi dua faktor menggunakan TOTP yang kompatibel dengan Google Authenticator, Authy, 2FAS, atau aplikasi authenticator lain.
- Aktivasi 2FA dikonfirmasi dengan kode 6 digit. Pengguna mendapat 10 recovery code sekali pakai.
- 2FA diwajibkan untuk administrator sebelum membuka panel admin. Pelanggan dapat mengaktifkannya secara opsional.
- Secret TOTP disimpan dalam bentuk terenkripsi. Recovery code disimpan dalam bentuk hash.

Buka **Keamanan** setelah login atau kunjungi `/account/security`. Saat mengaktifkan 2FA, pilih opsi *Enter setup key* di aplikasi authenticator dan masukkan secret yang ditampilkan, lalu verifikasi kode 6 digit.

### Cache
Aplikasi hanya menyimpan data katalog publik yang aman untuk di-cache:
- Menu harian: 180 detik (3 menit).
- Kategori menu: 600 detik (10 menit).

Nilai dapat diubah melalui `MENU_DAILY_CACHE_TTL` dan `MENU_CATEGORIES_CACHE_TTL` di file `.env`. Cache katalog otomatis dihapus ketika kategori, makanan, atau jadwal menu berubah. Cache hari terkait juga dihapus setelah transaksi memperbarui kuota. Data akun, password, keranjang, dan transaksi tidak di-cache.
