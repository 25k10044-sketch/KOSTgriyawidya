# Dokumentasi Sistem (System Documentation)
**Aplikasi Operasional Kos Griya Widya 2**  
*Versi: 2.1 (Revisi Komprehensif)*  
*Tanggal: 30 November 2026*  

---

## 1. Ikhtisar Sistem (System Overview)

Aplikasi Web **Kos Griya Widya 2** adalah sistem manajemen operasional hunian kost khusus putri yang dirancang untuk mengintegrasikan proses bisnis kos secara menyeluruh, transparan, dan aman. Sistem ini melayani tiga kelompok pengguna utama:
1. **Publik / Calon Penghuni**: Menjelajahi katalog kamar, harga, fasilitas, aturan tata tertib kos, peta lokasi OpenStreetMap, alamat jalan, serta kontak langsung ke penjaga kos (Pak Prayit).
2. **Penghuni (Tenant)**: Portal mandiri untuk memantau status tagihan bulanan, melihat detail rekening tujuan transfer bank, mengunggah bukti pembayaran, serta menerima pesan/notifikasi verifikasi.
3. **Penjaga Kos (Warden / Pak Prayit)**: Mengelola kamar (tambah, edit ukuran, status ketersediaan, foto), meninjau dan menyetujui pendaftaran penghuni, membuat tagihan bulanan massal, memverifikasi bukti transfer, serta mengirim pengingat pembayaran WhatsApp.
4. **Pemilik Kos (Owner)**: Dasbor ringkasan pemasukan keuangan 6 bulan terakhir, tingkat keterisian kamar (*occupancy rate*), arsip riwayat bukti transfer lengkap dengan verifikasi checksum SHA-256 dan catatan audit manual.

---

## 2. Arsitektur & Tumpukan Teknologi (Tech Stack)

```
┌────────────────────────────────────────────────────────────────────────┐
│                        LAPISAN ANTARMUKA PENGGUNA                      │
│        Blade Templates + Tailwind CSS + Vite Asset Bundling            │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │ HTTP / HTTPS
┌───────────────────────────────────▼────────────────────────────────────┐
│                       LAPISAN APLIKASI (LARAVEL)                       │
│  - Multi-Role Auth Guard (Tenant, Warden, Owner)                       │
│  - Rate Limiting & CSRF Protection                                     │
│  - ErrorReportService (Global Exception Handler & CLI Reporter)        │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │ Eloquent ORM & Query Builder
┌───────────────────────────────────▼────────────────────────────────────┐
│                         LAPISAN BASIS DATA                             │
│  - Tables: users, rooms, bills, payment_proofs, error_logs             │
│  - Database Engine Triggers (Auditing: INSERT / UPDATE / DELETE)       │
│  - Audit Logs Table: database_trigger_logs                             │
└────────────────────────────────────────────────────────────────────────┘
```

* **Bahasa Pemrograman**: PHP 8.4 (ZTS / Visual C++ 2022 x64)
* **Framework Utama**: Laravel Framework 13.x (Modular, Robust MVC)
* **Mesin Basis Data**:
  * Pengembangan & Testing: SQLite Engine (dengan dukungan Trigger & JSON functions)
  * Produksi: MySQL 8.0+ (InnoDB Engine dengan Triggers)
* **Frontend**: Laravel Blade Engine, Tailwind CSS, Vite Compiler
* **Keamanan & Autentikasi**:
  * Google OAuth 2.0 via `laravel/socialite`
  * Hashing Kata Sandi Bcrypt (Rounds 12)
  * Pembatasan Percobaan Masuk (*Throttle / Rate Limiting*)
  * Checksum SHA-256 untuk berkas bukti transfer
  * Isolasi Berkas Privat (Storage disk privat untuk bukti transfer)

---

## 3. Skema Basis Data & Kamus Data (Data Dictionary)

### 3.1 Tabel Entitas Utama

