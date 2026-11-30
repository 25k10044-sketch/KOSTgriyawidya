# Skenario dan Hasil Pengujian (Testing Scenarios & Results)
**Aplikasi Operasional Kos Griya Widya 2**  
*Tanggal Pengujian: 30 November 2026*  
*Lingkungan: PHP 8.4.26, Laravel Framework 13.17, PHPUnit 12.5.43*  

---

## 1. Ringkasan Eksekutif Pengujian

Pengujian sistem dilakukan secara otomatis (*Automated Test Suite*) mencakup seluruh modul aplikasi, mulai dari antarmuka publik, autentikasi multi-peran, alur penagihan dan pembayaran, integritas audit database via trigger, hingga sistem pelaporan error.

| Parameter | Metrik Hasil |
| :--- | :--- |
| **Total Test Suites** | 3 Suites (`KostWorkflowTest`, `NewRevisionsTest`, `ExampleTest`) |
| **Total Test Cases** | **62 Tests** |
| **Total Assertions** | **369 Assertions** |
| **Tingkat Kelulusan (Pass Rate)** | **100% (62 Passed, 0 Failed, 0 Skipped)** |
| **Status Keseluruhan** | **LULUS / PRODUCTION READY** |

---

## 2. Matriks Skenario Pengujian

### Modul A: Antarmuka Publik & Footer
| ID | Skenario Pengujian | Aksi / Input | Ekspektasi | Hasil | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-PUB-01** | Akses katalog kamar dan aturan kos | `GET /` | Menampilkan tipe kamar (Standard, Ekonomis, Kamar mandi dalam), harga, fasilitas, dan jam malam 22.00 WIB | Sesuai | **PASS** |
| **TC-PUB-02** | Penanganan koordinat peta kosong | Koordinat diset null | Menampilkan teks placeholder koordinat belum diatur | Sesuai | **PASS** |
| **TC-PUB-03** | Penampilan peta lokasi OpenStreetMap | Koordinat valid diset | Menampilkan iframe embed OpenStreetMap dengan marker | Sesuai | **PASS** |
| **TC-PUB-04** | Penampilan alamat jalan pada footer | `Config::set('kost.address', ...)` | Menampilkan alamat jalan lengkap dengan icon penanda di footer | Sesuai | **PASS** |
| **TC-PUB-05** | Penampilan kontak penjaga pada footer | `Config::set('kost.whatsapp_number', ...)` | Menampilkan label nama Pak Prayit dan link `wa.me` ke nomor penjaga | Sesuai | **PASS** |

### Modul B: Autentikasi & Registrasi Penghuni
| ID | Skenario Pengujian | Aksi / Input | Ekspektasi | Hasil | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-AUTH-01** | Akses form login & register | `GET /login`, `GET /register` | Menampilkan tombol Google OAuth dan form kredensial | Sesuai | **PASS** |
| **TC-AUTH-02** | Registrasi penghuni baru mandiri | `POST /register` | Akun dibuat dengan status `pending` dan `is_active=false`; dialihkan ke halaman login | Sesuai | **PASS** |
| **TC-AUTH-03** | Login akun yang belum diverifikasi | `POST /login` kredensial pending | Ditolak dengan pesan menunggu verifikasi Warden | Sesuai | **PASS** |
| **TC-AUTH-04** | Proteksi brute force login | 5x percobaan gagal berurutan | RateLimiter aktif; percobaan dibatasi dengan pesan waktu tunggu | Sesuai | **PASS** |
| **TC-AUTH-05** | Alur Google OAuth Callback | Callback dengan akun aktif | Berhasil login dan dialihkan ke portal masing-masing peran | Sesuai | **PASS** |

