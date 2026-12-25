# CBT Sekolah

Aplikasi **CBT (Computer Based Test)** untuk ujian sekolah. Dibangun dengan **Laravel 13**, **React + Inertia v3**, dan **Tailwind/shadcn**, bersama AI agent (Google Antigravity) di seri YouTube **"Bikin Aplikasi CBT bareng AI Agent"** oleh Emil Salim.

▶ Playlist: tonton dari Episode 1 di channel YouTube [@EmilSalimKaluy](https://www.youtube.com/@EmilSalimKaluy)

## Fitur

- **Bank soal** pilihan ganda (guru/admin), termasuk **import CSV**
- **Ujian dengan token** 6 karakter, jadwal mulai–selesai, dan durasi
- **Halaman ujian siswa**: nomor soal, tanda ragu-ragu, timer dari server
- **Autosave** setiap jawaban + **kirim otomatis** saat waktu habis (`ujian:tutup` tiap menit)
- **Anti-curang**: satu akun satu perangkat, wajib layar penuh, pindah tab tercatat
- **Nilai otomatis**, **rekap per kelas** (status, nilai, jumlah pelanggaran), **reset perangkat**, **ekspor CSV** untuk Excel

## Kode per episode

Setiap episode punya tag git. Untuk melihat kode persis seperti di akhir episode tertentu:

```bash
git checkout ep06
```

| Tag    | Episode                              | Video                        |
| ------ | ------------------------------------ | ---------------------------- |
| `ep01` | Kenalan, hitung harga & siapkan alat | https://youtu.be/RYmYm-bfAdo |
| `ep02` | Spec & aturan agent                  | https://youtu.be/TPxW2yzmu74 |
| `ep03` | Rancang database                     | https://youtu.be/I-Jdh818nLc |
| `ep04` | Bank soal                            | https://youtu.be/lGi1wGK0W4Y |
| `ep05` | Import soal & buat ujian             | https://youtu.be/DohsGqNPGcM |
| `ep06` | Halaman ujian siswa                  | https://youtu.be/P4FBy0Nad3Q |
| `ep07` | Autosave & kirim otomatis            | https://youtu.be/cQGf8ZjtWFQ |
| `ep08` | Anti-curang                          | https://youtu.be/-7U9wHFKTcM |
| `ep09` | Nilai & rekap                        | https://youtu.be/Kz-uaJSjMuA |
| `ep10` | Online-kan & hitung ulang harga      | https://youtu.be/1INAh8sG_Tw |

Cabang `main` = kode `ep10` + perbaikan agar siap dibagikan (lihat [Di luar video](#di-luar-video)).

## Menjalankan di laptop (Windows + Laravel Herd)

Butuh: [Laravel Herd](https://herd.laravel.com) (PHP 8.3+ dan Composer sudah termasuk), [Node.js](https://nodejs.org) 22, dan Git.

```bash
cd %USERPROFILE%\Herd
git clone https://github.com/ciemilsalim/cbt-sekolah.git
cd cbt-sekolah

composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed

npm install
npm run build
```

Buka **http://cbt-sekolah.test** di browser. (macOS/Linux: pakai `cp` sebagai ganti `copy`.)

Atur zona waktu sekolah di `.env`: `APP_TIMEZONE=Asia/Jakarta` (WIB), `Asia/Makassar` (WITA), atau `Asia/Jayapura` (WIT).

Supaya sesi yang waktunya habis tertutup otomatis saat dicoba di laptop, jalankan juga:

```bash
php artisan schedule:work
```

### Akun demo

Semua password: **`password`**

| Peran          | Email                                   |
| -------------- | --------------------------------------- |
| Admin          | `admin@cbt.test`                        |
| Guru           | `guru@cbt.test`                         |
| Siswa kelas 8A | `siswa01@cbt.test` … `siswa15@cbt.test` |
| Siswa kelas 8B | `siswa16@cbt.test` … `siswa30@cbt.test` |

Token ujian contoh: **`CBT8AB`** (terbuka 7 hari sejak `migrate --seed`). Contoh file import soal: [`contoh/soal-informatika-8.csv`](contoh/soal-informatika-8.csv).

> ⚠️ Akun dan password di atas hanya untuk mencoba. **Ganti semua password** dan jangan pakai data demo saat dipakai untuk ujian sungguhan.

## Tes

```bash
php artisan test
```

Tes Pest ada di `tests/Feature` (bank soal, import & ujian, ujian siswa, autosave, anti-curang, rekap, data demo). GitHub Actions menjalankan tes, build aset, dan pemeriksaan TypeScript di setiap push.

## Online-kan (shared hosting)

Ikuti [`DEPLOY.md`](DEPLOY.md) (Episode 10): syarat hosting (PHP 8.3+, SSH, Cron Jobs), `.env` produksi dari [`.env.production.example`](.env.production.example), perintah artisan lewat SSH, dan satu baris cron untuk `schedule:run`.

## Di luar video

Perubahan di cabang `main` yang tidak ditayangkan di video:

- Data demo (`DatabaseSeeder`): email siswa dibuat tetap (`siswa01`–`siswa30`) dan 10 soal Informatika sungguhan, supaya mudah dicoba.
- Zona waktu bisa diatur lewat `APP_TIMEZONE` (bawaan Laravel `UTC` membuat jadwal ujian bergeser di Indonesia).
- Tes tambahan untuk data demo, README, lisensi, dan workflow GitHub Actions.
- Perbaikan setelah tes dijalankan di GitHub Actions: import CSV kini menerima nama mapel tanpa peduli huruf besar/kecil (kode Ep5 menolak "Informatika"), dan helper tes `ikutUjian()` memakai `withCredentials()` supaya cookie perangkat ikut di request JSON.

## Catatan

- Antarmuka login/pengaturan bawaan starter kit masih berbahasa Inggris; halaman CBT berbahasa Indonesia.
- Fitur kelola akun guru/siswa dan kelas oleh admin belum ada (di video data dibuat lewat seeder).
- Anti-curang di aplikasi ini **membatasi dan mencatat**, bukan mencegah semua bentuk kecurangan.

## Lisensi

[MIT](LICENSE) — bebas dipakai, diubah, dan dibagikan, termasuk untuk sekolah. Kerangka aplikasi berasal dari [Laravel React Starter Kit](https://github.com/laravel/react-starter-kit) (MIT).