#### A. Tabel `users`
Menyimpan identitas pengguna dan kredensial multi-peran.
| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED (PK) | Pengidentifikasi unik |
| `name` | VARCHAR(255) | Nama lengkap pengguna |
| `email` | VARCHAR(255) (UNIQUE) | Alamat email (juga untuk Google OAuth) |
| `password` | VARCHAR(255) | Hash kata sandi |
| `role` | ENUM('owner', 'warden', 'tenant') | Hak akses pengguna |
| `phone` | VARCHAR(30) (NULLABLE) | Nomor kontak WhatsApp penghuni |
| `is_active` | BOOLEAN (DEFAULT 0) | Status aktifitas akun penghuni |
| `registration_status` | ENUM('pending', 'approved') | Status persetujuan akun pendaftar |
| `google_id` | VARCHAR(255) (NULLABLE) | Pengidentifikasi unik Google |
| `created_at` / `updated_at` | TIMESTAMP | Waktu pembuatan & pembaruan |

#### B. Tabel `rooms`
Menyimpan inventaris unit kamar fisik kos.
| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED (PK) | Pengidentifikasi kamar |
| `name` | VARCHAR(50) (UNIQUE) | Nomor atau nama kamar (misal: "Kamar 01") |
| `type` | ENUM('Standard', 'Ekonomis', 'Kamar mandi dalam') | Tipe kamar |
| `size` | VARCHAR(50) (NULLABLE) | Dimensi kamar (misal: "3 x 3 m") |
| `status` | ENUM('vacant', 'occupied') | Status keterisian kamar |
| `monthly_price` | INT UNSIGNED | Tarif sewa bulanan (Rp) |
| `photo_path` | VARCHAR(255) (NULLABLE) | Path berkas foto kamar di storage publik |
| `tenant_id` | BIGINT UNSIGNED (NULLABLE) | Relasi ke `users.id` yang menghuni |

#### C. Tabel `bills`
Menyimpan catatan tagihan sewa kos bulanan.
| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED (PK) | ID unik tagihan |
| `tenant_id` | BIGINT UNSIGNED | Relasi ke `users.id` (penghuni) |
| `billing_month` | DATE | Bulan sewa tagihan (format YYYY-MM-01) |
| `amount` | INT UNSIGNED | Nominal tagihan (mengikuti harga kamar) |
| `due_date` | DATE | Tanggal batas jatuh tempo pembayaran |
| `status` | ENUM('unpaid', 'pending', 'paid') | Status pembayaran tagihan |

#### D. Tabel `payment_proofs`
Menyimpan berkas struk bukti transfer dan status verifikasi.
| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED (PK) | ID unik bukti |
| `bill_id` | BIGINT UNSIGNED | Relasi ke `bills.id` |
| `file_path` | VARCHAR(255) | Lokasi berkas di disk privat (`storage/app/payment-proofs`) |
| `original_name` | VARCHAR(255) (NULLABLE) | Nama asli file yang diunggah |
| `mime_type` | VARCHAR(100) (NULLABLE) | Tipe MIME file (image/jpeg, png, webp) |
| `file_size` | BIGINT UNSIGNED (NULLABLE) | Ukuran berkas dalam bytes (Maks 5MB) |
| `sha256` | VARCHAR(64) (NULLABLE) | Hash SHA-256 untuk mendeteksi integritas berkas |
| `status` | ENUM('pending', 'approved', 'rejected') | Status keputusan verifikasi |
| `verified_by` | BIGINT UNSIGNED (NULLABLE) | Relasi ke `users.id` petugas yang memverifikasi |
| `review_note` | TEXT (NULLABLE) | Catatan alasan penolakan atau hasil verifikasi |

---

### 3.2 Tabel Sistem Audit & Logging

#### E. Tabel `database_trigger_logs`
Menampung log audit otomatis yang dihasilkan oleh Database Engine Triggers.
| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED (PK) | ID log audit |
| `table_name` | VARCHAR(50) | Nama tabel yang dimanipulasi (`bills`, `payment_proofs`, dll) |
| `action` | VARCHAR(10) | Jenis tindakan: `INSERT`, `UPDATE`, atau `DELETE` |
| `record_id` | VARCHAR(50) | Kunci primer record terkait |
| `old_values` | TEXT / JSON (NULLABLE) | Nilai kolom sebelum perubahan |
| `new_values` | TEXT / JSON (NULLABLE) | Nilai kolom setelah perubahan |
| `performed_at` | TIMESTAMP | Waktu eksekusi mutasi pada tingkat basis data |

