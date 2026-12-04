-- =============================================================================
-- PCBS - Pradita Court Booking System
-- Database Script
-- Versi     : 1.1.0
-- Dibuat    : 2026-11-24
-- Diperbarui: 2026-12-04
-- Engine    : MySQL 8.0+ / MariaDB 10.4+ (XAMPP Compatible)
-- Encoding  : UTF-8 (utf8mb4)
-- =============================================================================
-- CHANGELOG v1.1.0 (dibandingkan v1.0.0):
--   [+] bookings.diputuskan_oleh (FK -> users.user_id)  -- proposal 7.4, FR-08
--   [+] bookings.catatan_admin                           -- proposal 7.4, FR-08
--   [+] facilities.kapasitas                             -- proposal 7.3, FR-04
--   [+] facilities.updated_at                            -- proposal 7.3
--   [+] UNIQUE facilities.nama_fasilitas (seed tidak dobel jika diimport ulang)
--   [~] Password seed diganti hash bcrypt ASLI (bukan placeholder)
--   [+] Seed akun mahasiswa + contoh booking dengan berbagai status untuk demo
--   [~] Nama fasilitas seed diselaraskan dengan UI (Auditorium 1, dst.)
--   [~] "Biro Manajemen" -> "Building Management"
-- =============================================================================
-- CATATAN PENTING:
--   - Script ini MENGHAPUS & MEMBUAT ULANG tabel users, facilities, bookings
--     (DROP TABLE IF EXISTS). Gunakan untuk instalasi baru / reset data demo.
--     Database `pcbs` sendiri TIDAK di-drop.
--   - Jalankan di phpMyAdmin (tab Import / SQL) atau MySQL CLI.
--   - Password disimpan dalam bentuk hash (bcrypt via PHP password_hash()).
--
-- AKUN DEMO:
--   Role       | NIM/NIK      | Email                              | Password
--   -----------+--------------+------------------------------------+-------------
--   admin_bm   | ADM001       | admin.bm@pradita.ac.id             | admin123
--   mahasiswa  | 2024010123   | nicholas.wijaya@student.pradita.ac.id | mahasiswa123
--   mahasiswa  | 2024010145   | gabriel.putra@student.pradita.ac.id   | mahasiswa123
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. BUAT DATABASE
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `pcbs`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pcbs`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- Hapus tabel lama (urutan: tabel anak dulu, baru tabel induk)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `facilities`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 2. TABEL: users
-- -----------------------------------------------------------------------------
-- Menyimpan data seluruh pengguna sistem (mahasiswa & admin).
-- Role ditentukan oleh server (registrasi publik selalu 'mahasiswa').
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id`       INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nim_nik`       VARCHAR(20)     NOT NULL COMMENT 'NIM untuk mahasiswa, NIK untuk admin',
  `nama_lengkap`  VARCHAR(100)    NOT NULL,
  `email`         VARCHAR(150)    NOT NULL,
  `password`      VARCHAR(255)    NOT NULL COMMENT 'Hasil hash PHP password_hash() — JANGAN simpan teks biasa',
  `role`          ENUM('mahasiswa','admin_bm') NOT NULL DEFAULT 'mahasiswa',
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_nim_nik` (`nim_nik`),
  UNIQUE KEY `uq_users_email` (`email`),
  INDEX `idx_users_role` (`role`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Data pengguna sistem (mahasiswa dan admin BM)';


-- -----------------------------------------------------------------------------
-- 3. TABEL: facilities
-- -----------------------------------------------------------------------------
-- Fasilitas TIDAK boleh dihapus permanen jika sudah ada riwayat booking
-- (gunakan status_operasional = 'Nonaktif' sebagai soft-delete).
-- Semua booking wajib melalui persetujuan Admin BM (butuh_approval selalu 1).
-- -----------------------------------------------------------------------------
CREATE TABLE `facilities` (
  `facility_id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nama_fasilitas`        VARCHAR(100)    NOT NULL,
  `jenis_fasilitas`       ENUM('lapangan','auditorium') NOT NULL,
  `lokasi`                VARCHAR(200)    NOT NULL,
  `kapasitas`             INT UNSIGNED                DEFAULT NULL
                          COMMENT 'Jumlah orang maksimal (NULL = tidak ditentukan)',
  `deskripsi`             TEXT                        DEFAULT NULL,
  `butuh_approval`        TINYINT(1)      NOT NULL    DEFAULT 1
                          COMMENT 'Selalu 1: semua booking mulai Pending dan menunggu Admin BM',
  `status_operasional`    ENUM('Aktif','Maintenance','Nonaktif') NOT NULL DEFAULT 'Aktif'
                          COMMENT 'Nonaktif = soft-delete, riwayat booking tetap tersimpan',
  `created_at`            DATETIME        NOT NULL    DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME        NOT NULL    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`facility_id`),

  -- Nama fasilitas unik: mencegah duplikasi saat input admin / import ulang
  UNIQUE KEY `uq_facilities_nama` (`nama_fasilitas`),

  INDEX `idx_facilities_jenis`  (`jenis_fasilitas`),
  INDEX `idx_facilities_status` (`status_operasional`),

  CONSTRAINT `chk_kapasitas_valid`
    CHECK (`kapasitas` IS NULL OR `kapasitas` > 0)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Data fasilitas yang dapat dibooking (lapangan & auditorium)';


-- -----------------------------------------------------------------------------
-- 4. TABEL: bookings
-- -----------------------------------------------------------------------------
-- Aturan status booking:
--   - Semua booking baru mulai 'Pending', menunggu keputusan Admin BM
--   - Pending & Approved menahan slot; Rejected & Cancelled membebaskan slot
-- Pengecekan bentrok jadwal dilakukan di PHP (dalam transaksi):
--   jam_mulai_baru < jam_selesai_lama AND jam_selesai_baru > jam_mulai_lama
-- -----------------------------------------------------------------------------
CREATE TABLE `bookings` (
  `booking_id`      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED    NOT NULL COMMENT 'Peminjam',
  `facility_id`     INT UNSIGNED    NOT NULL,
  `tanggal_pinjam`  DATE            NOT NULL COMMENT 'Tanggal peminjaman (YYYY-MM-DD)',
  `jam_mulai`       TIME            NOT NULL COMMENT 'Jam mulai pemakaian (HH:MM:SS)',
  `jam_selesai`     TIME            NOT NULL COMMENT 'Jam selesai pemakaian (HH:MM:SS)',
  `keperluan`       TEXT            NOT NULL COMMENT 'Deskripsi tujuan / kegiatan peminjaman',
  `status`          ENUM('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `diputuskan_oleh` INT UNSIGNED                DEFAULT NULL
                    COMMENT 'Admin BM yang Approve/Reject; NULL jika Pending atau Cancelled',
  `catatan_admin`   TEXT                        DEFAULT NULL
                    COMMENT 'Catatan/alasan keputusan Admin BM untuk peminjam',
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`booking_id`),

  -- Peminjam tidak boleh dihapus selama masih punya riwayat booking
  CONSTRAINT `fk_bookings_user`
    FOREIGN KEY (`user_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,

  -- Fasilitas tidak boleh dihapus selama masih punya riwayat booking
  CONSTRAINT `fk_bookings_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facilities` (`facility_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,

  -- Jika akun admin dihapus, booking tetap ada; kolom pemutus menjadi NULL
  CONSTRAINT `fk_bookings_diputuskan_oleh`
    FOREIGN KEY (`diputuskan_oleh`)
    REFERENCES `users` (`user_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,

  -- jam_selesai HARUS lebih besar dari jam_mulai (PHP juga memvalidasi)
  CONSTRAINT `chk_jam_valid`
    CHECK (`jam_selesai` > `jam_mulai`),

  -- Index untuk query pengecekan konflik jadwal
  INDEX `idx_bookings_jadwal`   (`facility_id`, `tanggal_pinjam`, `status`),
  INDEX `idx_bookings_user`     (`user_id`),
  INDEX `idx_bookings_status`   (`status`),
  INDEX `idx_bookings_tanggal`  (`tanggal_pinjam`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Riwayat seluruh peminjaman fasilitas oleh pengguna';


-- =============================================================================
-- 5. DATA AWAL (SEED DATA) — untuk pengembangan & demo
-- =============================================================================
-- Hash dibuat dengan PHP 8.2: password_hash('<password>', PASSWORD_BCRYPT)
--   admin123     -> admin
--   mahasiswa123 -> semua akun mahasiswa
-- GANTI password ini jika aplikasi dipakai di luar lingkungan demo.
-- =============================================================================

INSERT INTO `users`
  (`user_id`, `nim_nik`, `nama_lengkap`, `email`, `password`, `role`)
VALUES
  (1, 'ADM001',     'Rina Wulandari',  'admin.bm@pradita.ac.id',
     '$2y$10$ft.HAg8UJQC3/fuXUZViuO1jCDdJNwfb9BhHI1R4xqHkAAQAETiy6', 'admin_bm'),
  (2, '2024010123', 'Nicholas Wijaya', 'nicholas.wijaya@student.pradita.ac.id',
     '$2y$10$gsYlRVeQRtIEikbWtmKnGu8tWbXSQYTvgpsRkb1oZNQn83D/Ium4W', 'mahasiswa'),
  (3, '2024010145', 'Gabriel Putra',   'gabriel.putra@student.pradita.ac.id',
     '$2y$10$gsYlRVeQRtIEikbWtmKnGu8tWbXSQYTvgpsRkb1oZNQn83D/Ium4W', 'mahasiswa');

INSERT INTO `facilities`
  (`facility_id`, `nama_fasilitas`, `jenis_fasilitas`, `lokasi`, `kapasitas`,
   `deskripsi`, `butuh_approval`, `status_operasional`)
VALUES
  (1, 'Auditorium 1', 'auditorium', 'Main Building · Level 2', 300,
     'Auditorium utama dengan sound system, proyektor, dan panggung.', 1, 'Aktif'),
  (2, 'Auditorium 2', 'auditorium', 'Main Building · Level 3', 150,
     'Auditorium menengah untuk seminar dan workshop.', 1, 'Aktif'),
  (3, 'Outdoor Multipurpose Court', 'lapangan', 'Outdoor Sports Area · Ground level', 30,
     'Lapangan serbaguna outdoor untuk basket dan futsal.', 1, 'Aktif'),
  (4, 'Lapangan Badminton', 'lapangan', 'Gedung Olahraga · Lt. 1', 8,
     'Lapangan badminton indoor, 2 court.', 1, 'Maintenance');

-- Contoh booking (tanggal relatif terhadap Desember 2026) — tidak ada slot
-- Pending/Approved yang saling bertabrakan.
INSERT INTO `bookings`
  (`user_id`, `facility_id`, `tanggal_pinjam`, `jam_mulai`, `jam_selesai`,
   `keperluan`, `status`, `diputuskan_oleh`, `catatan_admin`, `created_at`)
VALUES
  -- Lapangan: disetujui admin
  (2, 3, '2026-11-20', '16:00:00', '18:00:00',
     'Latihan rutin klub basket mahasiswa.', 'Approved', 1, NULL, '2026-11-15 10:05:00'),
  -- Auditorium: disetujui admin
  (2, 1, '2026-11-25', '09:00:00', '12:00:00',
     'Seminar kepemimpinan BEM untuk 80 peserta.', 'Approved', 1,
     'Disetujui. Harap koordinasi teknis dengan BM H-1.', '2026-11-18 14:20:00'),
  -- Auditorium: ditolak admin (slot bebas lagi)
  (3, 2, '2026-11-28', '13:00:00', '16:00:00',
     'Workshop desain UI/UX himpunan.', 'Rejected', 1,
     'Ditolak: auditorium dipakai acara kampus pada jam tersebut.', '2026-11-20 09:00:00'),
  -- Dibatalkan oleh peminjam (slot bebas lagi)
  (3, 3, '2026-12-05', '15:00:00', '17:00:00',
     'Sparring futsal antar angkatan.', 'Cancelled', NULL, NULL, '2026-11-30 19:45:00'),
  -- Mendatang: menunggu approval admin
  (2, 1, '2026-12-10', '09:00:00', '12:00:00',
     'Talkshow karier bersama alumni.', 'Pending', NULL, NULL, '2026-12-02 11:10:00'),
  (3, 2, '2026-12-12', '13:00:00', '15:00:00',
     'Rapat akbar organisasi mahasiswa.', 'Pending', NULL, NULL, '2026-12-03 08:30:00'),
  -- Mendatang: lapangan disetujui admin
  (3, 3, '2026-12-08', '16:00:00', '18:00:00',
     'Latihan tim basket untuk turnamen.', 'Approved', 1, NULL, '2026-12-01 16:00:00');


-- =============================================================================
-- RINGKASAN STRUKTUR DATABASE
-- =============================================================================
-- Database : pcbs
-- Tabel    :
--   1. users        → Data pengguna (mahasiswa & admin_bm)
--   2. facilities   → Data fasilitas yang bisa dibooking
--   3. bookings     → Riwayat booking (FK ke users x2 & facilities)
--
-- Relasi:
--   users      ──(1:N)──► bookings.user_id          (peminjam)
--   users      ──(1:N)──► bookings.diputuskan_oleh  (admin pemutus)
--   facilities ──(1:N)──► bookings.facility_id
--
-- Engine   : InnoDB (mendukung Foreign Key & transaksi)
-- Encoding : utf8mb4
-- =============================================================================
