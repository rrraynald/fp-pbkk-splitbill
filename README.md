# SplitBill — Smart Expense Sharing

Final Project PBKK (C) 2026.

SplitBill adalah aplikasi web untuk mencatat pengeluaran bersama, membagi tagihan secara otomatis, dan menunjukkan
siapa harus membayar siapa. Sasarannya mahasiswa yang patungan untuk nongkrong, liburan, kos, dan kegiatan kelompok.
Masalah yang diselesaikan: hitungan patungan manual rawan salah, dan utang antar teman sulit dilacak.

## Fitur

- **Akun dan role:** register, login, logout. Role sistem `admin` dan `user`; role grup `owner` dan `member`.
- **Grup dan anggota:** anggota bisa user terdaftar (lewat email) atau tamu yang cukup diisi namanya.
- **Pengeluaran:** judul, nominal, kategori, tanggal, pembayar, catatan; dibagi rata, per nominal, atau per persentase.
- **Saldo dan pelunasan:** saldo tiap anggota, saran transfer paling ringkas, dan pencatatan pelunasan (boleh sebagian).
- **Pencarian dan filter** pada daftar grup, pengeluaran, dan user.
- **Dashboard** user dan admin dengan grafik.
- **Laporan PDF** per grup dan laporan global untuk admin, serta **ekspor CSV** daftar pengeluaran per grup.
- **Admin:** kelola user dan kategori, pantau semua grup (read-only).

## Hak akses

| Role | Level | Bisa apa |
| --- | --- | --- |
| `admin` | Sistem | Semua hak user, plus kelola user dan kategori, melihat semua grup (read-only), dashboard dan laporan global |
| `user` | Sistem | Membuat dan mengikuti grup, mencatat pengeluaran dan pelunasan, mengunduh laporan PDF grupnya |
| `owner` | Grup | Pembuat grup: ubah/hapus grup, kelola anggota, ubah/hapus semua transaksi di grup |
| `member` | Grup | Melihat grup, menambah pengeluaran, mengubah/menghapus pengeluaran buatannya sendiri |

Otorisasi dijaga di server lewat Policy (`GroupPolicy`, `ExpensePolicy`, `SettlementPolicy`) dan middleware
`EnsureAdmin` / `EnsureActiveUser`, bukan hanya dengan menyembunyikan tombol di UI. User nonaktif tidak bisa login.

## Arsitektur

```text
Browser ─► frontend/ (Next.js) ──rewrites──► Laravel (REST API /api/v1 + PDF) ─► MySQL
```

- **Backend:** Laravel. Semua operasi data lewat REST API `/api/v1` (`routes/api.php`). Route halaman dan unduhan PDF
  ada di `routes/web.php`.
- **Frontend:** `frontend/` adalah aplikasi Next.js (tampilan terbaru). Browser hanya berbicara ke Next.js, yang
  meneruskan `/api`, `/sanctum`, dan link PDF ke Laravel. Dengan begitu cookie sesi tetap satu origin dan tidak perlu CORS.
  Tampilan lama berbasis Blade + Bootstrap (`resources/views`, `resources/js`) masih dilayani langsung oleh Laravel.
- **Auth:** Laravel Sanctum mode SPA (session cookie, tanpa token). Client memanggil `GET /sanctum/csrf-cookie`, lalu
  mengirim header `X-XSRF-TOKEN` pada request non-GET.
- **Logika hitung** berada di service class murni (`app/Services`), bukan di controller atau view.

### Tech stack

| Bagian | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.4 |
| Database | MySQL 9 (InnoDB, `utf8mb4_unicode_ci`) |
| Auth | Laravel Sanctum (SPA, session cookie) |
| Frontend | Next.js 16, React 19, Tailwind CSS 4, komponen Radix/shadcn, Chart.js |
| Tampilan lama | Blade, Bootstrap 5, JavaScript `fetch`, Vite |
| PDF | barryvdh/laravel-dompdf |
| Test | PHPUnit (Feature dan Unit) |
| Infrastruktur | Docker (image terpisah untuk Laravel dan Next.js), Docker Compose |