#### F. Tabel `error_logs`
Menampung data pengecualian (*exceptions*) dan diagnosa kegagalan aplikasi.
| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED (PK) | ID log error |
| `severity` | VARCHAR(20) | Tingkat keparahan (`error`, `warning`, `critical`) |
| `exception_class` | VARCHAR(255) (NULLABLE) | Nama class exception |
| `message` | TEXT | Pesan error |
| `file` | VARCHAR(500) (NULLABLE) | Berkas kode sumber pemicu error |
| `line` | INT (NULLABLE) | Nomor baris kode pemicu |
| `url` | VARCHAR(1000) (NULLABLE) | URL request yang memicu error |
| `method` | VARCHAR(10) (NULLABLE) | Metode HTTP (GET, POST, dll) |
| `ip_address` | VARCHAR(45) (NULLABLE) | Alamat IP pengguna |
| `user_id` | BIGINT UNSIGNED (NULLABLE) | ID pengguna yang login saat error terjadi |
| `context` | JSON (NULLABLE) | Konteks tambahan (User Agent, Payload) |
| `stack_trace` | TEXT (NULLABLE) | Rekam jejak tumpukan fungsi (*trace*) |

---

## 4. Arsitektur Audit Log Menggunakan Trigger (Database Triggers)

Untuk menjamin **Integritas Data dan Anti-Tampering**, pelacakan perubahan data tidak hanya mengandalkan logika aplikasi (PHP), melainkan ditanamkan langsung pada mesin basis data menggunakan **Database Triggers**:

```
                       ┌─────────────────────────┐
                       │  Aplikasi Web / Artisan │
                       └────────────┬────────────┘
                                    │ Query INSERT / UPDATE / DELETE
                                    ▼
       ┌────────────────────────────────────────────────────────┐
       │             DATABASE ENGINE (MySQL / SQLite)           │
       │                                                        │
       │  ┌──────────────┐                  ┌────────────────┐  │
       │  │ Tabel Target │ ─── TRIGGER ───▶ │ database_      │  │
       │  │ (bills, dll) │  (AFTER ACTION)  │ trigger_logs   │  │
       │  └──────────────┘                  └────────────────┘  │
       └────────────────────────────────────────────────────────┘
```

### Daftar Trigger yang Terpasang:
1. `trg_bills_after_insert`: Merekam setiap pembuatan tagihan baru (menyimpan `tenant_id`, `amount`, `status`, `due_date`).
2. `trg_bills_after_update`: Merekam perubahan status pembayaran tagihan (menyimpan `old_values` dan `new_values`).
3. `trg_bills_after_delete`: Merekam penghapusan tagihan dengan rincian data sebelum terhapus.
4. `trg_proofs_after_insert`: Merekam pengunggahan bukti pembayaran oleh penghuni.
5. `trg_proofs_after_update`: Merekam keputusan peninjauan bukti transfer (`approved` atau `rejected`), nama pemeriksa, dan catatan penolakan.
6. `trg_proofs_after_delete`: Merekam penghapusan berkas bukti transfer.
7. `trg_rooms_after_insert`: Merekam penambahan unit kamar baru ke inventaris.
8. `trg_rooms_after_update`: Merekam perubahan kamar, status kosong/terisi, dan penghuni yang menempati.
9. `trg_users_after_update`: Merekam perubahan status aktivasi penghuni dan status verifikasi pendaftaran.

---

## 5. Layanan Pelaporan Error (Error Log & Reporting Service)

Sistem mengimplementasikan `App\Services\ErrorReportService` yang terpasang pada pipeline *Global Exception Handler* di `bootstrap/app.php`:

### 5.1 Fitur Layanan:
1. **Penangkapan Otomatis**: Setiap *unhandled exception* secara otomatis ditangkap, diekstrak konteksnya (URL, Method, IP, User ID), lalu ditulis ke dua tempat:
   * Berkas rotasi harian: `storage/logs/error-reports-YYYY-MM-DD.log`
   * Basis data: Tabel `error_logs` untuk rekapitulasi cepat.
2. **Prinsip Fail-Safe**: Jika terjadi kegagalan koneksi basis data, pelaporan error beralih otomatis ke *file stream* lokal tanpa mengganggu alur sistem.
3. **Perintah Artisan CLI**:
   * Menampilkan statistik metrik error:
     ```sh
     php artisan error:report
     ```
   * Menampilkan daftar error dengan batas jumlah:
     ```sh
     php artisan error:report --limit=15
     ```
   * Menguji pipeline pelaporan error:
     ```sh
     php artisan error:report --test
     ```

