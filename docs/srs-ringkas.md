# SRS Ringkas — Teras Aksara

## Tujuan
Memudahkan siswa menemukan koleksi dan membantu petugas menjaga catatan stok, anggota, pinjaman, pengembalian, dan denda dalam satu aplikasi web.

## Aktor
- **Petugas (admin):** mengelola buku, kategori, anggota; memproses sirkulasi; membaca laporan.
- **Anggota (siswa):** masuk, mencari koleksi, memeriksa jumlah tersedia.

## Kebutuhan fungsional
1. Sistem mengautentikasi username/password dan membatasi menu berdasarkan role.
2. Petugas melakukan CRUD pada buku, kategori, dan anggota. Penghapusan ditolak jika data punya relasi.
3. Katalog mendukung pencarian judul/penulis dan filter kategori tanpa reload penuh.
4. Peminjaman hanya berhasil bila stok tersedia dan mengurangi stok dalam transaksi database.
5. Pengembalian menyimpan tanggal, mengembalikan stok, dan menghitung denda Rp1.000 per hari setelah tenggat.
6. Laporan menampilkan transaksi pada rentang tanggal dan dapat dicetak.

## Kebutuhan nonfungsional
PHP 8+, MySQL/MariaDB, PDO prepared statements, password_hash/password_verify, session_regenerate_id, role guard, CSRF token di form mutasi, escaping output, tampilan responsif.

## Aturan bisnis
- Stok tidak boleh kurang dari nol.
- Tenggat peminjaman tidak boleh mendahului hari transaksi.
- Transaksi kembali hanya boleh diproses sekali.
- Denda nol bila dikembalikan pada/sebelum tenggat.
- Kategori dengan buku dan anggota dengan riwayat tidak dapat dihapus.

## Di luar cakupan
Pembayaran digital, notifikasi WhatsApp/email, multi-cabang, dan unggah sampul buku.
