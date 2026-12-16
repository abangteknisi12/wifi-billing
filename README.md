# NetBill — Aplikasi Billing WiFi

Aplikasi billing WiFi berbasis **PHP 8.5 (native)** dan **MySQL 8.4**, disajikan
melalui **Nginx + PHP-FPM**. Pelanggan dapat mendaftar online, memilih paket,
melihat tagihan, dan membayar secara online. Admin mengelola pelanggan, paket,
tagihan, pembayaran, laporan, dan pengaturan dari satu panel.

Instalasi contoh saat ini tersedia di
<https://netbill.191.222.35.140.nip.io> (hostname sementara berbasis nip.io;
ganti `server_name` dan `APP_URL` jika memakai domain sendiri).

## Fitur

- **Pendaftaran online** — calon pelanggan memilih paket, mengisi data, dan
  langsung mendapat akun portal + tagihan instalasi.
- **Portal pelanggan** — dashboard, daftar tagihan, detail tagihan, unduh/cetak
  invoice, riwayat pembayaran, unggah bukti transfer, dan edit profil.
- **Pembayaran manual** — transfer bank, unggah bukti (JPG/PNG/WEBP/PDF),
  verifikasi atau penolakan oleh admin.
- **Midtrans Snap (opsional)** — pembayaran QRIS, e-wallet, virtual account,
  dan kartu. Webhook ditandatangani SHA-512 dan divertifikasi nominalnya.
- **Penagihan otomatis** — cron harian membuat tagihan bulanan, menangguhkan
  pelanggan yang melewati masa tenggang, dan mengaktifkan kembali otomatis
  setelah tunggakan lunas.
- **Integrasi MikroTik (opsional)** — sinkronisasi akun PPPoE/hotspot, isolir
  otomatis saat menunggak (disable atau pindah profil), dan aktivasi kembali
  setelah lunas. Mendukung RouterOS API (v6/v7) dan REST API (v7).
- **Notifikasi WhatsApp (opsional)** — kirim tagihan baru, konfirmasi
  pembayaran lunas, dan penolakan bukti pembayaran melalui gateway `wa-api`
  lokal, ditambah tombol kirim info tagihan manual dari detail tagihan admin.
- **Panel admin** — data pelanggan, paket, tagihan (termasuk tagihan manual),
  pembayaran, laporan bulanan, log aktivitas, dan pengaturan aplikasi.
- **Keamanan dasar** — PDO prepared statement, escape HTML (`e()`), CSRF token,
  session HttpOnly + SameSite, login throttle, validasi upload MIME, dan CSP.

## Teknologi

| Komponen | Versi |
| --- | --- |
| PHP | 8.5 (`php8.5-fpm`) |
| MySQL | 8.4 |
| Nginx | 1.28 |
| Composer | 2.x |
| PHPUnit | 12.x |

## Struktur

```
app/
  Auth/               Autentikasi & pembatas percobaan login
  Controllers/        Controller publik, pelanggan, admin, webhook
  Http/               Router, controller base, HttpException
  Repositories/       Akses data (PDO prepared statements)
  Services/           Registrasi, invoice, pembayaran, penagihan, Midtrans, MikroTik
  Support/            Config, Env, session, CSRF, flash, validator, helper, enkripsi
bin/console           CLI: db:init, db:migrate, db:seed, billing:run, mikrotik:test, mikrotik:sync
config/app.php        Konfigurasi dan nilai awal pengaturan
database/schema.sql   Skema database (idempoten)
database/migrations/  Migrasi inkremental untuk database yang sudah berjalan
public/               Front controller dan aset
routes/web.php        Peta route aplikasi
tests/                Unit & integration test PHPUnit
views/                Template PHP dengan layout
deploy/               Contoh Nginx, cron, skrip deploy VPS
.github/workflows/    Pipeline CI/CD GitHub Actions
```

## Setup lokal

```bash
composer install
cp .env.example .env          # isi DB_* dan ADMIN_PASSWORD
php bin/console db:init       # buat database (jika izin ada) + skema
php bin/console db:seed       # pengaturan awal + admin dari .env
php bin/console demo:seed     # opsional: 3 paket contoh
php -S 127.0.0.1:8080 public/router.php
```

Buka <http://127.0.0.1:8080>. Panel admin ada di `/admin`, portal pelanggan di
`/portal`.

### Environment

| Variabel | Keterangan |
| --- | --- |
| `APP_NAME`, `APP_URL`, `APP_TIMEZONE` | Identitas dan URL publik aplikasi |
| `APP_ENV`, `APP_DEBUG` | Set `production` / `false` di server |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi MySQL |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Admin awal untuk `db:seed` |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY` | Kredensial Midtrans |
| `MIDTRANS_IS_PRODUCTION` | `true` untuk mode produksi Midtrans |
| `WA_API_URL` | Alamat gateway WhatsApp lokal (default `http://127.0.0.1:3001`) |
| `WA_API_KEY`, `WA_API_TIMEOUT` | API key gateway dan batas waktu request (detik, default 10) |
| `MIKROTIK_MODE` | `api` (port 8728/8729) atau `rest` (RouterOS v7, port 80/443) |
| `MIKROTIK_HOST`, `MIKROTIK_PORT` | Alamat router; port `0` memakai default sesuai mode/TLS |
| `MIKROTIK_USERNAME`, `MIKROTIK_PASSWORD` | Akun API router dengan izin PPP/hotspot |
| `MIKROTIK_SSL`, `MIKROTIK_TLS_VERIFY` | Aktifkan TLS dan verifikasi sertifikat |
| `MIKROTIK_TIMEOUT` | Batas waktu koneksi (detik, default 5) |

