# Penjelasan Proyek PKL: Sistem Informasi Komoditas Karantina

## Ringkasan

**Sistem Informasi Komoditas Karantina** adalah aplikasi web untuk mengelola dan menyajikan data lalu lintas komoditas karantina di Kalimantan Selatan. Aplikasi memisahkan fungsi pengelolaan data oleh administrator dari penyajian informasi pada board publik. Data yang dapat dikelola meliputi komoditas **hewan, ikan, dan tumbuhan**, untuk kegiatan **domestik masuk, domestik keluar, ekspor, dan impor**.

Secara umum, administrator mengimpor atau memasukkan data, memeriksa serta mengelolanya, lalu menentukan data yang dipublikasikan. Board publik menggunakan data yang sudah dipublikasikan untuk menampilkan ringkasan, tabel, dan grafik berdasarkan kategori serta periode.

## Tujuan dan manfaat

- Memusatkan pengelolaan data lalu lintas komoditas karantina dalam satu aplikasi.
- Membantu administrator mengimpor dan memeriksa data sebelum ditayangkan.
- Menyajikan informasi publik yang dapat difilter berdasarkan jenis kegiatan, kategori komoditas, dan periode.
- Membantu pembaca memahami ringkasan dan perubahan data melalui grafik serta perbandingan antar tahun.

## Pengguna dan bagian aplikasi

### 1. Board publik

Halaman utama aplikasi berada di `index.php` dan memuat board dari `embed/board.php`. Pengunjung dapat melihat data yang berstatus publikasi, memilih jenis kegiatan dan kategori, menyaring periode, serta membaca ringkasan dan grafik. Tersedia pula Mode Grafik untuk melihat tren bulanan antar tahun dan halaman grafik khusus komoditas. Board dapat dicetak dalam format A4 landscape.

### 2. Panel administrator

Halaman di folder `admin/` digunakan oleh administrator yang sudah masuk. Dashboard merangkum data menurut jenis kegiatan dan kategori. Fitur pengelolaannya mencakup:

- mengimpor file Excel untuk kategori hewan, ikan, dan tumbuhan;
- menambah, meninjau, mengubah, dan menghapus data;
- mengatur status Draft atau Published;
- menandai periode tanpa data sebagai Nihil;
- mengekspor data;
- mengelola akun dan peran pengguna; dan
- melihat log aktivitas administrator.

Data Draft belum ditampilkan di board publik. Perubahan status publikasi dilakukan dari panel admin, sehingga proses pemeriksaan dapat dipisahkan dari penayangan.

## Alur kerja data

1. Administrator masuk ke panel admin.
2. Administrator memilih jenis kegiatan, kategori, dan periode data.
3. Data dimasukkan melalui formulir atau diimpor dari file Excel.
4. Pada impor, aplikasi mencari kolom yang diperlukan, membaca baris komoditas, membersihkan nilai angka, dan mengelompokkan baris menurut komoditas serta satuan. Frekuensi, volume, dan nilai dijumlahkan; lokasi asal/tujuan yang ditemukan dirangkum.
5. Administrator memeriksa data di halaman Kelola Data dan memperbaiki kesalahan jika diperlukan.
6. Administrator menerbitkan data yang sudah diperiksa. Data terbit kemudian dapat digunakan oleh board publik.
7. Pengunjung memilih filter yang dibutuhkan untuk melihat ringkasan, tabel, atau grafik.

Jika suatu kategori tidak memiliki data pada bulan tertentu, administrator dapat memberi penanda Nihil agar periode tersebut tetap tercatat. Hal ini berbeda dari data komoditas bernilai nol: Nihil merupakan penanda keadaan periode.

## Jenis data yang dikelola

Setiap entri utama berhubungan dengan jenis kegiatan, kategori, nama komoditas, periode, frekuensi, volume, satuan, nilai, serta informasi lokasi yang tersedia. Jenis kegiatan dibagi menjadi:

- **Domestik masuk** — lalu lintas komoditas antarwilayah yang masuk ke Kalimantan Selatan.
- **Domestik keluar** — lalu lintas komoditas antarwilayah yang keluar dari Kalimantan Selatan.
- **Ekspor** — lalu lintas komoditas ke luar negeri.
- **Impor** — lalu lintas komoditas dari luar negeri.

Informasi lokasi yang ditampilkan dapat mencakup daerah asal, daerah tujuan, atau negara tujuan, bergantung pada jenis kegiatannya dan data sumber. Beberapa fitur meringkas nilai dengan skala yang mudah dibaca, misalnya Juta atau Miliar Rupiah, dan menyetarakan volume untuk kebutuhan perbandingan.

## Grafik dan analisis

Board menyediakan grafik komoditas dan Mode Grafik. Mode Grafik membandingkan tren bulanan lintas tahun pada kategori dan jenis kegiatan terpilih. Pilihan rentang tahun dapat mencakup tahun-tahun di antaranya; bulan yang tidak memiliki data pada grafik tren ditampilkan sebagai nol. Pengguna juga dapat memilih tampilan semua data atau sejumlah komoditas teratas berdasarkan metrik yang tersedia. Grafik tertentu dapat diunduh sebagai PNG.

Angka dan grafik merupakan ringkasan berdasarkan data yang tersimpan dan sudah dipublikasikan. Hasilnya bergantung pada kelengkapan, ketepatan periode, nilai, volume, satuan, dan lokasi pada data sumber; grafik bukan pengganti verifikasi terhadap catatan sumber.

## Gambaran teknis

