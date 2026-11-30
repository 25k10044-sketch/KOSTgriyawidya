# Kos Griya Widya 2

Aplikasi operasional kos berbasis Laravel, MySQL, dan Blade. Halaman publik menampilkan katalog kamar, fasilitas, aturan, lokasi OpenStreetMap, dan kontak WhatsApp. Portal internal menyediakan ringkasan owner, pengelolaan penghuni/kamar/tagihan untuk penjaga, serta unggah bukti pembayaran dan notifikasi untuk penghuni.

## Kebutuhan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, dan `fileinfo`
- Composer
- MySQL 8+
- Node.js dan npm

## Menjalankan aplikasi

1. Salin `.env.example` menjadi `.env`, lalu isi koneksi MySQL dan `APP_URL`.
2. Buat database MySQL `kos_griya_widya`.
3. Isi akun awal owner dan penjaga melalui `OWNER_NAME`, `OWNER_EMAIL`, `OWNER_PASSWORD`, `WARDEN_NAME`, `WARDEN_EMAIL`, dan `WARDEN_PASSWORD`. Kata sandi wajib minimal 12 karakter. Nilai ini hanya dibaca saat seeding. Contoh email lokal:

   | Peran | Nama lokal | Email |
   | --- | --- | --- |
   | Pemilik kos | Pemilik Kos | `owner@kost.local` |
   | Penjaga kos | Pak Prayit | `penjaga@kost.local` |
   | Penghuni | Penghuni Demo | `penghuni@kost.local` |

   Masukkan nama dan email owner/penjaga ke `.env` sebelum `php artisan migrate --seed`, lalu tetapkan kata sandi lokal sendiri (minimal 12 karakter) pada variabel password yang sesuai. Tidak ada kata sandi bawaan. Penghuni dapat mendaftar lewat **Daftar dengan Google**. Pendaftaran akan menunggu Pak Prayit mengisi nomor WhatsApp dan menetapkan kamar di menu **Penghuni & kamar** sebelum akun aktif. Email contoh `penghuni@kost.local` hanya untuk dokumentasi; untuk login gunakan akun Google yang sama dengan pendaftaran.
4. Atur kredensial OAuth Google (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI`). Redirect URI yang sama harus didaftarkan pada Google Cloud.
5. Isi `WARDEN_WHATSAPP_NUMBER` dalam format internasional angka saja untuk tautan WhatsApp. Isi `KOST_PAYMENT_BANK`, `KOST_PAYMENT_ACCOUNT_NUMBER`, dan `KOST_PAYMENT_ACCOUNT_HOLDER` agar rekening tujuan tampil pada tagihan penghuni. Nilai rekening disimpan di `.env`/secret store, bukan di repository. Atur `KOST_MAP_LATITUDE` dan `KOST_MAP_LONGITUDE` dengan koordinat lokasi yang benar agar peta tampil.
6. Jalankan:

   ```sh
   composer install
   php artisan key:generate
   php artisan migrate --seed
   npm install
   npm run build
   php artisan storage:link
   php artisan serve
   ```

Tanpa koordinat, halaman publik menampilkan petunjuk bahwa lokasi peta belum dikonfigurasi. Tombol WhatsApp baru aktif setelah nomor penjaga diisi. Jangan mengisi koordinat atau nomor dengan data perkiraan.

Untuk login Google lokal, selalu mulai dari host yang sama persis seperti `APP_URL` dan `GOOGLE_REDIRECT_URI` (default: `http://localhost:8000`). Jangan memulai login lewat `127.0.0.1` lalu kembali ke `localhost`, atau sebaliknya. Jika callback memberi pesan sesi kedaluwarsa, buka kembali halaman login pada host tersebut dan ulangi alur satu kali di tab yang sama; jangan menonaktifkan validasi state OAuth.

Saat inventaris kamar atau data penghuni belum dimasukkan, halaman publik menampilkan angka awal perkiraan dari `KOST_INITIAL_VACANCIES` dan `KOST_INITIAL_ACTIVE_TENANTS`. Setelah data inventaris/penghuni tersedia, angka ditampilkan dari database.

## Alur awal operasional

1. Masuk sebagai penjaga memakai akun yang disiapkan lewat seeder.
2. Tambahkan data semua kamar dari menu **Penghuni & kamar**; pilihan tipe otomatis memakai harga yang ditentukan. Lengkapi ukuran kamar jika diketahui.
3. Penghuni mendaftar melalui **Daftar dengan Google**. Pak Prayit meninjau pendaftaran, mengisi nomor WhatsApp, memilih kamar kosong, lalu menyetujui akun. Penghuni yang sudah disetujui masuk melalui **Masuk dengan Google** memakai alamat yang sama. Pak Prayit tetap dapat mencatat penghuni secara langsung dari formulir **Catat penghuni**.
4. Buat tagihan bulanan untuk penghuni aktif. Penghuni mengunggah bukti transfer; penjaga atau owner dapat menyetujui atau menolak dengan catatan setelah memeriksa bukti secara manual.
5. Owner memantau pemasukan terverifikasi, status keterisian, dan arsip bukti dari dashboard. Arsip menyimpan nama file, tipe, ukuran, dan fingerprint SHA-256 untuk mendukung pemeriksaan bukti. Sistem tidak dapat menjamin keaslian transfer secara otomatis, jadi persetujuan tetap memerlukan pencocokan manual bukti dengan rekening bank dan catatan transfer. Pada bagian **Foto kost**, owner dapat mengunggah maksimal 6 foto untuk mengganti gambar utama dan mengisi galeri di halaman publik; foto dapat dihapus dari panel yang sama.

## Keamanan dan batasan

- Bukti pembayaran disimpan pada disk privat dan hanya dapat diakses penghuni terkait, penjaga, dan owner yang sudah login.
- Role tidak dapat dipilih melalui halaman pendaftaran. Akun owner/warden dibuat dari konfigurasi seeder; pendaftaran penghuni Google berstatus menunggu dan hanya penjaga yang dapat mengaktifkannya dengan menetapkan nomor WhatsApp dan kamar.
- WhatsApp merupakan tautan `wa.me` untuk pesan manual, bukan pengiriman otomatis.
- Nomor kamar, rincian penghuni, foto kost/kamar, dan koordinat tidak disediakan dalam spesifikasi; masukkan data operasional yang sudah diverifikasi sebelum digunakan.
- Data inventaris kamar tidak dibuat-buat. Isi seluruh kamar melalui panel penjaga agar angka okupansi dan ketersediaan mencerminkan data aktual.

## Pengujian

```sh
php artisan test
```

## Dokumentasi & Laporan Pengujian

- [Dokumentasi Sistem Lengkap (System Documentation)](docs/SYSTEM_DOCUMENTATION.md)
- [Skenario dan Hasil Pengujian (Testing Scenarios & Results)](docs/TESTING_SCENARIOS_AND_RESULTS.md)


