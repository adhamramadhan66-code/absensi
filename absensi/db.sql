-- Absensi Magang Tiga Serangkai
-- Import lewat phpMyAdmin (tab Import) atau: mysql -u root -p < db.sql

CREATE DATABASE IF NOT EXISTS absensi_tiga_serangkai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE absensi_tiga_serangkai;

DROP TABLE IF EXISTS pengaturan;
DROP TABLE IF EXISTS penilaian;
DROP TABLE IF EXISTS logbook;
DROP TABLE IF EXISTS izin;
DROP TABLE IF EXISTS libur;
DROP TABLE IF EXISTS gate_log;
DROP TABLE IF EXISTS absensi;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS divisi;

-- Pengaturan yang bisa diubah admin dari aplikasi (titik kantor, radius).
CREATE TABLE pengaturan (
  kunci VARCHAR(40) NOT NULL PRIMARY KEY,
  nilai VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE divisi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL UNIQUE,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('admin','mahasiswa','satpam') NOT NULL,
  username VARCHAR(40) NOT NULL UNIQUE,          -- NIM untuk mahasiswa
  email VARCHAR(120) NULL UNIQUE,                -- opsional, bisa dipakai untuk login
  nama VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  password_enc VARCHAR(255) NULL,                -- salinan terenkripsi, hanya untuk mahasiswa (dilihat admin)
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  -- khusus mahasiswa
  kampus VARCHAR(120) NULL,
  prodi VARCHAR(120) NULL,
  divisi_id INT UNSIGNED NULL,
  periode_mulai DATE NULL,
  periode_selesai DATE NULL,
  face_descriptor MEDIUMTEXT NULL,               -- JSON 128 angka, hasil pengenalan wajah
  face_updated_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_divisi FOREIGN KEY (divisi_id) REFERENCES divisi(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE absensi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL,
  jam_masuk TIME NULL,
  lat_masuk DECIMAL(10,7) NULL,
  lng_masuk DECIMAL(10,7) NULL,
  akurasi_masuk INT NULL,
  jarak_masuk INT NULL,
  skor_masuk DECIMAL(5,3) NULL,
  foto_masuk VARCHAR(255) NULL,
  jam_keluar TIME NULL,
  lat_keluar DECIMAL(10,7) NULL,
  lng_keluar DECIMAL(10,7) NULL,
  akurasi_keluar INT NULL,
  jarak_keluar INT NULL,
  skor_keluar DECIMAL(5,3) NULL,
  foto_keluar VARCHAR(255) NULL,
  UNIQUE KEY uq_user_tanggal (user_id, tanggal),
  KEY idx_tanggal (tanggal),
  CONSTRAINT fk_absensi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Izin / sakit yang dicatat admin (tidak dapat poin, tidak dihitung alpa).
CREATE TABLE izin (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL,
  jenis ENUM('izin','sakit') NOT NULL,
  catatan VARCHAR(200) NULL,
  dicatat_oleh INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_izin (user_id, tanggal),
  CONSTRAINT fk_izin_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Hari libur (tidak dihitung alpa).
CREATE TABLE libur (
  tanggal DATE NOT NULL PRIMARY KEY,
  keterangan VARCHAR(120) NULL
) ENGINE=InnoDB;

-- Logbook harian mahasiswa, ditinjau admin (pembimbing).
CREATE TABLE logbook (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL,
  uraian TEXT NOT NULL,
  durasi_menit SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  lampiran VARCHAR(120) NULL,
  lampiran_nama VARCHAR(200) NULL,
  status ENUM('menunggu','disetujui','revisi') NOT NULL DEFAULT 'menunggu',
  catatan_mentor TEXT NULL,
  reviewer_id INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_logbook (user_id, tanggal),
  KEY idx_status (status),
  CONSTRAINT fk_logbook_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Penilaian kinerja mingguan oleh admin (skala 1-5).
CREATE TABLE penilaian (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  minggu_mulai DATE NOT NULL,
  disiplin TINYINT UNSIGNED NOT NULL,
  kualitas TINYINT UNSIGNED NOT NULL,
  inisiatif TINYINT UNSIGNED NOT NULL,
  komunikasi TINYINT UNSIGNED NOT NULL,
  catatan TEXT NULL,
  penilai_id INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_penilaian (user_id, minggu_mulai),
  CONSTRAINT fk_penilaian_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gate_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,                  -- mahasiswa yang keluar/masuk
  arah ENUM('keluar','masuk') NOT NULL,
  waktu DATETIME NOT NULL,
  keperluan VARCHAR(200) NULL,
  dicatat_oleh INT UNSIGNED NOT NULL,             -- satpam / admin
  KEY idx_waktu (waktu),
  KEY idx_user_waktu (user_id, waktu),
  CONSTRAINT fk_gate_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_gate_petugas FOREIGN KEY (dicatat_oleh) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO divisi (nama) VALUES ('Redaksi'), ('IT'), ('Pemasaran'), ('Keuangan'), ('Produksi'), ('HRD');

-- Akun awal. SEGERA ganti password setelah login pertama.
--   admin    / admin123
--   satpam1  / satpam123
--   24100001 / mhs12345
INSERT INTO users (role, username, nama, password_hash) VALUES
('admin',  'admin',   'Administrator', '$2y$10$yepOdNwfCcxyEaLXWrzXcOJdULKyxJTErtuRiAnAdF3KWacmX/0I6'),
('satpam', 'satpam1', 'Satpam Gerbang Utama', '$2y$10$jtHmt8LF.jDzza1SJVmFvez6ng2zfBrfmUtacOUoJ0jk9HJriXE6i');

INSERT INTO users (role, username, nama, password_hash, kampus, prodi, divisi_id, periode_mulai, periode_selesai) VALUES
('mahasiswa', '24100001', 'Adho Irfani', '$2y$10$bhaErLk51cd0DoM5zEApOuwIDUF3Vz6vwovXZbpjr3o4xjhjgq98q', 'Contoh Kampus', 'D3 Teknik Informatika', 2, '2026-10-01', '2027-01-31');