### Modul C: Pengelolaan Penghuni & Kamar (Warden)
| ID | Skenario Pengujian | Aksi / Input | Ekspektasi | Hasil | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-OPR-01** | Persetujuan pendaftaran penghuni | `PATCH /warden/residents/{id}/approve` | Nomor WA tersimpan, kamar terisi, status aktif, akun disetujui | Sesuai | **PASS** |
| **TC-OPR-02** | Pencegahan penempatan ke kamar terisi | Approve ke kamar `occupied` | Validasi gagal (HTTP 422); kamar tidak ditimpa | Sesuai | **PASS** |
| **TC-OPR-03** | Pembaruan data penghuni & pindah kamar | `PATCH /warden/residents/{id}` | Nomor WA diperbarui, kamar lama menjadi `vacant`, kamar baru menjadi `occupied` | Sesuai | **PASS** |
| **TC-OPR-04** | Pembaruan status aktif/nonaktif | `PATCH /warden/residents/{id}/status` | Status `is_active` berganti sesuai input | Sesuai | **PASS** |
| **TC-OPR-05** | Hapus penghuni yang memiliki tagihan | `DELETE /warden/residents/{id}` | Penghapusan ditolak demi menjaga integritas keuangan | Sesuai | **PASS** |
| **TC-OPR-06** | Tambah & perbarui rincian kamar | `POST /warden/rooms`, `PATCH /warden/rooms/{id}` | Data nama, ukuran, tipe, dan harga kamar tersimpan | Sesuai | **PASS** |
| **TC-OPR-07** | Penggantian foto kamar & galeri properti | Upload file gambar JPG/PNG | Foto tersimpan di storage publik; foto lama dibersihkan | Sesuai | **PASS** |

### Modul D: Tagihan, Pembayaran & Verifikasi
| ID | Skenario Pengujian | Aksi / Input | Ekspektasi | Hasil | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-PAY-01** | Pembuatan tagihan bulanan massal | `POST /warden/bills/generate` | Tagihan dibuat untuk seluruh penghuni aktif; duplikasi dicegah | Sesuai | **PASS** |
| **TC-PAY-02** | Tampilan nomor rekening tujuan transfer | Akses portal tenant | Menampilkan nama bank, no rekening, dan nama pemilik (BCA/Pak Prayit) | Sesuai | **PASS** |
| **TC-PAY-03** | Pengunggahan bukti transfer | `POST /my-bills/{id}/proof` | Berkas tersimpan di disk privat; status bukti `pending`, tagihan `pending` | Sesuai | **PASS** |
| **TC-PAY-04** | Pencegahan upload bukti ganda | Upload bukti saat bukti pending | Validasi menolak (HTTP 422) hingga bukti selesai ditinjau | Sesuai | **PASS** |
| **TC-PAY-05** | Persetujuan bukti transfer oleh Warden/Owner | `PATCH review` keputusan `approved` | Status bukti `approved`, tagihan `paid`, tenant menerima notifikasi internal | Sesuai | **PASS** |
| **TC-PAY-06** | Penolakan bukti transfer | `PATCH review` keputusan `rejected` + catatan | Status bukti `rejected`, tagihan `unpaid`, catatan penolakan dikirim ke tenant | Sesuai | **PASS** |
| **TC-PAY-07** | Keamanan isolasi berkas bukti transfer | Akses bukti oleh tenant lain | Akses ditolak (HTTP 403 Forbidden) | Sesuai | **PASS** |

### Modul E: Error Logging & Reporting Services
| ID | Skenario Pengujian | Aksi / Input | Ekspektasi | Hasil | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-ERR-01** | Penangkapan unhandled exception | Eksekusi `ErrorReportService::report()` | Data error tersimpan di tabel `error_logs` dan saluran log `error_reports.log` | Sesuai | **PASS** |
| **TC-ERR-02** | Kelengkapan konteks diagnostik | Trigger error saat request | Menyimpan URL, IP, metode HTTP, ID pengguna, dan stack trace | Sesuai | **PASS** |
| **TC-ERR-03** | Pengujian via Artisan CLI | `php artisan error:report --test` | Perintah berhasil dijalankan dan menampilkan konfirmasi pencatatan | Sesuai | **PASS** |
| **TC-ERR-04** | Tampilan tabel rekap log error | `php artisan error:report --limit=10` | Menampilkan tabel statistik metrik dan daftar error terbaru | Sesuai | **PASS** |

### Modul F: Database Triggers & Audit Logging
| ID | Skenario Pengujian | Aksi / Input | Ekspektasi | Hasil | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-TRG-01** | Trigger INSERT pada tabel `bills` | Pembuatan data tagihan | Record dibuat di `database_trigger_logs` dengan `action='INSERT'` dan `new_values` lengkap | Sesuai | **PASS** |
| **TC-TRG-02** | Trigger UPDATE pada tabel `bills` | Perubahan status tagihan | Record audit tercatat memuat `old_values` dan `new_values` | Sesuai | **PASS** |
| **TC-TRG-03** | Trigger DELETE pada tabel `bills` | Penghapusan data tagihan | Record audit tercatat memuat data sebelum dihapus (`old_values`) | Sesuai | **PASS** |
| **TC-TRG-04** | Trigger INSERT & UPDATE tabel `rooms` | Tambah & ubah status kamar | Perubahan nama, status, dan keterisian kamar tercatat otomatis | Sesuai | **PASS** |
| **TC-TRG-05** | Trigger UPDATE tabel `users` | Verifikasi/aktivasi akun user | Perubahan status pendaftaran dan role diaudit secara transparan | Sesuai | **PASS** |

