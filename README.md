# fp-pbkk-splitbill

Final Project PBKK (C) 2026 — **SplitBill, Smart Expense Sharing**.

Aplikasi web untuk mencatat pengeluaran bersama, membagi tagihan otomatis (rata, nominal pasti, persentase),
melihat saldo tiap anggota, dan saran pelunasan paling ringkas ("siapa harus bayar siapa").

## Fitur

- Register, login, logout (Sanctum SPA, session cookie). Role sistem `admin` dan `user`; role grup `owner` dan `member`.
- CRUD grup, anggota (user terdaftar via email atau tamu), pengeluaran, kategori (admin), user (admin).
- Pembagian otomatis dalam integer rupiah; sisa pembulatan Rp1 per orang dari `member_id` terkecil.
- Saldo per anggota, saran pelunasan (maksimal n−1 transfer), catat pelunasan sebagian/penuh.
- Pencarian dan filter (grup, pengeluaran, user, kategori).
- Dashboard user dan admin dengan grafik Chart.js.
- Laporan PDF per grup dan laporan global admin (Dompdf).
- Responsif (Bootstrap 5), validasi di server (Form Request) dan di browser (atribut HTML).

## Stack

Laravel 13 (PHP 8.4.1+), MySQL 9 (lokal, test, dan VPS memakai versi mayor yang sama), Blade + Bootstrap 5 +
JavaScript `fetch` ke REST API `/api/v1`, Vite, Chart.js, barryvdh/laravel-dompdf, PHPUnit.

## Kebutuhan

PHP 8.4.1+ (ekstensi pdo_mysql, mbstring, intl, bcmath, xml), Composer 2, Node.js 20+ dan npm, MySQL 9.

## Jalankan dengan Docker

Cukup butuh Docker (di Mac: Docker Desktop). PHP, Composer, Node, dan MySQL tidak perlu dipasang.

```bash
docker compose up -d --build                  # buka http://localhost:8000
SEED_DEMO=true docker compose up -d --build   # sekaligus isi akun dan data demo
docker compose logs -f app                    # lihat log
docker compose down                           # berhenti, data tetap ada
```

Migrasi dan `ProductionSeeder` jalan otomatis setiap container start. `docker compose down -v` **menghapus database**.
Jika folder berisi `.env`, nilainya dipakai oleh Compose.

| Variabel `.env` | Default | Keterangan |
| --- | --- | --- |
| `APP_PORT` | `8000` | Port di mesin host |
| `APP_BIND` | `127.0.0.1` | `0.0.0.0` agar bisa diakses dari luar |
| `APP_URL` | `http://localhost:8000` | Alamat yang dibuka di browser |
| `SANCTUM_STATEFUL_DOMAINS` | `localhost` dan `127.0.0.1` pada `APP_PORT` | Wajib diisi jika diakses lewat IP atau domain lain, jika tidak login gagal |
| `DB_PASSWORD` | `splitbill` | Tentukan sebelum start pertama; mengubahnya kemudian membuat koneksi ditolak |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | kosong | Akun admin pertama |
| `APP_KEY` | dibuat otomatis | Disimpan di volume `app-storage` |

### Docker di VPS

Isi `.env` di VPS (jangan aktifkan `SEED_DEMO`):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-kamu
SANCTUM_STATEFUL_DOMAINS=domain-kamu
SESSION_SECURE_COOKIE=true
DB_PASSWORD=password-yang-kuat
ADMIN_EMAIL=...
ADMIN_PASSWORD=...
```

`APP_BIND` biarkan default; Nginx di host yang meneruskan dari internet:

```nginx
server {
    listen 80;
    server_name domain-kamu;

    location / {
        proxy_pass http://127.0.0.1:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

Pasang HTTPS dengan `sudo certbot --nginx -d domain-kamu`. Update aplikasi:

```bash
docker compose exec -T db sh -c 'mysqldump --single-transaction --no-tablespaces -u splitbill -p"$MYSQL_PASSWORD" splitbill' > ~/backup_$(date +%F_%H%M).sql
git pull
docker compose up -d --build
```

## Instalasi lokal (tanpa Docker)

```bash
git clone <repo> splitbill && cd splitbill
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database dan user MySQL (sekali saja):

```sql
CREATE DATABASE splitbill CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE splitbill_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'splitbill'@'localhost' IDENTIFIED BY 'password-anda';
GRANT ALL PRIVILEGES ON splitbill.* TO 'splitbill'@'localhost';
GRANT ALL PRIVILEGES ON splitbill_test.* TO 'splitbill'@'localhost';
```

Isi di `.env`: `DB_PASSWORD`, serta `ADMIN_EMAIL` dan `ADMIN_PASSWORD` (akun admin dari `ProductionSeeder`).
`SANCTUM_STATEFUL_DOMAINS` harus berisi host:port yang dipakai di browser (default `localhost:8000,127.0.0.1:8000`).

```bash
php artisan migrate --seed     # di APP_ENV=local juga mengisi data demo
npm run build                  # atau: npm run dev (saat mengembangkan)
php artisan serve              # buka http://localhost:8000
```

### Akun demo (hanya lokal, `DemoSeeder`)

| Email | Password | Role |
| --- | --- | --- |
| admin@splitbill.test | password | admin |
| andi@splitbill.test | password | user (owner grup "Liburan Bali") |
| budi@splitbill.test | password | user |
| citra@splitbill.test | password | user |

Grup "Liburan Bali" berisi contoh acuan PRD: saldo Andi +Rp516.666, Budi −Rp333.333, Citra −Rp183.333.

## Test

```bash
php artisan test   # memakai database terpisah splitbill_test (lihat phpunit.xml)
```

## Deploy ke VPS tanpa Docker

Database dibangun dari nol hanya dengan migrasi dan seeder. Jangan import manual atau ubah tabel lewat phpMyAdmin.

`.env` di VPS:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-kamu
SANCTUM_STATEFUL_DOMAINS=domain-kamu
SESSION_SECURE_COOKIE=true
DB_DATABASE=splitbill
DB_USERNAME=splitbill        # user khusus aplikasi, bukan root; port MySQL tidak dibuka ke internet
DB_PASSWORD=...
ADMIN_EMAIL=...
ADMIN_PASSWORD=...           # hanya dipakai saat akun admin pertama kali dibuat
```

`php artisan key:generate` dijalankan sekali saja pada deploy pertama. `DemoSeeder` tidak berjalan di production,
jadi tidak ada akun berpassword default.

Urutan deploy:

```bash
php artisan down
mysqldump --single-transaction --no-tablespaces -u splitbill -p splitbill > ~/backup_$(date +%F_%H%M).sql
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan optimize
php artisan up
```

Pada deploy pertama, lewati `down`, `mysqldump`, dan `up`.
**Jangan pernah** menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe` di VPS.

Aturan migrasi: satu tabel satu file; migrasi yang sudah di-deploy tidak diedit (buat migrasi baru);
kolom baru pada tabel berisi data harus `nullable` atau punya default; hapus/rename kolom dilakukan bertahap.
