# Rekam Aset dan Material (RAM)

**Sistem inventaris barang habis pakai Laboratorium Komputer**: mencatat barang masuk dan keluar, menghitung sisa stok secara otomatis, dan memberi peringatan saat stok menipis.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Neon-4169E1?logo=postgresql&logoColor=white)
![Deploy](https://img.shields.io/badge/Deploy-Vercel-000000?logo=vercel&logoColor=white)

**Demo:** https://rekam-aset-dan-material.vercel.app/

**Aplikasi Android (APK):** [Download APK Terbaru di GitHub Releases](../../releases/latest)
> *Catatan: Upload file `app-debug.apk` (atau `app-release.apk`) ke menu **Releases** di repositori GitHub kamu agar tombol download di atas langsung mengarah ke file APK.*

## Daftar Isi

- [Fitur](#fitur)
- [Hak Akses](#hak-akses)
- [Aturan Bisnis](#aturan-bisnis)
- [Teknologi](#teknologi)
- [Skema Database](#skema-database)
- [Instalasi Lokal](#instalasi-lokal)
- [Konfigurasi](#konfigurasi)
- [Pengujian](#pengujian)
- [Deployment](#deployment)
- [Struktur Proyek](#struktur-proyek)
- [Keamanan](#keamanan)
- [Pengembang](#pengembang)

## Fitur

- **Autentikasi dan peran**: login wajib untuk semua halaman, tiga peran (Admin, Teknisi, Viewer), pembatasan akses dijaga di server.
- **Lupa kata sandi lewat email (Google SMTP)**: pengguna aktif dapat meminta tautan atur ulang kata sandi via email (berlaku 60 menit, sekali pakai).
- **Master barang**: tambah, ubah, dan hapus barang beserta satuan dan stok minimum.
- **Transaksi mutasi stok**: catat barang masuk dan keluar dengan validasi jumlah dan sisa stok.
- **Rekapitulasi**: Total Masuk, Total Keluar, dan Sisa Stok per barang, lengkap dengan baris total.
- **Filter riwayat**: berdasarkan barang, jenis mutasi, dan rentang tanggal.
- **Dashboard dan stok minimum**: ringkasan bulan berjalan, transaksi terbaru, dan penanda merah untuk barang di bawah stok minimum.
- **Email peringatan stok minimum untuk Teknisi**: saat transaksi membuat sisa stok barang melintas ke bawah stok minimum, email peringatan dikirim otomatis ke seluruh akun Teknisi aktif (via Google SMTP / `LowStockAlertMail`, dapat dimatikan lewat `LOW_STOCK_MAIL_ENABLED`).
- **Grafik pergerakan stok**: tren masuk dan keluar per bulan (6 atau 12 bulan) dengan Chart.js.
- **Manajemen pengguna**: Admin membuat, mengubah, dan menonaktifkan akun.
- **Data terhapus dan restore**: barang, transaksi, dan pengguna yang dihapus dapat dipulihkan oleh Admin.
- **Log Aktivitas (audit trail)**: mencatat perubahan data barang, transaksi, dan pengguna, aktivitas autentikasi, serta ekspor laporan secara *append-only* (hanya dapat dilihat oleh Admin).
- **Ekspor laporan**: rekap dan riwayat ke CSV dan PDF untuk pengguna yang berhak.

## Hak Akses

| Fitur | Admin | Teknisi | Viewer |
|---|:---:|:---:|:---:|
| Lihat dashboard, barang, transaksi, rekap, grafik | ✅ | ✅ | ✅ |
| Tambah barang | ✅ | ✅ | ❌ |
| Ubah dan hapus barang | ✅ | ❌ | ❌ |
| Catat transaksi | ✅ | ✅ | ❌ |
| Ubah dan hapus transaksi | ✅ | ❌ | ❌ |
| Ekspor CSV dan PDF | ✅ | ✅ | ❌ |
| Kelola pengguna | ✅ | ❌ | ❌ |
| Data terhapus dan restore | ✅ | ❌ | ❌ |
| Lihat log aktivitas | ✅ | ❌ | ❌ |

Pembatasan diterapkan di server melalui middleware, Gate, dan Policy. Menyembunyikan tombol di tampilan hanya pelengkap.

## Aturan Bisnis

- Sisa Stok = Total Masuk − Total Keluar. Hanya data yang belum dihapus yang dihitung, dan barang tanpa transaksi bernilai 0.
- Transaksi **Keluar** ditolak jika jumlahnya melebihi sisa stok.
- Saat **mengubah** transaksi, sisa stok dihitung tanpa transaksi yang sedang diubah.
- Perubahan atau penghapusan transaksi yang membuat sisa stok negatif ditolak.
- Barang yang masih memiliki transaksi aktif **tidak dapat dihapus**.
- `kode_barang` harus unik hanya di antara data aktif, dan boleh dipakai ulang setelah barang lama dihapus.
- **Tidak ada penghapusan permanen** di aplikasi. Semua penghapusan adalah soft delete.
- Admin tidak dapat menonaktifkan atau mengubah peran akunnya sendiri.
- Barang dianggap di bawah stok minimum jika sisa stok **kurang dari** stok minimum.

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13 (MVC, Eloquent, Form Request, Policy, Enum PHP), PHP 8.3+ |
| Frontend | Blade, AdminLTE (`jeroennoten/laravel-adminlte`), Chart.js |
| Database | PostgreSQL di Neon (SSL wajib) |
| Ekspor | Laravel Excel (CSV), DomPDF (PDF) |
| Hosting | Vercel (container FrankenPHP) |
| Kualitas | PHPUnit, Laravel Pint |

## Skema Database

```mermaid
erDiagram
    BARANG ||--o{ MUTASI_STOK : memiliki
    USERS ||--o{ ACTIVITY_LOGS : mencatat

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin, teknisi, viewer"
        timestamp deleted_at
    }

    BARANG {
        bigint id PK
        string kode_barang "unik untuk data aktif"
        string nama_barang
        string satuan
        int stok_minimum "default 0"
        timestamp deleted_at
    }

    MUTASI_STOK {
        bigint id PK
        bigint id_barang FK
        string jenis_mutasi "Masuk atau Keluar"
        int jumlah "lebih dari 0"
        date tanggal
        text keperluan
        timestamp deleted_at
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK "nullable"
        string actor_name
        string actor_role "nullable"
        string action
        string subject_type
        bigint subject_id "nullable"
        string subject_label
        jsonb changes "nullable"
        string ip_address "nullable"
        timestamp created_at
    }
```

Integritas data dijaga di level database:

- Partial unique index pada `barang.kode_barang` untuk baris yang `deleted_at IS NULL`.
- `CHECK` pada `jenis_mutasi`, `jumlah > 0`, `stok_minimum >= 0`, dan `users.role`.
- Foreign key `mutasi_stok.id_barang` dan `activity_logs.user_id` dengan `RESTRICT ON DELETE`.
- Tabel `activity_logs` sengaja tidak memakai `SoftDeletes` dan tanpa `updated_at` karena berfungsi sebagai jejak audit *append-only*.

## Instalasi Lokal

**Prasyarat:** PHP 8.3 atau 8.4 (hindari 8.5 karena kompatibilitas Laravel Excel) dengan ekstensi `pdo_pgsql`, `gd`, `zip`, dan `mbstring`; Composer 2; sebuah database PostgreSQL (disarankan Neon). Node.js tidak diperlukan karena aset AdminLTE sudah ada di `public/vendor`.

```bash
git clone https://github.com/USERNAME/rekam-aset-dan-material-ram.git
cd rekam-aset-dan-material-ram

composer install
cp .env.example .env          # PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

Isi `DB_URL`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env`, lalu:

```bash
php artisan migrate
php artisan db:seed           # membuat akun Admin awal dari ADMIN_*
php artisan serve
```

Buka `http://localhost:8000` dan masuk dengan akun Admin tersebut. Akun Teknisi dan Viewer dibuat Admin lewat menu **Pengguna**.

## Konfigurasi

| Variabel | Keterangan |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `local` dan `true` untuk pengembangan; `production` dan `false` untuk produksi |
| `APP_KEY` | Dibuat dengan `php artisan key:generate` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | Connection string Neon, misalnya `postgresql://user:password@host/db?sslmode=require` |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `cookie` |
| `CACHE_STORE` | `database` |
| `LOG_CHANNEL` | `stderr` di produksi |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Dipakai seeder untuk membuat Admin awal |
| `MAIL_MAILER` | `smtp` untuk Google SMTP (atau `log` di lokal jika tidak ingin mengirim email) |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION` | Host SMTP (`smtp.gmail.com`), port (`587`), dan enkripsi (`tls`) |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Alamat Gmail dan Google App Password (isi di `.env`, jangan disimpan di repositori) |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Alamat pengirim (samakan dengan akun Gmail Anda) dan nama pengirim (`"${APP_NAME}"`) |
| `LOW_STOCK_MAIL_ENABLED` | `true` untuk mengaktifkan email peringatan stok minimum bagi Teknisi (`false` untuk menonaktifkan) |

> **Catatan Google SMTP:** Aktifkan verifikasi 2 langkah di akun Google Anda, buat **App Password**, lalu isi `MAIL_USERNAME` (alamat Gmail) dan `MAIL_PASSWORD` (16 karakter App Password) pada file `.env`. Untuk menguji pengiriman email dari terminal, jalankan `php artisan mail:test tujuan@example.test`.

Jangan pernah meng-commit `.env`. Gunakan `.env.example` sebagai acuan.

## Pengujian

```bash
php artisan test                                  # seluruh tes
php artisan test --filter=FinalScenariosTest      # tes penerimaan akhir (14 skenario)
php vendor/bin/pint --test                        # cek gaya kode
```

Tes berjalan di SQLite in-memory. `phpunit.xml` memaksa koneksi tersebut dan menolak berjalan jika koneksi bukan SQLite, sehingga database Neon tidak pernah tersentuh. Pastikan ekstensi `pdo_sqlite` aktif.

### Cakupan skenario

| No | Skenario | Tes utama (`FinalScenariosTest`) | Tes pendukung |
|---|---|---|---|
| 1 | Semua halaman wajib login | `test_scenario_01_*` | `AuthenticationTest` |
| 2 | Login, password salah, akun nonaktif | `test_scenario_02_*` | `AuthenticationTest` |
| 3 | Viewer hanya melihat | `test_scenario_03_*` | `BarangTest`, `MutasiStokTest` |
| 4 | Teknisi: tambah dan catat, tidak ubah atau hapus | `test_scenario_04_*` | `BarangTest`, `MutasiStokTest` |
| 5 | Admin: ubah, hapus, kelola pengguna | `test_scenario_05_*` | `UserManagementTest` |
| 6 | Kode barang unik untuk data aktif | `test_scenario_06_*` | `BarangTest`, `DatabaseSchemaTest` |
| 7 | Validasi jumlah dan jenis mutasi | `test_scenario_07_*` | `MutasiStokTest` |
| 8 | Keluar melebihi sisa stok ditolak | `test_scenario_08_*` | `MutasiStokTest` |
| 9 | Edit memakai stok tanpa transaksi lama | `test_scenario_09_*` | `MutasiStokTest` |
| 10 | Barang bertransaksi aktif tidak bisa dihapus | `test_scenario_10_*` | `BarangTest` |
| 11 | Soft delete dan perhitungan | `test_scenario_11_*` | `RekapTest` |
| 12 | Rekap benar, barang tanpa transaksi 0 | `test_scenario_12_*` | `RekapTest` |
| 13 | Filter riwayat | `test_scenario_13_*` | `MutasiStokFilterTest` |
| 14 | Restore, ekspor berhak, penanda stok minimum | `test_scenario_14_*` | `TrashRestoreTest`, `ExportTest`, `DashboardTest` |

Tes `test_full_inventory_lifecycle_through_http` menjalankan alur lengkap dari tambah barang sampai rekap.

## Deployment

Aplikasi berjalan di **Vercel Container Runtime** dengan FrankenPHP (`Dockerfile`, `Caddyfile`, dan `vercel.json` ada di root proyek). Ringkasan:

1. Hubungkan repositori ke Vercel dan pilih Framework Preset **Container**.
2. Isi environment variable (lihat tabel Konfigurasi). Gunakan URL Neon **pooled** untuk Vercel dan `APP_DEBUG=false`.
3. Jalankan migration **dari komputer lokal** dengan URL Neon direct: `php artisan migrate --force`. Migration tidak dijalankan otomatis saat container start.
4. Cek `/up` dan halaman login setelah deployment berstatus Ready.

Catatan teknis:

- Session dan cache disimpan di database karena filesystem container tidak permanen dan instance bisa banyak.
- Koneksi PostgreSQL memakai `PDO::ATTR_EMULATE_PREPARES` agar kompatibel dengan pooler Neon (PgBouncer).
- Aset AdminLTE di `public/vendor` ikut di-commit karena proses build tidak menjalankan Node.js.

## Struktur Proyek

```
app/
├── Enums/                  UserRole, JenisMutasi, ActivityAction
├── Exports/                Ekspor CSV (Laravel Excel)
├── Http/
│   ├── Controllers/        Auth, Barang, MutasiStok, Rekap, Chart, Export, User, Trash, Dashboard, ActivityLog
│   ├── Middleware/         EnsureUserHasRole
│   └── Requests/           Validasi form (Form Request)
├── Models/                 User, Barang, MutasiStok (SoftDeletes), ActivityLog (append-only)
├── Observers/              BarangObserver, MutasiStokObserver, UserObserver
├── Policies/               BarangPolicy, MutasiStokPolicy
└── Services/               RekapService, MutasiStokService, ActivityLogger
database/                   Migration, factory, seeder
resources/views/            Blade (layout AdminLTE, halaman, template PDF)
tests/Feature/              Tes fitur dan tes penerimaan akhir
Dockerfile, Caddyfile, vercel.json
```

## Keamanan

- Autentikasi dengan password ter-hash, regenerasi session saat login, dan pembatasan percobaan login (`throttle`).
- Seluruh pembatasan peran dijaga di server (middleware, Gate, Policy), bukan hanya di tampilan.
- Perlindungan CSRF pada semua form, dan validasi input lewat Form Request.
- Kredensial hanya lewat environment variable. `.env` tidak masuk repositori maupun image Docker.
- Koneksi database memakai SSL (`sslmode=require`).
- Sel CSV yang diawali `=`, `+`, `-`, atau `@` dinetralkan untuk mencegah formula injection.
- Penghapusan hanya soft delete, dan aturan integritas data juga dijaga di database.
- Reset kata sandi menggunakan token sekali pakai (berlaku 60 menit) dan tidak membocorkan keberadaan email terdaftar atau status akun nonaktif. Karena session memakai cookie terenkripsi (`SESSION_DRIVER=cookie`), reset kata sandi tidak mencabut sesi di perangkat lain yang masih aktif.
- Log aktivitas (`activity_logs`) bersifat *append-only* (operasi ubah/hapus lewat model ditolak dengan `LogicException`) dan sengaja tidak memakai `SoftDeletes`.
- Data rahasia (kata sandi, hash, token reset, `remember_token`) tidak pernah dicatat di log aktivitas; percobaan login gagal juga tidak dicatat ke database untuk mencegah tabel dibanjiri.
- Pembersihan log lama hanya dapat dijalankan oleh operator via terminal menggunakan `php artisan activity-log:prune` (minimal 30 hari, wajib `--force` untuk menghapus; tanpa `--force` berjalan sebagai *dry run*) dan tidak tersedia di antarmuka web.

## Pengembang

Proyek ini dikerjakan sebagai tugas Ujian SMK.

| | |
|---|---|
| Nama | _Muhammad Abid Hafiz Alauddin_ |
| Kelas | _XII_ |
| Jurusan | _Rekayasa Perangkat Lunak_ |
| Dibuat | _1 Desember 2026_ |

Dibangun di atas [Laravel](https://laravel.com) (lisensi MIT).