<?php
session_start();
include 'koneksi.php';
if (($_SESSION['login'] ?? false) !== true || ($_SESSION['role'] ?? '') !== 'atasan') {
    http_response_code(403);
    exit('Akses laporan hanya untuk atasan.');
}

$jenis = isset($_GET['jenis_laporan']) ? $_GET['jenis_laporan'] : 'aset';

$judul_laporan = "LAPORAN REKAPITULASI TOTAL ASET TETAP";
if ($jenis == 'rusak') {
    $judul_laporan = "LAPORAN BARANG KONDISI RUSAK";
} elseif ($jenis == 'atk') {
    $judul_laporan = "LAPORAN STOK ALAT TULIS KANTOR (ATK)";
} elseif ($jenis == 'peminjaman') {
    $judul_laporan = "LAPORAN RIWAYAT PEMINJAMAN BARANG";
} elseif ($jenis == 'penggunaan_atk') {
    $judul_laporan = "LAPORAN PENGGUNAAN ATK";
} elseif ($jenis == 'alat_listrik') {
    $judul_laporan = "LAPORAN DAFTAR ALAT LISTRIK";
} elseif ($jenis == 'penggunaan_alat_listrik') {
    $judul_laporan = "LAPORAN PENGGUNAAN ALAT LISTRIK";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan - SIIB DPRD Kota Padang</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #000; }
        .kop-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat h2 { margin: 0; font-size: 16pt; font-weight: bold; text-transform: uppercase; }
        .kop-surat h3 { margin: 4px 0; font-size: 13pt; font-weight: bold; }
        .kop-surat p { margin: 0; font-size: 9pt; font-style: italic; }
        .judul-laporan { text-align: center; margin-bottom: 20px; font-size: 12pt; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table, th, td { border: 1px solid #000; }
        th { background-color: #e2e2e2; padding: 8px; font-size: 10pt; text-align: center; }
        td { padding: 6px 8px; font-size: 9pt; }
        .text-center { text-align: center; }
        .ttd { float: right; margin-top: 40px; text-align: center; width: 220px; font-size: 10pt; }
        @media print {
            @page { size: A4 portrait; margin: 1.5cm; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="kop-surat">
        <h2>SEKRETARIS DEWAN PERWAKILAN RAKYAT DAERAH</h2>
        <h3>KOTA PADANG</h3>
        <p>Sistem Informasi Inventaris Barang (SIIB)</p>
    </div>

    <div class="judul-laporan">
        <?= $judul_laporan; ?>
    </div>

    <?php if ($jenis == 'aset') : ?>
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th>Kode Aset</th>
                    <th>Nama Barang</th>
                    <th>Spesifikasi</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Kondisi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $query = mysqli_query($conn, "SELECT * FROM aset");
                while ($d = mysqli_fetch_array($query)) :
                ?>
                <tr>
                    <td class="text-center"><?= $no++; ?></td>
                    <td><?= $d['kode_aset']; ?></td>
                    <td><?= $d['nama_barang']; ?></td>
                    <td><?= $d['spesifikasi']; ?></td>
                    <td><?= $d['kategori']; ?></td>
                    <td><?= $d['lokasi']; ?></td>
                    <td class="text-center"><?= $d['kondisi']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php elseif ($jenis == 'rusak') : ?>
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th>Kode Aset</th>
                    <th>Nama Barang</th>
                    <th>Spesifikasi</th>
                    <th>Lokasi</th>
                    <th>Kondisi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $query = mysqli_query($conn, "SELECT * FROM aset WHERE kondisi LIKE '%Rusak%'");
                while ($d = mysqli_fetch_array($query)) :
                ?>
                <tr>
                    <td class="text-center"><?= $no++; ?></td>
                    <td><?= $d['kode_aset']; ?></td>
                    <td><?= $d['nama_barang']; ?></td>
                    <td><?= $d['spesifikasi']; ?></td>
                    <td><?= $d['lokasi']; ?></td>
                    <td class="text-center"><?= $d['kondisi']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php elseif ($jenis == 'atk') : ?>
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th>Kode ATK</th>
                    <th>Nama ATK</th>
                    <th>Stok</th>
                    <th>Satuan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $query = mysqli_query($conn, "SELECT * FROM atk");
                while ($d = mysqli_fetch_array($query)) :
                ?>
                <tr>
                    <td class="text-center"><?= $no++; ?></td>
                    <td><?= $d['kode_atk']; ?></td>
                    <td><?= $d['nama_atk']; ?></td>
                    <td class="text-center"><?= $d['stok']; ?></td>
                    <td><?= $d['satuan']; ?></td>
                    <td class="text-center"><?= $d['status']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php elseif ($jenis == 'peminjaman') : ?>
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th>Nama Peminjam</th>
                    <th>Nama Barang</th>
                    <th>Tanggal Pinjam</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $query = mysqli_query($conn, "SELECT * FROM peminjaman");
                while ($d = mysqli_fetch_array($query)) :
                ?>
                <tr>
                    <td class="text-center"><?= $no++; ?></td>
                    <td><?= $d['peminjam']; ?></td>
                    <td><?= $d['barang']; ?></td>
                    <td class="text-center"><?= date('d-m-Y', strtotime($d['tgl_pinjam'])); ?></td>
                    <td class="text-center"><?= $d['status']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php elseif ($jenis == 'penggunaan_atk') : ?>
        <table><thead><tr><th>No</th><th>Tanggal</th><th>Kode ATK</th><th>Nama ATK</th><th>Jumlah</th><th>Satuan</th><th>Pengguna</th><th>Keperluan</th></tr></thead><tbody>
        <?php $no=1; $query=mysqli_query($conn,"SELECT * FROM penggunaan_atk ORDER BY tgl_penggunaan DESC, id DESC"); while($d=mysqli_fetch_assoc($query)): ?>
        <tr><td class="text-center"><?= $no++; ?></td><td><?= date('d-m-Y',strtotime($d['tgl_penggunaan'])); ?></td><td><?= htmlspecialchars($d['kode_atk']); ?></td><td><?= htmlspecialchars($d['nama_atk']); ?></td><td class="text-center"><?= $d['jumlah']; ?></td><td><?= htmlspecialchars($d['satuan']); ?></td><td><?= htmlspecialchars($d['pengguna']); ?></td><td><?= htmlspecialchars($d['keperluan']); ?></td></tr>
        <?php endwhile; ?></tbody></table>

    <?php elseif ($jenis == 'alat_listrik') : ?>
        <table><thead><tr><th>No</th><th>Kode Alat</th><th>Nama Alat</th><th>Kategori</th><th>Jumlah</th><th>Lokasi</th><th>Kondisi</th></tr></thead><tbody>
        <?php $no=1; $query=mysqli_query($conn,"SELECT * FROM alat_listrik ORDER BY id DESC"); while($d=mysqli_fetch_assoc($query)): ?>
        <tr><td class="text-center"><?= $no++; ?></td><td><?= htmlspecialchars($d['kode_alat']); ?></td><td><?= htmlspecialchars($d['nama_alat']); ?></td><td><?= htmlspecialchars($d['kategori']); ?></td><td class="text-center"><?= $d['jumlah']; ?></td><td><?= htmlspecialchars($d['lokasi']); ?></td><td><?= htmlspecialchars($d['kondisi']); ?></td></tr>
        <?php endwhile; ?></tbody></table>

    <?php elseif ($jenis == 'penggunaan_alat_listrik') : ?>
        <table><thead><tr><th>No</th><th>Tanggal</th><th>Kode Alat</th><th>Nama Alat</th><th>Jumlah</th><th>Pengguna</th><th>Keperluan</th><th>Status</th></tr></thead><tbody>
        <?php $no=1; $query=mysqli_query($conn,"SELECT * FROM penggunaan_alat_listrik ORDER BY tgl_penggunaan DESC, id DESC"); while($d=mysqli_fetch_assoc($query)): ?>
        <tr><td class="text-center"><?= $no++; ?></td><td><?= date('d-m-Y',strtotime($d['tgl_penggunaan'])); ?></td><td><?= htmlspecialchars($d['kode_alat']); ?></td><td><?= htmlspecialchars($d['nama_alat']); ?></td><td class="text-center"><?= $d['jumlah']; ?></td><td><?= htmlspecialchars($d['pengguna']); ?></td><td><?= htmlspecialchars($d['keperluan']); ?></td><td class="text-center"><?= htmlspecialchars($d['status']); ?></td></tr>
        <?php endwhile; ?></tbody></table>

    <?php endif; ?>

    <div class="ttd">
        <p>Padang, <?= date('d F Y'); ?></p>
        <p>Perlengkapan</p>
        <br><br><br><br>
        <p><strong><u>_________________</u></strong></p>
    </div>

</body>
</html>