### Struktur folder

```text
app/
  Enums/        UserRole, MemberRole, SplitType
  Http/
    Controllers/Api/   Auth, Dashboard, Group, Member, Expense, Balance, Settlement, Category
    Controllers/Api/Admin/   Dashboard, User, Category, Group
    Controllers/Web/   Page, Report (PDF)
    Middleware/        EnsureAdmin, EnsureActiveUser
    Requests/          satu Form Request per operasi tulis (validasi di server)
    Resources/         satu API Resource per model
  Models/       User, Category, Group, GroupMember, Expense, ExpenseSplit, Settlement
  Policies/     GroupPolicy, ExpensePolicy, SettlementPolicy
  Services/     SplitCalculator, BalanceService, DebtSimplifier, ReportService
database/       migrations, factories, seeders
frontend/       aplikasi Next.js (app/, components/, lib/)
resources/      view Blade dan JavaScript untuk tampilan lama, termasuk template PDF
tests/          Unit/ (service), Feature/ (API dan otorisasi)
deploy/         berkas pendukung deploy
```

### Konvensi

- Nama kode, tabel, dan field API memakai bahasa Inggris; teks UI dan pesan validasi Laravel memakai bahasa Indonesia.
- Uang disimpan dan dikirim sebagai **integer rupiah**, tidak pernah float.
- Tanggal di API berformat `YYYY-MM-DD`; timezone aplikasi `Asia/Jakarta`.
- Operasi tulis yang menyentuh lebih dari satu tabel memakai `DB::transaction`.

## Aturan bisnis

Total bagian semua peserta harus selalu sama persis dengan nominal pengeluaran.

### Pembagian (`SplitCalculator`)

| `split_type` | Input per peserta | Perhitungan |
| --- | --- | --- |
| `equal` | `member_id` | `floor(amount / n)` |
| `exact` | `member_id`, `amount` | Dipakai apa adanya; jumlahnya harus sama dengan nominal |
| `percentage` | `member_id`, `percentage` | `floor(amount × bp / 10000)`; total harus tepat 100% |

- Persentase disimpan sebagai *basis point* integer (33,33% = `3333`).
- Sisa pembulatan dibagikan Rp1 per orang, mulai dari `member_id` terkecil.
- Nominal pengeluaran 1 sampai 1.000.000.000. Pembayar tidak wajib ikut menjadi peserta.
- Hasil hitung di browser hanya pratinjau; angka yang disimpan selalu hasil hitung server.

### Saldo (`BalanceService`)

```text
net = total_dibayar − total_bagian + pelunasan_dikirim − pelunasan_diterima
```

`net > 0` berarti berhak menerima, `net < 0` berarti masih berutang. Jumlah `net` semua anggota dalam grup selalu 0.
Saldo dihitung dari transaksi saat diminta, tidak disimpan di tabel.

### Saran pelunasan (`DebtSimplifier`)

Penerima (`net > 0`) dan pembayar (`net < 0`) masing-masing diurutkan dari nilai absolut terbesar (seri: `member_id`
terkecil), lalu dipasangkan teratas dengan teratas, ditransfer sebesar nilai terkecil dari keduanya, diulang sampai
semua saldo 0. Hasilnya paling banyak `n − 1` transfer.

Contoh: Andi membayar Villa Rp900.000 (rata), Budi membayar Makan Rp100.000 (rata), Citra membayar Transport
Rp150.000 (Andi Rp50.000 dan Budi Rp100.000). Saldo akhir Andi +516.666, Budi −333.333, Citra −183.333, sehingga
sarannya: Budi ke Andi Rp333.333 dan Citra ke Andi Rp183.333.

### Pelunasan, anggota, dan penghapusan

- Pelunasan: pengirim harus berutang, penerima harus berpiutang, dan nominal tidak boleh melebihi nilai terkecil dari
  utang pengirim dan piutang penerima. Pelunasan langsung dihitung. Koreksi bisa dengan mengubah nominal, tanggal, dan catatan (pengirim dan penerima tetap; batas nominal dihitung tanpa pelunasan itu sendiri) atau menghapusnya.
