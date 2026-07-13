-- =====================================================
-- Migrasi: Fitur Import AHP & SAW dari Google Form
-- =====================================================
USE spk_perpustakaan;

-- Presisi bobot lebih tinggi untuk hasil AHP
ALTER TABLE kriteria MODIFY bobot DECIMAL(10,6) NOT NULL DEFAULT 0;

-- Tabel hasil analisis AHP (hasil import Google Form pairwise)
CREATE TABLE IF NOT EXISTS ahp_analysis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  filename VARCHAR(255) NOT NULL,
  jumlah_responden INT NOT NULL DEFAULT 0,
  matrix_json TEXT NOT NULL,          -- matriks perbandingan berpasangan (agregat)
  normalized_json TEXT NOT NULL,      -- matriks ternormalisasi
  weights_json TEXT NOT NULL,         -- bobot / priority vector per kriteria_id
  lambda_max DECIMAL(12,6) NOT NULL DEFAULT 0,
  ci DECIMAL(12,6) NOT NULL DEFAULT 0,
  cr DECIMAL(12,6) NOT NULL DEFAULT 0,
  is_consistent TINYINT(1) NOT NULL DEFAULT 0,
  applied TINYINT(1) NOT NULL DEFAULT 0, -- bobot sudah diterapkan ke kriteria
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Log import data SAW (respon Google Form penilaian responden)
CREATE TABLE IF NOT EXISTS saw_import_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  filename VARCHAR(255) NOT NULL,
  jumlah_responden INT NOT NULL DEFAULT 0,
  detail_json TEXT NULL,              -- rata-rata nilai per alternatif/kriteria
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