---

## 6. Direktori Rute Aplikasi (Routing & Middleware)

| Metode | URI Rute | Nama Rute | Middleware | Deskripsi Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `home` | `web` | Katalog kamar, fasilitas, aturan, peta, & footer |
| `GET` | `/login` | `login` | `web` | Halaman login multi-peran |
| `POST` | `/login` | `login.store` | `web, throttle:10,1` | Otentikasi masuk pengguna |
| `GET` | `/register` | `register` | `web` | Halaman pendaftaran calon penghuni |
| `POST` | `/register` | `register.store` | `web, throttle:10,1` | Simpan pendaftaran baru (status pending) |
| `GET` | `/auth/google` | `google.redirect` | `web` | Redirect ke halaman persetujuan Google |
| `GET` | `/auth/google/callback` | `google.callback` | `web` | Callback OAuth Google |
| `POST` | `/logout` | `logout` | `web, auth` | Keluar dari sesi aplikasi |
| `GET` | `/dashboard` | `dashboard` | `web, auth` | Router dashboard sesuai peran pengguna |
| `GET` | `/my-bills` | `resident.bills` | `web, auth, role:tenant` | Portal tagihan penghuni & nomor rekening |
| `POST` | `/my-bills/{bill}/proof`| `resident.proofs.store`| `web, auth, role:tenant` | Unggah struk bukti transfer |
| `GET` | `/payment-proofs/{proof}`| `proof.show` | `web, auth` | Pratinjau gambar bukti transfer privat |
| `GET` | `/warden/residents` | `warden.residents` | `web, auth, role:warden` | Daftar kamar & pendaftar Google/Email |
| `PATCH`| `/warden/residents/{id}/approve` | `warden.residents.approve` | `web, auth, role:warden` | Setujui akun, beri kamar & no WA |
| `PATCH`| `/warden/residents/{id}` | `warden.residents.update` | `web, auth, role:warden` | Edit nomor WA / pindahkan kamar |
| `PATCH`| `/warden/residents/{id}/status` | `warden.residents.status` | `web, auth, role:warden` | Aktifkan / Nonaktifkan akun penghuni |
| `DELETE`| `/warden/residents/{id}` | `warden.residents.destroy`| `web, auth, role:warden` | Hapus akun penghuni (jika bebas tagihan) |
| `POST` | `/warden/residents` | `warden.residents.store` | `web, auth, role:warden` | Catat langsung penghuni offline |
| `POST` | `/warden/rooms` | `warden.rooms.store` | `web, auth, role:warden` | Tambah kamar fisik baru |
| `PATCH`| `/warden/rooms/{room}` | `warden.rooms.update` | `web, auth, role:warden` | Edit nama, tipe, ukuran, atau status |
| `PATCH`| `/warden/rooms/{room}/photo` | `warden.rooms.photo.update` | `web, auth, role:warden` | Ganti foto katalog kamar |
| `DELETE`| `/warden/rooms/{room}` | `warden.rooms.destroy` | `web, auth, role:warden` | Hapus unit kamar kosong |
| `GET` | `/warden/bills` | `warden.bills` | `web, auth, role:warden` | Daftar tagihan & antrean verifikasi |
| `POST` | `/warden/bills/generate`| `warden.bills.generate`| `web, auth, role:warden` | Buat tagihan bulanan massal |
| `PATCH`| `/warden/bills/{bill}/status` | `warden.bills.status` | `web, auth, role:warden` | Ubah status bayar manual |
| `PATCH`| `/warden/payment-proofs/{proof}` | `warden.payments.review` | `web, auth, role:warden` | Setujui atau tolak bukti transfer |
| `GET` | `/warden/reminders/{tenant}` | `warden.reminders` | `web, auth, role:warden` | Tautan WhatsApp tagihan ke penghuni |
| `GET` | `/warden/property-photos` | `warden.property-photos` | `web, auth, role:warden` | Kelola galeri foto kost (maks 6 foto) |
| `GET` | `/owner/payments` | `owner.payments` | `web, auth, role:owner` | Arsip seluruh bukti transfer & SHA-256 |
| `PATCH`| `/owner/payment-proofs/{proof}` | `owner.payments.review` | `web, auth, role:owner` | Verifikasi manual bukti transfer owner |

---

## 7. Alur Kerja Bisnis (Core Business Workflows)

