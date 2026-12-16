# PCBS — Pradita Court Booking System

Sistem peminjaman lapangan olahraga dan auditorium berbasis web di Pradita University.
Proyek akhir mata kuliah Pemrograman Web.

**Teknologi:** HTML5, CSS, JavaScript, PHP Native, MySQL (tanpa framework).

## Anggota Kelompok

| Nama | NIM | Peran |
|---|---|---|
| Nicholas Wijaya | 2510101037 | Front-End |
| Aldry Chiayardi | 2510101004 | Back-End |
| Gabriel Benny | 2510101075 | Database, QA, Dokumentasi |

## Fitur

**Mahasiswa**
- Login dan logout
- Melihat katalog fasilitas
- Booking dengan pengecekan jadwal bentrok
- Melihat riwayat dan detail booking
- Membatalkan booking yang masih Pending
- Dashboard ringkasan booking

**Admin Building Management**
- Dashboard ringkasan
- Menyetujui atau menolak pengajuan auditorium, dengan catatan
- Menambah, melihat, mengubah, dan menonaktifkan fasilitas
- Rekap booking dengan filter tanggal, fasilitas, dan status

Akun mahasiswa didaftarkan oleh pihak kampus, jadi tidak ada halaman registrasi.

## Cara Instalasi

Butuh [XAMPP](https://www.apachefriends.org/) (PHP 8 dan MySQL/MariaDB).

1. Buka XAMPP Control Panel, **Start** MySQL.
2. Buat database. Buka PowerShell di folder proyek ini, lalu jalankan:
   ```powershell
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < pcbs.sql"
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\akun_awal.sql"
   ```
   Bisa juga lewat phpMyAdmin (Start Apache dulu): menu **Import**, pilih `pcbs.sql`, lalu `database/akun_awal.sql`.
3. Jalankan server:
   ```powershell
   C:\xampp\php\php.exe -S localhost:8000
   ```
4. Buka `http://localhost:8000`.

Catatan:
- Import `pcbs.sql` **satu kali** saja pada database kosong. Kalau diulang, fasilitas contoh bisa dobel.
- Jangan membuka `index.html` dengan klik dua kali, karena PHP tidak akan jalan.
- Pengaturan koneksi database ada di `config/koneksi.php`.

## Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin BM | `admin.bm@pradita.ac.id` | `admin123` |
| Mahasiswa | `mahasiswa@pradita.ac.id` | `mahasiswa123` |

Pilih tab **Student** atau **Admin BM** sesuai akun saat login. Akun ini hanya untuk demo.

## Struktur Folder

```
index.html        Halaman login
pcbs.sql          Struktur database dan fasilitas contoh
database/         Akun demo (akun_awal.sql)
config/           Koneksi database
auth/             Login, logout, pengecekan session
proses/           Pemroses form (simpan, batal, keputusan)
user_pages/       Halaman mahasiswa
admin_pages/      Halaman admin
js/               JavaScript
styles/           CSS
images/           Ikon
referensi_design/ Rancangan tampilan
```

## Database

```
users (1) ───< bookings (N)    user_id          : peminjam
users (1) ───< bookings (N)    diputuskan_oleh  : admin pemberi keputusan
facilities (1) ───< bookings (N)
```

| Tabel | Isi |
|---|---|
| `users` | Akun mahasiswa dan admin |
| `facilities` | Lapangan dan auditorium |
| `bookings` | Data peminjaman |

## Aturan Booking

- Jam operasional 08:00–20:00, kelipatan satu jam.
- Auditorium berstatus **Pending** sampai diputuskan admin. Lapangan langsung **Approved**.
- Jadwal bentrok jika `jam_mulai_baru < jam_selesai_lama` dan `jam_selesai_baru > jam_mulai_lama`.
- Booking **Pending** dan **Approved** memblokir jadwal. **Rejected** dan **Cancelled** tidak.
- Fasilitas **Maintenance** atau **Nonaktif** tidak bisa dibooking.

## Keamanan Dasar

- Password disimpan dengan `password_hash()` dan dicek dengan `password_verify()`.
- Query yang menerima input memakai prepared statement.
- Teks dari database ditampilkan dengan `htmlspecialchars()`.
- Setiap halaman dan proses memeriksa session dan role.
