-- =============================================
-- Web Booking Ruang - Database Setup (v2)
-- Perubahan: tabel matkul + FK ke dosen
-- =============================================

CREATE DATABASE IF NOT EXISTS `bookingruang` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bookingruang`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `matkul`;
DROP TABLE IF EXISTS `ruangan`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- =============================================
-- Tabel: users
-- =============================================
CREATE TABLE `users` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama`       VARCHAR(100) NOT NULL,
  `nim_nid`    VARCHAR(20)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('mahasiswa','dosen','admin') NOT NULL DEFAULT 'mahasiswa',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Tabel: ruangan
-- =============================================
CREATE TABLE `ruangan` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nama_ruang` VARCHAR(100) NOT NULL,
  `kapasitas`  INT NOT NULL DEFAULT 30,
  `lokasi`     VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Tabel: matkul
-- dosen_id → FK ke users (role=dosen)
-- =============================================
CREATE TABLE `matkul` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kode_matkul` VARCHAR(20)  NOT NULL UNIQUE,
  `nama_matkul` VARCHAR(100) NOT NULL,
  `sks`         INT NOT NULL DEFAULT 3,
  `dosen_id`    INT UNSIGNED NOT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_matkul_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Tabel: bookings
-- matkul_id → FK ke matkul
-- =============================================
CREATE TABLE `bookings` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`       INT UNSIGNED NOT NULL,
  `ruang_id`      INT UNSIGNED NOT NULL,
  `matkul_id`     INT UNSIGNED NOT NULL,
  `tanggal`       DATE NOT NULL,
  `waktu_mulai`   TIME NOT NULL,
  `waktu_selesai` TIME NOT NULL,
  `keperluan`     TEXT NOT NULL,
  `status`        ENUM('pending','diterima','ditolak') NOT NULL DEFAULT 'pending',
  `catatan_admin` TEXT NULL,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_booking_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`(`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_booking_ruang`  FOREIGN KEY (`ruang_id`)  REFERENCES `ruangan`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_matkul` FOREIGN KEY (`matkul_id`) REFERENCES `matkul`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SEED: users
-- Semua password dummy = "password"
-- Password admin        = "admin123"
-- =============================================
INSERT INTO `users` (`id`, `nama`, `nim_nid`, `password`, `role`) VALUES
-- Admin
(1, 'Administrator',      'ADMIN001', '$2y$12$bZ9xr/4hxmllYg7HAOH9s.7Y.FHBMKgXAwqnnVqN4tXumvjD1d3RG', 'admin'),
-- Dosen (password: "password")
(2, 'Dr. Andi Wijaya',    'D001',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen'),
(3, 'Dr. Sari Permata',   'D002',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen'),
(4, 'Prof. Budi Santoso', 'D003',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen'),
-- Mahasiswa (password: "password")
(5, 'Rizky Aditya',       '2021001',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa'),
(6, 'Putri Rahayu',       '2021002',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa'),
(7, 'Fajar Nugroho',      '2021003',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa'),
(8, 'Dewi Kusuma',        '2021004',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa'),
(9, 'Hendra Saputra',     '2021005',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa');

-- =============================================
-- SEED: ruangan
-- =============================================
INSERT INTO `ruangan` (`id`, `nama_ruang`, `kapasitas`, `lokasi`) VALUES
(1, 'Lab Komputer A',  40,  'Gedung A - Lantai 1'),
(2, 'Lab Komputer B',  35,  'Gedung A - Lantai 2'),
(3, 'Ruang Kelas 101', 50,  'Gedung B - Lantai 1'),
(4, 'Ruang Kelas 201', 45,  'Gedung B - Lantai 2'),
(5, 'Ruang Seminar',   100, 'Gedung C - Lantai 1'),
(6, 'Aula Utama',      300, 'Gedung D'),
(7, 'Ruang Rapat',     20,  'Gedung A - Lantai 3'),
(8, 'Lab Jaringan',    30,  'Gedung E - Lantai 1');

-- =============================================
-- SEED: matkul (dosen_id merujuk ke users)
-- Dr. Andi Wijaya   (id=2): Pemweb, Basis Data
-- Dr. Sari Permata  (id=3): Algoritma, Jarkom
-- Prof. Budi Santoso(id=4): Kalkulus, Statistika
-- =============================================
INSERT INTO `matkul` (`id`, `kode_matkul`, `nama_matkul`, `sks`, `dosen_id`) VALUES
(1, 'IF301', 'Pemrograman Web',             3, 2),
(2, 'IF205', 'Basis Data',                  3, 2),
(3, 'IF201', 'Algoritma & Struktur Data',   3, 3),
(4, 'IF302', 'Jaringan Komputer',           3, 3),
(5, 'MA101', 'Kalkulus I',                  3, 4),
(6, 'MA201', 'Statistika Dasar',            2, 4);

-- =============================================
-- SEED: bookings (dummy)
-- =============================================
INSERT INTO `bookings` (`user_id`, `ruang_id`, `matkul_id`, `tanggal`, `waktu_mulai`, `waktu_selesai`, `keperluan`, `status`, `catatan_admin`) VALUES
-- Rizky (2021001) - Pemweb → Dr. Andi
(5, 1, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '08:00', '10:00', 'Praktikum membuat website portofolio dengan HTML, CSS, dan JavaScript.',              'pending',  NULL),
-- Putri (2021002) - Basis Data → Dr. Andi
(6, 2, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '10:00', '12:00', 'Praktikum normalisasi database dan pembuatan ERD untuk tugas besar.',                 'diterima', 'Silakan gunakan Lab B dengan baik.'),
-- Fajar (2021003) - Algoritma → Dr. Sari
(7, 3, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '13:00', '15:00', 'Mengerjakan tugas implementasi sorting algorithm dan binary search tree.',             'diterima', 'Disetujui. Jangan lupa bersihkan ruangan setelah selesai.'),
-- Dewi (2021004) - Jarkom → Dr. Sari
(8, 8, 4, DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '09:00', '11:00', 'Konfigurasi jaringan LAN dan pengujian protokol TCP/IP di lab jaringan.',             'pending',  NULL),
-- Hendra (2021005) - Kalkulus → Prof. Budi
(9, 4, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '14:00', '16:00', 'Belajar kelompok mempersiapkan ujian kalkulus diferensial dan integral.',              'ditolak',  'Ruangan sudah terpakai untuk kegiatan lain. Silakan pilih waktu lain.'),
-- Rizky (2021001) - Algoritma → Dr. Sari
(5, 3, 3, DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '08:00', '10:00', 'Sesi latihan coding untuk persiapan lomba programming.',                              'pending',  NULL),
-- Putri (2021002) - Statistika → Prof. Budi
(6, 5, 6, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '10:00', '12:00', 'Presentasi hasil analisis data penelitian untuk mata kuliah statistika.',              'diterima', 'OK, ruang seminar sudah dicatat.'),
-- Fajar (2021003) - Pemweb → Dr. Andi
(7, 1, 1, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '13:00', '15:00', 'Workshop pengembangan aplikasi web menggunakan framework modern bersama tim proyek.', 'pending',  NULL),
-- Dewi (2021004) - Basis Data → Dr. Andi
(8, 2, 2, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '09:00', '11:00', 'Latihan query SQL lanjutan dan optimasi database untuk proyek akhir semester.',      'pending',  NULL),
-- Hendra (2021005) - Jarkom → Dr. Sari
(9, 8, 4, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '14:00', '16:00', 'Praktikum routing dan subnetting jaringan untuk tugas besar mata kuliah.',            'diterima', 'Disetujui. Gunakan peralatan lab dengan hati-hati.');

-- =============================================
-- Catatan Akun:
-- Admin   : ADMIN001   / admin123
-- Dosen   : D001,D002,D003 / password
-- Mahasiswa: 2021001..2021005 / password
-- =============================================
