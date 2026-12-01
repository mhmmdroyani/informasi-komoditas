# Mode Grafik

Mode Grafik membandingkan tren bulanan antar tahun untuk jenis lalu lintas dan kategori komoditas yang dipilih.

- Pilihan **Tahun Awal** dan **Tahun Akhir** menentukan rentang tahun yang ditampilkan, termasuk tahun di antaranya.
- Grafik menampilkan Januari sampai Desember dengan garis terpisah untuk setiap tahun.
- Pilihan **Tampilkan** menentukan jumlah komoditas Top 1, 3, 5, atau 10 yang dibandingkan pada grafik batang vertikal berkelompok tahunan dengan sumbu logaritmik. Pemeringkatan mengikuti metrik urutan yang tersimpan di Board Publik, dihitung dari total pada rentang tahun terpilih.
- Pilihan **Semua Data** mempertahankan grafik garis bulanan yang sudah ada.
- Grafik Top membandingkan komoditas yang sama pada setiap tahun terpilih; tahun terakhir berwarna biru dan tahun sebelumnya merah. Nilai nol tidak ditampilkan pada sumbu logaritmik. Setiap grafik Top dapat diunduh sebagai PNG.
- Tahun yang tersedia adalah tahun dengan setidaknya satu periode data terpublikasi.
- Pada mode **Semua Data**, nilai, volume, frekuensi, dan jumlah daerah/negara tujuan ditampilkan sebagai grafik terpisah.
- Bulan tanpa data diisi nol. Volume disetarakan ke kilogram untuk perbandingan.
- Grafik Nilai Komoditas per komoditas selalu menggunakan satuan Juta Rp pada tooltip dan sumbu Y. Skala tetap linear, sehingga perubahan satuan tidak mengubah perbandingan tinggi antar nilai.

## Pengujian

Jalankan pengujian unit tanpa koneksi database:

```powershell
php tests\annual_comparison_test.php
```

Pemeriksaan manual pada aplikasi:

1. Buka **Mode Grafik**, pilih **Semua Data**, lalu pilih beberapa tahun.
2. Pastikan sumbu mendatar berisi Januari–Desember dan legenda membedakan tiap tahun.
3. Pilih Top 1, 3, 5, dan 10; pastikan grafik vertikal berkelompok menampilkan paling banyak sejumlah komoditas tersebut, memakai sumbu logaritmik, dan memuat metrik frekuensi, volume, serta nilai.
4. Pastikan tahun terbaru berwarna biru, tahun sebelumnya merah, dan unduhan masing-masing grafik menghasilkan PNG.
5. Pastikan tahun tanpa data di antara tahun awal dan akhir tetap muncul sebagai garis nol pada pilihan **Semua Data**.
6. Ubah jenis lalu lintas atau kategori, lalu pastikan pilihan tahun dan grafik mengikuti data terpublikasi untuk pilihan tersebut.
7. Kembali ke Board Publik dan pastikan filter periode bulanan tetap berfungsi.
