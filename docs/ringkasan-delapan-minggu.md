# Teras Aksara — Paket Capstone 8 Minggu

## Identitas proyek
Nama: ____________________ · NIS/NISN: ____________________ · Kelas: XI PPLG 1

## Minggu 1 — Analisis kebutuhan
**Masalah:** siswa sulit mengetahui buku yang tersedia sebelum datang ke rak; pencatatan pinjam-kembali manual menyulitkan petugas merekap stok dan keterlambatan.
**Aktor:** petugas perpustakaan (admin) dan anggota (siswa).
**SRS ringkas:** login berbasis peran; katalog live search/filter; master buku, kategori, anggota; transaksi pinjam/kembali; stok terkunci dan terbarui; denda Rp1.000 per hari; laporan rentang tanggal dan cetak.
**Batasan:** bukan sistem multi-cabang; pembayaran denda dicatat sebagai nilai, bukan gerbang pembayaran; laporan memakai cetak browser.

## Minggu 2 — Desain sistem
**Arsitektur:** browser HTML/CSS/JS → PHP native/PDO → MySQL.
**ERD:** categories 1:N books; books 1:N loans; users 1:N loans.
**Flow pinjam:** petugas pilih anggota+buku+tenggat → validasi → transaksi DB mengurangi stok hanya jika tersedia → simpan transaksi.
**Flow kembali:** pilih transaksi aktif → hitung hari terlambat → simpan tanggal kembali+denda → stok bertambah.
**Wireframe:** login bersih; dashboard ringkasan; katalog kartu dengan filter; transaksi form + riwayat; laporan tanggal + tabel cetak.

## Minggu 3 — Fondasi
Skema SQL 4 tabel, koneksi PDO, password_hash/password_verify, session, role guard, token CSRF transaksi. Akun demo dibuat sekali melalui setup.php; hapus berkas setup setelah dipakai.

## Minggu 4 — Master data
CRUD buku mencakup tambah, daftar, ubah, dan hapus dengan penolakan hapus bila sudah punya riwayat. Kategori dan anggota memiliki modul tambah, daftar, ubah, hapus; penghapusan ditolak bila data masih direferensikan transaksi/buku.

## Minggu 5 — Transaksi dan logika bisnis
Peminjaman memeriksa stok dan mengurangi stok di dalam transaksi SQL. Pengembalian menghitung denda harian dan mengembalikan stok. FK menjaga referensi anggota dan buku.

## Minggu 6 — Interaksi antarmuka
Pencarian katalog mengirim permintaan Fetch API untuk judul/penulis/kategori; hasil disaring tanpa memuat ulang halaman. Form memakai validasi HTML dan JavaScript. Layout menyesuaikan layar kecil.

## Minggu 7 — Pelaporan dan QA
Laporan memfilter tanggal pinjam dan memakai Print CSS. Skenario blackbox pada laporan akhir adalah rencana uji, bukan klaim lulus; jalankan di XAMPP dan isi kolom aktual/status. Uji akses tanpa login dan stok habis menjadi prioritas.

## Minggu 8 — Packaging dan presentasi
Impor database.sql, sesuaikan config/database.php, jalankan setup.php sekali lalu hapus, login admin, demo pencarian, pinjam, kembali, dan cetak laporan. Isi identitas, tangkapan layar, hasil uji, serta catatan progress yang benar-benar dilakukan.

## Pembeda desain
Nama **Teras Aksara** dan bahasa antarmuka dibuat dekat dengan suasana perpustakaan sekolah. Katalog menonjolkan kategori dan lokasi rak agar pengguna dapat langsung menemukan bacaan, sementara ringkasan stok membantu petugas merespons kebutuhan siswa.
