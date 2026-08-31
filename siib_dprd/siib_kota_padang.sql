-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Aug 27, 2026 at 02:00 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `siib_kota_padang`
--

-- --------------------------------------------------------

--
-- Table structure for table `alat_listrik`
--

CREATE TABLE `alat_listrik` (
  `id` int NOT NULL,
  `kode_alat` varchar(50) NOT NULL,
  `nama_alat` varchar(150) NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `lokasi` varchar(150) NOT NULL,
  `kondisi` varchar(50) NOT NULL DEFAULT 'Baik',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `alat_listrik`
--

INSERT INTO `alat_listrik` (`id`, `kode_alat`, `nama_alat`, `kategori`, `jumlah`, `lokasi`, `kondisi`, `created_at`) VALUES
(1, 'LMP-001', 'Lampu', 'Peralatan Listrik', 15, 'gudang', 'Baik', '2026-08-27 01:22:55');

-- --------------------------------------------------------

--
-- Table structure for table `aset`
--

CREATE TABLE `aset` (
  `id` int NOT NULL,
  `kode_aset` varchar(50) NOT NULL,
  `nama_barang` varchar(150) NOT NULL,
  `spesifikasi` text,
  `kategori` enum('Elektronik','Mebel','Kendaraan') DEFAULT 'Elektronik',
  `lokasi` varchar(100) NOT NULL,
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') DEFAULT 'Baik',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `aset`
--

INSERT INTO `aset` (`id`, `kode_aset`, `nama_barang`, `spesifikasi`, `kategori`, `lokasi`, `kondisi`, `created_at`) VALUES
(1, 'INV-ELEK-001', 'Laptop ASUS ExpertBook', 'Core i5 / 16GB / SSD 512GB', 'Elektronik', 'Ruang Komisi I', 'Baik', '2026-08-02 21:25:39'),
(2, 'INV-ELEK-002', 'Proyektor Epson EB-X500', '3600 Lumens XGA', 'Elektronik', 'Ruang Rapat Paripurna', 'Baik', '2026-08-02 21:25:39'),
(3, 'INV-MEB-015', 'Kursi Kerja Direktur', 'Bahan Kulit Sintetis Hitam', 'Mebel', 'Ruang Sekretaris Dewan', 'Rusak Berat', '2026-08-02 21:25:39');

-- --------------------------------------------------------

--
-- Table structure for table `atk`
--

CREATE TABLE `atk` (
  `id` int NOT NULL,
  `kode_atk` varchar(50) NOT NULL,
  `nama_atk` varchar(150) NOT NULL,
  `stok` int DEFAULT '0',
  `satuan` varchar(20) NOT NULL,
  `status` enum('Aman','Menipis','Habis') DEFAULT 'Aman'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `atk`
--

INSERT INTO `atk` (`id`, `kode_atk`, `nama_atk`, `stok`, `satuan`, `status`) VALUES
(1, 'ATK-001', 'Kertas A4 80gr Sidu', 12, 'Rim', 'Aman'),
(2, 'ATK-002', 'Tinta Printer Epson Black 664', 1, 'Botol', 'Menipis');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id` int NOT NULL,
  `peminjam` varchar(100) NOT NULL,
  `barang` varchar(150) NOT NULL,
  `tgl_pinjam` date NOT NULL,
  `status` enum('Sedang Dipinjam','Dikembalikan') DEFAULT 'Sedang Dipinjam',
  `approval_status` enum('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `catatan_persetujuan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id`, `peminjam`, `barang`, `tgl_pinjam`, `status`, `approval_status`, `approved_by`, `approved_at`, `catatan_persetujuan`) VALUES
(1, 'Budi Santoso (Humas)', 'Proyektor Epson EB-X500', '2026-07-31', 'Dikembalikan', 'Disetujui', NULL, NULL, NULL),
(2, '1', '1', '2026-03-08', 'Dikembalikan', 'Disetujui', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id` int NOT NULL,
  `nama` varchar(150) NOT NULL,
  `username` varchar(80) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('atasan','karyawan') NOT NULL DEFAULT 'karyawan',
  `jabatan` varchar(150) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id`, `nama`, `username`, `password`, `role`, `jabatan`, `aktif`, `created_at`) VALUES
(1, 'Administrator / Atasan', 'atasan', '$2y$12$qq8BEz.D2ZucvAkhA6YYU.ifkWg2teTuA0RApuy0pwfJ/IjSJeGlu', 'atasan', 'Pimpinan / Atasan', 1, '2026-08-26 01:01:37'),
(2, 'Karyawan', 'karyawan', '$2y$12$pJHZgvxBh/B8mDKPf49HeOCQ/eTMxkfDQdRwZISIXF284sCOBYDbi', 'karyawan', 'Staf', 1, '2026-08-26 01:01:37');

-- --------------------------------------------------------

--
-- Table structure for table `penggunaan_alat_listrik`
--

CREATE TABLE `penggunaan_alat_listrik` (
  `id` int NOT NULL,
  `kode_alat` varchar(50) NOT NULL,
  `nama_alat` varchar(150) NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `pengguna` varchar(150) NOT NULL,
  `keperluan` varchar(255) NOT NULL,
  `tgl_penggunaan` date NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Sedang Digunakan',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `approval_status` enum('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `catatan_persetujuan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `penggunaan_atk`
--

CREATE TABLE `penggunaan_atk` (
  `id` int NOT NULL,
  `kode_atk` varchar(50) NOT NULL,
  `nama_atk` varchar(150) NOT NULL,
  `jumlah` int NOT NULL,
  `satuan` varchar(50) NOT NULL,
  `pengguna` varchar(150) NOT NULL,
  `keperluan` varchar(255) NOT NULL,
  `tgl_penggunaan` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `approval_status` enum('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `catatan_persetujuan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `penggunaan_atk`
--

INSERT INTO `penggunaan_atk` (`id`, `kode_atk`, `nama_atk`, `jumlah`, `satuan`, `pengguna`, `keperluan`, `tgl_penggunaan`, `created_at`, `approval_status`, `approved_by`, `approved_at`, `catatan_persetujuan`) VALUES
(1, 'ATK-001', 'Kertas A4 80gr Sidu', 1, 'Rim', 'sirgawas', 'rapat komisi', '2026-08-26', '2026-08-26 01:11:32', 'Disetujui', 1, '2026-08-26 08:20:22', ''),
(2, 'ATK-002', 'Tinta Printer Epson Black 664', 1, 'Botol', 'Karyawan', 'rapat komisi', '2026-08-27', '2026-08-27 01:17:50', 'Disetujui', 1, '2026-08-27 08:18:26', ''),
(3, 'ATK-001', 'Kertas A4 80gr Sidu', 1, 'Rim', 'Karyawan', 'rapat komisi', '2026-08-27', '2026-08-27 01:29:26', 'Disetujui', 1, '2026-08-27 08:30:08', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`) VALUES
(1, 'admin', 'admin123', 'Administrator', 'admin');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alat_listrik`
--
ALTER TABLE `alat_listrik`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_alat` (`kode_alat`);

--
-- Indexes for table `aset`
--
ALTER TABLE `aset`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_aset` (`kode_aset`);

--
-- Indexes for table `atk`
--
ALTER TABLE `atk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_atk` (`kode_atk`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `penggunaan_alat_listrik`
--
ALTER TABLE `penggunaan_alat_listrik`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `penggunaan_atk`
--
ALTER TABLE `penggunaan_atk`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alat_listrik`
--
ALTER TABLE `alat_listrik`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `aset`
--
ALTER TABLE `aset`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `atk`
--
ALTER TABLE `atk`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `penggunaan_alat_listrik`
--
ALTER TABLE `penggunaan_alat_listrik`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penggunaan_atk`
--
ALTER TABLE `penggunaan_atk`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