Jangan pernah commit file `.env`. Semua kredensial hanya berada di `.env` atau
secret manager.

### Perintah console

```bash
php bin/console help
php bin/console db:init
php bin/console db:migrate
php bin/console db:seed
php bin/console user:create-admin --name="Admin" --email=admin@domain.tld --password="rahasia123"
php bin/console demo:seed
php bin/console billing:run
php bin/console mikrotik:test
php bin/console mikrotik:sync --id=12
```

## Alur pembayaran

1. Pelanggan membuka detail tagihan lalu memilih **Transfer Manual** atau
   **Bayar Online** (Midtrans, jika diaktifkan admin di menu Pengaturan).
2. Transfer manual membuat kode pembayaran `PAY-YYYYMMDD-XXXXXX`; pelanggan
   mentransfer nominal persis lalu mengunggah bukti.
3. Admin membuka pembayaran dan menekan **Verifikasi & Lunas**, atau menolak
   dengan alasan. Setelah lunas, invoice berubah menjadi `paid`, tagihan lain
   yang masih pending untuk invoice tersebut kedaluwarsa, dan pelanggan
   instalasi otomatis aktif.
4. Midtrans mengirim notifikasi ke `POST /payments/midtrans/notification`. Signature
   dihitung dari `order_id + status_code + gross_amount + server_key` dengan
   SHA-512, lalu nominal dicocokkan dengan nilai pembayaran.
5. Pembayaran ganda (invoice sudah lunas) tetap dicatat sebagai `paid` dengan
   catatan "pembayaran ganda, perlu peninjauan" untuk direkonsiliasi admin.

## Midtrans

1. Isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` di `.env`.
2. Aktifkan **Pembayaran Online Midtrans** di menu Admin → Pengaturan.
3. Daftarkan URL notifikasi di dashboard Midtrans:
   `https://domain-anda/payments/midtrans/notification`.
4. Mode sandbox: `MIDTRANS_IS_PRODUCTION=false`.

## WhatsApp Gateway

Notifikasi WhatsApp bersifat opsional dan tidak pernah menggagalkan alur
pendaftaran, penagihan, maupun pembayaran. Kegagalan kirim dicatat di
`storage/logs/whatsapp.log`.

1. Pastikan gateway `wa-api` (Baileys) berjalan di server yang sama, misalnya
   `systemctl status wa-api`, dan nomor WhatsApp sudah tertaut.
2. Isi `WA_API_URL` (default `http://127.0.0.1:3001`) dan `WA_API_KEY` di `.env`.
3. Buka **Admin → Pengaturan → Notifikasi WhatsApp**, tekan **Tes Koneksi
   Gateway** untuk memeriksa sesi. Isi kolom nomor tes lalu tekan **Kirim
   Pesan Tes** untuk mencoba pengiriman, kemudian aktifkan **Notifikasi
   WhatsApp**.
4. Pesan otomatis dikirim saat tagihan baru terbit (pendaftaran, tagihan
   bulanan cron, tagihan manual), pembayaran dinyatakan lunas (transfer
   manual, tunai, maupun Midtrans), dan bukti pembayaran manual ditolak.
5. Dari **Admin → Tagihan → detail tagihan**, admin dapat mengirim ulang info
   tagihan ke nomor pelanggan dengan tombol **Kirim Info Tagihan**.

Kredensial gateway hanya berada di `.env`. Status koneksi dapat diperiksa
dengan tombol **Tes Koneksi Gateway** atau endpoint `GET /api/status` milik
`wa-api` memakai header `Authorization: Bearer <WA_API_KEY>`.

## MikroTik

Integrasi bersifat opsional: aplikasi tetap berjalan normal bila router tidak
dapat dijangkau. Kegagalan sinkronisasi dicatat di kolom
`customers.mikrotik_last_error` dan tidak membatalkan pembayaran atau penagihan.

1. Buat user API di router (Group: `full` atau minimal akses PPP, Hotspot, dan
   System). Untuk mode `api`, aktifkan service `api` (port 8728) atau
   `api-ssl` (8729) di **IP → Services**. Untuk mode `rest`, aktifkan `www`
   atau `www-ssl` (khusus RouterOS v7).
2. Isi variabel `MIKROTIK_*` di `.env`, lalu jalankan
   `php bin/console mikrotik:test`.
3. Buka **Admin → Pengaturan → Integrasi MikroTik**: aktifkan integrasi, atur
   profil default, profil isolir, dan mode penangguhan
   (`disable` atau pindah ke profil isolir). Gunakan tombol **Tes Koneksi Router**.
