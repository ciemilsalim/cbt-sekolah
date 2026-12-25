# Deploy CBT Sekolah ke shared hosting

## Syarat hosting

- PHP 8.3 atau lebih baru (ekstensi standar Laravel: pdo_mysql, mbstring, openssl, xml, ctype, fileinfo)
- Akses SSH (terminal)
- Menu Cron Jobs
- Database MySQL

## 1. Di laptop

1. `npm run build` → hasil ada di `public/build`
2. `php artisan test` → semua hijau
3. Zip folder proyek **tanpa** `node_modules`, `vendor`, dan `.env`

## 2. Di panel hosting

1. Buat database MySQL + user, catat namanya
2. Upload zip lewat File Manager, lalu Extract ke `~/cbt-sekolah`
3. Arahkan document root domain ke `~/cbt-sekolah/public`
4. Salin `.env.production.example` menjadi `.env`, isi `DB_PASSWORD` di panel (jangan pernah di-commit)

## 3. Lewat SSH

```bash
cd ~/cbt-sekolah
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan optimize
```

## 4. Cron (Setiap menit)

```
* * * * * cd ~/cbt-sekolah && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Cek

- Buka `https://cbt.contoh-sekolah.sch.id/up` → harus 200
- Login guru, buat ujian, coba token dari HP

## Saat ada pembaruan

`git pull` atau upload ulang → `composer install --no-dev` → `php artisan migrate --force` → `php artisan optimize`
