-- =====================================================
-- SPK Kepuasan Pelayanan Perpustakaan - Metode SAW
-- Database: spk_perpustakaan
-- =====================================================

CREATE DATABASE IF NOT EXISTS spk_perpustakaan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE spk_perpustakaan;

-- Tabel users (untuk login admin)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel kriteria
CREATE TABLE IF NOT EXISTS kriteria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  bobot DECIMAL(5,2) NOT NULL DEFAULT 0,
  tipe ENUM('benefit','cost') NOT NULL DEFAULT 'benefit',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel alternatif
CREATE TABLE IF NOT EXISTS alternatif (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel penilaian (nilai alternatif per kriteria)
CREATE TABLE IF NOT EXISTS penilaian (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alternatif_id INT NOT NULL,
  kriteria_id INT NOT NULL,
  nilai DECIMAL(10,2) NOT NULL DEFAULT 0,
  UNIQUE KEY uniq_alt_krit (alternatif_id, kriteria_id),
  FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
  FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- SEED DATA
-- =====================================================

-- Admin default: username=admin, password=admin123
INSERT INTO users (username, password, nama_lengkap) VALUES
('admin', '$2y$12$tT5836ixv79/cHOhjH2lyOTkNlcbGSk0eG9XlzTGb0e9liJI5I8Tu', 'Administrator');

-- Kriteria (dimensi ServQual)
INSERT INTO kriteria (kode, nama, bobot, tipe) VALUES
('C1', 'Tanggap (Responsiveness)', 0.25, 'benefit'),
('C2', 'Keandalan (Reliability)', 0.25, 'benefit'),
('C3', 'Empati (Empathy)', 0.20, 'benefit'),
('C4', 'Jaminan (Assurance)', 0.15, 'benefit'),
('C5', 'Bukti Fisik (Tangibles)', 0.15, 'benefit');

-- Alternatif (unit layanan perpustakaan)
INSERT INTO alternatif (kode, nama) VALUES
('A1', 'Layanan Sirkulasi'),
('A2', 'Layanan Referensi'),
('A3', 'Layanan Ruang Baca'),
('A4', 'Layanan Internet/WiFi');

-- Penilaian
INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES
(1,1,80),(1,2,75),(1,3,85),(1,4,90),(1,5,80),
(2,1,70),(2,2,80),(2,3,80),(2,4,85),(2,5,75),
(3,1,85),(3,2,85),(3,3,90),(3,4,80),(3,5,95),
(4,1,60),(4,2,65),(4,3,70),(4,4,60),(4,5,85);
