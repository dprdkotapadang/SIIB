# SIIB DPRD Kota Padang - Fitur Tambahan

Fitur baru:
1. Daftar Penggunaan ATK
   - Pilih ATK dari stok.
   - Catat jumlah, pengguna/bagian, keperluan, tanggal.
   - Stok ATK otomatis berkurang.
   - Sistem menolak penggunaan jika stok tidak mencukupi.
2. Daftar Alat Listrik
   - Kode, nama, kategori, jumlah/unit, lokasi, kondisi.
   - Tambah dan hapus alat.
3. Daftar Penggunaan Alat Listrik
   - Pilih alat yang tersedia.
   - Catat jumlah, pengguna, keperluan, tanggal.
   - Status dapat ditandai Selesai.
4. Laporan PDF/Excel untuk ketiga fitur baru.
5. Tabel fitur baru dibuat otomatis oleh index.php jika belum ada.

Instalasi:
- Ekstrak folder ke C:/laragon/www/
- Pastikan koneksi.php menggunakan nama database yang benar.
- Database yang dipakai tetap mengikuti konfigurasi koneksi.php.
- Login: admin / admin123
- Jalankan http://localhost/siib_dprd/
- Jika ingin membuat tabel manual, import tambahan_fitur.sql ke database.

Catatan:
- Fitur tambahan tidak menghapus atau mengubah tabel aset, atk, dan peminjaman lama.
