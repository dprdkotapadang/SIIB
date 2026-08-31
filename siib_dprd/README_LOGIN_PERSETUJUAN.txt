FITUR LOGIN & PERSETUJUAN PEMINJAMAN

Akun demo:
1. Atasan: username atasan | password admin123
2. Karyawan: username karyawan | password karyawan123

Alur:
- Karyawan login -> membuat pengajuan peminjaman -> status Menunggu Persetujuan.
- Atasan login -> menu Persetujuan Peminjaman menampilkan badge jumlah pengajuan -> Setujui/Tolak.
- Jika disetujui, status menjadi Sedang Dipinjam. Jika ditolak, status menjadi Ditolak.
- Hanya peminjaman yang disetujui yang bisa dikembalikan.

Database:
- Fitur otomatis membuat tabel pengguna dan kolom persetujuan pada tabel peminjaman.
- Jika ingin menjalankan manual, import login_persetujuan.sql ke database aplikasi.