- **Backend:** PHP 8.2 atau lebih baru.
- **Database:** MySQL atau MariaDB, diakses melalui PDO.
- **Antarmuka:** HTML, CSS, dan JavaScript pada halaman PHP.
- **Grafik:** Chart.js untuk visualisasi di halaman aplikasi.
- **Impor spreadsheet:** PhpSpreadsheet.
- **Pembuatan PDF:** Dompdf.
- **Dependensi PHP:** dikelola menggunakan Composer.

Repositori ini menggunakan PHP tanpa framework aplikasi besar. Halaman publik, admin, dan logika pendukung dibagi ke dalam file dan folder berdasarkan fungsi.

## Struktur folder penting

| Lokasi | Peran |
|---|---|
| `index.php` | Entry point untuk board publik. |
| `embed/` | Board publik, variasi tampilan kategori, perbandingan, dan stylesheet terkait. |
| `admin/` | Dashboard admin, login, pengelolaan data, impor Excel, publikasi, akun, log, dan ekspor. |
| `config/` | Koneksi database dan autentikasi. Konfigurasi lokal database disimpan terpisah dari kode yang dibagikan. |
| `includes/` | Logika bersama, termasuk agregasi periode dan komoditas, impor Excel, satuan volume, dan pencatatan aktivitas. |
| `database/` | Skema dan skrip migrasi/pemeliharaan database. Skrip database ditujukan untuk dijalankan melalui CLI. |
| `tests/` | Tes helper dan perbandingan tahunan yang dapat dijalankan tanpa koneksi database. |
| `docs/` | Checklist pengujian, panduan Mode Grafik, dan panduan operasional keamanan. |

## Struktur database secara ringkas

Skema utama menggunakan tabel berikut:

- `ekspor_komoditas` menyimpan entri data komoditas beserta kegiatan, kategori, periode, nilai, volume, lokasi, dan status publikasi.
- `ekspor_settings` menyimpan pengaturan tampilan board menurut jenis kegiatan, kategori, atau periode.
- `admin_users` menyimpan akun admin/pengguna, peran, dan status akun.
- `ekspor_nihil` menyimpan penanda periode tanpa data menurut kegiatan dan kategori.
- `admin_activity_logs` menyimpan catatan aktivitas admin.

Nama `ekspor_komoditas` merupakan nama tabel yang digunakan aplikasi untuk data komoditas lintas kegiatan, termasuk domestik dan impor; bukan berarti tabel ini hanya berisi data ekspor.

## Keamanan dan pengelolaan

Panel admin menggunakan sesi dan pembatasan akses berdasarkan peran. Formulir yang mengubah data menggunakan token CSRF, sedangkan koneksi database memakai konfigurasi lokal yang tidak seharusnya dimasukkan ke repositori. Query database menggunakan parameter PDO untuk masukan yang relevan. Panduan proyek juga menetapkan bahwa skrip migrasi dan reset dijalankan melalui PHP CLI; skrip reset tidak boleh dijalankan pada database produksi.

Saat menjelaskan atau membagikan proyek, jangan menyertakan password, kredensial database, file konfigurasi lokal, atau data operasional yang bersifat rahasia.

## Menjalankan dan menguji proyek

Kebutuhan dasarnya adalah PHP 8.2+, ekstensi PHP yang dibutuhkan PhpSpreadsheet, MySQL/MariaDB, dan Composer. Setelah dependensi dipasang dan database dikonfigurasi secara lokal, aplikasi dapat dijalankan melalui server PHP/Apache lokal seperti Laragon.

Tes helper yang tidak memerlukan database dapat dijalankan dengan:

```powershell
php tests\run.php
```

Alur browser dan integrasi database perlu diuji terpisah pada lingkungan pengujian yang sesuai. Panduan instalasi, migrasi, ekstensi, dan pengujian lebih lengkap terdapat pada `README.md` dan dokumen di folder `docs/`.

## Batasan yang perlu dipahami

- Kebenaran informasi yang ditampilkan bergantung pada data sumber yang dimasukkan atau diimpor dan pemeriksaan administrator.
- Tes helper tanpa database tidak membuktikan bahwa koneksi database, impor pada semua variasi file, atau seluruh alur browser sudah berfungsi pada setiap lingkungan.
- Proyek tidak dengan sendirinya menjelaskan prosedur operasional karantina di luar informasi yang direkam dalam data aplikasi.

## Narasi singkat untuk presentasi laporan PKL

> Proyek yang saya pelajari adalah Sistem Informasi Komoditas Karantina berbasis web. Aplikasi ini digunakan untuk mengelola data lalu lintas komoditas hewan, ikan, dan tumbuhan di Kalimantan Selatan, meliputi kegiatan domestik masuk, domestik keluar, ekspor, dan impor. Administrator dapat mengimpor data Excel atau memasukkannya secara manual, meninjau dan mengelola data, kemudian menerbitkan data yang sudah diperiksa. Data yang diterbitkan ditampilkan pada board publik dalam bentuk ringkasan, tabel, dan grafik yang dapat difilter menurut jenis kegiatan, kategori, dan periode. Aplikasi dibangun dengan PHP dan MySQL, menggunakan PhpSpreadsheet untuk impor Excel serta Chart.js untuk grafik. Pemisahan antara panel admin dan board publik membantu membedakan proses pengelolaan data dari penyajian informasi.

## Catatan untuk NotebookLM

Gunakan dokumen ini sebagai ringkasan fungsi proyek, bukan sebagai bukti bahwa seluruh fitur sudah diuji pada server produksi. Jika membuat uraian teknis atau kesimpulan, bedakan antara fitur yang tercantum/diimplementasikan dalam kode dan hasil yang benar-benar telah diverifikasi di lingkungan penggunaan. Jangan menebak jumlah pengguna, volume data, dampak operasional, atau hasil kinerja karena informasi tersebut tidak ditetapkan dalam ringkasan ini.
