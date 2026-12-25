# SPEC — CBT Sekolah

Aplikasi ujian berbasis komputer (CBT) untuk satu sekolah. Dokumen ini adalah sumber kebenaran: agent membaca file ini sebelum menulis kode.

## 1. Tujuan

- Guru membuat soal dan ujian tanpa kertas.
- Siswa mengerjakan ujian di browser; jawaban tersimpan otomatis.
- Nilai pilihan ganda keluar otomatis saat ujian selesai.

## 2. Pengguna & peran

| Peran | Bisa apa                                                      |
| ----- | ------------------------------------------------------------- |
| Admin | Kelola akun guru & siswa, kelas, mata pelajaran               |
| Guru  | Bank soal, import soal, buat & jadwalkan ujian, lihat nilai   |
| Siswa | Masuk dengan token ujian, kerjakan soal, lihat status selesai |

## 3. Fitur (urutan pengerjaan)

1. **Database & data contoh** (Ep 3): kelas, mapel, soal, opsi, ujian, sesi ujian, jawaban.
2. **Bank soal** (Ep 4): CRUD soal pilihan ganda (4–5 opsi, satu kunci), gambar opsional.
3. **Import & atur ujian** (Ep 5): import CSV; ujian punya jadwal mulai–selesai, durasi, token 6 karakter, acak soal & opsi.
4. **Halaman ujian siswa** (Ep 6): navigasi nomor soal, tandai ragu-ragu, sisa waktu dari server.
5. **Autosave & auto-submit** (Ep 7): jawaban tersimpan tiap klik; waktu habis = dikumpulkan otomatis.
6. **Anti-curang ringan** (Ep 8): satu sesi aktif per siswa, mode layar penuh, catat pindah tab.
7. **Nilai & rekap** (Ep 9): skor otomatis, rekap per kelas, ekspor Excel/CSV.
8. **Online** (Ep 10): deploy ke shared hosting.

## 4. Aturan bisnis

- Siswa hanya bisa masuk ujian saat jadwal aktif **dan** token benar.
- Waktu dihitung di server (`started_at` + durasi), bukan di browser.
- Satu siswa = satu sesi per ujian; sesi yang sudah dikumpulkan tidak bisa dibuka lagi.
- Kunci jawaban tidak pernah dikirim ke browser siswa.

## 5. Teknologi (jangan diganti)

- Laravel 13, PHP 8.4, SQLite (lokal) / MySQL (hosting).
- React starter kit resmi: Inertia v3 + React 19 + Tailwind CSS 4 + shadcn/ui.
- Tes dengan Pest.

## 6. Di luar cakupan

- Soal esai dan penilaian manual.
- Aplikasi mobile, proctoring kamera.
- Pembayaran atau multi-sekolah.

## 7. Definisi selesai (tiap fitur)

- Fitur berjalan di `http://cbt-sekolah.test`.
- Ada tes Pest yang lulus untuk alur utamanya.
- Tampilan rapi di layar laptop dan HP.