- Pembuatan dan perubahan pelunasan serta penghapusan grup berjalan dalam transaksi dengan kunci baris pada grup, sehingga dua request bersamaan tidak bisa sama-sama lolos validasi saldo.
- Pembuat grup otomatis menjadi `owner`; satu grup punya satu owner dan owner tidak bisa dihapus.
- Anggota hanya bisa dihapus jika saldonya 0 (soft delete, riwayatnya tetap tampil). Menambah email yang pernah
  dihapus me-restore anggota lama.
- Grup hanya bisa dihapus jika semua saldo 0.
- Pengeluaran atau pelunasan yang melibatkan anggota terhapus terkunci sampai anggota itu ditambahkan kembali.
- Kategori yang sudah dipakai tidak bisa dihapus, hanya dinonaktifkan. User yang punya keanggotaan atau transaksi
  juga hanya bisa dinonaktifkan, dan admin tidak bisa menghapus akunnya sendiri.

Pelanggaran aturan di atas dijawab API dengan status `409`.

## Database

Tujuh tabel aplikasi. Tabel grup bernama `expense_groups` karena `GROUPS` adalah reserved word di MySQL.

```mermaid
erDiagram
    users ||--o{ expense_groups : creates
    users ||--o{ group_members : joins
    expense_groups ||--o{ group_members : has
    expense_groups ||--o{ expenses : has
    expense_groups ||--o{ settlements : has
    categories ||--o{ expenses : classifies
    group_members ||--o{ expenses : pays
    expenses ||--|{ expense_splits : split_into
    group_members ||--o{ expense_splits : owes
    group_members ||--o{ settlements : sends_or_receives
```

| Tabel | Isi | Catatan |
| --- | --- | --- |
| `users` | Akun, `role` (`admin`/`user`), `is_active` | Email unik |
| `categories` | Nama, ikon, warna, `is_active` | Dikelola admin |
| `expense_groups` | Nama, deskripsi, `created_by` | |
| `group_members` | Anggota grup, `role` (`owner`/`member`), `user_id` kosong untuk tamu | Soft delete; unik per (`group_id`, `user_id`) |
| `expenses` | Pengeluaran, `split_type`, `paid_by_member_id` | Indeks (`group_id`, `expense_date`) |
| `expense_splits` | Bagian tiap peserta per pengeluaran, `percentage_bp` | Unik per (`expense_id`, `member_id`) |
| `settlements` | Pelunasan `from_member_id` ke `to_member_id` | |

- Foreign key ke anggota dan user memakai `RESTRICT`; data anak grup ikut terhapus (`CASCADE`) bersama grupnya.
  Karena itu penghapusan grup berjalan berurutan dalam satu transaksi: pelunasan, pengeluaran, anggota, lalu grup.
- Kolom pilihan (`role`, `split_type`) bertipe `VARCHAR` yang dipetakan ke PHP backed enum, sehingga menambah nilai
  tidak perlu mengubah tabel.
- Skema hanya diubah lewat migrasi (satu tabel satu file); migrasi yang sudah berjalan di server tidak diedit,
  perubahan dibuat sebagai migrasi baru. Migrasi hanya mengubah struktur; data awal diisi seeder.
- `ProductionSeeder` (aman diulang): tujuh kategori awal dan satu akun admin dari `ADMIN_EMAIL` / `ADMIN_PASSWORD`;
  password admin hanya diisi saat akun pertama kali dibuat. `DemoSeeder` (data contoh) hanya untuk pengembangan.

## REST API

Base URL `/api/v1`. Semua endpoint butuh login kecuali register dan login. Sukses dibungkus `data`; daftar
berhalaman memakai format paginator Laravel; hapus berhasil membalas `204`.

