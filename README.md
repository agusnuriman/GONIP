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
vendor/bin/pest --compact   # suite Feature + Unit + Db (116 tes; 1 di-skip di sqlite, lihat catatan MySQL di bawah)
npm run typecheck           # vue-tsc --noEmit
npm run build               # vite build
```

Gerbang CI di `.github/workflows/ci.yml` menjalankan keempatnya di PHP 8.5 / Node 22 setiap push ke `main` dan setiap pull request, pada **dua database**: leg `sqlite` dan leg `mysql`. Leg sqlite tidak butuh server karena `phpunit.xml` menyetel `:memory:` (hanya `tests/Db` yang membuka database file sungguhan, karena kelas kegagalan lock/sub-journal memang tidak terlihat di `:memory:`). Leg mysql menyalakan container `mysql:8.0` sendiri lewat `docker run` di step — bukan blok `services:`, yang menjatuhkan job dengan exit 125 karena Actions menyisipkan `options` sebagai argumen `docker create` sebelum nama image. Row lock (`lockForUpdate`) tidak berlaku di sqlite, jadi hanya leg mysql yang membuktikan guard dua submit paralel; tes itu di-skip di leg sqlite.

## Cara kerja penjagaan

- **Otoritas server.** Kunci jawaban tidak pernah keluar sebelum `exam-end`. Seksi dilayani maju satu per satu: hanya `current_section + 1` yang bisa dibuka, dan hanya seksi yang sedang berjalan bisa dibuka ulang. Pelompatan atau pengulangan dijawab `403` — sumber kebenarannya kolom `current_section` dan `sections_done` pada baris grade, bukan tanda tangan atau token di sisi klien.
- **Tolerance window.** Default 5, konfigurabel per `exam_group`. `decrement-tolerance` hanya boleh −1 per panggilan; pemindahan di luar jendela bergulir 60 detik ditolak.
- **Lock dan release.** Sesi terkunci saat tolerance habis; hanya admin yang melepas, lewat panel `/admin/exam-groups` → **Lepas kunci** (`POST /admin/grades/{grade}/release`).
- **Bank soal beku saat ujian berjalan.** Selama masih ada sesi `in_progress` di sebuah paket, ubah soal, lepas publish, dan hapus soal ditolak `409`; pembuatan draft baru tetap boleh. Alasannya: `GradingService` membaca ulang bank soal pada saat sesi ditutup.
- **Admin TOTP.** CRUD soal, import CSV, paket, dan ambang dilindungi TOTP di `/admin/two-factor/setup`; aktifkan TOTP dibatasi 5 percobaan per menit.
- **Snapshot.** `grade_answers.question_snapshot` dan `grades.threshold_snapshot` menyimpan soal dan ambang pada saat ujian, jadi hasil final tetap terbaca walau bank soal atau ambang berubah.
- **Penilaian atomik.** `GradingService::finish` berjalan dalam satu transaksi ber-`lockForUpdate`; submit kedua menolak 409, bukan menimpa.
- **Rate limit.** `login`/`register` 6 percobaan per menit per IP (ember `auth-slow`), heartbeat koneksi 30 per menit, aktifkan TOTP admin 5 per menit, dan `decrement-tolerance` 10 per menit per user+IP (ember `tolerance-guard`) — yang terakhir di depan controller supaya script pemukul tidak menghabiskan kerja auth/session/query. Jawaban tidak disimpan di server sebelum `exam-end` (resume attempt sengaja tidak ada).
- **Proxy yang dipercaya.** `TRUSTED_PROXIES` (lihat `.env.example`) adalah satu-satunya sumber alamat pengunjung saat aplikasi berada di belakang nginx/CDN. Kalau kosong, `Request::ip()` = alamat proxy sehingga limiter login 6/menit menyusut jadi satu ember global: satu penyerang mengunci seluruh situs dari login. Jangan isi `*` — client bisa mengarang alamat aslinya sendiri.
- **HTTPS di produksi.** Pada `APP_ENV=production`, `URL::forceScheme('https')` dan `session.secure = true` dinyalakan dari kode, bukan dari `.env`, supaya tidak bisa lupa diaktifkan dan dev `http` tetap jalan.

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

## Deploy dan rollback

Belum ada URL produksi. Bagian ini adalah kontrak yang harus ditegakkan saat instance pertama naik, bukan catatan bahwa itu sudah terjadi.

**Variabel wajib** (selengkapnya di `.env.example`): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `APP_KEY` hasil `php artisan key:generate` (jangan disalin dari mesin lain, jangan pernah masuk git), `DB_CONNECTION=mysql` + kredensial server, `TRUSTED_PROXIES=<ip nginx/CDN>`, `MAIL_MAILER` sungguhan (bukan `log`), `CACHE_STORE` dan `QUEUE_CONNECTION` yang tahan ulang proses. `URL::forceScheme('https')` dan cookie sesi `secure` menyala sendiri di `APP_ENV=production`; TLS itu sendiri masih tugas proxy, jadi sertifikat tetap harus dipasang.

**Urutan deploy**

```bash
git fetch --tags && git checkout <tag>          # selalu dari tag, bukan HEAD bergerak
mysqldump --single-transaction --routines <db> > sebelum-deploy.sql   # sebelum migrasi apa pun
composer install --no-dev --optimize-autoloader
php artisan down && php artisan migrate --force  # backup sudah ada di baris sebelumnya
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart && php artisan up
vendor/bin/pest --compact                       # gerbang pasca-deploy di instance nyata
```

`route:cache` aman karena tidak ada lagi route closure: setiap rute dengan operasi tulis terikat ke controller (`LogoutController`, `ReleaseGradeController`). Menambah closure baru nanti akan menjatuhkan step ini — itu memang gardanya.

**Rollback.** Kodenya `git checkout <tag sebelumnya> && composer install --no-dev && php artisan config:cache && php artisan route:cache && php artisan up`. Jalur database dua kasusnya: migrasi M1 hanya menambah kolom/tabel, sehingga `php artisan migrate:rollback --step=<n>` aman dan data lama tetap terbaca; migrasi yang mengubah atau menghapus kolom data ujian **tidak** boleh di-rollback buta — pulihkan dari `sebelum-deploy.sql`. Sesi ujian yang sedang berjalan tetap bisa dilanjutkan setelah rollback selama `grade_answers` dan kolom `current_section`/`sections_done`-nya tidak disentuh. Belum ada latihan restore yang benar-benar dijalankan; klaim "backup cukup" belum terverifikasi sampai itu dilakukan sekali di instance sungguhan.

## Roadmap

- **M2 — uang:** `voucher_category`/`lesson_category`/`exam_group` publik, wallet + buy-exam, Midtrans Snap + webhook, toggle toko. Skema `wallet_entries` dan `voucher_categories` sudah ada sejak M1, tapi belum ada jalur tulisnya.
- **M3 — publik:** registrasi terbuka, landing statis + link paket, analitik Skor per sub-materi, peringkat anonim opsional. Perlu konfigurasi produksi: database server, queue worker, cache nyata, mail sungguhan (`.env.example` sekarang sqlite + `log` + driver `database`).
- **M4 — pertumbuhan:** kurator dan penulis soal, paket SKB jabatan, evaluasi Google OAuth, scale-out (queue Redis) bila konkurensi melewati kapasitas.

## Lisensi

Kode aplikasi ini milik pemegang repo dan tidak dilisensikan untuk penggunaan ulang — lihat `LICENSE`. Proyek ini berjalan di atas [Laravel](https://laravel.com) framework yang open-source di bawah [lisensi MIT](https://opensource.org/licenses/MIT); atribusi tersebut tetap milik Laravel, dan README ini bukan dokumen Laravel.
