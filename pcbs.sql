-- =============================================================================
-- PCBS - Pradita Court Booking System
-- Database Script
-- Versi     : 1.0.0
-- Dibuat    : 2026-11-24
-- Engine    : MySQL 5.7+ / 8.0+ (XAMPP Compatible)
-- Encoding  : UTF-8 (utf8mb4)
-- =============================================================================
-- CATATAN PENTING:
--   - Script ini TIDAK menghapus database yang sudah ada.
--   - Jalankan di phpMyAdmin atau MySQL CLI.
--   - Password disimpan dalam bentuk hash (bcrypt via PHP password_hash()).
--   - Jangan jalankan DROP DATABASE jika database sudah berisi data penting.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. BUAT DATABASE
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `pcbs`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pcbs`;

-- -----------------------------------------------------------------------------
-- 2. TABEL: users
-- -----------------------------------------------------------------------------
-- Menyimpan data seluruh pengguna sistem (mahasiswa & admin).
-- Password disimpan sebagai HASH yang dihasilkan oleh PHP password_hash().
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `user_id`       INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nim_nik`       VARCHAR(20)     NOT NULL COMMENT 'NIM untuk mahasiswa, NIK untuk admin',
  `nama_lengkap`  VARCHAR(100)    NOT NULL,
  `email`         VARCHAR(150)    NOT NULL,
  `password`      VARCHAR(255)    NOT NULL COMMENT 'Hasil hash PHP password_hash() — JANGAN simpan teks biasa',
  `role`          ENUM('mahasiswa','admin_bm') NOT NULL DEFAULT 'mahasiswa',
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

  -- Primary Key
  PRIMARY KEY (`user_id`),

  -- Setiap NIM/NIK harus unik di seluruh sistem
  UNIQUE KEY `uq_users_nim_nik` (`nim_nik`),

  -- Email juga harus unik agar login/reset password tidak ambigu
  UNIQUE KEY `uq_users_email` (`email`),

  -- Index pada role untuk mempercepat filter berdasarkan peran
  INDEX `idx_users_role` (`role`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Data pengguna sistem (mahasiswa dan admin BM)';


-- -----------------------------------------------------------------------------
-- 3. TABEL: facilities
-- -----------------------------------------------------------------------------
-- Menyimpan data fasilitas yang dapat dibooking.
-- Fasilitas TIDAK boleh dihapus permanen jika sudah ada riwayat booking
-- (gunakan status_operasional = 'Nonaktif' sebagai soft-delete).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `facilities` (
  `facility_id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nama_fasilitas`        VARCHAR(100)    NOT NULL,
  `jenis_fasilitas`       ENUM('lapangan','auditorium') NOT NULL
                          COMMENT 'lapangan = auto-approved | auditorium = perlu approval admin',
  `lokasi`                VARCHAR(200)    NOT NULL,
  `kapasitas`             INT UNSIGNED                DEFAULT NULL,
  `deskripsi`             TEXT                        DEFAULT NULL,
  `butuh_approval`        TINYINT(1)      NOT NULL    DEFAULT 0
                          COMMENT '0 = tidak perlu approval (lapangan), 1 = perlu approval (auditorium)',
  `status_operasional`    ENUM('Aktif','Maintenance','Nonaktif') NOT NULL DEFAULT 'Aktif'
                          COMMENT 'Nonaktif = soft-delete, riwayat booking tetap tersimpan',
  `created_at`            DATETIME        NOT NULL    DEFAULT CURRENT_TIMESTAMP,

  -- Primary Key
  PRIMARY KEY (`facility_id`),

  -- Index untuk mempercepat filter berdasarkan jenis dan status
  INDEX `idx_facilities_jenis`  (`jenis_fasilitas`),
  INDEX `idx_facilities_status` (`status_operasional`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Data fasilitas yang dapat dibooking (lapangan & auditorium)';


-- -----------------------------------------------------------------------------
-- 4. TABEL: bookings
-- -----------------------------------------------------------------------------
-- Menyimpan seluruh riwayat peminjaman fasilitas.
-- Riwayat booking TETAP TERSIMPAN meskipun fasilitas dinonaktifkan
-- (ON DELETE RESTRICT pada FK facility_id).
--
-- Aturan status booking:
--   - Lapangan    : langsung 'Approved' jika slot tersedia dan fasilitas Aktif
--   - Auditorium  : mulai 'Pending', tunggu approval Admin BM
--   - Rejected/Cancelled : slot jadwal dianggap kosong kembali
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
  `booking_id`      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED    NOT NULL,
  `facility_id`     INT UNSIGNED    NOT NULL,
  `tanggal_pinjam`  DATE            NOT NULL COMMENT 'Tanggal peminjaman (YYYY-MM-DD)',
  `jam_mulai`       TIME            NOT NULL COMMENT 'Jam mulai pemakaian (HH:MM:SS)',
  `jam_selesai`     TIME            NOT NULL COMMENT 'Jam selesai pemakaian (HH:MM:SS)',
  `keperluan`       TEXT            NOT NULL COMMENT 'Deskripsi tujuan / kegiatan peminjaman',
  `status`          ENUM('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `diputuskan_oleh` INT UNSIGNED             DEFAULT NULL COMMENT 'Admin yang menyetujui / menolak',
  `catatan_admin`   TEXT                     DEFAULT NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  -- Primary Key
  PRIMARY KEY (`booking_id`),

  -- Foreign Key ke users (jika user dihapus, booking tidak boleh hilang)
  CONSTRAINT `fk_bookings_user`
    FOREIGN KEY (`user_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,

  -- Foreign Key ke facilities (jika fasilitas dinonaktifkan, riwayat tetap ada)
  CONSTRAINT `fk_bookings_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facilities` (`facility_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,

  -- Foreign Key admin pemberi keputusan
  CONSTRAINT `fk_bookings_admin`
    FOREIGN KEY (`diputuskan_oleh`)
    REFERENCES `users` (`user_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,

  -- CHECK CONSTRAINT: jam_selesai HARUS lebih besar dari jam_mulai
  -- (MySQL 8.0.16+). Untuk MySQL 5.7, validasi dilakukan di level aplikasi PHP.
  CONSTRAINT `chk_jam_valid`
    CHECK (`jam_selesai` > `jam_mulai`),

  -- Index untuk query pengecekan konflik jadwal (tanggal + fasilitas + status aktif)
  INDEX `idx_bookings_jadwal`         (`facility_id`, `tanggal_pinjam`, `status`),

  -- Index untuk mempercepat query riwayat booking per user
  INDEX `idx_bookings_user`           (`user_id`),

  -- Index pada status untuk filter cepat (Pending, Approved, dll.)
  INDEX `idx_bookings_status`         (`status`),

  -- Index pada tanggal untuk laporan harian / filter kalender
  INDEX `idx_bookings_tanggal`        (`tanggal_pinjam`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Riwayat seluruh peminjaman fasilitas oleh pengguna';


-- =============================================================================
-- 5. DATA AWAL (SEED DATA)
-- =============================================================================
-- CATATAN:
--   - Password di bawah ini adalah PLACEHOLDER HASH.
--   - WAJIB diganti dengan hash asli dari PHP:
--       $hash = password_hash('password_anda', PASSWORD_BCRYPT);
--   - Jangan gunakan akun ini di produksi tanpa mengganti password-nya.
-- =============================================================================

-- Contoh admin BM (password WAJIB diganti sebelum digunakan)
INSERT IGNORE INTO `users`
  (`nim_nik`, `nama_lengkap`, `email`, `password`, `role`)
VALUES
  (
    'ADM001',
    'Admin Biro Manajemen',
    'admin.bm@pradita.ac.id',
    -- PLACEHOLDER: ganti dengan output password_hash() di PHP
    '$2y$12$PLACEHOLDER_GANTI_DENGAN_HASH_ASLI_DARI_PHP_password_hash',
    'admin_bm'
  );

-- Contoh fasilitas lapangan (butuh_approval = 0 → auto-approved)
INSERT IGNORE INTO `facilities`
  (`nama_fasilitas`, `jenis_fasilitas`, `lokasi`, `deskripsi`, `butuh_approval`, `status_operasional`)
VALUES
  ('Lapangan Basket A', 'lapangan', 'Gedung Olahraga Lt. 1',
   'Lapangan basket standar, kapasitas 2 tim.', 0, 'Aktif'),

  ('Lapangan Futsal B', 'lapangan', 'Area Outdoor Kampus',
   'Lapangan futsal outdoor dengan rumput sintetis.', 0, 'Aktif');

-- Contoh fasilitas auditorium (butuh_approval = 1 → Pending dulu)
INSERT IGNORE INTO `facilities`
  (`nama_fasilitas`, `jenis_fasilitas`, `lokasi`, `deskripsi`, `butuh_approval`, `status_operasional`)
VALUES
  ('Auditorium Utama', 'auditorium', 'Gedung Rektorat Lt. 3',
   'Kapasitas 300 orang, dilengkapi sound system dan proyektor.', 1, 'Aktif');


-- =============================================================================
-- RINGKASAN STRUKTUR DATABASE
-- =============================================================================
-- Database : pcbs
-- Tabel    :
--   1. users        → Data pengguna (mahasiswa & admin)
--   2. facilities   → Data fasilitas yang bisa dibooking
--   3. bookings     → Riwayat booking (FK ke users & facilities)
--
-- Relasi:
--   users      ──(1:N)──► bookings
--   facilities ──(1:N)──► bookings
--
-- Engine   : InnoDB (mendukung Foreign Key & transaksi)
-- Encoding : utf8mb4 (mendukung emoji & karakter Unicode penuh)
-- =============================================================================
