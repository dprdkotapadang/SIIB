<?php
session_start();
include 'koneksi.php';
if (($_SESSION['login'] ?? false) !== true || ($_SESSION['role'] ?? '') !== 'atasan') {
    http_response_code(403);
    exit('Akses laporan hanya untuk atasan.');
}

$jenis = isset($_GET['jenis_laporan']) ? $_GET['jenis_laporan'] : 'aset';
$filename = "Laporan_" . ucfirst($jenis) . "_" . date('Y-m-d') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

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

echo "<h2 style='text-align:center;'>SEKRETARIS DPRD KOTA PADANG</h2>";
echo "<h3 style='text-align:center;'>" . $judul_laporan . "</h3><br>";

if ($jenis == 'aset') {
    ?>
    <table border="1">
        <thead>
            <tr style="background-color: #d9d9d9; font-weight: bold;">
                <th>No</th>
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
            while ($d = mysqli_fetch_array($query)) {
                echo "<tr>
                    <td align='center'>{$no}</td>
                    <td>'{$d['kode_aset']}</td>
                    <td>{$d['nama_barang']}</td>
                    <td>{$d['spesifikasi']}</td>
                    <td>{$d['kategori']}</td>
                    <td>{$d['lokasi']}</td>
                    <td align='center'>{$d['kondisi']}</td>
                </tr>";
                $no++;
            }
            ?>
        </tbody>
    </table>
    <?php
} elseif ($jenis == 'rusak') {
    ?>
    <table border="1">
        <thead>
            <tr style="background-color: #d9d9d9; font-weight: bold;">
                <th>No</th>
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
            while ($d = mysqli_fetch_array($query)) {
                echo "<tr>
                    <td align='center'>{$no}</td>
                    <td>'{$d['kode_aset']}</td>
                    <td>{$d['nama_barang']}</td>
                    <td>{$d['spesifikasi']}</td>
                    <td>{$d['lokasi']}</td>
                    <td align='center'>{$d['kondisi']}</td>
                </tr>";
                $no++;
            }
            ?>
        </tbody>
    </table>
    <?php
} elseif ($jenis == 'atk') {
    ?>
    <table border="1">
        <thead>
            <tr style="background-color: #d9d9d9; font-weight: bold;">
                <th>No</th>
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
            while ($d = mysqli_fetch_array($query)) {
                echo "<tr>
                    <td align='center'>{$no}</td>
                    <td>'{$d['kode_atk']}</td>
                    <td>{$d['nama_atk']}</td>
                    <td align='center'>{$d['stok']}</td>
                    <td>{$d['satuan']}</td>
                    <td align='center'>{$d['status']}</td>
                </tr>";
                $no++;
            }
            ?>
        </tbody>
    </table>
    <?php
} elseif ($jenis == 'peminjaman') {
    ?>
    <table border="1">
        <thead>
            <tr style="background-color: #d9d9d9; font-weight: bold;">
                <th>No</th>
                <th>Nama Peminjam</th>
                <th>Barang</th>
                <th>Tanggal Pinjam</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $query = mysqli_query($conn, "SELECT * FROM peminjaman");
            while ($d = mysqli_fetch_array($query)) {
                echo "<tr>
                    <td align='center'>{$no}</td>
                    <td>{$d['peminjam']}</td>
                    <td>{$d['barang']}</td>
                    <td align='center'>{$d['tgl_pinjam']}</td>
                    <td align='center'>{$d['status']}</td>
                </tr>";
                $no++;
            }
            ?>
        </tbody>
    </table>
    <?php
} elseif ($jenis == 'penggunaan_atk') {
    ?>
    <table border="1">
        <tr style="background-color:#d9d9d9;font-weight:bold;"><th>No</th><th>Tanggal</th><th>Kode ATK</th><th>Nama ATK</th><th>Jumlah</th><th>Satuan</th><th>Pengguna</th><th>Keperluan</th></tr>
        <?php $no=1; $query=mysqli_query($conn,"SELECT * FROM penggunaan_atk ORDER BY tgl_penggunaan DESC, id DESC"); while($d=mysqli_fetch_assoc($query)): ?>
        <tr><td><?= $no++; ?></td><td><?= $d['tgl_penggunaan']; ?></td><td>'<?= $d['kode_atk']; ?></td><td><?= $d['nama_atk']; ?></td><td><?= $d['jumlah']; ?></td><td><?= $d['satuan']; ?></td><td><?= $d['pengguna']; ?></td><td><?= $d['keperluan']; ?></td></tr>
        <?php endwhile; ?>
    </table>
    <?php
} elseif ($jenis == 'alat_listrik') {
    ?>
    <table border="1">
        <tr style="background-color:#d9d9d9;font-weight:bold;"><th>No</th><th>Kode Alat</th><th>Nama Alat</th><th>Kategori</th><th>Jumlah</th><th>Lokasi</th><th>Kondisi</th></tr>
        <?php $no=1; $query=mysqli_query($conn,"SELECT * FROM alat_listrik ORDER BY id DESC"); while($d=mysqli_fetch_assoc($query)): ?>
        <tr><td><?= $no++; ?></td><td>'<?= $d['kode_alat']; ?></td><td><?= $d['nama_alat']; ?></td><td><?= $d['kategori']; ?></td><td><?= $d['jumlah']; ?></td><td><?= $d['lokasi']; ?></td><td><?= $d['kondisi']; ?></td></tr>
        <?php endwhile; ?>
    </table>
    <?php
} elseif ($jenis == 'penggunaan_alat_listrik') {
    ?>
    <table border="1">
        <tr style="background-color:#d9d9d9;font-weight:bold;"><th>No</th><th>Tanggal</th><th>Kode Alat</th><th>Nama Alat</th><th>Jumlah</th><th>Pengguna</th><th>Keperluan</th><th>Status</th></tr>
        <?php $no=1; $query=mysqli_query($conn,"SELECT * FROM penggunaan_alat_listrik ORDER BY tgl_penggunaan DESC, id DESC"); while($d=mysqli_fetch_assoc($query)): ?>
        <tr><td><?= $no++; ?></td><td><?= $d['tgl_penggunaan']; ?></td><td>'<?= $d['kode_alat']; ?></td><td><?= $d['nama_alat']; ?></td><td><?= $d['jumlah']; ?></td><td><?= $d['pengguna']; ?></td><td><?= $d['keperluan']; ?></td><td><?= $d['status']; ?></td></tr>
        <?php endwhile; ?>
    </table>
    <?php
}
?>