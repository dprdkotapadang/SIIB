-- SIIB DPRD Kota Padang - update workflow final
-- Jalankan setelah memilih database proyek (contoh: siib_kota padang)

CREATE TABLE IF NOT EXISTS pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('atasan','karyawan') NOT NULL DEFAULT 'karyawan',
    jabatan VARCHAR(150) DEFAULT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO pengguna (nama,username,password,role,jabatan) VALUES
('Administrator / Atasan','atasan','$2y$12$mcG2eMpEzVM5IRIeWma9XeETgqQwxXqKhWowse2UtSXjShwAAGz5m','atasan','Pimpinan / Atasan')
ON DUPLICATE KEY UPDATE password=VALUES(password),role=VALUES(role),nama=VALUES(nama),jabatan=VALUES(jabatan),aktif=1;

INSERT INTO pengguna (nama,username,password,role,jabatan) VALUES
('Karyawan','karyawan','$2y$12$Ig3UG.S5XijKu3O2uA6iJuEJ6wVjosyeFDQWmOolJh4AyWFP3snTq','karyawan','Staf')
ON DUPLICATE KEY UPDATE password=VALUES(password),role=VALUES(role),nama=VALUES(nama),jabatan=VALUES(jabatan),aktif=1;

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
    approval_status ENUM('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
    approved_by INT NULL,
    approved_at DATETIME NULL,
    catatan_persetujuan VARCHAR(255) NULL,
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
    approval_status ENUM('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
    approved_by INT NULL,
    approved_at DATETIME NULL,
    catatan_persetujuan VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS approval_status ENUM('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan';
ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS approved_by INT NULL;
ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS approved_at DATETIME NULL;
ALTER TABLE peminjaman ADD COLUMN IF NOT EXISTS catatan_persetujuan VARCHAR(255) NULL;
