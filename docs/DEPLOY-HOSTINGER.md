# Deploy ADI SalesTrack ke Hostinger lewat GitHub

Setelah setup sekali ini selesai, cara update cukup: **`git push` ke branch `main`**.
GitHub Actions (`.github/workflows/deploy.yml`) akan otomatis:

1. build Vue (`adi-salestrack-frontend`) lalu menaruhnya di `public/` (sebagai `spa.html` + `assets/`),
2. `composer install --no-dev`,
3. mengunggah file ke server lewat SSH (rsync), tanpa menyentuh `.env` dan `storage/` di server,
4. menjalankan `deploy/post-deploy.sh`: `migrate --force`, `storage:link`, `optimize`, `queue:restart`.

Progres bisa dilihat di tab **Actions** repo GitHub. Deploy manual: Actions → *Deploy ke Hostinger* → *Run workflow*.

Susunan di server:

```
~/domains/digitalpresisi.com/
├── public_html/              ← portfolio (TIDAK disentuh)
│   ├── <app lain>/           ← TIDAK disentuh
│   └── salestrack  ──symlink──┐   (folder subdomain)
└── salestrack-app/   ← kode Laravel (di luar public_html, lebih aman)
    └── public/  ◄─────────────┘
```

> Path di atas contoh. **Akun ini:** subdomain punya folder sendiri, jadi
> `DEPLOY_PATH=/home/u761609989/domains/salestrack.digitalpresisi.com/salestrack-app` dan
> `PUBLIC_PATH=/home/u761609989/domains/salestrack.digitalpresisi.com/public_html`.

---

## Langkah 1 — hPanel: PHP & SSH

1. **Websites → digitalpresisi.com → Advanced → PHP Configuration**: pilih **PHP 8.4** (wajib, beberapa paket di `composer.lock` butuh ≥ 8.4). Hostinger memakai versi ini juga untuk subdomain.
2. **Advanced → SSH Access**: aktifkan SSH. Catat **IP**, **Port** (biasanya `65002`) dan **Username** (`u123456789`).

## Langkah 2 — hPanel: cek folder subdomain

**Domains → Subdomains**: lihat folder subdomain `salestrack` (biasanya
`/home/u123456789/domains/digitalpresisi.com/public_html/salestrack`).

Login SSH dari Terminal Mac untuk memastikan:

```bash
ssh -p 65002 u123456789@IP_SERVER
pwd                                   # contoh: /home/u123456789
ls ~/domains/digitalpresisi.com/public_html/
php -v                                # harus 8.4.x; kalau bukan, catat: ls /opt/alt/ | grep php
```

Path yang dipakai nanti:
- `DEPLOY_PATH` = `/home/u123456789/domains/digitalpresisi.com/salestrack-app`
- `PUBLIC_PATH` = `/home/u123456789/domains/digitalpresisi.com/public_html/salestrack`

Saat deploy pertama, folder `salestrack` (yang masih kosong / berisi file bawaan Hostinger)
akan dipindah ke `salestrack.bak-<tanggal>` lalu diganti symlink ke `salestrack-app/public`.
Kalau folder itu berisi file lain, deploy **berhenti** tanpa mengubah apa pun (pengaman agar
portfolio/app lain tidak tertimpa).

## Langkah 3 — Buat SSH key khusus deploy (di Mac)

```bash
ssh-keygen -t ed25519 -C "github-deploy-salestrack" -f ~/.ssh/salestrack_deploy -N ""
cat ~/.ssh/salestrack_deploy.pub      # salin isinya
```

hPanel → **SSH Access → SSH Keys → Add SSH key**: tempel isi `.pub` tadi.

Tes: `ssh -i ~/.ssh/salestrack_deploy -p 65002 u123456789@IP_SERVER "echo ok"`

## Langkah 4 — Database MySQL

hPanel → **Databases → MySQL Databases**: buat database + user (misal `u123456789_salestrack`). Catat nama DB, user, password.

## Langkah 5 — Buat `.env` di server

```bash
ssh -p 65002 u123456789@IP_SERVER
mkdir -p ~/domains/digitalpresisi.com/salestrack-app
nano ~/domains/digitalpresisi.com/salestrack-app/.env
```

