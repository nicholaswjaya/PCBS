-- Akun untuk tes login. Jalankan SETELAH pcbs.sql.
--   Admin     : admin.bm@pradita.ac.id    / admin123
--   Mahasiswa : mahasiswa@pradita.ac.id   / mahasiswa123
-- Yang disimpan adalah hasil password_hash(), bukan password aslinya.

USE `pcbs`;

INSERT INTO `users` (`nim_nik`, `nama_lengkap`, `email`, `password`, `role`)
VALUES
  ('ADM001', 'Admin Biro Manajemen', 'admin.bm@pradita.ac.id',
   '$2y$10$sLcz8zsVdulAGyOgu70JAeTPk0MpKajVECr1ng6YQsK4L0eJ0kVEG', 'admin_bm'),
  ('2510100000', 'Mahasiswa Tes', 'mahasiswa@pradita.ac.id',
   '$2y$10$cYTHsSd1YX9KnhZ1qik7vuxbC6SLpLqSy6MCphQh2slcVZ2Bm7ywi', 'mahasiswa')
ON DUPLICATE KEY UPDATE `password` = VALUES(`password`);
