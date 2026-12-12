# Portal Web & Sistem Manajemen Organisasi HIMATIKA UUI

> **Catatan Deployment & Update Terbaru (Wajib Dijalankan di Server Sebelum Audit):**
> Setelah menarik pembaruan terbaru dari repository (`git pull origin main`), jalankan perintah berikut secara berurutan di terminal server produksi agar fitur **Delegasi Tugas Kahim**, **Upload Foto Profil**, dan **Perbaikan Transisi Sesi/Role** berjalan tanpa error:
> ```bash
> php artisan migrate --force
> php artisan storage:link
> npm install && npm run build
> php artisan optimize:clear
> ```
> **Rangkuman Perubahan yang Membutuhkan Setup Server:**
> 1. **Database Migration (`2026_12_12_000001_add_ad_hoc_fields_to_program_tasks_table`)**: Menambahkan kolom `assigned_by_user_id` dan `category_label` pada tabel `program_tasks` (wajib dijalankan via `php artisan migrate --force`).
> 2. **Storage Symlink (`public/storage`)**: Digunakan untuk menyimpan dan menampilkan file upload foto profil pengurus pada direktori `storage/app/public/avatars` (pastikan `APP_URL` di `.env` sesuai dengan domain produksi).
> 3. **Build Aset Frontend (`npm run build`)**: Mengompilasi halaman baru `Kahim/Tasks/Index.vue` dan pembaruan komponen Inertia/Vue ke dalam `public/build/manifest.json`.
> 4. **Clear Cache (`php artisan optimize:clear`)**: Memuat ulang daftar route baru (`kahim.tasks.*`, `kadiv.tasks.update-status`, `profile.photo.*`) serta konfigurasi `config/ziggy.php`.

---

Sistem informasi manajemen organisasi dan portal publik resmi Himpunan Mahasiswa Informatika (**HIMATIKA**) Universitas Ubudiyah Indonesia. Dibangun menggunakan **Laravel 13**, **Vue 3**, **Inertia.js**, dan **Tailwind CSS** dengan arsitektur kontrol akses multi-role (RBAC), optimasi frontend modern, serta proteksi keamanan berlapis.

---

## Daftar Isi

