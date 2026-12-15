# Aplikasi Simulasi Bucket Storage (Laravel 11 + Alpine.js + Tailwind CSS)

- **Nama Mahasiswa:** Isykariman Biridlwanillah
- **NIM:** 241011701347
- **Program Studi:** Sistem Informasi S-1 — Universitas Pamulang
- **Mata Kuliah:** Cloud Computing (Semester Gasal 2026/2027)
- **Dosen Pengampu:** Subarkah Abdullah, S.Kom., M.Kom.

## Arsitektur Teknologi
1. **Backend:** Laravel 11 (PHP 8.2+) — MVC Architecture, Eloquent ORM, dan Laravel Filesystem Storage (`Storage::disk('public')`).
2. **Frontend:** Laravel Blade + Alpine.js v3 + Tailwind CSS (ringan, reaktif, tanpa konfigurasi bundler rumit).
3. **Database:** SQLite (otomatis aktif tanpa konfigurasi MySQL manual) serta mendukung MySQL untuk server produksi.

## Cara Menjalankan di Lokal (Komputer Sendiri)
1. Pastikan PHP >= 8.2 dan Composer sudah terpasang (bisa menggunakan Laragon, XAMPP, atau Laravel Herd).
2. Buka terminal di folder `laravel-bucket-storage`, jalankan:
   ```bash
   composer install
   php artisan migrate
   php artisan serve
   ```
3. Buka browser dan akses `http://127.0.0.1:8000`.
