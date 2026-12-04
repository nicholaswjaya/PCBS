# Pengujian PCBS

Ada dua jenis tes. Jalankan keduanya sebelum commit, demo, atau deploy.

## 1. Unit test (fungsi PHP, tanpa server & database)

```
C:\xampp\php\php.exe tests\unit\run.php
```

Menguji fungsi satu per satu:

- escape XSS
- validasi ID/tanggal/teks
- kode booking, format tanggal dan jam
- label status
- role, flash message, old input, token CSRF
- pembatasan percobaan login

## 2. Tes integrasi (website lewat HTTP, seperti browser)

Syarat: MySQL XAMPP menyala. Jalankan dari **Git Bash** di folder proyek:

```
bash tests/integration/run_all.sh
```

Runner otomatis:

1. membuat database terpisah `pcbs_test` dari `database/pcbs.sql`. Database asli `pcbs` **tidak disentuh**
2. menyalakan server PHP sementara di port 8765
3. mereset database sebelum setiap rangkaian tes
4. mematikan server dan menghapus `pcbs_test` setelah selesai

| File | Yang diuji |
| --- | --- |
| `auth_test.sh` | login (NIM/email), logout, register, lockout, akses per role |
| `crud_test.sh` | tambah/ubah/nonaktifkan/hapus fasilitas, katalog mahasiswa |
| `book_test.sh` | form booking, validasi, cek bentrok, halaman hasil |
| `req_test.sh` | daftar request, halaman review, approve/reject |
| `recap_test.sh` | recap per bulan, filter, pagination |
| `hist_test.sh` | riwayat mahasiswa, detail, pembatalan |
| `dash_test.sh` | dashboard mahasiswa |
| `adash_test.sh` | dashboard admin |
| `security_test.sh` | input rusak, XSS, lockout tanpa cookie, header keamanan, session fixation |

Kalau muncul pesan "Port 8765 masih dipakai", matikan `php.exe` yang tertinggal di Task Manager lalu ulangi.
