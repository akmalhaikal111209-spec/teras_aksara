# Rencana Uji Blackbox

Isi hasil aktual dan Pass/Fail setelah menjalankan aplikasi lokal. Jangan mengubah rencana ini menjadi klaim pengujian sebelum skenario benar-benar dicoba.

| No | Modul | Aksi uji | Hasil diharapkan | Aktual/status |
|---|---|---|---|---|
| 1 | Login | Password salah | Login ditolak; pesan tampil | ____ |
| 2 | Session | Buka dashboard tanpa login | Redirect ke login | ____ |
| 3 | Role | Anggota buka halaman admin | HTTP 403 / akses ditolak | ____ |
| 4 | Katalog | Cari kata judul/penulis dan pilih kategori | Hasil sesuai muncul tanpa reload | ____ |
| 5 | Master buku | Buat, ubah, hapus buku tanpa riwayat | Perubahan tersimpan | ____ |
| 6 | Proteksi relasi | Hapus buku yang telah dipinjam | Ditolak | ____ |
| 7 | Peminjaman | Pinjam saat stok habis | Ditolak; stok tidak berubah | ____ |
| 8 | Peminjaman | Pinjam saat stok tersedia | Transaksi tercatat; stok -1 | ____ |
| 9 | Pengembalian | Kembalikan dua hari terlambat | Denda Rp2.000; stok +1 | ____ |
| 10 | Laporan | Filter tanggal | Hanya transaksi dalam periode | ____ |
| 11 | Validasi | Kirim field wajib kosong | Form menahan submit | ____ |
