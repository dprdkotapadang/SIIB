SIIB DPRD KOTA PADANG - FINAL ROLE & APPROVAL WORKFLOW
======================================================

Login:
Atasan   : username atasan    | password admin123
Karyawan : username karyawan  | password karyawan123

HAK AKSES KARYAWAN
- Melihat dashboard, stok ATK, daftar alat listrik.
- Menambah ATK baru dan menambah stok ATK yang sudah ada.
- Menambah data alat listrik.
- Mengajukan penggunaan ATK.
- Mengajukan penggunaan alat listrik.
- Mengajukan peminjaman.
- Tidak dapat mengurangi stok secara manual.
- Tidak dapat menyetujui/menolak pengajuan.
- Tidak dapat menghapus aset/alat.
- Tidak dapat mengembalikan peminjaman.
- Tidak dapat menandai alat listrik selesai.
- Tidak dapat melihat riwayat peminjaman/penggunaan/laporan.

HAK AKSES ATASAN
- Semua akses karyawan.
- Mengelola data aset tetap.
- Melihat seluruh riwayat penggunaan dan peminjaman.
- Melihat notifikasi jumlah pengajuan menunggu.
- Menyetujui/menolak peminjaman.
- Menyetujui/menolak penggunaan ATK.
- Menyetujui/menolak penggunaan alat listrik.
- Mengembalikan peminjaman.
- Menandai penggunaan alat listrik selesai sehingga unit kembali ke stok.
- Menghapus aset dan alat listrik.
- Membuka dan mengekspor laporan PDF/Excel.

ALUR STOK
1. Karyawan mengajukan penggunaan ATK -> stok BELUM berubah.
2. Atasan menyetujui -> stok ATK otomatis berkurang dalam transaksi database.
3. Jika ditolak -> stok tidak berubah.
4. Karyawan mengajukan penggunaan alat listrik -> unit BELUM berkurang.
5. Atasan menyetujui -> unit tersedia otomatis berkurang.
6. Atasan menandai selesai -> unit otomatis kembali ke stok.
7. Jika persetujuan terjadi bersamaan, row locking/transaksi mencegah stok menjadi minus.

PENTING
- File koneksi.php menggunakan database: siib_kota padang
- Jika database kamu memakai nama lain, ubah variabel $db di koneksi.php.
- Jalankan workflow_update.sql pada database proyek jika tabel/kolom workflow belum ada.
