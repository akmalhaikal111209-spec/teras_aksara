# Alur dan Wireframe Teras Aksara

## Flowchart login dan navigasi
```mermaid
flowchart TD
 A[Mulai] --> B[Form login]
 B --> C{Kredensial benar?}
 C -- Tidak --> D[Pesan kesalahan]
 D --> B
 C -- Ya --> E{Role}
 E -- Admin --> F[Dashboard dan menu petugas]
 E -- Anggota --> G[Katalog dan dashboard]
 F --> H[Keluar]
 G --> H
 H --> I[Sesi dihapus]
```

## Flowchart pinjam/kembali
```mermaid
flowchart TD
 A[Pilih anggota, buku, tenggat] --> B{Input valid?}
 B -- Tidak --> C[Tampilkan validasi]
 B -- Ya --> D[Mulai transaksi DB dan kunci stok]
 D --> E{Stok tersedia?}
 E -- Tidak --> F[Rollback dan beri pesan]
 E -- Ya --> G[Kurangi stok dan simpan pinjaman]
 G --> H[Commit]
 H --> I[Pengembalian: hitung terlambat x Rp1.000]
 I --> J[Simpan tanggal+denda; stok bertambah]
```

## Wireframe teks
- **Login:** logo Teras Aksara, kalimat sambutan, username, password, tombol “Masuk”.
- **Ringkasan:** tiga kartu (judul, eksemplar tersedia, pinjaman aktif), pengantar singkat, tombol “Cari bacaan di rak”.
- **Katalog:** pencarian, filter kategori, kartu berisi judul, penulis, kategori, rak, jumlah tersedia.
- **Master buku:** form satu baris tiga kolom, tabel koleksi, aksi ubah/hapus. Tautan menuju kategori dan anggota.
- **Transaksi:** form anggota+buku+tenggat, tabel aktivitas, aksi kembali.
- **Laporan:** rentang tanggal, tombol filter/cetak, tabel transaksi dan denda.