4. Di detail pelanggan, pilih layanan **PPPoE/Hotspot**, isi username, password,
   dan profil (opsional), lalu simpan. Password disimpan terenkripsi
   (AES-256-GCM dengan `APP_KEY`).
5. Sinkronisasi berjalan otomatis saat pelanggan diaktifkan, ditangguhkan,
   diaktifkan kembali, atau setelah pembayaran instalasi lunas. Tombol
   **Sinkronkan Sekarang** tersedia untuk sinkronisasi manual; perintah
   `php bin/console mikrotik:sync` menyinkronkan seluruh pelanggan.

Catatan operasional:

- `mikrotik_suspend_mode=disable` menonaktifkan akun; `profile` memindahkan akun
  ke profil isolir tanpa menonaktifkannya.
- Bila `mikrotik_kick_active=1`, sesi aktif diputus setelah perubahan profil atau
  status agar langsung berlaku.
- Saat pelanggan mengubah password layanan, password baru ikut dikirim ke
  router; sinkronisasi rutin tidak menimpa password yang diubah manual di router.
- Jika router sempat offline saat penangguhan otomatis, jalankan
  `php bin/console mikrotik:sync` setelah router kembali normal.

### Migrasi database

Database lama dapat diperbarui tanpa menghapus data:

```bash
php bin/console db:migrate
```

Migrasi yang sudah dijalankan dicatat di tabel `schema_migrations`. `db:init`
juga menjalankan seluruh migrasi yang belum diterapkan.

## Deployment

### Nginx

```bash
cp deploy/nginx/netbill.conf /etc/nginx/sites-available/netbill
ln -s /etc/nginx/sites-available/netbill /etc/nginx/sites-enabled/netbill
nginx -t && systemctl reload nginx
```

Sesuaikan `server_name` dengan domain yang dipakai, lalu perbarui `APP_URL` di
`.env`. Pastikan `.env` dapat dibaca PHP-FPM tetapi tidak publik:

```bash
chown root:www-data .env
chmod 640 .env
```

Untuk HTTPS gunakan Certbot:

```bash
certbot --nginx -d domain-anda
```

### Cron penagihan

```bash
cp deploy/cron/netbill /etc/cron.d/netbill
chmod 0644 /etc/cron.d/netbill
```

Cron menjalankan `php bin/console billing:run` setiap pukul 00:05. Log ada di
`storage/logs/billing.log`.

### Log rotate

```bash
cp deploy/logrotate/netbill.conf /etc/logrotate.d/netbill
```

### CI/CD GitHub Actions

Pipeline `.github/workflows/ci-cd.yml` menjalankan lint, PHPUnit (dengan MySQL
service), dan `composer audit` pada setiap push/PR ke `main`. Job deploy
berjalan setelah test lolos dan hanya jika secret berikut tersedia:

| Secret | Isi |
| --- | --- |
| `DEPLOY_HOST` | IP/host VPS |
| `DEPLOY_PORT` | Port SSH (biasanya `22`) |
| `DEPLOY_USER` | User SSH deploy (root) |
| `DEPLOY_SSH_KEY` | Private key deploy (ed25519) |
| `DEPLOY_KNOWN_HOSTS` | Output `ssh-keyscan -p PORT HOST` |

Pasang wrapper forced command di VPS:

```bash
install -m 0755 deploy/remote-deploy-wrapper.sh /usr/local/sbin/netbill-deploy
```

Lalu tambahkan public key deploy ke `/root/.ssh/authorized_keys` dengan:

```
command="/usr/local/sbin/netbill-deploy",no-agent-forwarding,no-port-forwarding,no-pty,no-user-rc,no-X11-forwarding ssh-ed25519 AAAA... github-actions-netbill
```

Wrapper hanya menerima perintah `deploy <commit-sha>`, memastikan working tree
bersih, melakukan fast-forward ke commit tersebut, lalu menjalankan
`deploy/remote-deploy.sh` (lint, `composer install --no-dev`, `db:init`,
permission storage, reload PHP-FPM, dan smoke test).

### Deployment manual

```bash
cd /root/project/wifi-billing
git pull --ff-only origin main
bash deploy/remote-deploy.sh
```

## Pengujian

```bash
composer lint
composer test
```

Tes integrasi memakai database terpisah. Defaultnya `wifibilling_test` dengan
user `wifibilling`; ubah lewat `TEST_DB_HOST`, `TEST_DB_PORT`,
`TEST_DB_DATABASE`, `TEST_DB_USERNAME`, dan `TEST_DB_PASSWORD`.

## Catatan keamanan

- Jangan membuka `storage/` langsung dari web; bukti pembayaran hanya boleh
  diakses lewat route admin yang memerlukan login.
- Gunakan HTTPS di produksi agar password dan bukti pembayaran tidak dikirim
  dalam koneksi terenkripsi lemah.
- Ganti password admin awal segera setelah login pertama.
- Batasi akses SSH dan gunakan key, bukan password.
- Backup database dan direktori `storage/proofs` secara berkala.
