-- =====================================================
-- Database SIAKAD UIN Banten (latihan)
-- Cara pakai: buka phpMyAdmin -> tab "Import" -> pilih file ini -> Go
-- PERHATIAN: meng-import ulang akan menghapus & mengisi ulang semua tabel.
-- =====================================================

CREATE DATABASE IF NOT EXISTS siakad_uinbanten
    CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE siakad_uinbanten;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS jadwal;
DROP TABLE IF EXISTS krs;
DROP TABLE IF EXISTS matakuliah;
DROP TABLE IF EXISTS mahasiswa;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Mahasiswa (dipakai untuk login & profil) ----------
CREATE TABLE mahasiswa (
    nim       VARCHAR(20)  NOT NULL PRIMARY KEY,
    username  VARCHAR(50)  NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL,
    nama      VARCHAR(100) NOT NULL,
    fakultas  VARCHAR(100) NOT NULL,
    prodi     VARCHAR(100) NOT NULL,
    jenjang   VARCHAR(10)  NOT NULL,
    angkatan  INT          NOT NULL,
    status    VARCHAR(20)  NOT NULL DEFAULT 'Aktif',
    email     VARCHAR(100) NOT NULL DEFAULT '',
    no_hp     VARCHAR(20)  NOT NULL DEFAULT '',
    alamat    VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

-- username: salwa salsabila | password: 251603014 (disimpan dalam bentuk hash)
INSERT INTO mahasiswa (nim, username, password, nama, fakultas, prodi, jenjang, angkatan, status) VALUES
('251603014', 'salwa salsabila', '$2y$10$1akAH.uSWTCrNA3zwcvKeeDYwUxIquuQUJ0h0be8uFAnVV8Q0vFPG',
 'Salwa Salsabila', 'Sains dan Teknologi', 'Informatika', 'S1', 2025, 'Aktif');

-- ---------- Master mata kuliah ----------
CREATE TABLE matakuliah (
    kode        VARCHAR(20)  NOT NULL PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    sks_teori   TINYINT      NOT NULL DEFAULT 0,
    sks_praktik TINYINT      NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO matakuliah (kode, nama, sks_teori, sks_praktik) VALUES
('G03231101', 'Pancasila', 2, 0),
('G03231104', 'Islam dan Sains', 2, 0),
('G03231105', 'Bahasa Inggris', 2, 0),
('G03231114', 'Fisika', 2, 1),
('G03231115', 'Komputer Dasar', 2, 0),
('G03231119', 'Algoritma dan Pemrograman', 2, 1),
('G03231120', 'Kalkulus', 3, 0),
('G03231121', 'Sistem Operasi', 2, 0),
('G03231122', 'Logika Matematika', 3, 0),
('G03231202', 'Kewarganegaraan', 2, 0),
('G03231203', 'Bahasa Indonesia', 2, 0),
('G03231206', 'Bahasa Arab', 2, 0),
('G03231223', 'Struktur Data', 3, 0),
('G03231224', 'Pengenalan Pemrograman', 1, 1),
('G03231225', 'Organisasi dan Arsitektur Komputer', 3, 0),
('G03231226', 'Aljabar Linier', 3, 0),
('G03231227', 'Basis Data', 2, 1),
('G03231228', 'Manajemen Informatika', 2, 0),
('G03231442', 'Cloud Computing', 2, 0),
('G03231307', 'Praktik Ibadah', 2, 0),
('G03231316', 'Bioinformatika', 2, 0),
('G03231329', 'Rekayasa Perangkat Lunak', 2, 1),
('G03231330', 'Matematika Diskrit', 2, 0),
('G03231331', 'Pemrograman Berorientasi Objek', 2, 1),
('G03231332', 'Pemrograman Web', 2, 1),
('G03231333', 'Statistika', 2, 0),
('G03231334', 'Jaringan Komputer', 3, 0),
('G03231335', 'Keamanan Data dan Informasi', 2, 0),
('G03231336', 'Interaksi Manusia dan Komputer', 2, 0);

-- ---------- KRS (sekaligus menyimpan nilai untuk KHS) ----------
CREATE TABLE krs (
    id       INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nim      VARCHAR(20)  NOT NULL,
    semester TINYINT      NOT NULL,
    kode_mk  VARCHAR(20)  NOT NULL,
    nilai    VARCHAR(2)   NULL,
    UNIQUE KEY uq_krs (nim, semester, kode_mk),
    FOREIGN KEY (nim)     REFERENCES mahasiswa(nim)   ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (kode_mk) REFERENCES matakuliah(kode) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Semester 1 (Ganjil 2025/2026)
INSERT INTO krs (nim, semester, kode_mk, nilai) VALUES
('251603014', 1, 'G03231101', 'A'),
('251603014', 1, 'G03231104', 'A-'),
('251603014', 1, 'G03231105', 'A-'),
('251603014', 1, 'G03231114', 'A-'),
('251603014', 1, 'G03231115', 'A'),
('251603014', 1, 'G03231119', 'A'),
('251603014', 1, 'G03231120', 'A-'),
('251603014', 1, 'G03231121', 'A'),
('251603014', 1, 'G03231122', 'A');

-- Semester 2 (Genap 2025/2026)
INSERT INTO krs (nim, semester, kode_mk, nilai) VALUES
('251603014', 2, 'G03231202', 'A'),
('251603014', 2, 'G03231203', 'A'),
('251603014', 2, 'G03231206', 'A'),
('251603014', 2, 'G03231223', 'A-'),
('251603014', 2, 'G03231224', 'A'),
('251603014', 2, 'G03231225', 'A-'),
('251603014', 2, 'G03231226', 'A-'),
('251603014', 2, 'G03231227', 'A'),
('251603014', 2, 'G03231228', 'B+'),
('251603014', 2, 'G03231442', 'A-');

-- Semester 3 (Ganjil 2026/2027) - nilai belum keluar
INSERT INTO krs (nim, semester, kode_mk, nilai) VALUES
('251603014', 3, 'G03231307', NULL),
('251603014', 3, 'G03231316', NULL),
('251603014', 3, 'G03231329', NULL),
('251603014', 3, 'G03231330', NULL),
('251603014', 3, 'G03231331', NULL),
('251603014', 3, 'G03231332', NULL),
('251603014', 3, 'G03231333', NULL),
('251603014', 3, 'G03231334', NULL),
('251603014', 3, 'G03231335', NULL),
('251603014', 3, 'G03231336', NULL);

-- ---------- Jadwal kuliah ----------
CREATE TABLE jadwal (
    id          INT         NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nim         VARCHAR(20) NOT NULL,
    semester    TINYINT     NOT NULL,
    kode_mk     VARCHAR(20) NOT NULL,
    hari        VARCHAR(10) NOT NULL,
    jam_mulai   TIME        NOT NULL,
    jam_selesai TIME        NOT NULL,
    ruang       VARCHAR(50) NOT NULL DEFAULT '',
    dosen       VARCHAR(100) NOT NULL DEFAULT '',
    FOREIGN KEY (nim)     REFERENCES mahasiswa(nim)   ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (kode_mk) REFERENCES matakuliah(kode) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Jadwal semester 3 (nama dosen belum diisi, bisa diisi lewat menu Jadwal Kuliah)
INSERT INTO jadwal (nim, semester, kode_mk, hari, jam_mulai, jam_selesai, ruang) VALUES
('251603014', 3, 'G03231332', 'Senin',  '08:00', '10:00', 'Lab Kom PPG'),
('251603014', 3, 'G03231333', 'Senin',  '13:00', '14:40', 'Ruang 2'),
('251603014', 3, 'G03231336', 'Selasa', '08:20', '10:00', 'Ruang 4'),
('251603014', 3, 'G03231316', 'Selasa', '13:00', '14:40', ''),
('251603014', 3, 'G03231307', 'Rabu',   '08:00', '10:00', 'Ruang 11'),
('251603014', 3, 'G03231331', 'Rabu',   '10:00', '12:30', 'Lab Pendidikan 7'),
('251603014', 3, 'G03231334', 'Rabu',   '13:00', '15:30', 'Lab Pendidikan 7'),
('251603014', 3, 'G03231329', 'Kamis',  '08:20', '10:00', 'Lab Pendidikan 7'),
('251603014', 3, 'G03231330', 'Kamis',  '10:00', '11:40', 'Ruang 9'),
('251603014', 3, 'G03231335', 'Kamis',  '13:00', '14:40', 'Ruang 13');

-- ---------- Pembayaran UKT ----------
CREATE TABLE pembayaran (
    id        INT         NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nim       VARCHAR(20) NOT NULL,
    semester  TINYINT     NOT NULL,
    nominal   INT         NOT NULL DEFAULT 0,
    status    VARCHAR(20) NOT NULL DEFAULT 'Belum Bayar',
    tgl_bayar DATE        NULL,
    metode    VARCHAR(30) NOT NULL DEFAULT '',
    UNIQUE KEY uq_bayar (nim, semester),
    FOREIGN KEY (nim) REFERENCES mahasiswa(nim) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- DATA CONTOH: nominal & status hanya contoh, silakan ubah lewat menu Pembayaran UKT
INSERT INTO pembayaran (nim, semester, nominal, status, tgl_bayar, metode) VALUES
('251603014', 1, 2500000, 'Lunas', NULL, ''),
('251603014', 2, 2500000, 'Lunas', NULL, ''),
('251603014', 3, 2500000, 'Belum Bayar', NULL, '');
