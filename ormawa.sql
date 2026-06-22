-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Aug 24, 2025 at 12:28 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

-- ============================================================
-- ORMAWA CENTER - Database Schema
-- Sistem Informasi Organisasi Mahasiswa Kampus
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `ormawa_center`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ormawa_center`;

-- ============================================================
-- TABLE: users (Super Admin, Admin Org, Anggota)
-- ============================================================
CREATE TABLE `users` (
  `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `nama`        VARCHAR(100)     NOT NULL,
  `email`       VARCHAR(150)     NOT NULL,
  `password`    VARCHAR(255)     NOT NULL,
  `role`        ENUM('super_admin','admin','anggota') NOT NULL DEFAULT 'anggota',
  `foto`        VARCHAR(255)     DEFAULT NULL,
  `status`      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: mahasiswa
-- ============================================================
CREATE TABLE `mahasiswa` (
  `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED     NOT NULL,
  `nim`         VARCHAR(20)      NOT NULL,
  `nama`        VARCHAR(100)     NOT NULL,
  `gender`      ENUM('Laki-Laki','Perempuan') NOT NULL,
  `notelp`      VARCHAR(20)      DEFAULT NULL,
  `kelas`       VARCHAR(20)      DEFAULT NULL,
  `prodi`       VARCHAR(100)     DEFAULT NULL,
  `angkatan`    YEAR             DEFAULT NULL,
  `alamat`      TEXT             DEFAULT NULL,
  `foto`        VARCHAR(255)     DEFAULT NULL,
  `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nim` (`nim`),
  KEY `fk_mhs_user` (`user_id`),
  CONSTRAINT `fk_mhs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: organisasi
-- ============================================================
CREATE TABLE `organisasi` (
  `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `nama`        VARCHAR(150)     NOT NULL,
  `singkatan`   VARCHAR(20)      DEFAULT NULL,
  `kategori`    ENUM('HIMA','BEM','UKM','Lainnya') NOT NULL DEFAULT 'Lainnya',
  `deskripsi`   TEXT             DEFAULT NULL,
  `logo`        VARCHAR(255)     DEFAULT NULL,
  `visi`        TEXT             DEFAULT NULL,
  `misi`        TEXT             DEFAULT NULL,
  `email`       VARCHAR(150)     DEFAULT NULL,
  `instagram`   VARCHAR(100)     DEFAULT NULL,
  `status`      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: admin_organisasi (relasi user admin → organisasi)
-- ============================================================
CREATE TABLE `admin_organisasi` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `organisasi_id` INT UNSIGNED NOT NULL,
  `jabatan`       VARCHAR(100) DEFAULT 'Admin',
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_org` (`user_id`, `organisasi_id`),
  KEY `fk_ao_user` (`user_id`),
  KEY `fk_ao_org`  (`organisasi_id`),
  CONSTRAINT `fk_ao_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ao_org`  FOREIGN KEY (`organisasi_id`) REFERENCES `organisasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: anggota_organisasi
-- ============================================================
CREATE TABLE `anggota_organisasi` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `mahasiswa_id`  INT UNSIGNED NOT NULL,
  `organisasi_id` INT UNSIGNED NOT NULL,
  `jabatan`       VARCHAR(100) DEFAULT 'Anggota',
  `periode`       VARCHAR(20)  DEFAULT NULL,
  `status`        ENUM('aktif','nonaktif','alumni') NOT NULL DEFAULT 'aktif',
  `tgl_bergabung` DATE         DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_anggota_org` (`mahasiswa_id`, `organisasi_id`),
  KEY `fk_amo_mhs` (`mahasiswa_id`),
  KEY `fk_amo_org` (`organisasi_id`),
  CONSTRAINT `fk_amo_mhs` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_amo_org` FOREIGN KEY (`organisasi_id`) REFERENCES `organisasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: kegiatan
-- ============================================================
CREATE TABLE `kegiatan` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisasi_id` INT UNSIGNED NOT NULL,
  `judul`         VARCHAR(200) NOT NULL,
  `deskripsi`     TEXT         DEFAULT NULL,
  `tanggal`       DATE         NOT NULL,
  `waktu_mulai`   TIME         DEFAULT NULL,
  `waktu_selesai` TIME         DEFAULT NULL,
  `lokasi`        VARCHAR(200) DEFAULT NULL,
  `poster`        VARCHAR(255) DEFAULT NULL,
  `kuota`         INT          DEFAULT NULL,
  `status`        ENUM('upcoming','ongoing','selesai','dibatalkan') NOT NULL DEFAULT 'upcoming',
  `created_by`    INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_keg_org`     (`organisasi_id`),
  KEY `fk_keg_creator` (`created_by`),
  CONSTRAINT `fk_keg_org`     FOREIGN KEY (`organisasi_id`) REFERENCES `organisasi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_keg_creator` FOREIGN KEY (`created_by`)    REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: pendaftaran_kegiatan
-- ============================================================
CREATE TABLE `pendaftaran_kegiatan` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id`  INT UNSIGNED NOT NULL,
  `mahasiswa_id` INT UNSIGNED NOT NULL,
  `status`       ENUM('pending','diterima','ditolak') NOT NULL DEFAULT 'pending',
  `catatan`      TEXT         DEFAULT NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_daftar_keg` (`kegiatan_id`, `mahasiswa_id`),
  KEY `fk_dk_keg` (`kegiatan_id`),
  KEY `fk_dk_mhs` (`mahasiswa_id`),
  CONSTRAINT `fk_dk_keg` FOREIGN KEY (`kegiatan_id`)  REFERENCES `kegiatan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dk_mhs` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: pengumuman
-- ============================================================
CREATE TABLE `pengumuman` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisasi_id` INT UNSIGNED NOT NULL,
  `judul`         VARCHAR(200) NOT NULL,
  `konten`        TEXT         NOT NULL,
  `penulis_id`    INT UNSIGNED DEFAULT NULL,
  `is_pinned`     TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_peng_org`    (`organisasi_id`),
  KEY `fk_peng_penulis`(`penulis_id`),
  CONSTRAINT `fk_peng_org`     FOREIGN KEY (`organisasi_id`) REFERENCES `organisasi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_peng_penulis` FOREIGN KEY (`penulis_id`)    REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: galeri
-- ============================================================
CREATE TABLE `galeri` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisasi_id` INT UNSIGNED NOT NULL,
  `kegiatan_id`   INT UNSIGNED DEFAULT NULL,
  `judul`         VARCHAR(200) NOT NULL,
  `foto`          VARCHAR(255) NOT NULL,
  `keterangan`    TEXT         DEFAULT NULL,
  `uploaded_by`   INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_gal_org`  (`organisasi_id`),
  KEY `fk_gal_keg`  (`kegiatan_id`),
  KEY `fk_gal_user` (`uploaded_by`),
  CONSTRAINT `fk_gal_org`  FOREIGN KEY (`organisasi_id`) REFERENCES `organisasi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gal_keg`  FOREIGN KEY (`kegiatan_id`)   REFERENCES `kegiatan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gal_user` FOREIGN KEY (`uploaded_by`)   REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: prestasi
-- ============================================================
CREATE TABLE `prestasi` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organisasi_id` INT UNSIGNED NOT NULL,
  `judul`         VARCHAR(200) NOT NULL,
  `tingkat`       ENUM('Kampus','Kota','Provinsi','Nasional','Internasional') NOT NULL DEFAULT 'Kampus',
  `tahun`         YEAR         NOT NULL,
  `keterangan`    TEXT         DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pres_org` (`organisasi_id`),
  CONSTRAINT `fk_pres_org` FOREIGN KEY (`organisasi_id`) REFERENCES `organisasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: aktivitas_log
-- ============================================================
CREATE TABLE `aktivitas_log` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `aksi`       VARCHAR(200) NOT NULL,
  `keterangan` TEXT         DEFAULT NULL,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_log_user` (`user_id`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Super Admin (password: admin123)
INSERT INTO `users` (`nama`, `email`, `password`, `role`) VALUES
('Super Admin', 'superadmin@ormawa.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- Admin Organisasi (password: admin123)
INSERT INTO `users` (`nama`, `email`, `password`, `role`) VALUES
('Admin HIMA IF', 'admin.himaif@ormawa.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Admin HIMA SI', 'admin.himasi@ormawa.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Admin BEM', 'admin.bem@ormawa.ac.id',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Admin UKM Musik', 'admin.musik@ormawa.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Admin UKM Futsal', 'admin.futsal@ormawa.ac.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Admin UKM E-Sport', 'admin.esport@ormawa.ac.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Anggota (password: anggota123 — hash: password)
INSERT INTO `users` (`nama`, `email`, `password`, `role`) VALUES
('Andreyestha Putra',  'andreyestha@mhs.ac.id',  '$2y$10$TKh8H1.PgxLMmOMPHQmpXuGFTGOYTZuqQMjfxoB7bwHNbV5tGmP2m', 'anggota'),
('Aldinar Rizky',      'aldinar@mhs.ac.id',       '$2y$10$TKh8H1.PgxLMmOMPHQmpXuGFTGOYTZuqQMjfxoB7bwHNbV5tGmP2m', 'anggota'),
('Putri Maharani',     'putri@mhs.ac.id',         '$2y$10$TKh8H1.PgxLMmOMPHQmpXuGFTGOYTZuqQMjfxoB7bwHNbV5tGmP2m', 'anggota'),
('Budi Santoso',       'budi@mhs.ac.id',          '$2y$10$TKh8H1.PgxLMmOMPHQmpXuGFTGOYTZuqQMjfxoB7bwHNbV5tGmP2m', 'anggota'),
('Sari Dewi',          'sari@mhs.ac.id',          '$2y$10$TKh8H1.PgxLMmOMPHQmpXuGFTGOYTZuqQMjfxoB7bwHNbV5tGmP2m', 'anggota');

-- Mahasiswa
INSERT INTO `mahasiswa` (`user_id`, `nim`, `nama`, `gender`, `notelp`, `kelas`, `prodi`, `angkatan`, `alamat`) VALUES
(8,  '22.51.0001', 'Andreyestha Putra', 'Laki-Laki',  '089522344555', '22.3A.01', 'Teknik Informatika',  2022, 'Jl. Lembang No.2, Bandung'),
(9,  '22.51.0002', 'Aldinar Rizky',     'Laki-Laki',  '089522633888', '22.3A.01', 'Teknik Informatika',  2022, 'Jl. Kebayoran Baru, Bandung'),
(10, '22.52.0001', 'Putri Maharani',    'Perempuan',  '082111234567', '22.3B.01', 'Sistem Informasi',    2022, 'Jl. Sudirman No.10, Bandung'),
(11, '22.52.0002', 'Budi Santoso',      'Laki-Laki',  '081298765432', '22.3B.02', 'Sistem Informasi',    2022, 'Jl. Gatot Subroto No.5, Bandung'),
(12, '22.53.0001', 'Sari Dewi',         'Perempuan',  '087812345678', '22.3C.01', 'Manajemen Informatika',2022,'Jl. Braga No.15, Bandung');

-- Organisasi
INSERT INTO `organisasi` (`nama`, `singkatan`, `kategori`, `deskripsi`, `visi`, `misi`, `email`, `instagram`) VALUES
('Himpunan Mahasiswa Informatika', 'HIMA IF', 'HIMA',
 'Himpunan mahasiswa Program Studi Teknik Informatika yang aktif mengembangkan potensi di bidang teknologi dan pemrograman.',
 'Menjadi himpunan mahasiswa informatika yang unggul, inovatif, dan berdaya saing tinggi.',
 'Mengembangkan kompetensi mahasiswa di bidang teknologi; Menjalin hubungan harmonis antar civitas akademika.',
 'himaif@ormawa.ac.id', '@himaif_official'),

('Himpunan Mahasiswa Sistem Informasi', 'HIMA SI', 'HIMA',
 'Himpunan mahasiswa Program Studi Sistem Informasi yang berfokus pada pengembangan sistem dan analisis bisnis.',
 'Menjadi himpunan yang profesional dalam pengembangan sistem informasi.',
 'Meningkatkan kemampuan analisis dan pengembangan sistem; Aktif dalam kegiatan sosial kemasyarakatan.',
 'himasi@ormawa.ac.id', '@himasi_official'),

('Badan Eksekutif Mahasiswa Fakultas', 'BEM', 'BEM',
 'Organisasi eksekutif tertinggi di tingkat fakultas yang mewadahi aspirasi mahasiswa.',
 'Menjadi BEM yang aspiratif, demokratis, dan berintegritas.',
 'Menampung dan menyalurkan aspirasi mahasiswa; Mengadakan kegiatan yang bermanfaat untuk civitas akademika.',
 'bem@ormawa.ac.id', '@bem_fti_official'),

('Unit Kegiatan Mahasiswa Musik', 'UKM Musik', 'UKM',
 'Unit kegiatan mahasiswa yang berfokus pada pengembangan bakat dan minat di bidang seni musik.',
 'Menjadi UKM Musik terdepan yang mencetak musisi berbakat dari kalangan mahasiswa.',
 'Memfasilitasi mahasiswa untuk mengembangkan bakat musik; Mengadakan pertunjukan dan kompetisi musik.',
 'musik@ormawa.ac.id', '@ukm_musik_official'),

('Unit Kegiatan Mahasiswa Futsal', 'UKM Futsal', 'UKM',
 'Unit kegiatan mahasiswa olahraga futsal yang aktif berkompetisi di tingkat regional dan nasional.',
 'Menjadi tim futsal mahasiswa yang kompetitif dan berprestasi di tingkat nasional.',
 'Melatih kemampuan fisik dan taktik futsal mahasiswa; Mengikuti kompetisi antar kampus.',
 'futsal@ormawa.ac.id', '@ukm_futsal_official'),

('Unit Kegiatan Mahasiswa E-Sport', 'UKM E-Sport', 'UKM',
 'Unit kegiatan mahasiswa di bidang electronic sport yang aktif berkompetisi di berbagai turnamen gaming.',
 'Menjadi UKM E-Sport kampus yang diakui di kancah kompetisi nasional.',
 'Mengembangkan kemampuan gaming kompetitif mahasiswa; Mengikuti turnamen e-sport bergengsi.',
 'esport@ormawa.ac.id', '@ukm_esport_official');

-- Admin Organisasi mapping
INSERT INTO `admin_organisasi` (`user_id`, `organisasi_id`, `jabatan`) VALUES
(2, 1, 'Ketua HIMA IF'),
(3, 2, 'Ketua HIMA SI'),
(4, 3, 'Ketua BEM'),
(5, 4, 'Ketua UKM Musik'),
(6, 5, 'Ketua UKM Futsal'),
(7, 6, 'Ketua UKM E-Sport');

-- Anggota Organisasi
INSERT INTO `anggota_organisasi` (`mahasiswa_id`, `organisasi_id`, `jabatan`, `periode`, `status`, `tgl_bergabung`) VALUES
(1, 1, 'Wakil Ketua',  '2024/2025', 'aktif', '2024-01-15'),
(2, 1, 'Sekretaris',   '2024/2025', 'aktif', '2024-01-15'),
(3, 2, 'Bendahara',    '2024/2025', 'aktif', '2024-01-20'),
(4, 2, 'Anggota',      '2024/2025', 'aktif', '2024-02-01'),
(5, 3, 'Anggota',      '2024/2025', 'aktif', '2024-01-25'),
(1, 4, 'Anggota',      '2024/2025', 'aktif', '2024-02-10'),
(2, 5, 'Kapten',       '2024/2025', 'aktif', '2024-02-05'),
(3, 6, 'Anggota',      '2024/2025', 'aktif', '2024-02-15');

-- Kegiatan
INSERT INTO `kegiatan` (`organisasi_id`, `judul`, `deskripsi`, `tanggal`, `waktu_mulai`, `waktu_selesai`, `lokasi`, `kuota`, `status`, `created_by`) VALUES
(1, 'Workshop Web Development 2025', 'Workshop pembuatan website modern menggunakan React dan Node.js untuk mahasiswa informatika.', '2025-09-20', '08:00:00', '17:00:00', 'Lab Komputer Gedung A', 50, 'upcoming', 2),
(1, 'Hackathon HIMA IF 2025', 'Kompetisi pemrograman 24 jam untuk mahasiswa seluruh Indonesia.', '2025-10-05', '09:00:00', '09:00:00', 'Aula Kampus Utama', 100, 'upcoming', 2),
(2, 'Seminar Sistem Informasi Enterprise', 'Seminar menghadirkan praktisi IT dari perusahaan Fortune 500.', '2025-09-15', '09:00:00', '16:00:00', 'Aula Gedung B', 80, 'upcoming', 3),
(3, 'Pelatihan Kepemimpinan Mahasiswa', 'Program pelatihan soft skill dan kepemimpinan untuk kader BEM.', '2025-09-10', '08:00:00', '17:00:00', 'Villa Lembang Bandung', 40, 'selesai', 4),
(4, 'Konser Musik Mahasiswa 2025', 'Pertunjukan musik tahunan yang menampilkan bakat mahasiswa.', '2025-11-01', '19:00:00', '22:00:00', 'Amphitheater Kampus', 300, 'upcoming', 5),
(5, 'Turnamen Futsal Antar Kampus', 'Turnamen futsal mempertemukan 16 tim dari berbagai kampus se-Bandung.', '2025-10-15', '08:00:00', '18:00:00', 'GOR Futsal Kampus', 200, 'upcoming', 6),
(6, 'Turnamen Mobile Legends Internal', 'Turnamen e-sport internal kampus untuk game Mobile Legends.', '2025-09-28', '13:00:00', '22:00:00', 'Lab Game Center', 64, 'upcoming', 7),
(1, 'Studium Generale Kecerdasan Buatan', 'Kuliah umum tentang AI dan Machine Learning bersama pakar industri.', '2025-08-20', '09:00:00', '12:00:00', 'Aula Utama', 200, 'selesai', 2);

-- Pengumuman
INSERT INTO `pengumuman` (`organisasi_id`, `judul`, `konten`, `penulis_id`, `is_pinned`) VALUES
(1, 'Pembukaan Pendaftaran Anggota Baru 2025', 'Kami membuka pendaftaran anggota baru HIMA IF periode 2025/2026. Segera daftarkan diri kamu!', 2, 1),
(1, 'Rapat Koordinasi Mingguan', 'Rapat koordinasi rutin akan diadakan setiap Jumat pukul 15.00 WIB di sekretariat HIMA IF.', 2, 0),
(2, 'Pengumuman Beasiswa Internal HIMA SI', 'HIMA SI membuka program beasiswa bagi anggota berprestasi. Daftar sebelum 30 September 2025.', 3, 1),
(3, 'Audiensi BEM dengan Dekanat', 'BEM akan mengadakan audiensi dengan pihak dekanat terkait fasilitas kampus. Sampaikan aspirasimu!', 4, 0),
(4, 'Latihan Rutin UKM Musik', 'Latihan rutin UKM Musik diadakan setiap Rabu dan Sabtu pukul 16.00 WIB di Studio Musik.', 5, 0);

-- Galeri
INSERT INTO `galeri` (`organisasi_id`, `kegiatan_id`, `judul`, `foto`, `keterangan`, `uploaded_by`) VALUES
(1, 8, 'Studium Generale AI - Foto Bersama', 'galeri_placeholder.jpg', 'Foto bersama peserta dan narasumber', 2),
(3, 4, 'Pelatihan Kepemimpinan - Sesi Outbound', 'galeri_placeholder.jpg', 'Sesi outbound di Villa Lembang', 4),
(5, NULL, 'Latihan Rutin Futsal', 'galeri_placeholder.jpg', 'Latihan rutin tim futsal kampus', 6);

-- Prestasi
INSERT INTO `prestasi` (`organisasi_id`, `judul`, `tingkat`, `tahun`, `keterangan`) VALUES
(1, 'Juara 1 Hackathon Nasional ITB', 'Nasional', 2024, 'Kompetisi hackathon tingkat nasional yang diadakan ITB'),
(2, 'Juara 2 Kompetisi Sistem Informasi Nasional', 'Nasional', 2024, NULL),
(5, 'Juara 1 Turnamen Futsal Regional Bandung', 'Kota', 2024, 'Turnamen futsal antar kampus se-Bandung'),
(6, 'Top 8 MLBB Campus Series', 'Nasional', 2025, 'Kompetisi Mobile Legends tingkat nasional untuk mahasiswa'),
(1, 'Juara 3 Web Dev Competition Provinsi Jawa Barat', 'Provinsi', 2025, NULL);

COMMIT;