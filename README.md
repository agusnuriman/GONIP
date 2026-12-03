# GONIP — Tryout SKD CPNS

Platform tryout SKD CPNS mengacu KepmenPANRB 674/2026: bank soal, paket ujian, sesi ujian dengan penjagaan anti-curang di sisi server, penilaian plus verdict, review per soal, unduh PDF, dan peringkat.

**Status:** M1 selesai dan terverifikasi — tag [`v0.1-m1`](https://github.com/agusnuriman/GONIP/releases/tag/v0.1-m1). M2 (pembayaran) dan M3 (publik) belum dimulai.

[![CI](https://github.com/agusnuriman/GONIP/actions/workflows/ci.yml/badge.svg)](https://github.com/agusnuriman/GONIP/actions/workflows/ci.yml)

## Teknologi

Laravel 13 · PHP 8.5 · Inertia 3 + Vue 3 (`<script setup lang="ts">`) · Tailwind 4 · Pest 4 · SQLite untuk dev, `:memory:` untuk test.

## Menjalankan

```bash
composer run setup   # install, .env, APP_KEY, migrate, npm install, npm run build (tanpa seeder)
php artisan serve    # http://127.0.0.1:8000
```

Mau manual? Urutannya: `composer install` → salin `.env.example` ke `.env` → `php artisan key:generate` → `php artisan migrate` → `npm install && npm run build` → `php artisan serve`. Data demo tidak dipasang oleh `setup`; jalankan `php artisan migrate --seed` bila mau (lihat **Cara menjalankan demo**).

## Verifikasi

```bash
vendor/bin/pest --compact   # suite Feature + Unit + Db (105 tes setelah review utuh M1)
npm run typecheck           # vue-tsc --noEmit
npm run build               # vite build
```

Gerbang CI di `.github/workflows/ci.yml` menjalankan keempatnya di PHP 8.5 / Node 22 setiap push ke `main` dan setiap pull request. Suite memakai sqlite `:memory:`, jadi CI tidak butuh service database; hanya `tests/Db` yang membuka database file sungguhan karena kelas kegagalan lock/sub-journal memang tidak terlihat di `:memory:`.

## Cara kerja penjagaan

- **Otoritas server.** Kunci jawaban tidak pernah keluar sebelum `exam-end`. Seksi dilayani maju satu per satu: hanya `current_section + 1` yang bisa dibuka, dan hanya seksi yang sedang berjalan bisa dibuka ulang. Pelompatan atau pengulangan dijawab `403` — sumber kebenarannya kolom `current_section` dan `sections_done` pada baris grade, bukan tanda tangan atau token di sisi klien.
- **Tolerance window.** Default 5, konfigurabel per `exam_group`. `decrement-tolerance` hanya boleh −1 per panggilan; pemindahan di luar jendela bergulir 60 detik ditolak.
- **Lock dan release.** Sesi terkunci saat tolerance habis; hanya admin yang melepas, lewat panel `/admin/exam-groups` → **Lepas kunci** (`POST /admin/grades/{grade}/release`).
- **Bank soal beku saat ujian berjalan.** Selama masih ada sesi `in_progress` di sebuah paket, ubah soal, lepas publish, dan hapus soal ditolak `409`; pembuatan draft baru tetap boleh. Alasannya: `GradingService` membaca ulang bank soal pada saat sesi ditutup.
- **Admin TOTP.** CRUD soal, import CSV, paket, dan ambang dilindungi TOTP di `/admin/two-factor/setup`; aktifkan TOTP dibatasi 5 percobaan per menit.
- **Snapshot.** `grade_answers.question_snapshot` dan `grades.threshold_snapshot` menyimpan soal dan ambang pada saat ujian, jadi hasil final tetap terbaca walau bank soal atau ambang berubah.
- **Penilaian atomik.** `GradingService::finish` berjalan dalam satu transaksi ber-`lockForUpdate`; submit kedua menolak 409, bukan menimpa.
- **Rate limit** pada auth (`login`/`register`) dan heartbeat koneksi; jawaban tidak disimpan di server sebelum `exam-end` (resume attempt sengaja tidak ada).

## Aturan penilaian GONIP (MVP)

- TWK/TIU: 5 poin per jawaban benar; salah atau kosong 0 (maks TWK 150 = 30 soal, TIU 175 = 35 soal).
- TKP (disederhanakan, disamakan CAT BKN pembulatan sederhana): 5 bila sama dengan kunci, jawaban lain 1, kosong 0.
- Verdict terhadap tabel `passing_grades` (default terpasang KepmenPANRB 674/2026, umum: TWK 65 / TIU 80 / TKP 166 / kumulatif 311) — komponen yang disyaratkan harus lolos tanpa kompensasi antar bagian, lalu kumulatif >= total_min. Tidak ada baris ambang untuk tahun paket → verdict `na`.

## Cara menjalankan demo (M1)

```bash
composer install
npm install && npm run build
php artisan migrate --seed
php artisan serve
```

1. Seeder demo memasang paket **SIMULASI SKD DEMO** (TWK/TIU/TKP, 10 soal placeholder per seksi) + ambang demo (track `demo`, terikat paket — baris resmi 674/2026 tetap utuh).
2. Login sebagai owner demo: `demo@gonip.test` / `rahasia123` (sudah terverifikasi, sudah punya akses seed). **Hanya untuk lingkungan dev** — jangan pernah dipakai di instance publik.
3. Buka dashboard → **Mulai Tryout** → kerjakan seksi berurutan; pindah tab mengurangi tolerance; submit → hasil Lolos/Gugur → review per soal → unduh PDF → peringkat.
4. Admin: buat user dengan `role=admin`, aktifkan TOTP di `/admin/two-factor/setup`, lalu kelola soal/import CSV/paket/ambang di `/admin`. Publikasikan soal draft dari daftar Bank Soal. Kunci tolerance habis dilepas admin lewat panel Paket Ujian → **Lepas kunci**.
5. Soal asli masuk lewat `/admin/import` (CSV) — seeder demo hanya placeholder.

## Roadmap

- **M2 — uang:** `voucher_category`/`lesson_category`/`exam_group` publik, wallet + buy-exam, Midtrans Snap + webhook, toggle toko. Skema `wallet_entries` dan `voucher_categories` sudah ada sejak M1, tapi belum ada jalur tulisnya.
- **M3 — publik:** registrasi terbuka, landing statis + link paket, analitik Skor per sub-materi, peringkat anonim opsional. Perlu konfigurasi produksi: database server, queue worker, cache nyata, mail sungguhan (`.env.example` sekarang sqlite + `log` + driver `database`).
- **M4 — pertumbuhan:** kurator dan penulis soal, paket SKB jabatan, evaluasi Google OAuth, scale-out (queue Redis) bila konkurensi melewati kapasitas.

## Lisensi

Kode aplikasi ini milik pemegang repo dan tidak dilisensikan untuk penggunaan ulang — lihat `LICENSE`. Proyek ini berjalan di atas [Laravel](https://laravel.com) framework yang open-source di bawah [lisensi MIT](https://opensource.org/licenses/MIT); atribusi tersebut tetap milik Laravel, dan README ini bukan dokumen Laravel.