| Area | Endpoint |
| --- | --- |
| Auth | `POST auth/register`, `POST auth/login`, `POST auth/logout`, `GET auth/me`, `PUT auth/profile`, `PUT auth/password` |
| Dashboard dan kategori | `GET dashboard`, `GET categories` |
| Grup | `GET/POST groups`, `GET/PUT/DELETE groups/{group}` |
| Anggota | `GET/POST groups/{group}/members`, `PUT/DELETE groups/{group}/members/{member}` |
| Pengeluaran | `GET/POST groups/{group}/expenses`, `GET/PUT/DELETE groups/{group}/expenses/{expense}` |
| Saldo | `GET groups/{group}/balances` (saldo dan saran pelunasan) |
| Pelunasan | `GET/POST groups/{group}/settlements`, `PUT/DELETE groups/{group}/settlements/{settlement}` |
| Admin | `GET admin/dashboard`, CRUD `admin/users`, CRUD `admin/categories`, `GET admin/groups` dan `admin/groups/{group}` |

Resource di bawah `groups/{group}` selalu dicek milik grup tersebut (*scoped binding*); jika bukan, balasannya 404.

| Status | Arti |
| --- | --- |
| 401 | Belum login |
| 403 | Tidak punya hak akses |
| 404 | Tidak ditemukan |
| 409 | Melanggar aturan bisnis (mis. saldo belum 0) |
| 419 | Token CSRF tidak valid |
| 422 | Validasi gagal; detail per field ada di `errors` |

Unduhan PDF (`/groups/{group}/report/pdf` dan `/admin/reports/expenses/pdf`) dibuat oleh `ReportService` dan Dompdf.
Ekspor CSV (`/groups/{group}/report/csv`, filter `date_from` dan `date_to` sama dengan PDF) berisi BOM UTF-8 agar terbuka benar di Excel, dan sel yang diawali `= + - @` diberi tanda kutip untuk mencegah injeksi rumus.

Limit percobaan (throttle): login 5 per menit, register 10 per menit, ganti password 6 per menit. Sesi disimpan di tabel `sessions` (`SESSION_DRIVER=database`), jadi tetap hidup saat container di-recreate.

## Pengujian

PHPUnit, dengan database MySQL terpisah (`splitbill_test`, lihat `phpunit.xml`) agar data pengembangan tidak tersentuh.

- `tests/Unit`: `SplitCalculator` dan `DebtSimplifier`.
- `tests/Feature`: autentikasi, hak akses, grup, anggota, pengeluaran, pelunasan, dashboard, laporan, admin, seeder,
  dan `ReferenceExampleTest` yang memverifikasi contoh perhitungan di atas.
- Frontend: `npm run typecheck` dan `npm run lint` di `frontend/`. `npm run e2e` menjalankan smoke test Playwright terhadap
  aplikasi yang sedang berjalan (data demo: `SEED_DEMO=true`).
- CI GitHub Actions (`.github/workflows/ci.yml`) menjalankan `php artisan test` dengan MySQL, serta typecheck, lint, dan build frontend.

## Infrastruktur

- `Dockerfile` membangun image Laravel (PHP 8.4 + Apache, aset Vite sudah terbangun); `frontend/Dockerfile` membangun
  image Next.js. `docker-compose.yml` mendefinisikan tiga service: `web` (Next.js), `app` (Laravel), dan `db` (MySQL).
  Saat `app` start, `docker/entrypoint.sh` menjalankan migrasi dan `ProductionSeeder`.
- `deploy/` berisi berkas pendukung untuk menjalankan backend dan database di sebuah VM: skrip penyiapan server,
  konfigurasi Nginx sebagai reverse proxy, dan contoh `.env`. Frontend dapat dipasang terpisah di Vercel dengan `API_URL`
  yang menunjuk ke backend.
- Healthcheck: `app` diperiksa lewat `/up` dan `web` lewat HTTP; `web` baru dijalankan setelah `app` sehat.
- `deploy/backup-db.sh` membuat dump MySQL terkompresi ke `backups/` (14 berkas terakhir disimpan) dan bisa dijadwalkan lewat
  cron; cara memulihkan ada di komentar skrip. `entrypoint.sh` memberi peringatan jika `DB_PASSWORD` masih bawaan di production.
- Tampilan Blade + Bootstrap lama sengaja dipertahankan karena sebagian pengujian masih memeriksa halamannya.