### 7.1 Pendaftaran & Aktivasi Penghuni
1. Calon penghuni mendaftar melalui tombol **Daftar dengan Google** atau formulir pendaftaran email.
2. Akun dibuat dengan status `registration_status = pending` dan `is_active = false`. Calon penghuni belum dapat masuk portal.
3. Penjaga kos (Pak Prayit) membuka menu **Penghuni & kamar**, melihat identitas pendaftar, melengkapi nomor WhatsApp aktif, memilih unit kamar kosong yang disepakati, lalu menekan **Setujui & aktifkan akun**.
4. Kamar berubah status menjadi `occupied`, akun penghuni menjadi `approved` & `is_active = true`.
5. Penghuni dapat langsung masuk ke portal pribadi menggunakan Google atau email/kata sandi terdaftar.

### 7.2 Penagihan & Pembayaran Sewa
1. Setiap awal bulan atau tanggal penagihan, Pak Prayit membuka menu **Tagihan & verifikasi**, memilih bulan tagihan dan tanggal jatuh tempo, lalu menekan **Buat tagihan**.
2. Sistem membuatkan tagihan untuk seluruh kamar berpenghuni aktif; nominal mengikuti tarif resmi tipe kamar.
3. Penghuni melihat kartu tagihan baru pada portalnya, mencatat rekening transfer resmi kos (BCA Pak Prayit), melakukan pembayaran, dan mengunggah foto struk/tangkapan layar m-banking.
4. Sistem menghitung hash SHA-256 berkas dan menyimpan file di penyimpanan privat. Status tagihan berubah menjadi `pending`.
5. Pak Prayit atau Pemilik Kos memeriksa kecocokan mutasi bank dengan bukti yang diunggah:
   * **Jika Valid**: Menekan **Setujui** → Tagihan berstatus `paid` (Lunas), grafik pemasukan owner bertambah, notifikasi konfirmasi dikirim ke portal penghuni.
   * **Jika Tidak Valid**: Menuliskan catatan alasan (misal: "Nominal tidak sesuai") lalu menekan **Tolak** → Tagihan kembali berstatus `unpaid`, penghuni diminta mengunggah ulang bukti yang sah.

---

## 8. Panduan Konfigurasi Lingkungan (`.env`)

| Variabel | Contoh Nilai | Keterangan |
| :--- | :--- | :--- |
| `APP_NAME` | `"Kos Griya Widya 2"` | Nama aplikasi pada judul dan email |
| `APP_LOCALE` | `id` | Bahasa aplikasi (Indonesia untuk format tanggal) |
| `DB_CONNECTION` | `mysql` atau `sqlite` | Driver basis data |
| `GOOGLE_CLIENT_ID` | `190924791457-xxx.apps.googleusercontent.com` | Client ID Google Cloud OAuth |
| `GOOGLE_CLIENT_SECRET` | `GOCSPX-xxx` | Client Secret Google Cloud OAuth |
| `GOOGLE_REDIRECT_URI` | `http://localhost:8000/auth/google/callback` | Callback URL terdaftar di Google Cloud Console |
| `WARDEN_WHATSAPP_NUMBER` | `6281901240005` | Nomor kontak Pak Prayit (format internasional tanpa `+`) |
| `KOST_ADDRESS` | `"Kos Griya Widya 2, Tinjomoyo..."` | Alamat jalan lengkap yang tampil di peta dan footer |
| `KOST_PAYMENT_BANK` | `BCA` | Nama bank rekening kos |
| `KOST_PAYMENT_ACCOUNT_NUMBER` | `8165651746` | Nomor rekening resmi pembayaran sewa |
| `KOST_PAYMENT_ACCOUNT_HOLDER` | `PRAYIT` | Nama pemilik rekening |
| `KOST_MAP_LATITUDE` | `-7.0245773` | Titik koordinat latitude peta OpenStreetMap |
| `KOST_MAP_LONGITUDE` | `110.4026663` | Titik koordinat longitude peta OpenStreetMap |

---

## 9. Pemeliharaan & Prosedur Operasional

### Menjalankan Pengujian Otomatis
```sh
php artisan test
```

### Memeriksa Log Error Sistem
```sh
php artisan error:report --limit=20
```

### Kompilasi Aset Frontend
```sh
npm run build
```

### Menjalankan Server Lokal
```sh
php artisan serve
```
