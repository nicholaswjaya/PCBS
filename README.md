# PCBS — Pradita Court Booking System

Aplikasi web peminjaman lapangan & auditorium Pradita University.
PHP Native 8.2 + MySQL (XAMPP), tanpa framework.

## Menjalankan lokal

1. Start MySQL di XAMPP, lalu import `database/pcbs.sql` lewat phpMyAdmin.
2. Di folder proyek: `C:\xampp\php\php.exe -S localhost:8000`
3. Buka http://localhost:8000 (otomatis diarahkan ke halaman login).
   Akun demo: `ADM001 / admin123` dan `2024010123 / mahasiswa123`.

Kredensial database bisa diganti lewat environment variable `PCBS_DB_HOST`, `PCBS_DB_PORT`,
`PCBS_DB_NAME`, `PCBS_DB_USER`, `PCBS_DB_PASS` (lihat `backend/config/database.php`).

## Struktur folder

```
pcbs/
├── index.php                 pintu masuk: ke login, atau ke dashboard jika sudah login
│
├── frontend/                 TAMPILAN — yang dilihat user
│   ├── login.php, register.php
│   ├── user/                 dashboard, facilities, booking, booking-result, history
│   ├── admin/                dashboard, requests, request-review, facilities, recap
│   └── assets/
│       ├── css/              base/, layout/, components/, pages/ — semua lewat main.css
│       ├── js/               login.js (login/registrasi), script.js (semua halaman), JS per halaman
│       └── images/           ikon SVG
│
├── backend/                  LOGIKA — memproses data, tidak punya tampilan
│   ├── auth/                 login, register, logout (POST lalu redirect)
│   ├── actions/              booking_create/cancel/decide, facility_save/status (POST lalu redirect)
│   ├── api/                  endpoint JSON (me.php)
│   ├── core/                 bootstrap, helpers, auth, query fasilitas & booking   [diblokir]
│   ├── config/               koneksi database                                      [diblokir]
│   ├── storage/              data runtime (penguncian login), tidak di-commit      [diblokir]
│   └── logs/                 log error PHP, tidak di-commit                        [diblokir]
│
├── database/pcbs.sql         skema + data demo                                     [diblokir]
├── docs/design/              referensi desain per halaman                          [diblokir]
└── tests/                    unit test & tes integrasi (lihat tests/README.md)     [diblokir]
```

Halaman di `frontend/` memanggil fungsi dari `backend/core/` (lewat `bootstrap.php`) untuk mengambil
data, lalu menampilkannya. Form di halaman mengirim POST ke `backend/auth/` atau `backend/actions/`,
yang memproses lalu redirect kembali ke halaman di `frontend/`.

Folder bertanda `[diblokir]` tidak bisa dibuka dari browser (diatur `.htaccess`).

## Pengujian

```
C:\xampp\php\php.exe tests\unit\run.php        # unit test
bash tests/integration/run_all.sh               # tes integrasi (Git Bash, MySQL menyala)
```
