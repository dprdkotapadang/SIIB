-- Tambahan tabel fitur SIIB DPRD Kota Padang
-- Jalankan setelah memilih database yang digunakan aplikasi.

CREATE TABLE IF NOT EXISTS alat_listrik (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_alat VARCHAR(50) NOT NULL UNIQUE,
    nama_alat VARCHAR(150) NOT NULL,
    kategori VARCHAR(100) NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    lokasi VARCHAR(150) NOT NULL,
    kondisi VARCHAR(50) NOT NULL DEFAULT 'Baik',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS penggunaan_atk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_atk VARCHAR(50) NOT NULL,
    nama_atk VARCHAR(150) NOT NULL,
    jumlah INT NOT NULL,
    satuan VARCHAR(50) NOT NULL,
    pengguna VARCHAR(150) NOT NULL,
    keperluan VARCHAR(255) NOT NULL,
    tgl_penggunaan DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS penggunaan_alat_listrik (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_alat VARCHAR(50) NOT NULL,
    nama_alat VARCHAR(150) NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    pengguna VARCHAR(150) NOT NULL,
    keperluan VARCHAR(255) NOT NULL,
    tgl_penggunaan DATE NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Sedang Digunakan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