- [Tech Stack](#tech-stack)
- [Fitur Utama Sistem](#fitur-utama-sistem)
- [Arsitektur Role & Hak Akses (RBAC)](#arsitektur-role--hak-akses-rbac)
- [Struktur Direktori Proyek](#struktur-direktori-proyek)
- [Ringkasan Skema Database](#ringkasan-skema-database)
- [Fitur Keamanan (Security Hardening)](#fitur-keamanan-security-hardening)
- [Prasyarat Sistem](#prasyarat-sistem)
- [Panduan Instalasi Lokal](#panduan-instalasi-lokal)
- [Kredensial Awal & Alur Pengujian](#kredensial-awal--alur-pengujian)
- [Troubleshooting](#troubleshooting)

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13
- **Frontend:** Vue 3 (`<script setup>` Composition API), Inertia.js, Tailwind CSS, Vite 8
- **Database:** MySQL / MariaDB
- **Authentication & Routing:** Laravel Breeze (Custom NIM Auth) & Ziggy

---

## Fitur Utama Sistem

### 1. Portal Publik (Tanpa Login)
- **Profil & Tentang HIMATIKA:** Informasi visi, misi, dan profil organisasi dengan navigasi *smooth scroll*.
- **Struktur Kepengurusan Dinamis:** Menampilkan jajaran BPH dan pengurus aktif per-divisi secara otomatis (akun `superadmin` dan akun non-publik otomatis tersaring).
- **Berita, Pengumuman & Artikel:** Publikasi informasi terkini himpunan dengan halaman detail.
- **Agenda & Events:** Daftar kegiatan mendatang maupun yang sedang berlangsung beserta lokasi dan tautan pendaftaran.
- **Galeri Dokumentasi:** Dokumentasi foto kegiatan himpunan.
- **Kotak Saran & Aspirasi:** Formulir penyampaian kritik, saran, dan aspirasi mahasiswa yang dilengkapi tampilan balasan resmi dari pengurus.

### 2. Sistem Manajemen Internal & UX
- **Manajemen Kepengurusan & Pergantian Periode:** Pengelolaan akun pengurus berbasis NIM oleh Super Admin.
- **Alur Program Kerja & Approval:** Pengajuan proker oleh Kepala Divisi, persetujuan/revisi oleh Kahim atau Wakahim, hingga pelacakan persentase progres pelaksanaan.
- **Delegasi Tugas Lintas Divisi & Non-Proker:** Penugasan langsung dari Kahim kepada Kadiv maupun Anggota di luar program kerja beserta pemantauan status pengerjaan.
- **Manajemen Foto Profil Pengurus:** Unggah, pratinjau, dan hapus foto profil akun pengurus pada seluruh role.
- **Kesekretariatan & Kebendaharaan Terpadu (Sekben):** Penjadwalan rapat, presensi pengurus, pencatatan notulensi, arsip surat masuk/keluar, buku kas umum, dan tagihan iuran kas bulanan pengurus.
- **Manajemen Konten Publik (CMS):** Pengelolaan berita, event, galeri, dan tanggapan kotak saran khusus oleh Divisi Kominfo.
- **Notifikasi Real-time & Halaman Error Kustom:** Dilengkapi komponen pop-up notifikasi (`ToastNotification.vue`) untuk setiap aksi CRUD serta halaman error terpadu (`Error.vue`) untuk status `403`, `404`, `419`, `429`, `500`, dan `503`.

---

## Arsitektur Role & Hak Akses (RBAC)

Sistem memisahkan hak akses ke dalam **6 role terisolasi**:

| Role | Dashboard Prefix | Tanggung Jawab & Hak Akses |
| :--- | :--- | :--- |
| **Super Admin** | `/superadmin` | Mengelola master divisi dan seluruh akun pengurus (tambah akun, edit data/pergantian periode, reset sandi acak unik, aktif/nonaktifkan akun, serta hapus permanen). |
| **Kahim** | `/kahim` | Memantau ringkasan eksekutif organisasi, memberikan keputusan persetujuan (**ACC / Revisi / Tolak**) terhadap program kerja divisi, serta mendelegasikan tugas langsung ke Kadiv/Anggota. |
| **Wakahim** | `/wakahim` | Backup persetujuan program kerja dan memantau rekap evaluasi keaktifan pengurus (jumlah kehadiran rapat dan penyelesaian tugas). |
| **Sekben** | `/sekben` | Gabungan peran **Sekretaris & Bendahara**: mengelola jadwal & absensi rapat, notulensi, arsip dokumen (PDF/DOCX), pemasukan/pengeluaran kas, serta tagihan iuran kas bulanan pengurus. |
| **Kadiv** | `/kadiv` | Mengajukan program kerja divisi, memperbarui progres & status penugasan, serta khusus **Kadiv Kominfo** otomatis mendapatkan akses penuh ke modul **CMS Publik** (Berita, Events, Galeri, Kotak Saran). |
| **Anggota** | `/anggota` | Memperbarui status tugas program kerja divisi maupun penugasan Kahim (`todo`, `in_progress`, `done`), memantau tagihan kas pribadi, dan melihat riwayat kehadiran rapat. |

---

## Struktur Direktori Proyek

```text
Himatika-UUI-Website/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Anggota/        # Dashboard & update status tugas anggota
│   │   │   ├── Auth/           # Login NIM & ForceChangePasswordController
│   │   │   ├── Bendahara/      # FinanceController & CashDueController (dipakai Sekben)
│   │   │   ├── Kadiv/          # WorkProgramController, TaskController & subfolder Cms/ (khusus Kominfo)
│   │   │   ├── Kahim/          # Dashboard, ApprovalController & TaskController (delegasi tugas)
│   │   │   ├── Public/         # WelcomeController (halaman depan & kotak saran)
│   │   │   ├── Sekben/         # Dashboard gabungan Sekretaris & Bendahara
│   │   │   ├── Sekretaris/     # Meeting, Attendance, DocumentController (dipakai Sekben)
│   │   │   ├── SuperAdmin/     # UserController & DivisionController
│   │   │   ├── Wakahim/        # Backup Approval & EvaluationController
│   │   │   └── ProfilePhotoController.php
│   │   └── Middleware/
│   │       ├── EnsurePasswordChanged.php
│   │       ├── HandleInertiaRequests.php
│   │       ├── KominfoMiddleware.php
│   │       ├── RoleMiddleware.php
│   │       └── SecurityHeadersMiddleware.php
│   └── Models/                 # User, Division, WorkProgram, ProgramTask, Meeting, Finance, dll.
├── bootstrap/
│   └── app.php                 # Registrasi middleware alias & handler halaman Error Inertia
├── config/
│   └── ziggy.php               # Isolasi grup route Ziggy per-role
├── database/
│   ├── migrations/             # Skema tabel relasional MySQL
│   └── seeders/                # Seeder 5 master divisi & akun Super Admin awal
├── resources/js/
│   ├── Components/             # ToastNotification.vue, ProfilePhotoModal.vue & komponen UI reusable
│   ├── Layouts/                # DashboardLayout.vue (sidebar dinamis per-role) & GuestLayout.vue
│   └── Pages/                  # Komponen halaman Vue 3 per-role, Welcome.vue & Error.vue
├── routes/
│   ├── auth.php                # Route login, logout, dan force-change-password
│   ├── web.php                 # Route publik, foto profil & pemanggil file route per-role
│   └── roles/                  # Pemisahan file route (superadmin, kahim, wakahim, sekben, kadiv, anggota)
└── tests/
    └── Feature/
        └── SecurityHardeningTest.php
```

---

## Ringkasan Skema Database

- **`divisions`**: Master divisi HIMATIKA (`BPH`, `Kominfo`, `Ristek`, `PSDM`, `Humas`).
- **`users`**: Data pengurus & anggota berbasis `nim`, `role`, `division_id`, `avatar`, status `is_active`, `is_public`, dan flag `must_change_pass`.
- **`work_programs` & `program_tasks`**: Pengajuan program kerja divisi, status approval, pembagian tugas anggota, serta penugasan ad-hoc langsung dari Kahim.
- **`meetings` & `attendances`**: Jadwal rapat, notulensi, dan status presensi pengurus (`hadir`, `izin`, `sakit`, `alfa`).
- **`documents`**: Arsip surat masuk/keluar, proposal, dan LPJ.
- **`finances` & `cash_dues`**: Pencatatan arus kas organisasi dan status pembayaran iuran kas bulanan pengurus.
- **`posts`, `events`, `galleries`, `suggestion_boxes`**: Data konten publik dan aspirasi mahasiswa.
- **`activity_logs`**: Audit trail aktivitas penting Super Admin, Sekben, dan Kominfo.

---

## Fitur Keamanan (Security Hardening)

1. **Autentikasi NIM & Blokir Registrasi Publik:** Route `/register` dihapus dari sistem; seluruh akun diterbitkan oleh Super Admin.
2. **Sandi Acak Unik Per Akun & Forced Initial Password Change:** Setiap pembuatan akun baru maupun reset sandi menghasilkan password acak 12 karakter yang unik (sekali tampil, tanpa disimpan di log) dan wajib diganti di `/force-change-password` dengan verifikasi sandi sementara saat ini sebelum mengakses dashboard.
3. **Anti Brute-Force, Auto-Logout Nonaktif, & Anti-Spam:** Rate limiting login maksimal 5 kali percobaan per menit per kombinasi NIM + IP, pemutusan sesi seketika saat akun dinonaktifkan, serta pembatasan pengiriman aspirasi pada Kotak Saran publik.
4. **Proteksi Privilege Escalation & IDOR:** Kolom sensitif (`role`, `is_active`, `must_change_pass`, `approved_by`, `work_program_id`, `assigned_by_user_id`) dikunci dari *mass-assignment* (`$fillable`), serta validasi kepemilikan data & keaktifan anggota di sisi server.
5. **Privasi Data Publik & Enkripsi Session:** Penyembunyian NIM pengurus dan identitas pengirim aspirasi dari payload halaman publik, enkripsi sesi (`SESSION_ENCRYPT=true`), penyimpanan arsip surat & bukti kas pada disk privat (`storage/app/private`), validasi MIME upload ketat, serta CSP ketat berbasis *per-request nonce* di mode produksi.
6. **Automated Security Testing & Frontend Production Hardening:** Dilengkapi pengujian otomatis PHPUnit (`php artisan test`) untuk alur autentikasi, RBAC, IDOR, mass-assignment, dan minimisasi data publik, serta minifikasi aset Vite 8 tanpa `sourcemap`.

---

## Prasyarat Sistem

Pastikan lingkungan lokal (Laragon / XAMPP / Valet) sudah terpasang:
- **PHP** >= 8.3 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- **Composer** >= 2.x
- **Node.js** >= 20.x & **NPM**
- **MySQL** >= 8.0 atau **MariaDB** >= 10.6

---

## Panduan Instalasi Lokal

1. **Clone repository:**
   ```bash
   git clone [https://github.com/mahendartea/himatika-uui-website.git](https://github.com/mahendartea/himatika-uui-website.git)
   cd himatika-uui-website
   ```

2. **Install dependency backend (PHP) dan frontend (Node.js):**
   ```bash
   composer install
   npm install
   ```

3. **Siapkan database & konfigurasi `.env`:**
   - Buat database baru bernama **`db_himatika`** di MySQL / phpMyAdmin.
   - Salin `.env.example` menjadi `.env`:
     ```bash
     cp .env.example .env
     ```
     *(Untuk pengguna Windows CMD biasa tanpa Git Bash, gunakan `copy .env.example .env`)*
   - Generate key aplikasi Laravel:
     ```bash
     php artisan key:generate
     ```
   - Buka file `.env` dan pastikan pengaturan database sesuai dengan MySQL lokal Anda:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=db_himatika
     DB_USERNAME=root
     DB_PASSWORD=
     ```

4. **Jalankan migrasi database, seeder awal, dan symbolic link storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Compile asset frontend dan jalankan server lokal:**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka browser dan akses **`http://127.0.0.1:8000`**.

---

## Kredensial Awal & Alur Pengujian

Hasil `php artisan migrate --seed` otomatis membuat 5 master divisi dan 1 akun Super Admin utama:

- **NIM:** `0000000000`
- **Password:** diambil dari `SUPERADMIN_PASSWORD` di `.env` (jika kosong, seeder membangkitkan sandi acak 14 karakter sekali tampil di terminal) dan **wajib diganti saat login pertama**.
- **Role:** `superadmin`

**Alur Penggunaan & Operasional Standar:**
1. Login sebagai **Super Admin**, buka menu **Kelola Akun Pengurus**, lalu daftarkan NIM pengurus untuk role `kahim`, `wakahim`, `sekben`, `kadiv`, dan `anggota`. Salin kredensial sementara unik dari modal sekali tampil untuk diberikan secara pribadi kepada pengurus terkait.
2. Jalankan suite pengujian otomatis sebelum deployment untuk memverifikasi kontrol keamanan dan RBAC:
   ```bash
   php artisan test
   composer audit
   npm audit --omit=dev
   ```
3. Lakukan backup database berkala sebelum migrasi atau pembaruan besar:
   ```bash
   mysqldump -u root db_himatika > backup_himatika_$(date +%F).sql
   ```
4. Untuk menyinkronkan pembaruan dari repository di kemudian hari:
   ```bash
   git pull origin main
   composer install --no-dev --optimize-autoloader
   npm install
   php artisan migrate --force
   npm run build
   php artisan optimize:clear
   ```

---

## Troubleshooting

- **Gambar Galeri, Foto Profil, atau File Arsip Surat tidak terbuka (404):**
  Jalankan ulang `php artisan storage:link` dari root folder proyek dan pastikan `APP_URL` di `.env` sesuai dengan alamat domain/port aktif.
- **Error `Vite manifest not found`:**
  Pastikan Anda sudah menjalankan `npm run build` sebelum mengakses aplikasi.
- **Perubahan `.env` atau route baru tidak terbaca:**
  Jalankan `php artisan optimize:clear` agar cache konfigurasi dan route diperbarui.