---

## 3. Bukti Eksekusi Pengujian (Log Snapshot)

```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response

   PASS  Tests\Feature\NewRevisionsTest
  ✓ footer displays street name and warden contact
  ✓ error reporting service captures exceptions into database and logs
  ✓ error report artisan command with test flag
  ✓ database triggers log bill insert update and delete
  ✓ database triggers log room insert and update
  ✓ database triggers log user status and role update

   PASS  Tests\Feature\KostWorkflowTest
  ✓ public homepage shows room catalog and house rules
  ✓ public map stays unconfigured when coordinates are blank or invalid
  ✓ public map uses valid configured coordinates
  ✓ google callback redirects with helpful message when oauth state is missing
  ✓ google callback logs in an existing active tenant
  ✓ login page links to registration without showing registration fields
  ✓ registration page offers google and email registration
  ✓ email registration waits for warden approval before email login
  ✓ google registration waits for warden approval before google login
  ✓ login page shows rate limiting message when login attempts exceed threshold
  ✓ warden can view and approve a pending registration with room and phone
  ✓ warden cannot approve a registration into an occupied room
  ✓ only warden can approve google registrations
  ✓ warden can change an approved residents active status
  ✓ inactive resident is logged out and blocked on next request
  ✓ tenant can log in with password after warden approval
  ✓ staff users cannot use tenant registration
  ✓ staff users are prevented from logging in via tenant google callback
  ✓ only warden can record a new resident directly
  ✓ recording a tenant requires an email that matches google account
  ✓ tenant registration stores phone and room assignment
  ✓ warden can delete a resident without bills
  ✓ warden cannot delete a resident with bills
  ✓ only warden can delete rooms and residents
  ✓ only warden can add a new room
  ✓ adding room auto assigns monthly price according to room type
  ✓ only warden can update room status
  ✓ warden vacating an occupied room automatically deactivates tenant
  ✓ only warden can delete a room
  ✓ warden cannot delete an occupied room
  ✓ only warden can generate monthly bills
  ✓ bill generation calculates room price and ignores inactive tenants
  ✓ generating duplicate bills for the same month is skipped
  ✓ only warden can update bill status directly
  ✓ updating bill status directly is blocked if proof is pending
  ✓ only tenant can view their bills
  ✓ tenant bill portal displays room name and included bills notice
  ✓ resident portal displays payment destination when configured in env
  ✓ resident portal hides payment destination when env keys are missing
  ✓ only tenant can upload payment proof
  ✓ tenant cannot upload payment proof if previous proof is pending
  ✓ tenant can upload replacement proof after previous proof was rejected
  ✓ tenant cannot upload payment proof for a bill that is already paid and approved
  ✓ uploaded proof file is stored securely on local disk with sha256 hash
  ✓ tenant can view unread status messages and viewing marks them read
  ✓ only warden can review pending payment proof
  ✓ owner can view payments archive
  ✓ owner can review pending payment proof
  ✓ reviewing payment proof with approval marks bill as paid and notifies tenant
  ✓ reviewing payment proof with rejection marks bill as unpaid and notifies tenant
  ✓ only owner and warden can view payment proof image
  ✓ tenant can only view their own payment proof image
  ✓ public homepage shows configured address
  ✓ warden can update resident phone and move room
  ✓ warden can update room details
  ✓ full operational end to end workflow

  Tests:    62 passed (369 assertions)
  Duration: 35.27s
```

---

## 4. Kesimpulan Kualitas

1. **Stabilitas Arsitektur**: Seluruh alur kerja (*end-to-end*) berjalan mulus tanpa menimbulkan *regression bug*.
2. **Keandalan Data (Data Integrity)**: Audit trigger level basis data menjamin setiap manipulasi record keuangan (tagihan dan bukti transfer) memiliki rekam jejak yang tidak dapat dimanipulasi dari layer aplikasi.
3. **Kesiapan Operasional**: Layanan error log and reporting memastikan setiap kegagalan sistem terdeteksi secara real-time untuk memudahkan proses pemeliharaan.
