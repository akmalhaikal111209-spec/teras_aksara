# Teras Aksara

Aplikasi perpustakaan sekolah berbasis PHP dan MySQL. Admin mengelola buku, kategori, peminjam, peminjaman, pengembalian, dan laporan. Siswa mendaftar memakai nama, email, dan password sendiri; siswa dapat mencari buku, menyimpan favorit, serta membaca atau mengunduh file PDF yang diunggah admin.

## Menjalankan di Laragon

1. Start **Apache** dan **MySQL** di Laragon.
2. Buat/import database `perpustakaan_sekolah` dengan menjalankan `database.sql` lewat phpMyAdmin.
3. Periksa koneksi di `config/database.php`.
4. Buka `http://teras-aksara.test/` atau host lokal Laragon.
5. Saat halaman pertama dibuka, aplikasi menambahkan kolom/tabel yang diperlukan dan mengisi koleksi awal secara otomatis. Backup database sebelum upgrade database lama.
6. Siswa mendaftar menggunakan email, nama lengkap, dan password pilihan sendiri (minimal 8 karakter). Saat belum ada akun admin, buka **Login admin** lalu **Buat akun admin pertama** untuk memilih email, nama lengkap, dan password admin sendiri. Jika database lama memiliki admin yang belum tertaut email, pilih **Atur akun admin lama** untuk menetapkan email dan password pilihanmu satu kali. Setelah akun tertaut, login memeriksa password yang tersimpan; tidak ada password admin bawaan.
7. Siswa memilih **Buat akun siswa**, lalu mengisi nama, email, dan password pribadi. Saat masuk berikutnya, isi email, nama yang sama, dan password yang telah didaftarkan.

## Fitur

- Login siswa dan admin dengan email, nama lengkap, dan password; password siswa disimpan dengan `password_hash`.
- Reset password menggunakan tautan sekali pakai yang dikirim melalui email. `mail()` harus dikonfigurasi pada PHP/Laragon agar pengiriman email aktif.
- CRUD buku dengan kategori, stok, validasi input, unggah sampul JPG/PNG/WebP, dan unggah file bacaan PDF.
- Koleksi awal novel dan buku populer, pencarian judul/penulis/kategori, dan filter kategori.
- Favorit siswa tersimpan per akun. PDF diakses lewat endpoint yang memerlukan login.
- Pendaftaran/pencatatan peminjam, validasi stok, transaksi pinjam-kembali, stok otomatis, dan denda Rp1.000 per hari terlambat.
- Ringkasan dashboard berbeda untuk admin dan siswa; riwayat transaksi bisa dicari dan difilter visual.
- Laporan transaksi per rentang tanggal dan cetak browser.

## File penting

- `database.sql` — skema database untuk instalasi baru.
- `bootstrap.php` — migrasi ringan dan koleksi awal yang idempotent.
- `books.php`, `categories.php`, `members.php`, `loans.php`, `reports.php` — halaman admin.
- `catalog.php`, `favorites.php`, `book_file.php` — fitur siswa.
- `actions/` dan `api/` — penyimpanan data dan permintaan katalog/favorit.
- `assets/style.css`, `assets/app.js` — tampilan responsif dan interaksi.

Jangan unggah file buku yang tidak memiliki izin distribusi. Fitur baca/unduh hanya menayangkan PDF yang dimasukkan oleh admin perpustakaan.
