<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? 'karyawan';
$is_atasan = ($role === 'atasan');

// Fungsi Notifikasi Flash Message
function set_flash($message, $type = 'success') {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

// Pastikan tabel fitur tambahan tersedia.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS alat_listrik (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_alat VARCHAR(50) NOT NULL UNIQUE,
    nama_alat VARCHAR(150) NOT NULL,
    kategori VARCHAR(100) NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    lokasi VARCHAR(150) NOT NULL,
    kondisi VARCHAR(50) NOT NULL DEFAULT 'Baik',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS penggunaan_atk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_atk VARCHAR(50) NOT NULL,
    nama_atk VARCHAR(150) NOT NULL,
    jumlah INT NOT NULL,
    satuan VARCHAR(50) NOT NULL,
    pengguna VARCHAR(150) NOT NULL,
    keperluan VARCHAR(255) NOT NULL,
    tgl_penggunaan DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS penggunaan_alat_listrik (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_alat VARCHAR(50) NOT NULL,
    nama_alat VARCHAR(150) NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    pengguna VARCHAR(150) NOT NULL,
    keperluan VARCHAR(255) NOT NULL,
    tgl_penggunaan DATE NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Sedang Digunakan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Kolom persetujuan untuk semua pengajuan penggunaan. Stok TIDAK berubah saat karyawan mengajukan.
foreach ([
    ['penggunaan_atk','approval_status',"ENUM('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan'"],
    ['penggunaan_atk','approved_by','INT NULL'],
    ['penggunaan_atk','approved_at','DATETIME NULL'],
    ['penggunaan_atk','catatan_persetujuan','VARCHAR(255) NULL'],
    ['penggunaan_alat_listrik','approval_status',"ENUM('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan'"],
    ['penggunaan_alat_listrik','approved_by','INT NULL'],
    ['penggunaan_alat_listrik','approved_at','DATETIME NULL'],
    ['penggunaan_alat_listrik','catatan_persetujuan','VARCHAR(255) NULL']
] as $c) {
    $col = mysqli_query($conn, "SHOW COLUMNS FROM {$c[0]} LIKE '{$c[1]}'");
    if ($col && mysqli_num_rows($col) === 0) mysqli_query($conn, "ALTER TABLE {$c[0]} ADD COLUMN {$c[1]} {$c[2]}");
}


// Login pengguna dan workflow persetujuan peminjaman.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL, username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, role ENUM('atasan','karyawan') NOT NULL DEFAULT 'karyawan',
    jabatan VARCHAR(150) DEFAULT NULL, aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
mysqli_query($conn, "INSERT IGNORE INTO pengguna (nama,username,password,role,jabatan) VALUES
('Administrator / Atasan','atasan','\$2y\$12\$mcG2eMpEzVM5IRIeWma9XeETgqQwxXqKhWowse2UtSXjShwAAGz5m','atasan','Pimpinan / Atasan'),
('Karyawan','karyawan','\$2y\$12\$Ig3UG.S5XijKu3O2uA6iJuEJ6wVjosyeFDQWmOolJh4AyWFP3snTq','karyawan','Staf')");

// Tambahkan kolom approval tanpa merusak tabel peminjaman yang sudah ada.
$col = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'approval_status'");
if (mysqli_num_rows($col) === 0) mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN approval_status ENUM('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan'");
$col = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'approved_by'");
if (mysqli_num_rows($col) === 0) mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN approved_by INT NULL");
$col = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'approved_at'");
if (mysqli_num_rows($col) === 0) mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN approved_at DATETIME NULL");
$col = mysqli_query($conn, "SHOW COLUMNS FROM peminjaman LIKE 'catatan_persetujuan'");
if (mysqli_num_rows($col) === 0) mysqli_query($conn, "ALTER TABLE peminjaman ADD COLUMN catatan_persetujuan VARCHAR(255) NULL");
// Data lama boleh tetap dianggap selesai. Pengajuan baru dari karyawan selalu menunggu persetujuan.

// 1. PROSES FORM (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    // Tambah Aset Tetap - ATASAN SAJA
    if ($aksi === 'tambah_aset') {
        if (!$is_atasan) { set_flash('Hanya atasan yang dapat menambah data aset tetap.', 'danger'); header('Location:index.php?page=aset'); exit(); }
        $kode     = trim($_POST['kode']);
        $nama     = trim($_POST['nama']);
        $spek     = trim($_POST['spek']);
        $kategori = trim($_POST['kategori']);
        $kondisi  = trim($_POST['kondisi']);
        $lokasi   = trim($_POST['lokasi']);

        $stmt = mysqli_prepare($conn, "INSERT INTO aset (kode_aset, nama_barang, spesifikasi, kategori, kondisi, lokasi) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssss", $kode, $nama, $spek, $kategori, $kondisi, $lokasi);
        
        if (mysqli_stmt_execute($stmt)) {
            set_flash("Aset baru berhasil ditambahkan!");
        } else {
            set_flash("Gagal menambahkan aset: " . mysqli_error($conn), "danger");
        }
        mysqli_stmt_close($stmt);
        header("Location: index.php?page=aset");
        exit();
    }

    // Tambah Stok ATK
    if ($aksi === 'tambah_atk') {
        $kode   = trim($_POST['kode_atk']);
        $nama   = trim($_POST['nama_atk']);
        $stok   = (int)$_POST['stok'];
        $satuan = trim($_POST['satuan']);
        $status = ($stok <= 0) ? 'Habis' : (($stok <= 5) ? 'Menipis' : 'Aman');

        $stmt = mysqli_prepare($conn, "INSERT INTO atk (kode_atk, nama_atk, stok, satuan, status) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssiss", $kode, $nama, $stok, $satuan, $status);
        
        if (mysqli_stmt_execute($stmt)) {
            set_flash("Data ATK berhasil ditambahkan!");
        } else {
            set_flash("Gagal menambahkan ATK!", "danger");
        }
        mysqli_stmt_close($stmt);
        header("Location: index.php?page=atk");
        exit();
    }

    // Tambah stok ATK ke item yang sudah ada. Karyawan boleh menambah, tidak boleh mengurangi.
    if ($aksi === 'tambah_stok_atk') {
        $kode = trim($_POST['kode_atk_stok'] ?? '');
        $tambahan = (int)($_POST['jumlah_tambahan'] ?? 0);
        if ($kode === '' || $tambahan <= 0) {
            set_flash('Kode ATK dan jumlah tambahan wajib diisi.', 'danger');
        } else {
            $stmt = mysqli_prepare($conn, "SELECT stok, satuan FROM atk WHERE kode_atk=? FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 's', $kode);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$row) {
                set_flash('ATK tidak ditemukan.', 'danger');
            } else {
                $stok_baru = (int)$row['stok'] + $tambahan;
                $status_baru = $stok_baru <= 0 ? 'Habis' : ($stok_baru <= 5 ? 'Menipis' : 'Aman');
                $stmt = mysqli_prepare($conn, "UPDATE atk SET stok=?, status=? WHERE kode_atk=?");
                mysqli_stmt_bind_param($stmt, 'iss', $stok_baru, $status_baru, $kode);
                if (mysqli_stmt_execute($stmt)) set_flash("Stok ATK berhasil ditambah {$tambahan} {$row['satuan']}.");
                else set_flash('Gagal menambah stok ATK.', 'danger');
                mysqli_stmt_close($stmt);
            }
        }
        header('Location:index.php?page=atk'); exit();
    }

    // Tambah Peminjaman: karyawan selalu menunggu persetujuan atasan.
    if ($aksi === 'tambah_peminjaman') {
        $peminjam   = $is_atasan ? trim($_POST['peminjam']) : ($_SESSION['nama'] ?? $_SESSION['username']);
        $barang     = trim($_POST['barang']);
        $tgl_pinjam = $_POST['tgl_pinjam'];
        $approval   = $is_atasan ? 'Disetujui' : 'Menunggu Persetujuan';
        $status     = $is_atasan ? 'Sedang Dipinjam' : 'Menunggu Persetujuan';
        $approved_by = $is_atasan ? (int)$_SESSION['user_id'] : null;

        $stmt = mysqli_prepare($conn, "INSERT INTO peminjaman (peminjam, barang, tgl_pinjam, status, approval_status, approved_by, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $approved_at = $is_atasan ? date('Y-m-d H:i:s') : null;
        mysqli_stmt_bind_param($stmt, "sssssis", $peminjam, $barang, $tgl_pinjam, $status, $approval, $approved_by, $approved_at);
        if (mysqli_stmt_execute($stmt)) {
            set_flash($is_atasan ? "Peminjaman langsung disetujui." : "Peminjaman berhasil diajukan. Menunggu persetujuan atasan.");
        } else {
            set_flash("Gagal mencatat peminjaman: " . mysqli_error($conn), "danger");
        }
        mysqli_stmt_close($stmt);
        header("Location: index.php?page=peminjaman");
        exit();
    }

    // Atasan memproses semua jenis pengajuan. Hanya persetujuan yang boleh mengurangi stok.
    if ($aksi === 'proses_persetujuan_penggunaan' && $is_atasan) {
        $jenis=$_POST['jenis']??''; $id=(int)($_POST['id']??0); $keputusan=$_POST['keputusan']??''; $catatan=trim($_POST['catatan']??'');
        if (!in_array($keputusan,['Disetujui','Ditolak'],true) || !in_array($jenis,['atk','alat_listrik'],true)) { set_flash('Data persetujuan tidak valid.','danger'); header('Location:index.php?page=persetujuan'); exit(); }
        mysqli_begin_transaction($conn);
        try {
            if ($jenis==='atk') {
                $stmt=mysqli_prepare($conn,"SELECT * FROM penggunaan_atk WHERE id=? AND approval_status='Menunggu Persetujuan' FOR UPDATE"); mysqli_stmt_bind_param($stmt,'i',$id); mysqli_stmt_execute($stmt); $u=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
                if (!$u) throw new Exception('Pengajuan ATK tidak ditemukan atau sudah diproses.');
                if ($keputusan==='Disetujui') {
                    $stmt=mysqli_prepare($conn,"SELECT stok FROM atk WHERE kode_atk=? FOR UPDATE"); mysqli_stmt_bind_param($stmt,'s',$u['kode_atk']); mysqli_stmt_execute($stmt); $a=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
                    if (!$a || (int)$u['jumlah']>(int)$a['stok']) throw new Exception('Stok ATK tidak mencukupi untuk persetujuan.');
                    $baru=(int)$a['stok']-(int)$u['jumlah']; $st=$baru<=0?'Habis':($baru<=5?'Menipis':'Aman');
                    $stmt=mysqli_prepare($conn,"UPDATE atk SET stok=?,status=? WHERE kode_atk=?"); mysqli_stmt_bind_param($stmt,'iss',$baru,$st,$u['kode_atk']); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
                }
                $stmt=mysqli_prepare($conn,"UPDATE penggunaan_atk SET approval_status=?,approved_by=?,approved_at=NOW(),catatan_persetujuan=? WHERE id=?"); $uid=(int)$_SESSION['user_id']; mysqli_stmt_bind_param($stmt,'sisi',$keputusan,$uid,$catatan,$id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
            } else {
                $stmt=mysqli_prepare($conn,"SELECT * FROM penggunaan_alat_listrik WHERE id=? AND approval_status='Menunggu Persetujuan' FOR UPDATE"); mysqli_stmt_bind_param($stmt,'i',$id); mysqli_stmt_execute($stmt); $u=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
                if (!$u) throw new Exception('Pengajuan alat listrik tidak ditemukan atau sudah diproses.');
                $status=$keputusan==='Disetujui'?'Sedang Digunakan':'Ditolak';
                if ($keputusan==='Disetujui') {
                    $stmt=mysqli_prepare($conn,"SELECT jumlah FROM alat_listrik WHERE kode_alat=? FOR UPDATE"); mysqli_stmt_bind_param($stmt,'s',$u['kode_alat']); mysqli_stmt_execute($stmt); $a=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
                    if (!$a || (int)$u['jumlah']>(int)$a['jumlah']) throw new Exception('Unit alat listrik tidak mencukupi untuk persetujuan.');
                    $baru=(int)$a['jumlah']-(int)$u['jumlah']; $stmt=mysqli_prepare($conn,"UPDATE alat_listrik SET jumlah=? WHERE kode_alat=?"); mysqli_stmt_bind_param($stmt,'is',$baru,$u['kode_alat']); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
                }
                $stmt=mysqli_prepare($conn,"UPDATE penggunaan_alat_listrik SET approval_status=?,status=?,approved_by=?,approved_at=NOW(),catatan_persetujuan=? WHERE id=?"); $uid=(int)$_SESSION['user_id']; mysqli_stmt_bind_param($stmt,'ssisi',$keputusan,$status,$uid,$catatan,$id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn); set_flash($keputusan==='Disetujui'?'Pengajuan disetujui dan stok/unit otomatis diperbarui.':'Pengajuan ditolak.');
        } catch(Throwable $e){mysqli_rollback($conn);set_flash($e->getMessage(),'danger');}
        header('Location:index.php?page=persetujuan'); exit();
    }

    // Atasan menyetujui/menolak pengajuan peminjaman aset.
    if ($aksi === 'proses_persetujuan' && $is_atasan) {
        $id = (int)($_POST['id'] ?? 0);
        $keputusan = $_POST['keputusan'] ?? '';
        $catatan = trim($_POST['catatan'] ?? '');
        if (!in_array($keputusan, ['Disetujui','Ditolak'], true)) {
            set_flash('Keputusan persetujuan tidak valid.', 'danger');
        } else {
            $status = $keputusan === 'Disetujui' ? 'Sedang Dipinjam' : 'Ditolak';
            $stmt = mysqli_prepare($conn, "UPDATE peminjaman SET approval_status=?, status=?, approved_by=?, approved_at=NOW(), catatan_persetujuan=? WHERE id=? AND approval_status='Menunggu Persetujuan'");
            $uid=(int)$_SESSION['user_id'];
            mysqli_stmt_bind_param($stmt, 'ssisi', $keputusan, $status, $uid, $catatan, $id);
            mysqli_stmt_execute($stmt);
            if (mysqli_stmt_affected_rows($stmt)>0) set_flash("Pengajuan berhasil {$keputusan}.");
            else set_flash('Pengajuan tidak ditemukan atau sudah diproses.', 'warning');
            mysqli_stmt_close($stmt);
        }
        header('Location: index.php?page=persetujuan');
        exit();
    }

    // Tambah Alat Listrik
    if ($aksi === 'tambah_alat_listrik') {
        $kode = trim($_POST['kode_alat']);
        $nama = trim($_POST['nama_alat']);
        $kategori = trim($_POST['kategori_alat']);
        $jumlah = max(1, (int)$_POST['jumlah_alat']);
        $lokasi = trim($_POST['lokasi_alat']);
        $kondisi = trim($_POST['kondisi_alat']);

        $stmt = mysqli_prepare($conn, "INSERT INTO alat_listrik (kode_alat, nama_alat, kategori, jumlah, lokasi, kondisi) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssiss", $kode, $nama, $kategori, $jumlah, $lokasi, $kondisi);
        if (mysqli_stmt_execute($stmt)) {
            set_flash("Alat listrik berhasil ditambahkan!");
        } else {
            set_flash("Gagal menambahkan alat listrik: " . mysqli_error($conn), "danger");
        }
        mysqli_stmt_close($stmt);
        header("Location: index.php?page=alat_listrik");
        exit();
    }

    // Ajukan Penggunaan ATK. Stok TIDAK berkurang di sini; hanya atasan yang dapat mengurangi stok saat menyetujui.
    if ($aksi === 'tambah_penggunaan_atk') {
        $kode = trim($_POST['kode_atk_penggunaan']);
        $jumlah = max(1, (int)$_POST['jumlah_penggunaan']);
        $pengguna = $is_atasan ? trim($_POST['pengguna_atk']) : ($_SESSION['nama'] ?? $_SESSION['username']);
        $keperluan = trim($_POST['keperluan_atk']);
        $tgl = $_POST['tgl_penggunaan_atk'];

        $stmt = mysqli_prepare($conn, "SELECT kode_atk, nama_atk, stok, satuan FROM atk WHERE kode_atk = ?");
        mysqli_stmt_bind_param($stmt, "s", $kode);
        mysqli_stmt_execute($stmt);
        $atk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$atk) {
            set_flash("ATK dengan kode tersebut tidak ditemukan.", "danger");
        } elseif ($jumlah > (int)$atk['stok']) {
            set_flash("Jumlah pengajuan melebihi stok saat ini ({$atk['stok']} {$atk['satuan']}).", "danger");
        } else {
            $approval = $is_atasan ? 'Disetujui' : 'Menunggu Persetujuan';
            $stmt = mysqli_prepare($conn, "INSERT INTO penggunaan_atk (kode_atk, nama_atk, jumlah, satuan, pengguna, keperluan, tgl_penggunaan, approval_status, approved_by, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $uid = $is_atasan ? (int)$_SESSION['user_id'] : null;
            $approved_at = $is_atasan ? date('Y-m-d H:i:s') : null;
            mysqli_stmt_bind_param($stmt, "ssisssssis", $atk['kode_atk'], $atk['nama_atk'], $jumlah, $atk['satuan'], $pengguna, $keperluan, $tgl, $approval, $uid, $approved_at);
            if (mysqli_stmt_execute($stmt)) {
                $id_baru = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
                if ($is_atasan) {
                    // Atasan yang memasukkan langsung juga harus melewati validasi stok dan pengurangan.
                    mysqli_begin_transaction($conn);
                    try {
                        $stmt = mysqli_prepare($conn, "SELECT stok FROM atk WHERE kode_atk = ? FOR UPDATE");
                        mysqli_stmt_bind_param($stmt, "s", $kode); mysqli_stmt_execute($stmt);
                        $stok_now = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['stok']; mysqli_stmt_close($stmt);
                        if ($jumlah > $stok_now) throw new Exception('Stok ATK tidak mencukupi.');
                        $stok_baru = $stok_now - $jumlah;
                        $status_baru = $stok_baru <= 0 ? 'Habis' : ($stok_baru <= 5 ? 'Menipis' : 'Aman');
                        $stmt = mysqli_prepare($conn, "UPDATE atk SET stok=?, status=? WHERE kode_atk=?");
                        mysqli_stmt_bind_param($stmt, "iss", $stok_baru, $status_baru, $kode); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
                        mysqli_commit($conn);
                    } catch (Throwable $e) { mysqli_rollback($conn); set_flash($e->getMessage(), 'danger'); header("Location: index.php?page=penggunaan_atk"); exit(); }
                }
                set_flash($is_atasan ? "Penggunaan ATK disetujui dan stok berkurang." : "Penggunaan ATK berhasil diajukan. Menunggu persetujuan atasan.");
            } else {
                mysqli_stmt_close($stmt);
                set_flash("Gagal mengajukan penggunaan ATK: " . mysqli_error($conn), "danger");
            }
        }
        header("Location: index.php?page=penggunaan_atk");
        exit();
    }

    // Ajukan Penggunaan Alat Listrik. Stok/unit berkurang hanya saat disetujui.
    if ($aksi === 'tambah_penggunaan_alat_listrik') {
        $kode = trim($_POST['kode_alat_penggunaan']);
        $jumlah = max(1, (int)$_POST['jumlah_penggunaan_alat']);
        $pengguna = $is_atasan ? trim($_POST['pengguna_alat']) : ($_SESSION['nama'] ?? $_SESSION['username']);
        $keperluan = trim($_POST['keperluan_alat']);
        $tgl = $_POST['tgl_penggunaan_alat'];
        $stmt = mysqli_prepare($conn, "SELECT kode_alat, nama_alat, jumlah FROM alat_listrik WHERE kode_alat = ?");
        mysqli_stmt_bind_param($stmt, "s", $kode); mysqli_stmt_execute($stmt);
        $alat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
        if (!$alat) set_flash("Alat listrik dengan kode tersebut tidak ditemukan.", "danger");
        elseif ($jumlah > (int)$alat['jumlah']) set_flash("Jumlah pengajuan melebihi unit tersedia ({$alat['jumlah']}).", "danger");
        else {
            $approval = $is_atasan ? 'Disetujui' : 'Menunggu Persetujuan';
            $status = $is_atasan ? 'Sedang Digunakan' : 'Menunggu Persetujuan';
            $stmt = mysqli_prepare($conn, "INSERT INTO penggunaan_alat_listrik (kode_alat,nama_alat,jumlah,pengguna,keperluan,tgl_penggunaan,status,approval_status,approved_by,approved_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $uid = $is_atasan ? (int)$_SESSION['user_id'] : null; $approved_at = $is_atasan ? date('Y-m-d H:i:s') : null;
            mysqli_stmt_bind_param($stmt, "ssisssssis", $alat['kode_alat'],$alat['nama_alat'],$jumlah,$pengguna,$keperluan,$tgl,$status,$approval,$uid,$approved_at);
            if (mysqli_stmt_execute($stmt)) { mysqli_stmt_close($stmt);
                if ($is_atasan) {
                    mysqli_begin_transaction($conn);
                    try {
                        $stmt=mysqli_prepare($conn,"SELECT jumlah FROM alat_listrik WHERE kode_alat=? FOR UPDATE"); mysqli_stmt_bind_param($stmt,"s",$kode); mysqli_stmt_execute($stmt); $row=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
                        if (!$row || $jumlah>(int)$row['jumlah']) throw new Exception('Unit alat listrik tidak mencukupi.');
                        $baru=(int)$row['jumlah']-$jumlah; $stmt=mysqli_prepare($conn,"UPDATE alat_listrik SET jumlah=? WHERE kode_alat=?"); mysqli_stmt_bind_param($stmt,"is",$baru,$kode); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); mysqli_commit($conn);
                    } catch(Throwable $e){mysqli_rollback($conn);set_flash($e->getMessage(),'danger');header("Location: index.php?page=penggunaan_alat_listrik");exit();}
                }
                set_flash($is_atasan ? "Penggunaan alat listrik disetujui dan unit tersedia berkurang." : "Penggunaan alat listrik berhasil diajukan. Menunggu persetujuan atasan.");
            } else { mysqli_stmt_close($stmt); set_flash("Gagal mengajukan penggunaan alat listrik: ".mysqli_error($conn),"danger"); }
        }
        header("Location: index.php?page=penggunaan_alat_listrik"); exit();
    }
}

// 2. PROSES AKSI GET (Hapus / Pengembalian)
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    if (!$is_atasan && in_array($action, ['hapus_aset','hapus_alat_listrik','kembali_pinjam','selesai_penggunaan_alat'], true)) {
        set_flash('Aksi tersebut hanya dapat dilakukan oleh atasan.', 'danger');
        header('Location: index.php'); exit();
    }
    if ($action === 'hapus_aset' && isset($_GET['id'])) {
        $id=(int)$_GET['id']; $stmt=mysqli_prepare($conn,"DELETE FROM aset WHERE id=?"); mysqli_stmt_bind_param($stmt,"i",$id);
        set_flash(mysqli_stmt_execute($stmt)?'Aset berhasil dihapus!':'Gagal menghapus aset!','danger'); mysqli_stmt_close($stmt); header('Location:index.php?page=aset'); exit();
    }
    if ($action === 'kembali_pinjam' && isset($_GET['id'])) {
        $id=(int)$_GET['id']; $stmt=mysqli_prepare($conn,"UPDATE peminjaman SET status='Dikembalikan' WHERE id=? AND approval_status='Disetujui'"); mysqli_stmt_bind_param($stmt,"i",$id); mysqli_stmt_execute($stmt);
        set_flash(mysqli_stmt_affected_rows($stmt)>0?'Barang berhasil dikembalikan.':'Peminjaman tidak ditemukan.','success'); mysqli_stmt_close($stmt); header('Location:index.php?page=peminjaman'); exit();
    }
    if ($action === 'hapus_alat_listrik' && isset($_GET['id'])) {
        $id=(int)$_GET['id']; $stmt=mysqli_prepare($conn,"DELETE FROM alat_listrik WHERE id=?"); mysqli_stmt_bind_param($stmt,"i",$id); mysqli_stmt_execute($stmt); set_flash('Data alat listrik berhasil dihapus.'); mysqli_stmt_close($stmt); header('Location:index.php?page=alat_listrik'); exit();
    }
    if ($action === 'selesai_penggunaan_alat' && isset($_GET['id'])) {
        $id=(int)$_GET['id']; mysqli_begin_transaction($conn);
        try {
            $stmt=mysqli_prepare($conn,"SELECT kode_alat,jumlah FROM penggunaan_alat_listrik WHERE id=? AND approval_status='Disetujui' AND status='Sedang Digunakan' FOR UPDATE"); mysqli_stmt_bind_param($stmt,"i",$id); mysqli_stmt_execute($stmt); $u=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
            if (!$u) throw new Exception('Penggunaan tidak ditemukan atau sudah selesai.');
            $stmt=mysqli_prepare($conn,"SELECT jumlah FROM alat_listrik WHERE kode_alat=? FOR UPDATE"); mysqli_stmt_bind_param($stmt,"s",$u['kode_alat']); mysqli_stmt_execute($stmt); $a=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
            if (!$a) throw new Exception('Alat listrik tidak ditemukan.');
            $baru=(int)$a['jumlah']+(int)$u['jumlah']; $stmt=mysqli_prepare($conn,"UPDATE alat_listrik SET jumlah=? WHERE kode_alat=?"); mysqli_stmt_bind_param($stmt,"is",$baru,$u['kode_alat']); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
            $stmt=mysqli_prepare($conn,"UPDATE penggunaan_alat_listrik SET status='Selesai' WHERE id=?"); mysqli_stmt_bind_param($stmt,"i",$id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); mysqli_commit($conn); set_flash('Penggunaan selesai dan unit alat dikembalikan ke stok.');
        } catch(Throwable $e){mysqli_rollback($conn);set_flash($e->getMessage(),'danger');}
        header('Location:index.php?page=penggunaan_alat_listrik'); exit();
    }
}

// 3. STATISTIK DASHBOARD
$total_aset   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM aset"))['total'];
$total_baik   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM aset WHERE kondisi = 'Baik'"))['total'];
$total_rusak  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM aset WHERE kondisi != 'Baik'"))['total'];
$total_pinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status = 'Sedang Dipinjam'"))['total'];
$total_atk   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM atk"))['total'];
$total_alat_listrik = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) as total FROM alat_listrik"))['total'];
$total_penggunaan_atk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM penggunaan_atk"))['total'];
$pending_peminjaman = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE approval_status = 'Menunggu Persetujuan'"))['total'];
$pending_atk = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM penggunaan_atk WHERE approval_status = 'Menunggu Persetujuan'"))['total'];
$pending_alat = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM penggunaan_alat_listrik WHERE approval_status = 'Menunggu Persetujuan'"))['total'];
$pending_persetujuan = $pending_peminjaman + $pending_atk + $pending_alat;
$total_penggunaan_alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM penggunaan_alat_listrik WHERE status = 'Sedang Digunakan'"))['total'];

// 4. GET DATA TABEL
$data_aset       = mysqli_query($conn, "SELECT * FROM aset ORDER BY id DESC");
$data_atk        = mysqli_query($conn, "SELECT * FROM atk ORDER BY id DESC");
$data_peminjaman = $is_atasan ? mysqli_query($conn, "SELECT * FROM peminjaman ORDER BY id DESC") : false;
$data_alat_listrik = mysqli_query($conn, "SELECT * FROM alat_listrik ORDER BY id DESC");
$data_penggunaan_atk = $is_atasan ? mysqli_query($conn, "SELECT * FROM penggunaan_atk ORDER BY id DESC") : false;
$data_penggunaan_alat = $is_atasan ? mysqli_query($conn, "SELECT * FROM penggunaan_alat_listrik ORDER BY id DESC") : false;
$data_persetujuan = $is_atasan ? mysqli_query($conn, "SELECT p.*, u.nama AS nama_pemohon FROM peminjaman p LEFT JOIN pengguna u ON u.nama = p.peminjam OR u.username = p.peminjam WHERE p.approval_status = 'Menunggu Persetujuan' ORDER BY p.id DESC") : false;
$data_persetujuan_atk = $is_atasan ? mysqli_query($conn, "SELECT * FROM penggunaan_atk WHERE approval_status='Menunggu Persetujuan' ORDER BY id DESC") : false;
$data_persetujuan_alat = $is_atasan ? mysqli_query($conn, "SELECT * FROM penggunaan_alat_listrik WHERE approval_status='Menunggu Persetujuan' ORDER BY id DESC") : false;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIIB - DPRD Kota Padang</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">

    <style>
        /* Logo Kota Padang pada header sidebar */
        .sidebar-logo {
            width: 58px;
            height: 58px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .sidebar-brand-text h6 {
            font-size: 1rem;
            line-height: 1.2;
        }

        .sidebar-brand-text small {
            font-size: 0.82rem;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR NAVIGASI -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar p-3 collapse show" id="sidebarMenu">
            <div class="d-flex align-items-center mb-4 px-2">
                <img
                    src="https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEie6pCUNuFaMUxhrpWoG_lQN_k5yLdvi_ZvdcjGqqwnJR8cnyRegHQSQdIkgEmqg4uOEDfwM-QvPeoALqvvIEs_0oXdpbEbzt7spuDMu3ypPUADVDXuyDOntIQBqAK9qTyzcD7DDETudrNV/s600/Kota_Padang.png"
                    alt="Logo Kota Padang"
                    class="sidebar-logo me-2"
                >
                <div class="sidebar-brand-text">
                    <h6 class="fw-bold mb-0 text-white">SIIB DPRD</h6>
                    <small class="text-white-50">Kota Padang</small>
                </div>
            </div>
            <hr class="text-secondary">
            <div class="px-2 mb-3 text-white-50 small"><i class="fa-solid fa-user-shield me-1"></i><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username']); ?> <span class="badge bg-light text-dark ms-1"><?= htmlspecialchars(ucfirst($role)); ?></span></div>
            
            <ul class="nav flex-column" id="menuList">
                <li class="nav-item"><a class="nav-link active" onclick="showPage('dashboard', this)"><i class="fa-solid fa-chart-pie me-2"></i>Dashboard</a></li>
                <?php if($is_atasan): ?>
                <li class="nav-item"><a class="nav-link" onclick="showPage('aset', this)"><i class="fa-solid fa-boxes-stacked me-2"></i>Data Aset Tetap</a></li>
                <?php endif; ?>

                <li class="nav-item flyout-item">
                    <a class="nav-link flyout-toggle" href="javascript:void(0)" onclick="toggleFlyout(this)"><span><i class="fa-solid fa-pen-to-square me-2"></i>Stok ATK</span><i class="fa-solid fa-chevron-right flyout-arrow"></i></a>
                    <div class="flyout-panel">
                        <div class="flyout-title">Stok ATK</div>
                        <a onclick="showPage('atk', this)"><i class="fa-solid fa-list me-2"></i>Daftar Stok</a>
                        <a data-bs-toggle="modal" data-bs-target="#modalTambahATK"><i class="fa-solid fa-plus me-2"></i>Tambah ATK</a>
                        <a data-bs-toggle="modal" data-bs-target="#modalTambahStokATK"><i class="fa-solid fa-box-open me-2"></i>Tambah Stok</a>
                        <a onclick="showPage('penggunaan_atk', this)"><i class="fa-solid fa-file-signature me-2"></i><?= $is_atasan ? 'Riwayat Penggunaan' : 'Ajukan Penggunaan'; ?></a>
                    </div>
                </li>

                <li class="nav-item flyout-item">
                    <a class="nav-link flyout-toggle" href="javascript:void(0)" onclick="toggleFlyout(this)"><span><i class="fa-solid fa-plug-circle-bolt me-2"></i>Alat Listrik</span><i class="fa-solid fa-chevron-right flyout-arrow"></i></a>
                    <div class="flyout-panel">
                        <div class="flyout-title">Alat Listrik</div>
                        <a onclick="showPage('alat_listrik', this)"><i class="fa-solid fa-list me-2"></i>Daftar Alat</a>
                        <a data-bs-toggle="modal" data-bs-target="#modalTambahAlatListrik"><i class="fa-solid fa-plus me-2"></i>Tambah Alat</a>
                        <a onclick="showPage('penggunaan_alat_listrik', this)"><i class="fa-solid fa-bolt me-2"></i><?= $is_atasan ? 'Riwayat Penggunaan' : 'Ajukan Penggunaan'; ?></a>
                    </div>
                </li>

                <li class="nav-item flyout-item">
                    <a class="nav-link flyout-toggle" href="javascript:void(0)" onclick="toggleFlyout(this)"><span><i class="fa-solid fa-hand-holding me-2"></i>Peminjaman</span><i class="fa-solid fa-chevron-right flyout-arrow"></i></a>
                    <div class="flyout-panel">
                        <div class="flyout-title">Peminjaman</div>
                        <a onclick="showPage('peminjaman', this)"><i class="fa-solid fa-plus me-2"></i><?= $is_atasan ? 'Riwayat Peminjaman' : 'Ajukan Peminjaman'; ?></a>
                        <?php if($is_atasan): ?><a onclick="showPage('persetujuan', this)"><i class="fa-solid fa-circle-check me-2"></i>Persetujuan <?php if($pending_persetujuan>0): ?><span class="badge bg-danger ms-1"><?= $pending_persetujuan; ?></span><?php endif; ?></a><?php endif; ?>
                    </div>
                </li>

                <?php if($is_atasan): ?>
                <li class="nav-item"><a class="nav-link" onclick="showPage('persetujuan', this)"><i class="fa-solid fa-circle-check me-2"></i>Persetujuan <?php if($pending_persetujuan>0): ?><span class="badge bg-danger ms-auto"><?= $pending_persetujuan; ?></span><?php endif; ?></a></li>
                <li class="nav-item"><a class="nav-link" onclick="showPage('laporan', this)"><i class="fa-solid fa-file-arrow-down me-2"></i>Laporan</a></li>
                <?php endif; ?>
                <li class="nav-item mt-3 border-top pt-3"><a class="nav-link text-danger" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Keluar</a></li>
            </ul>
        </nav>

        <!-- KONTEN UTAMA -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                <h1 class="h3 fw-bold text-dark" id="pageTitle">Dashboard Overview</h1>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-light text-dark p-2 border"><i class="fa-solid fa-user me-1 text-primary"></i><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username']); ?> · <?= htmlspecialchars(ucfirst($role)); ?><?php if($is_atasan && $pending_persetujuan>0): ?> <span class="badge bg-danger ms-1"><?= $pending_persetujuan; ?></span><?php endif; ?></span>
                </div>
            </div>

            <!-- FLASH NOTIFIKASI -->
            <?php if (isset($_SESSION['flash'])): ?>
                <div class="alert alert-<?= $_SESSION['flash']['type']; ?> alert-dismissible fade show mb-4" role="alert">
                    <?= $_SESSION['flash']['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>

            <!-- TAB 1: DASHBOARD -->
            <div id="page-dashboard" class="page-section">
                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card card-stat bg-white shadow-sm p-3 border-start border-primary border-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Total Aset</div>
                                    <div class="h4 fw-bold mb-0"><?= $total_aset; ?> Unit</div>
                                </div>
                                <div class="bg-primary-subtle text-primary p-3 rounded-circle">
                                    <i class="fa-solid fa-box fa-lg"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card card-stat bg-white shadow-sm p-3 border-start border-success border-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Kondisi Baik</div>
                                    <div class="h4 fw-bold mb-0"><?= $total_baik; ?> Unit</div>
                                </div>
                                <div class="bg-success-subtle text-success p-3 rounded-circle">
                                    <i class="fa-solid fa-circle-check fa-lg"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card card-stat bg-white shadow-sm p-3 border-start border-danger border-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Barang Rusak</div>
                                    <div class="h4 fw-bold mb-0"><?= $total_rusak; ?> Unit</div>
                                </div>
                                <div class="bg-danger-subtle text-danger p-3 rounded-circle">
                                    <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card card-stat bg-white shadow-sm p-3 border-start border-warning border-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Peminjaman Aktif</div>
                                    <div class="h4 fw-bold mb-0"><?= $total_pinjam; ?> Pengajuan</div>
                                </div>
                                <div class="bg-warning-subtle text-warning p-3 rounded-circle">
                                    <i class="fa-solid fa-clock-rotate-left fa-lg"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-3"><div class="card card-stat shadow-sm p-3 border-start border-info border-4"><div class="text-muted small">Jenis ATK</div><div class="h4 fw-bold mb-0"><?= $total_atk; ?></div></div></div>
                    <div class="col-md-3"><div class="card card-stat shadow-sm p-3 border-start border-secondary border-4"><div class="text-muted small">Unit Alat Listrik</div><div class="h4 fw-bold mb-0"><?= $total_alat_listrik; ?></div></div></div>
                    <div class="col-md-3"><div class="card card-stat shadow-sm p-3 border-start border-primary border-4"><div class="text-muted small">Penggunaan ATK</div><div class="h4 fw-bold mb-0"><?= $total_penggunaan_atk; ?> Riwayat</div></div></div>
                    <div class="col-md-3"><div class="card card-stat shadow-sm p-3 border-start border-warning border-4"><div class="text-muted small">Alat Sedang Digunakan</div><div class="h4 fw-bold mb-0"><?= $total_penggunaan_alat; ?> Riwayat</div></div></div>
                </div>

                <div class="alert alert-primary d-flex align-items-center" role="alert">
                    <i class="fa-solid fa-circle-info fa-lg me-2"></i>
                    <div>Selamat datang di <strong>Sistem Informasi Inventaris Barang DPRD Kota Padang</strong>. Gunakan menu navigasi di sebelah kiri untuk mengelola inventaris.</div>
                </div>
            </div>

            <!-- TAB 2: DATA ASET TETAP -->
            <div id="page-aset" class="page-section d-none">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-list me-2 text-primary"></i>Daftar Aset DPRD Padang</h5>
                        <div class="d-flex gap-2">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                                <input type="text" id="searchInput" class="form-control" placeholder="Cari aset..." onkeyup="filterTable('tableAset', 'searchInput')">
                            </div>
                            <button class="btn btn-primary btn-sm rounded-2 text-nowrap" data-bs-toggle="modal" data-bs-target="#modalTambahAset">
                                <i class="fa-solid fa-plus me-1"></i> Tambah Barang
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="tableAset">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Kode Aset</th>
                                        <th>Nama Barang & Spesifikasi</th>
                                        <th>Kategori</th>
                                        <th>Lokasi Penempatan</th>
                                        <th>Kondisi</th>
                                        <th class="text-end pe-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($data_aset) > 0): ?>
                                        <?php while($row = mysqli_fetch_assoc($data_aset)): ?>
                                        <tr>
                                            <td class="ps-3 fw-bold text-primary"><?= htmlspecialchars($row['kode_aset']); ?></td>
                                            <td>
                                                <div class="fw-semibold"><?= htmlspecialchars($row['nama_barang']); ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($row['spesifikasi'] ?: '-'); ?></small>
                                            </td>
                                            <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($row['kategori']); ?></span></td>
                                            <td><?= htmlspecialchars($row['lokasi']); ?></td>
                                            <td>
                                                <?php if($row['kondisi'] === 'Baik'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Baik</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= htmlspecialchars($row['kondisi']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-3">
                                                <button class="btn btn-sm btn-outline-info me-1" onclick="tampilQR('<?= $row['kode_aset']; ?>', '<?= addslashes($row['nama_barang']); ?>')" title="Cetak QR Code"><i class="fa-solid fa-qrcode"></i></button>
                                                <a href="index.php?action=hapus_aset&id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus barang ini?')" title="Hapus"><i class="fa-solid fa-trash"></i></a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center text-muted py-4"><i class="fa-solid fa-circle-exclamation me-1"></i> Data aset tidak ditemukan</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: STOK ATK -->
            <div id="page-atk" class="page-section d-none">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-pen-to-square me-2 text-primary"></i>Manajemen Stok ATK</h5>
                        <div class="d-flex gap-2"><button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahStokATK"><i class="fa-solid fa-box-open me-1"></i> Tambah Stok</button><button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahATK"><i class="fa-solid fa-plus me-1"></i> Tambah ATK</button></div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="tableATK">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Kode ATK</th>
                                        <th>Nama ATK</th>
                                        <th>Stok Tersedia</th>
                                        <th>Satuan</th>
                                        <th>Status Stok</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($data_atk) > 0): ?>
                                        <?php while($row = mysqli_fetch_assoc($data_atk)): ?>
                                        <tr>
                                            <td class="ps-3 fw-bold"><?= htmlspecialchars($row['kode_atk']); ?></td>
                                            <td><?= htmlspecialchars($row['nama_atk']); ?></td>
                                            <td><strong><?= $row['stok']; ?></strong></td>
                                            <td><?= htmlspecialchars($row['satuan']); ?></td>
                                            <td>
                                                <span class="badge <?= $row['status'] === 'Aman' ? 'bg-success' : ($row['status'] === 'Menipis' ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                                    <?= htmlspecialchars($row['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data ATK</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 4: PEMINJAMAN -->
            <div id="page-peminjaman" class="page-section d-none">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-hand-holding me-2 text-primary"></i>Daftar Peminjaman Aset</h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPinjam"><i class="fa-solid fa-plus me-1"></i> Catat Peminjaman</button>
                    </div>
                    <?php if($is_atasan): ?>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Peminjam</th>
                                        <th>Barang Dipinjam</th>
                                        <th>Tgl Pinjam</th>
                                        <th>Persetujuan</th>
                                        <th>Status</th>
                                        <th class="text-end pe-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($data_peminjaman) > 0): ?>
                                        <?php while($row = mysqli_fetch_assoc($data_peminjaman)): ?>
                                        <tr>
                                            <td class="ps-3 fw-semibold"><?= htmlspecialchars($row['peminjam']); ?></td>
                                            <td><?= htmlspecialchars($row['barang']); ?></td>
                                            <td><?= date('d M Y', strtotime($row['tgl_pinjam'])); ?></td>
                                            <td><span class="badge <?= ($row['approval_status'] ?? 'Disetujui') === 'Menunggu Persetujuan' ? 'bg-warning text-dark' : (($row['approval_status'] ?? '') === 'Ditolak' ? 'bg-danger' : 'bg-success'); ?>"><?= htmlspecialchars($row['approval_status'] ?? 'Disetujui'); ?></span></td>
                                            <td>
                                                <span class="badge <?= $row['status'] === 'Sedang Dipinjam' ? 'bg-warning text-dark' : ($row['status']==='Ditolak'?'bg-danger':'bg-success'); ?>">
                                                    <?= htmlspecialchars($row['status']); ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-3">
                                                <?php if(($row['approval_status'] ?? 'Disetujui') === 'Disetujui' && $row['status'] === 'Sedang Dipinjam'): ?>
                                                    <a href="index.php?action=kembali_pinjam&id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Kembalikan barang ini?')"><i class="fa-solid fa-rotate-left me-1"></i> Kembalikan</a>
                                                <?php else: ?>
                                                    <span class="text-muted small"><i class="fa-solid fa-check me-1"></i> Selesai</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan peminjaman</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card-body">
                        <div class="alert alert-info mb-0"><i class="fa-solid fa-circle-info me-2"></i>Gunakan tombol <strong>Catat Peminjaman</strong> untuk mengajukan peminjaman. Riwayat peminjaman hanya dapat dilihat oleh atasan.</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>


            <!-- TAB 5: PENGGUNAAN ATK -->
            <div id="page-penggunaan_atk" class="page-section d-none">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-file-signature me-2 text-primary"></i>Daftar Penggunaan ATK</h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPenggunaanATK"><i class="fa-solid fa-plus me-1"></i> Catat Penggunaan</button>
                    </div>
                    <?php if($is_atasan): ?>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="tablePenggunaanATK">
                                <thead class="table-light"><tr>
                                    <th class="ps-3">Tanggal</th><th>Kode / Nama ATK</th><th>Jumlah</th><th>Pengguna</th><th>Keperluan</th>
                                </tr></thead>
                                <tbody>
                                <?php if(mysqli_num_rows($data_penggunaan_atk) > 0): while($row = mysqli_fetch_assoc($data_penggunaan_atk)): ?>
                                    <tr>
                                        <td class="ps-3"><?= date('d M Y', strtotime($row['tgl_penggunaan'])); ?></td>
                                        <td><strong><?= htmlspecialchars($row['kode_atk']); ?></strong><br><small class="text-muted"><?= htmlspecialchars($row['nama_atk']); ?></small></td>
                                        <td><span class="badge bg-primary-subtle text-primary"><?= (int)$row['jumlah'].' '.htmlspecialchars($row['satuan']); ?></span></td>
                                        <td><?= htmlspecialchars($row['pengguna']); ?></td>
                                        <td><?= htmlspecialchars($row['keperluan']); ?></td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat penggunaan ATK</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card-body">
                        <div class="alert alert-info mb-0"><i class="fa-solid fa-clock me-2"></i>Pengajuan sudah dikirim. Tunggu persetujuan atasan. Riwayat penggunaan tidak ditampilkan untuk karyawan.</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TAB 6: DAFTAR ALAT LISTRIK -->
            <div id="page-alat_listrik" class="page-section d-none">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-plug-circle-bolt me-2 text-warning"></i>Daftar Alat Listrik</h5>
                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahAlatListrik"><i class="fa-solid fa-plus me-1"></i> Tambah Alat</button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="tableAlatListrik">
                                <thead class="table-light"><tr>
                                    <th class="ps-3">Kode</th><th>Nama Alat</th><th>Kategori</th><th>Jumlah</th><th>Lokasi</th><th>Kondisi</th><th class="text-end pe-3">Aksi</th>
                                </tr></thead>
                                <tbody>
                                <?php if(mysqli_num_rows($data_alat_listrik) > 0): while($row = mysqli_fetch_assoc($data_alat_listrik)): ?>
                                    <tr>
                                        <td class="ps-3 fw-bold text-primary"><?= htmlspecialchars($row['kode_alat']); ?></td>
                                        <td><?= htmlspecialchars($row['nama_alat']); ?></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($row['kategori']); ?></span></td>
                                        <td><?= (int)$row['jumlah']; ?> unit</td>
                                        <td><?= htmlspecialchars($row['lokasi']); ?></td>
                                        <td><span class="badge <?= $row['kondisi']==='Baik'?'bg-success':'bg-danger'; ?>"><?= htmlspecialchars($row['kondisi']); ?></span></td>
                                        <td class="text-end pe-3"><a href="index.php?action=hapus_alat_listrik&id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus alat listrik ini?')"><i class="fa-solid fa-trash"></i></a></td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data alat listrik</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 7: PENGGUNAAN ALAT LISTRIK -->
            <div id="page-penggunaan_alat_listrik" class="page-section d-none">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-bolt me-2 text-warning"></i>Daftar Penggunaan Alat Listrik</h5>
                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalPenggunaanAlatListrik"><i class="fa-solid fa-plus me-1"></i> Catat Penggunaan</button>
                    </div>
                    <?php if($is_atasan): ?>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="tablePenggunaanAlat">
                                <thead class="table-light"><tr>
                                    <th class="ps-3">Tanggal</th><th>Kode / Nama Alat</th><th>Jumlah</th><th>Pengguna</th><th>Keperluan</th><th>Status</th><th class="text-end pe-3">Aksi</th>
                                </tr></thead>
                                <tbody>
                                <?php if(mysqli_num_rows($data_penggunaan_alat) > 0): while($row = mysqli_fetch_assoc($data_penggunaan_alat)): ?>
                                    <tr>
                                        <td class="ps-3"><?= date('d M Y', strtotime($row['tgl_penggunaan'])); ?></td>
                                        <td><strong><?= htmlspecialchars($row['kode_alat']); ?></strong><br><small class="text-muted"><?= htmlspecialchars($row['nama_alat']); ?></small></td>
                                        <td><?= (int)$row['jumlah']; ?> unit</td>
                                        <td><?= htmlspecialchars($row['pengguna']); ?></td>
                                        <td><?= htmlspecialchars($row['keperluan']); ?></td>
                                        <td><span class="badge <?= $row['status']==='Selesai'?'bg-success':'bg-warning text-dark'; ?>"><?= htmlspecialchars($row['status']); ?></span></td>
                                        <td class="text-end pe-3">
                                            <?php if($row['status']==='Sedang Digunakan'): ?>
                                                <a href="index.php?action=selesai_penggunaan_alat&id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Tandai penggunaan ini selesai?')"><i class="fa-solid fa-check me-1"></i> Selesai</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat penggunaan alat listrik</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card-body">
                        <div class="alert alert-info mb-0"><i class="fa-solid fa-clock me-2"></i>Pengajuan sudah dikirim. Tunggu persetujuan atasan. Riwayat penggunaan tidak ditampilkan untuk karyawan.</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TAB: PERSETUJUAN (ATASAN) — SEMUA JENIS PERSETUJUAN DIBUNGKUS SATU page-section -->
            <?php if($is_atasan): ?>
            <div id="page-persetujuan" class="page-section d-none">

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-circle-check me-2 text-success"></i>Persetujuan Peminjaman</h5>
                        <span class="badge bg-danger"><?= $pending_persetujuan; ?> menunggu</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light"><tr><th class="ps-3">Pemohon</th><th>Barang</th><th>Tanggal</th><th>Status</th><th class="text-end pe-3">Keputusan</th></tr></thead>
                                <tbody>
                                <?php if(mysqli_num_rows($data_persetujuan)>0): while($row=mysqli_fetch_assoc($data_persetujuan)): ?>
                                    <tr>
                                        <td class="ps-3"><strong><?= htmlspecialchars($row['peminjam']); ?></strong></td>
                                        <td><?= htmlspecialchars($row['barang']); ?></td>
                                        <td><?= date('d M Y', strtotime($row['tgl_pinjam'])); ?></td>
                                        <td><span class="badge bg-warning text-dark">Menunggu Persetujuan</span></td>
                                        <td class="text-end pe-3">
                                            <form method="POST" class="d-inline-flex gap-1 align-items-center">
                                                <input type="hidden" name="aksi" value="proses_persetujuan"><input type="hidden" name="id" value="<?= (int)$row['id']; ?>">
                                                <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan (opsional)" style="width:170px">
                                                <button name="keputusan" value="Disetujui" class="btn btn-sm btn-success" onclick="return confirm('Setujui peminjaman ini?')"><i class="fa-solid fa-check"></i></button>
                                                <button name="keputusan" value="Ditolak" class="btn btn-sm btn-danger" onclick="return confirm('Tolak peminjaman ini?')"><i class="fa-solid fa-xmark"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-5"><i class="fa-solid fa-circle-check fa-2x mb-2"></i><br>Tidak ada pengajuan yang menunggu persetujuan.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 mt-4">
                    <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Persetujuan Penggunaan ATK</h6></div>
                    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Pengguna</th><th>ATK</th><th>Jumlah</th><th>Keperluan</th><th>Aksi</th></tr></thead><tbody>
                    <?php if($data_persetujuan_atk && mysqli_num_rows($data_persetujuan_atk)>0): while($row=mysqli_fetch_assoc($data_persetujuan_atk)): ?>
                    <tr><td><?= htmlspecialchars($row['pengguna']); ?></td><td><?= htmlspecialchars($row['nama_atk']); ?></td><td><?= (int)$row['jumlah'].' '.htmlspecialchars($row['satuan']); ?></td><td><?= htmlspecialchars($row['keperluan']); ?></td><td><form method="POST" class="d-flex gap-1"><input type="hidden" name="aksi" value="proses_persetujuan_penggunaan"><input type="hidden" name="jenis" value="atk"><input type="hidden" name="id" value="<?= (int)$row['id']; ?>"><input name="catatan" class="form-control form-control-sm" placeholder="Catatan" style="width:150px"><button name="keputusan" value="Disetujui" class="btn btn-sm btn-success">✓</button><button name="keputusan" value="Ditolak" class="btn btn-sm btn-danger">✕</button></form></td></tr>
                    <?php endwhile; else: ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengajuan ATK.</td></tr><?php endif; ?>
                    </tbody></table></div></div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 mt-4">
                    <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Persetujuan Penggunaan Alat Listrik</h6></div>
                    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Pengguna</th><th>Alat</th><th>Jumlah</th><th>Keperluan</th><th>Aksi</th></tr></thead><tbody>
                    <?php if($data_persetujuan_alat && mysqli_num_rows($data_persetujuan_alat)>0): while($row=mysqli_fetch_assoc($data_persetujuan_alat)): ?>
                    <tr><td><?= htmlspecialchars($row['pengguna']); ?></td><td><?= htmlspecialchars($row['nama_alat']); ?></td><td><?= (int)$row['jumlah']; ?> unit</td><td><?= htmlspecialchars($row['keperluan']); ?></td><td><form method="POST" class="d-flex gap-1"><input type="hidden" name="aksi" value="proses_persetujuan_penggunaan"><input type="hidden" name="jenis" value="alat_listrik"><input type="hidden" name="id" value="<?= (int)$row['id']; ?>"><input name="catatan" class="form-control form-control-sm" placeholder="Catatan" style="width:150px"><button name="keputusan" value="Disetujui" class="btn btn-sm btn-success">✓</button><button name="keputusan" value="Ditolak" class="btn btn-sm btn-danger">✕</button></form></td></tr>
                    <?php endwhile; else: ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengajuan alat listrik.</td></tr><?php endif; ?>
                    </tbody></table></div></div>
                </div>

            </div>
            <?php endif; ?>

           <?php if($is_atasan): ?>
<!-- TAB 5: LAPORAN -->
<div id="page-laporan" class="page-section d-none">
    <div class="card border-0 shadow-sm rounded-3 p-4">
        <h5 class="fw-bold mb-3"><i class="fa-solid fa-file-arrow-down me-2 text-primary"></i>Cetak Laporan Rekapitulasi</h5>
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Pilih Jenis Laporan</label>
                <!-- Ditambahkan id="jenis_laporan" dan atribut value -->
                <select id="jenis_laporan" class="form-select">
                    <option value="aset">Laporan Rekapitulasi Total Aset Tetap</option>
                    <option value="rusak">Laporan Barang Kondisi Rusak</option>
                    <option value="atk">Laporan Stok ATK</option>
                    <option value="peminjaman">Laporan Riwayat Peminjaman</option>
                    <option value="penggunaan_atk">Laporan Penggunaan ATK</option>
                    <option value="alat_listrik">Laporan Daftar Alat Listrik</option>
                    <option value="penggunaan_alat_listrik">Laporan Penggunaan Alat Listrik</option>
                </select>
            </div>
            <div class="col-md-5">
                <!-- Memanggil fungsi exportData() -->
                <button type="button" class="btn btn-danger me-2" onclick="exportData('pdf')">
                    <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
                </button>
                <button type="button" class="btn btn-success" onclick="exportData('excel')">
                    <i class="fa-solid fa-file-excel me-1"></i> Export Excel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Tambahkan Script ini tepat di bawah div TAB 5 LAPORAN -->
<script>
function exportData(type) {
    const jenis = document.getElementById('jenis_laporan').value;
    if (type === 'excel') {
        window.open('export_excel.php?jenis_laporan=' + jenis, '_blank');
    } else if (type === 'pdf') {
        window.open('export_pdf.php?jenis_laporan=' + jenis, '_blank');
    }
}
</script>

<?php endif; ?>

<!-- MODAL 1: TAMBAH ASET TETAP -->
<div class="modal fade" id="modalTambahAset" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="index.php" method="POST">
                <input type="hidden" name="aksi" value="tambah_aset">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Inventaris Aset</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kode Aset</label>
                        <input type="text" name="kode" class="form-control" placeholder="Contoh: INV-ELEK-003" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Barang</label>
                        <input type="text" name="nama" class="form-control" placeholder="Contoh: AC Sharp 1.5 PK" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Spesifikasi</label>
                        <input type="text" name="spek" class="form-control" placeholder="Contoh: Inverter / Putih">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Kategori</label>
                            <select name="kategori" class="form-select">
                                <option value="Elektronik">Elektronik</option>
                                <option value="Mebel">Mebel</option>
                                <option value="Kendaraan">Kendaraan</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Kondisi</label>
                            <select name="kondisi" class="form-select">
                                <option value="Baik">Baik</option>
                                <option value="Rusak Ringan">Rusak Ringan</option>
                                <option value="Rusak Berat">Rusak Berat</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Lokasi Penempatan</label>
                        <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Ruang Komisi I" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: TAMBAH STOK ATK -->
<div class="modal fade" id="modalTambahATK" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="index.php" method="POST">
                <input type="hidden" name="aksi" value="tambah_atk">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Stok ATK</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kode ATK</label>
                        <input type="text" name="kode_atk" class="form-control" placeholder="Contoh: ATK-004" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama ATK</label>
                        <input type="text" name="nama_atk" class="form-control" placeholder="Contoh: Spidol Boardmarker Hitam" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Jumlah Stok</label>
                            <input type="number" name="stok" class="form-control" min="0" value="10" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Satuan</label>
                            <input type="text" name="satuan" class="form-control" placeholder="Box / Pcs / Rim" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan ATK</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: TAMBAH STOK ATK -->
<div class="modal fade" id="modalTambahStokATK" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah_stok_atk">
                <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Stok ATK</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-semibold">Pilih ATK</label><select name="kode_atk_stok" class="form-select" required><option value="">-- Pilih ATK --</option><?php $stok_opts=mysqli_query($conn,"SELECT kode_atk,nama_atk,stok,satuan FROM atk ORDER BY nama_atk"); while($a=mysqli_fetch_assoc($stok_opts)): ?><option value="<?= htmlspecialchars($a['kode_atk']); ?>"><?= htmlspecialchars($a['kode_atk'].' - '.$a['nama_atk'].' (stok '.$a['stok'].' '.$a['satuan'].')'); ?></option><?php endwhile; ?></select></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Jumlah Tambahan</label><input type="number" name="jumlah_tambahan" class="form-control" min="1" required></div>
                    <div class="alert alert-info small mb-0"><i class="fa-solid fa-circle-info me-1"></i>Penambahan stok diperbolehkan. Pengurangan stok hanya dilakukan otomatis setelah pengajuan penggunaan disetujui atasan.</div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success">Tambah Stok</button></div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 3: CATAT PEMINJAMAN -->
<div class="modal fade" id="modalTambahPinjam" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="index.php" method="POST">
                <input type="hidden" name="aksi" value="tambah_peminjaman">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Catat Peminjaman Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if($is_atasan): ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Peminjam & Divisi</label>
                        <input type="text" name="peminjam" class="form-control" placeholder="Contoh: Andi (Bag. Protokol)" required>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info py-2"><i class="fa-solid fa-user me-1"></i>Peminjam: <strong><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username']); ?></strong><br><small>Pengajuan akan masuk ke atasan untuk disetujui.</small></div>
                    <input type="hidden" name="peminjam" value="<?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username'], ENT_QUOTES); ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Barang yang Dipinjam</label>
                        <input type="text" name="barang" class="form-control" placeholder="Contoh: Proyektor Epson" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal Pinjam</label>
                        <input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Peminjaman</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- MODAL 4: TAMBAH ALAT LISTRIK -->
<div class="modal fade" id="modalTambahAlatListrik" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="index.php" method="POST">
                <input type="hidden" name="aksi" value="tambah_alat_listrik">
                <div class="modal-header"><h5 class="modal-title fw-bold">Tambah Alat Listrik</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label fw-semibold">Kode Alat</label><input type="text" name="kode_alat" class="form-control" placeholder="Contoh: LST-001" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Nama Alat</label><input type="text" name="nama_alat" class="form-control" placeholder="Contoh: Bor Tangan" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Kategori</label><select name="kategori_alat" class="form-select"><option>Peralatan Listrik</option><option>Peralatan Elektronik</option><option>Peralatan Teknik</option></select></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label fw-semibold">Jumlah/Unit</label><input type="number" name="jumlah_alat" class="form-control" min="1" value="1" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label fw-semibold">Kondisi</label><select name="kondisi_alat" class="form-select"><option>Baik</option><option>Rusak Ringan</option><option>Rusak Berat</option></select></div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-semibold">Lokasi</label><input type="text" name="lokasi_alat" class="form-control" placeholder="Contoh: Gudang Bagian Umum" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning">Simpan Alat</button></div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 5: PENGGUNAAN ATK -->
<div class="modal fade" id="modalPenggunaanATK" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="index.php" method="POST">
                <input type="hidden" name="aksi" value="tambah_penggunaan_atk">
                <div class="modal-header"><h5 class="modal-title fw-bold">Catat Penggunaan ATK</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="form-grid-2">
                    <div class="mb-3"><label class="form-label fw-semibold">Kode ATK</label>
                        <select name="kode_atk_penggunaan" class="form-select" required>
                            <option value="">-- Pilih ATK --</option>
                            <?php
                            $opsi_atk = mysqli_query($conn, "SELECT kode_atk, nama_atk, stok, satuan FROM atk ORDER BY nama_atk");
                            while($a = mysqli_fetch_assoc($opsi_atk)): ?>
                                <option value="<?= htmlspecialchars($a['kode_atk']); ?>"><?= htmlspecialchars($a['kode_atk'].' - '.$a['nama_atk'].' (stok '.$a['stok'].' '.$a['satuan'].')'); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label fw-semibold">Jumlah Digunakan</label><input type="number" name="jumlah_penggunaan" class="form-control" min="1" value="1" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Pengguna / Bagian</label><?php if($is_atasan): ?><input type="text" name="pengguna_atk" class="form-control" placeholder="Contoh: Bagian Umum" required><?php else: ?><input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username']); ?>" readonly><?php endif; ?></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Keperluan</label><input type="text" name="keperluan_atk" class="form-control" placeholder="Contoh: Rapat komisi" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Tanggal Penggunaan</label><input type="date" name="tgl_penggunaan_atk" class="form-control" value="<?= date('Y-m-d'); ?>" required></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Ajukan Penggunaan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 6: PENGGUNAAN ALAT LISTRIK -->
<div class="modal fade" id="modalPenggunaanAlatListrik" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="index.php" method="POST">
                <input type="hidden" name="aksi" value="tambah_penggunaan_alat_listrik">
                <div class="modal-header"><h5 class="modal-title fw-bold">Catat Penggunaan Alat Listrik</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="form-grid-2">
                    <div class="mb-3"><label class="form-label fw-semibold">Alat Listrik</label>
                        <select name="kode_alat_penggunaan" class="form-select" required>
                            <option value="">-- Pilih Alat --</option>
                            <?php
                            $opsi_alat = mysqli_query($conn, "SELECT kode_alat, nama_alat, jumlah FROM alat_listrik WHERE kondisi != 'Rusak Berat' ORDER BY nama_alat");
                            while($a = mysqli_fetch_assoc($opsi_alat)): ?>
                                <option value="<?= htmlspecialchars($a['kode_alat']); ?>"><?= htmlspecialchars($a['kode_alat'].' - '.$a['nama_alat'].' ('.$a['jumlah'].' unit)'); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label fw-semibold">Jumlah Digunakan</label><input type="number" name="jumlah_penggunaan_alat" class="form-control" min="1" value="1" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Pengguna / Bagian</label><?php if($is_atasan): ?><input type="text" name="pengguna_alat" class="form-control" placeholder="Contoh: Bagian Protokol" required><?php else: ?><input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username']); ?>" readonly><?php endif; ?></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Keperluan</label><input type="text" name="keperluan_alat" class="form-control" placeholder="Contoh: Persiapan acara" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Tanggal Penggunaan</label><input type="date" name="tgl_penggunaan_alat" class="form-control" value="<?= date('Y-m-d'); ?>" required></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning">Ajukan Penggunaan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 4: CETAK QR CODE LABEL -->
<div class="modal fade" id="modalQR" tabindex="-1">
    <div class="modal-dialog modal-sm text-center">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold" id="qrTitle">Cetak Label QR</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <img id="qrImage" src="" alt="QR Code" class="img-fluid mb-2 border p-2 rounded">
                <div id="qrCodeText" class="fw-bold text-primary"></div>
            </div>
            <div class="modal-footer justify-content-center py-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i> Cetak Label</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function toggleFlyout(el) {
        const item = el.closest('.flyout-item');
        document.querySelectorAll('.flyout-item.open').forEach(x => { if (x !== item) x.classList.remove('open'); });
        item.classList.toggle('open');
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.flyout-item')) document.querySelectorAll('.flyout-item.open').forEach(x => x.classList.remove('open'));
    });

    // NAVIGASI SPAN TAB DENGAN URL STATE PERSISTENCE
    function showPage(pageId, element) {
        document.querySelectorAll('#menuList .nav-link').forEach(nav => nav.classList.remove('active'));
        
        if(element) {
            element.classList.add('active');
        } else {
            const activeNav = Array.from(document.querySelectorAll('#menuList .nav-link'))
                                   .find(a => a.getAttribute('onclick').includes(pageId));
            if(activeNav) activeNav.classList.add('active');
        }

        document.querySelectorAll('.page-section').forEach(page => page.classList.add('d-none'));
        const target = document.getElementById('page-' + pageId);
        if (!target) { pageId = 'dashboard'; document.getElementById('page-dashboard').classList.remove('d-none'); } else { target.classList.remove('d-none'); }
        document.querySelectorAll('.flyout-item.open').forEach(x => x.classList.remove('open'));

        const titles = {
            'dashboard': 'Dashboard Overview',
            'aset': 'Data Aset Tetap DPRD Padang',
            'atk': 'Manajemen Stok ATK',
            'penggunaan_atk': 'Daftar Penggunaan ATK',
            'alat_listrik': 'Daftar Alat Listrik',
            'penggunaan_alat_listrik': 'Daftar Penggunaan Alat Listrik',
            'peminjaman': 'Peminjaman Aset',
            'persetujuan': 'Persetujuan Peminjaman',
            'laporan': 'Laporan & Rekapitulasi'
        };
        document.getElementById('pageTitle').innerText = titles[pageId] || 'Dashboard Overview';

        // Update URL tanpa reload halaman
        window.history.replaceState(null, null, '?page=' + pageId);
    }

    // SEARCH FILTER UNTUK TABEL
    function filterTable(tableId, inputId) {
        const keyword = document.getElementById(inputId).value.toLowerCase();
        const rows = document.querySelectorAll(`#${tableId} tbody tr`);
        
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    }

    // TAMPILKAN MODAL QR CODE
    function tampilQR(kode, nama) {
        document.getElementById('qrTitle').innerText = nama;
        document.getElementById('qrCodeText').innerText = kode;
        document.getElementById('qrImage').src = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=${encodeURIComponent(kode)}`;

        const modalQR = new bootstrap.Modal(document.getElementById('modalQR'));
        modalQR.show();
    }

    // AMBIL PARAMETER URL SAAT REFRESH HALAMAN
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const currentPage = urlParams.get('page') || 'dashboard';
        showPage(currentPage, null);
    });
</script>
</body>
</html>