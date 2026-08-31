-- SIIB DPRD: Login + Persetujuan Peminjaman/Penggunaan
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
ON DUPLICATE KEY UPDATE password=VALUES(password), role=VALUES(role), nama=VALUES(nama), jabatan=VALUES(jabatan);
INSERT INTO pengguna (nama,username,password,role,jabatan) VALUES
('Karyawan','karyawan','$2y$12$Ig3UG.S5XijKu3O2uA6iJuEJ6wVjosyeFDQWmOolJh4AyWFP3snTq','karyawan','Staf')
ON DUPLICATE KEY UPDATE password=VALUES(password), role=VALUES(role), nama=VALUES(nama), jabatan=VALUES(jabatan);
INSERT INTO pengguna (nama,username,password,role,jabatan) VALUES

SET @db=DATABASE();
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='peminjaman' AND COLUMN_NAME='approval_status')=0,
'ALTER TABLE peminjaman ADD COLUMN approval_status ENUM(''Menunggu Persetujuan'',''Disetujui'',''Ditolak'') NOT NULL DEFAULT ''Menunggu Persetujuan''','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='peminjaman' AND COLUMN_NAME='approved_by')=0,'ALTER TABLE peminjaman ADD COLUMN approved_by INT NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='peminjaman' AND COLUMN_NAME='approved_at')=0,'ALTER TABLE peminjaman ADD COLUMN approved_at DATETIME NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='peminjaman' AND COLUMN_NAME='catatan_persetujuan')=0,'ALTER TABLE peminjaman ADD COLUMN catatan_persetujuan VARCHAR(255) NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Penggunaan ATK dan alat listrik juga harus disetujui sebelum stok berubah.
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_atk' AND COLUMN_NAME='approval_status')=0,'ALTER TABLE penggunaan_atk ADD COLUMN approval_status ENUM(''Menunggu Persetujuan'',''Disetujui'',''Ditolak'') NOT NULL DEFAULT ''Menunggu Persetujuan''','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_atk' AND COLUMN_NAME='approved_by')=0,'ALTER TABLE penggunaan_atk ADD COLUMN approved_by INT NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_atk' AND COLUMN_NAME='approved_at')=0,'ALTER TABLE penggunaan_atk ADD COLUMN approved_at DATETIME NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_atk' AND COLUMN_NAME='catatan_persetujuan')=0,'ALTER TABLE penggunaan_atk ADD COLUMN catatan_persetujuan VARCHAR(255) NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_alat_listrik' AND COLUMN_NAME='approval_status')=0,'ALTER TABLE penggunaan_alat_listrik ADD COLUMN approval_status ENUM(''Menunggu Persetujuan'',''Disetujui'',''Ditolak'') NOT NULL DEFAULT ''Menunggu Persetujuan''','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_alat_listrik' AND COLUMN_NAME='approved_by')=0,'ALTER TABLE penggunaan_alat_listrik ADD COLUMN approved_by INT NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_alat_listrik' AND COLUMN_NAME='approved_at')=0,'ALTER TABLE penggunaan_alat_listrik ADD COLUMN approved_at DATETIME NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='penggunaan_alat_listrik' AND COLUMN_NAME='catatan_persetujuan')=0,'ALTER TABLE penggunaan_alat_listrik ADD COLUMN catatan_persetujuan VARCHAR(255) NULL','SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Data penggunaan lama dianggap sudah disetujui agar tidak menjadi pengajuan baru.
UPDATE penggunaan_atk SET approval_status='Disetujui' WHERE approval_status='Menunggu Persetujuan';
UPDATE penggunaan_alat_listrik SET approval_status='Disetujui' WHERE approval_status='Menunggu Persetujuan' AND status IN ('Sedang Digunakan','Selesai');