Tempel isi `deploy/hostinger.env.example` (ada di repo), lalu isi: `DB_*`, `SUPER_ADMIN_*`,
`RECAPTCHA_SITE_KEY` / `RECAPTCHA_SECRET_KEY`. `APP_KEY` biarkan kosong, akan dibuat otomatis
saat deploy pertama. Simpan (Ctrl+O, Enter, Ctrl+X), lalu `chmod 600 .env`.

**reCAPTCHA**: di https://www.google.com/recaptcha/admin buat key **v2 "I'm not a robot"** dengan domain
`salestrack.digitalpresisi.com` (tambahkan juga `localhost` kalau mau dipakai lokal).
Test key bawaan Google tidak boleh dipakai di production.

## Langkah 6 — GitHub Secrets & Variables

Repo GitHub → **Settings → Secrets and variables → Actions**.

**Secrets** (tab *Secrets*):

| Nama | Isi |
|---|---|
| `SSH_HOST` | IP server dari hPanel |
| `SSH_PORT` | `65002` |
| `SSH_USER` | `u123456789` |
| `SSH_PRIVATE_KEY` | isi `cat ~/.ssh/salestrack_deploy` (termasuk baris BEGIN/END) |
| `DEPLOY_PATH` | `/home/u123456789/domains/digitalpresisi.com/salestrack-app` |
| `PUBLIC_PATH` | `/home/u123456789/domains/digitalpresisi.com/public_html/salestrack` |

**Variables** (tab *Variables*, nilainya publik karena ikut ke build frontend):

| Nama | Isi |
|---|---|
| `VITE_RECAPTCHA_SITE_KEY` | site key reCAPTCHA (sama dengan di `.env` server) |
| `VITE_ADMIN_EMAIL` | email tujuan tombol "Hubungi Admin" |
| `PHP_BIN` | opsional, hanya jika `php -v` di SSH bukan 8.4, misal `/opt/alt/php84/usr/bin/php` |

## Langkah 7 — Deploy pertama

Pasang file workflow (sekali saja), lalu commit & push ke `main`:

```bash
mkdir -p .github/workflows
mv deploy/github-actions-deploy.yml .github/workflows/deploy.yml
git add .github deploy docs public/.htaccess routes/console.php config/salestrack.php database/seeders/SuperAdminSeeder.php
git commit -m "Deploy otomatis ke Hostinger"
git push
```

Setelah Actions hijau:

```bash
ssh -p 65002 u123456789@IP_SERVER
cd ~/domains/digitalpresisi.com/salestrack-app
php artisan db:seed --class=SuperAdminSeeder --force    # akun admin awal (sekali saja)
```

> Jangan jalankan `db:seed` biasa di production: `DatabaseSeeder` mengisi data demo.

Buka https://salestrack.digitalpresisi.com/ → harus muncul halaman landing.
Cek API: https://salestrack.digitalpresisi.com/up → "Application up".

## Langkah 8 — Cron untuk antrean forecast (Monte Carlo)

Simulasi forecast berjalan di queue. hPanel → **Advanced → Cron Jobs** → *Custom*, setiap menit (`* * * * *`):

```
/usr/bin/php /home/u123456789/domains/digitalpresisi.com/salestrack-app/artisan schedule:run >> /dev/null 2>&1
```

(Ganti `/usr/bin/php` dengan `/opt/alt/php84/usr/bin/php` bila `php -v` bukan 8.4.)
Tanpa cron ini, forecast akan tertahan di status *PENDING*.

---

## Update berikutnya

```bash
git add . && git commit -m "pesan" && git push
```

Selesai: tunggu ±2–4 menit, lihat tab Actions. Migrasi baru ikut jalan otomatis.

## Kalau ada masalah

- **Actions merah di "Siapkan SSH"/"Mode maintenance"**: cek `SSH_HOST`, `SSH_PORT`, `SSH_USER`, dan public key sudah ditambahkan di hPanel.
- **"PHP CLI >= 8.4 tidak ditemukan"**: isi variable `PHP_BIN`.
- **".env belum ada"**: kerjakan Langkah 5.
- **Error 500**: lihat `storage/logs/laravel-*.log` di `DEPLOY_PATH`.
- **Situs tertahan "Service Unavailable"**: `php artisan up` di `DEPLOY_PATH`.
- **Batal ubah folder subdomain**: hapus symlink `salestrack`, lalu `mv salestrack.bak-<tanggal> salestrack`.
