# PRODUCT REQUIREMENTS DOCUMENT (PRD)
**Aplikasi Manajemen Restoran Prasmanan & Mini Café — Bu Ais**

| Parameter Dokumen | Keterangan Spesifikasi |
| :--- | :--- |
| **Nama Produk** | Sistem Manajemen Restoran Prasmanan & Mini Café "Bu Ais" |
| **Versi Dokumen** | 1.2 (Sinkronisasi Implementasi Sistem) |
| **Tanggal Penyusunan** | 20 Desember 2026 *(Baseline v1.1: 18 Desember 2026)* |
| **Target Platform** | Web App Responsif (Desktop/Tablet/iPad Kasir & Mobile Pegawai) |
| **Tech Stack** | Laravel 12 (PHP 8.2), Tailwind CSS v4, Alpine.js, Chart.js, Yajra DataTables, Select2, AutoNumeric, Vite 7 |
| **Cakupan Cabang** | 1 Cabang (*Single Outlet* — Tahap Awal) |
| **Referensi Desain UI** | Template Nexora Dashboard dengan identitas visual & logo Bu Ais |
| **Status Dokumen** | Tersinkronisasi dengan Implementasi Sistem (Fase 1–5) |

---

## BAB 1. RINGKASAN EKSEKUTIF & TUJUAN PRODUK

### 1.1 Latar Belakang
Bu Ais — Prasmanan & Mini Café memerlukan sistem aplikasi web terpadu untuk menggantikan pencatatan operasional harian yang sebelumnya bersifat manual. Kebutuhan mencakup pencatatan kasir model prasmanan, pemantauan stok porsi menu siap jual, registrasi barang datang dari supplier, pencatatan reservasi acara skala menengah-besar (Wedding, Arisan, Meeting), serta penertiban absensi dan otomasi kalkulasi penggajian (*payroll*) pegawai.

### 1.2 Tujuan Utama Produk
- **Efisiensi Transaksi POS:** Mempercepat antrean kasir dengan antarmuka pemilihan item/lauk prasmanan dan paket, mendukung multi-metode pembayaran (QRIS, Tunai, Mesin EDC, Transfer Bank Manual) yang dikelola dari Master Data, menampilkan ketersediaan stok porsi secara *real-time* di layar kasir, kalkulasi pajak restoran PB1 otomatis, dan pencetakan struk thermal.
- **Transparansi Stok & Waste:** Melacak ketersediaan stok menu per porsi secara *real-time*, pencatatan barang datang dari supplier, peringatan stok menipis, dan pencatatan makanan basi/rusak (*waste*).
- **Pemisahan Finansial & Operasional Event:** Memisahkan omzet reservasi acara dari transaksi kasir harian dan stok dapur harian, dilengkapi kontrol termin pembayaran (DP, pelunasan, dan *refund* jika dibatalkan) serta analisis kategori event.
- **Akuntabilitas Kehadiran & Otomasi Payroll:** Memvalidasi presensi staf secara objektif melalui swafoto (*selfie*) dan pembatasan radius GPS, terhubung langsung ke modul kalkulasi penggajian dinamis.
- **Tata Kelola Keamanan Akses:** Menerapkan kontrol akses berbasis peran (RBAC) pada 5 level pengguna agar setiap staf hanya mengelola data yang menjadi wewenangnya.

### 1.3 Cakupan Produk (*In-Scope* & *Out-of-Scope* MVP)

| Aspek | In-Scope (Tahap 1 — MVP) | Out-of-Scope (Rencana Lanjutan) |
| :--- | :--- | :--- |
| **Arsitektur Outlet** | Web App responsif berbasis **Laravel 12 (PHP 8.2)** untuk 1 cabang (*single outlet*). | Multi-cabang & transfer stok antarcabang. |
| **Kasir & POS** | Pembayaran langsung per item/paket, multi-metode bayar (QRIS, Tunai, Mesin EDC, Transfer Bank Manual), sinkronisasi stok porsi *real-time* pada POS (`GET /pos/stock-sync`), PB1 otomatis, struk thermal (dengan logo, info Wi-Fi opsional, & modal pratinjau/cetak untuk Web Bluetooth & Printer Jaringan LAN/Wi-Fi pada iPad), dan fitur Void. | Fitur *open bill* per meja dan *split bill*. |
| **Manajemen Stok** | Barang datang lunas (multi-item per nota), stok porsi menu jadi, peringatan batas minimum, dan pencatatan *waste* (kerugian dihitung berdasarkan harga jual). | Pengurangan bahan mentah berbasis resep (BOM) & *stock opname* berkala. |
| **Pembelian Supplier** | Pencatatan nota pembelian langsung berstatus lunas dengan dukungan banyak item per nota (`purchase_items`). | Pembelian tempo/utang dagang & konversi satuan bertingkat. |
| **Reservasi Acara** | Manajemen DP, pelunasan, *refund* pembatalan, jadwal, pax, master kategori acara (`reservation_categories`), dan laporan omzet event terpisah. | Integrasi otomatis pesanan reservasi ke pengurangan stok dapur harian. |
| **Kehadiran & Gaji** | Absensi *selfie* + GPS via browser dengan dukungan *multi-shift* kerja (maksimal 1 shift/hari per pegawai), rekap kehadiran, persetujuan lembur manual oleh SPV/Owner, dan komponen *payroll* dinamis. | Integrasi mesin fisik biometrik / *fingerprint* eksternal. |
| **Pelaporan & UI** | Dashboard KPI, Halaman Pusat Laporan berbasis *grid card* (7 laporan), fitur **Ekspor Laporan CSV** (tanpa fitur *Import* data), DataTables *server-side*, input nominal AutoNumeric, dan pola CRUD modal pada halaman Index. | Integrasi sistem akuntansi pihak ketiga (Jurnal/Accurate) dan fitur *Import* data massal. |

---

## BAB 2. PERAN PENGGUNA & MATRIKS HAK AKSES (RBAC)

### 2.1 Definisi 5 Peran Pengguna (*Roles*) & Landing Page Default
Setiap pengguna diarahkan ke halaman *default* sesuai perannya setelah berhasil *login*:

| Role | Deskripsi Wewenang | Landing Page Default (Pasca-Login) |
| :--- | :--- | :--- |
| **Owner** | Pemilik resto dengan wewenang penuh atas seluruh fitur, konfigurasi sistem, laporan finansial komprehensif, penetapan komponen *payroll*, persetujuan lembur, serta manajemen data pegawai dan hak akses. | **Dashboard** |
| **Supervisor (SPV)** | Penanggung jawab operasional harian yang berwenang melakukan *void* transaksi kasir, mengelola inventaris porsi dan penerimaan barang, memantau reservasi acara & pembayaran/*refund*, serta mengoreksi rekap absensi dan menyetujui/menginput jam lembur. Tidak memiliki akses ke laporan laba/rugi, arus kas, dan penggajian. | **Dashboard** |
| **Staff — Kasir** | Melayani transaksi POS, mencetak struk, melihat riwayat transaksi kasir, mencetak ulang struk, dan melakukan absensi mandiri. | **Kasir (POS)** |
| **Staff — Gudang/Dapur** | Mencatat penerimaan barang datang dari supplier, mengelola stok porsi menu harian, mencatat barang rusak/basi (*waste*), dan melakukan absensi mandiri. | **Stok Porsi Menu** |
| **Staff — Pelayan** | Mencatat dan memantau pesanan reservasi acara, **melihat status DP/Pelunasan** (*read-only*), serta melakukan absensi mandiri. | **Daftar & Jadwal Reservasi** |

### 2.2 Matriks Hak Akses Menu per Role

| No | Modul | Halaman / Menu | Owner | Supervisor | Kasir | Gudang / Dapur | Pelayan |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| 1 | *(Berdiri Sendiri)* | Dashboard | Penuh | Penuh *(tanpa Laba/Payroll)* | Tidak | Tidak | Tidak |
| 2 | Kasir & Penjualan | Kasir (POS) | Penuh | Penuh | Penuh | Tidak | Tidak |
| 3 | Kasir & Penjualan | Riwayat Transaksi & Void | Lihat, Cetak, Void | Lihat, Cetak, Void | Lihat & Cetak Ulang | Tidak | Tidak |
| 4 | Pembelian | Barang Datang | CRUD | CRUD | Tidak | CRUD | Tidak |
| 5 | Stok | Stok Porsi Menu | CRUD | CRUD | Tidak | CRUD | Tidak |
| 6 | Stok | Barang Rusak / Waste | CRUD | CRUD | Tidak | CRUD | Tidak |
| 7 | Reservasi & Event | Daftar & Jadwal | CRUD | CRUD | Tidak | Tidak | CRUD |
| 8 | Reservasi & Event | Pembayaran & Refund | CRUD *(termasuk Refund)* | CRUD *(termasuk Refund)* | Tidak | Tidak | **Lihat Status (Read-Only)** |
| 9 | Reservasi & Event | Laporan Reservasi | Lihat & Ekspor | Lihat & Ekspor | Tidak | Tidak | Tidak |
| 10 | SDM & Payroll | Absensi Harian | Pribadi | Pribadi | Pribadi | Pribadi | Pribadi |
| 11 | SDM & Payroll | Rekap Kehadiran | CRUD *(termasuk Input/Approve Lembur)* | Lihat, Koreksi & Input/Approve Lembur | Tidak | Tidak | Tidak |
| 12 | SDM & Payroll | Payroll & Slip Gaji | Penuh | Tidak | Tidak | Tidak | Tidak |
| 13 | SDM & Payroll | Komponen Gaji | CRUD | Tidak | Tidak | Tidak | Tidak |
| 14 | Laporan & Keuangan | Pusat Laporan (Grid Card) | Lihat & Ekspor *(Semua 7 Card)* | Lihat & Ekspor *(4 Card Operasional; tanpa Laba Rugi, Arus Kas, & Payroll)* | Tidak | Tidak | Tidak |
| 15 | Master Data | Kategori Menu | CRUD | CRUD | Tidak | Tidak | Tidak |
| 16 | Master Data | Menu & Paket | CRUD | CRUD | Tidak | Tidak | Tidak |
| 17 | Master Data | Kategori Reservasi | CRUD | CRUD | Tidak | Tidak | Tidak |
| 18 | Master Data | Data Supplier | CRUD | CRUD | Tidak | CRUD | Tidak |
| 19 | Master Data | Metode Pembayaran | CRUD | Tidak | Tidak | Tidak | Tidak |
| 20 | Master Data | Shift Kerja | CRUD | Tidak | Tidak | Tidak | Tidak |
| 21 | Pengaturan | Pegawai & Hak Akses | CRUD | Tidak | Tidak | Tidak | Tidak |
| 22 | Pengaturan | Pengaturan Resto | Penuh | Tidak | Tidak | Tidak | Tidak |

---

## BAB 3. ARSITEKTUR NAVIGASI & STANDAR ANTARMUKA (UI/UX)

### 3.1 Struktur Sidebar (Prinsip 1 Halaman = 1 Menu)
- **Penyusunan Menu Tunggal:** Setiap fungsionalitas memiliki tautan navigasi mandiri untuk menghindari kebingungan operasional akibat *sub-tab* yang tersembunyi.
- **Posisi Dashboard:** Menu Dashboard berada di paling atas sidebar sebagai entitas mandiri tanpa induk folder.
- **Grup Menu Accordion:** Di bawah Dashboard, terdapat **8 kategori menu** yang dapat diperluas/diciutkan:
  1. Kasir & Penjualan (2 menu: Kasir (POS), Riwayat Transaksi & Void)
  2. Pembelian (1 menu: Barang Datang)
  3. Stok (2 menu: Stok Porsi Menu, Barang Rusak / Waste)
  4. Reservasi & Event (3 menu: Daftar & Jadwal, Pembayaran & Refund, Laporan Reservasi)
  5. SDM & Payroll (4 menu: Absensi Harian, Rekap Kehadiran, Payroll & Slip Gaji, Komponen Gaji)
  6. Laporan & Keuangan (1 menu: Pusat Laporan berbasis Card)
  7. Master Data (6 menu: Kategori Menu, Menu & Paket, Kategori Reservasi, Data Supplier, Metode Pembayaran, Shift Kerja)
  8. Pengaturan (2 menu: Pegawai & Hak Akses, Pengaturan Resto)
- **Kartu Profil Sidebar:** Di bagian bawah sidebar terdapat kartu ringkas bergaya Nexora yang menampilkan label outlet (*Outlet Pusat*), `username` aktif, label *role*, serta tombol pintasan *Absensi Saya*.
- **Penyaringan Menu Berbasis RBAC:** Elemen navigasi yang tidak tercantum dalam hak akses peran pengguna otomatis dihilangkan dari antarmuka pengguna.

### 3.2 Standar Pola Halaman CRUD (DataTables Server-Side & Modal Formulir)
Seluruh entitas master dan operasional utama (*Barang Datang, Daftar Reservasi, Komponen Gaji, Kategori Menu, Menu & Paket, Kategori Reservasi, Supplier, Metode Pembayaran, Shift Kerja, Pegawai*) menggunakan pola antarmuka terpadu pada halaman Index:
1. **Tabel Index Berbasis DataTables Server-Side:** Menggunakan `yajra/laravel-datatables-oracle` dengan pencarian instan, filter kategori/status/relasi, *sorting* kolom, dan *pagination* di sisi server. Tombol aksi baris hanya menampilkan opsi **"Edit" / "Detail"** (tanpa tombol Hapus di tabel utama guna memitigasi kesalahan klik).
2. **Modal Tambah (*Create*):** Formulir tambah data dibuka dalam dialog modal di atas halaman Index, dengan validasi sisi klien/server serta format angka/nominal otomatis menggunakan **AutoNumeric**.
3. **Modal Edit (*Update & Delete*):** Formulir pembaruan data menyertakan tombol sekunder khusus **"Hapus Data"** yang dilindungi dialog konfirmasi ganda (*modal alert*). Bila validasi gagal pada server, modal otomatis terbuka kembali dengan menampilkan pesan error. Penghapusan data menerapkan kebijakan **Soft Delete** di sisi backend agar data historis di Pusat Laporan tetap utuh. *(Catatan: Rute halaman terpisah `/tambah` dan `/edit` tetap dipertahankan sebagai kompatibilitas rute).*

### 3.3 Topbar, Profil Pengguna & Autentikasi
- **Komponen Topbar:** Dilengkapi tombol *toggle sidebar* untuk responsivitas mobile/tablet, penunjuk halaman aktif, indikator lonceng notifikasi (peringatan stok kritis), dan profil pengguna di sudut kanan atas.
- **Menu Profil Dropdown:** Menampilkan avatar, **`username`** pengguna, dan label *role*. Berisi menu *Profil Saya*, *Absensi Saya* (jalan pintas), *Ubah Sandi*, dan tombol *Logout*.
- **Sesi Login/Logout:** Autentikasi menggunakan `username` dan kata sandi terenkripsi. Logout menghapus seluruh token autentikasi sesi dan mengembalikan pengguna secara aman ke layar Login Bu Ais. Setelah login berhasil, sistem otomatis mengarahkan ke *Landing Page Default* sesuai *role* pengguna.

### 3.4 Standar Guard Button Save (Anti Double-Input Global)
- **Cakupan Menyeluruh:** Diterapkan pada seluruh tombol simpan, konfirmasi, dan aksi mutasi data di keseluruhan aplikasi — mencakup seluruh 12 halaman CRUD (Tambah, Edit, dan Hapus), Konfirmasi Pembayaran Kasir (POS), Eksekusi Void Transaksi, Clock-In/Clock-Out Absensi, Pembayaran/Pelunasan/Refund Reservasi, Generate & Finalisasi Payroll, serta Pengaturan Resto.
- **Penguncian Seketika (*Instant Lock & Loading State*):** Segera setelah klik pertama, tombol wajib langsung berstatus nonaktif (*disabled*) dan menampilkan indikator pemrosesan (*spinner* / label *"Menyimpan..."* atau *"Memproses..."*) sehingga tidak dapat diklik ulang selama permintaan berlangsung.
- **Perlindungan Keyboard Submit:** Mencegah pengiriman formulir ganda akibat penekanan tombol `Enter` secara berulang pada kolom input maupun tombol konfirmasi.
- **Pemulihan State Otomatis:** Tombol hanya diaktifkan kembali apabila validasi klien/server gagal atau terjadi gangguan jaringan (*error/timeout*) agar pengguna dapat memperbaiki atau mencoba kembali tanpa kehilangan isian formulir. Jika sukses, sistem langsung mengarahkan ke halaman tujuan atau menampilkan notifikasi selesai sebelum membuka kembali interaksi.

---

## BAB 4. SPESIFIKASI FUNGSIONAL PER MODUL

### 4.1 Dashboard (Menu Berdiri Sendiri)
- **Hak Akses:** Owner, Supervisor.
- **Komponen Antarmuka:**
  - **KPI Cards ringkasan harian:** Total Omzet Penjualan POS Hari Ini, Akumulasi Transaksi POS (QRIS, Tunai, EDC, Transfer), Jumlah Item Stok Menipis/Habis, Jadwal Acara Reservasi Terdekat, dan Persentase Kehadiran Staf.
  - Tabel ringkas stok kritis dengan tombol navigasi instan ke modul *Stok Porsi Menu*.
  - Kalender/Daftar Acara Reservasi 7–14 hari ke depan beserta status pelunasan.
  - Grafik visual tren pendapatan kasir dalam 30 hari terakhir.

### 4.2 Modul Kasir & Penjualan

#### A. Kasir (POS)
- **Hak Akses:** Owner, Supervisor, Kasir.
- **Alur Transaksi Prasmanan:** Pelanggan memilih sajian di etalase prasmanan, staf kasir menginput lauk/paket pada sistem POS, dan pelanggan langsung melakukan pembayaran di kasir sebelum menyantap hidangan.
- **Sinkronisasi Stok Real-Time pada Layar POS:**
  - **Pembaruan Stok Otomatis Real-Time:** Jumlah sisa stok porsi pada setiap kartu menu item sajian **Prasmanan (Porsi Tunggal)** diperbarui secara otomatis dan langsung melalui mekanisme *polling* ringan (`GET /pos/stock-sync`) tanpa perlu *refresh* halaman setiap kali terjadi transaksi kasir, penambahan stok porsi (*restock*) dari Gudang/Dapur, pencatatan *waste*, maupun pengembalian stok akibat *Void*. Khusus transaksi **Paket Menu** tidak memotong stok porsi.
  - **Indikator Status Visual & Kunci Otomatis:** Setiap kartu menu menampilkan status visual dinamis (*Tersedia*, *Menipis* sesuai ambang batas, dan *Habis*). Menu sajian Prasmanan (Porsi Tunggal) dengan stok `0` porsi langsung terkunci (*disabled*) secara *real-time* sehingga tidak dapat ditambahkan ke keranjang.
  - **Validasi Kuantitas Keranjang Langsung:** Sistem mencegah kasir menambahkan jumlah item melebihi sisa stok *real-time*. Apabila stok berkurang oleh aktivitas perangkat/staf lain saat item sudah ada di dalam keranjang, sistem segera menampilkan peringatan *real-time* dan menyesuaikan/menandai item terdampak sebelum pembayaran dikonfirmasi.
  - **Konsistensi Saat Checkout:** Validasi *real-time* di layar kasir bekerja selaras dengan mekanisme *Database Transaction & Locking* di sisi server agar tidak pernah terjadi *overselling* atau stok negatif.
- **Penghitungan Nilai:** Menghitung subtotal pesanan, menerapkan tarif pajak PB1 otomatis berdasarkan konfigurasi sistem, menyimpan *snapshot* tarif PB1 pada saat transaksi terjadi agar histori tidak berubah jika tarif PB1 diperbarui di kemudian hari, dan menampilkan nilai Grand Total.
- **Metode Pembayaran:** Mengambil daftar metode pembayaran aktif secara dinamis dari Master Data Metode Pembayaran, yang secara bawaan mencakup QRIS, Tunai, Mesin EDC, dan Transfer Bank Manual:
  - **Tunai:** Kasir memasukkan nominal uang diterima dan sistem menghitung uang kembalian secara otomatis (didukung tombol nominal cepat dan format **AutoNumeric**).
  - **Mesin EDC & Transfer Bank Manual:** Mendukung input nomor referensi / *approval code* atau catatan nama bank/rekening tujuan untuk memudahkan rekonsiliasi harian.
  - **QRIS:** Kasir memverifikasi status dana masuk sebelum menekan tombol konfirmasi final.
- **Pencetakan Struk Thermal & Modal Pratinjau:** Mengurangi stok porsi seketika untuk item sajian Prasmanan (Porsi Tunggal) saat status pembayaran sukses (Paket Menu tidak memotong stok porsi) dan menampilkan **modal pratinjau struk** (`?modal=1`) dengan tombol cetak langsung (lebar 58mm/80mm). Struk mencantumkan logo Bu Ais, nama resto, nomor faktur, **`username` kasir**, rincian lauk, PB1, grand total, metode pembayaran (beserta rincian nominal dibayar & uang kembalian untuk Tunai, atau nomor referensi), **informasi Wi-Fi (username & password jika dikonfigurasi)**, serta catatan kaki struk. Untuk perangkat **iPad**, pencetakan struk mengandalkan **printer jaringan (LAN/Wi-Fi)** atau *utility print* browser.
- **Persistensi Keranjang POS (Penyimpanan Sesi Otomatis):**
  - **Auto-Save Real-Time:** Setiap perubahan keranjang (tambah item/paket, ubah kuantitas, hapus item, atau catatan pesanan) langsung tersimpan otomatis pada penyimpanan sesi browser (`sessionStorage` / `localStorage` terikat sesi kasir) tanpa perlu klik tombol simpan manual.
  - **Pemulihan Otomatis (*Auto-Restore*):** Saat halaman Kasir (POS) dibuka kembali setelah gangguan atau *refresh*, sistem secara otomatis memuat ulang isi keranjang terakhir beserta kalkulasi subtotal dan PB1.
  - **Validasi Ulang Stok & Harga:** Ketika keranjang dipulihkan, sistem langsung menyinkronkan ulang sisa stok porsi dan harga terkini dari server; jika ada menu yang stoknya menipis/habis selama gangguan, sistem menampilkan peringatan dan menyesuaikan kuantitas secara aman.
  - **Isolasi & Kedaluwarsa Sesi:** Penyimpanan keranjang dipisahkan berdasarkan ID akun kasir dan tanggal operasional (kedaluwarsa otomatis saat berganti hari) agar tidak tertukar saat pergantian *shift* pada perangkat yang sama.
  - **Pembersihan Otomatis (*Auto-Clear*):** Data keranjang pada sesi langsung dibersihkan otomatis saat transaksi pembayaran berhasil dikonfirmasi, kasir menekan tombol kosongkan/reset keranjang, atau pengguna melakukan Logout.

#### B. Riwayat Transaksi & Void
- **Hak Akses:** Owner, Supervisor (penuh termasuk Void); Kasir (hanya pratinjau & cetak ulang).
- **Riwayat & Cetak Ulang:** Filter transaksi berdasarkan tanggal, kode transaksi, dan status (`Selesai`/`Void`). Kasir dapat melakukan cetak ulang struk fisik jika printer mengalami kendala teknis.
- **Mekanisme Void:** Pembatalan transaksi hanya dapat dieksekusi oleh Owner dan Supervisor dengan menyertakan catatan alasan *void*. Eksekusi *void* membatalkan status transaksi, memotong nilai dari omzet bersih harian, dan mengembalikan kuantitas porsi menu yang dibatalkan ke stok dapur secara otomatis.

---

### 4.3 Modul Pembelian & Stok

#### A. Barang Datang (Pembelian)
- **Hak Akses:** Owner, Supervisor, Gudang/Dapur.
- **Pencatatan Pembelian Multi-Item:** Satu nota pembelian (`purchases`) dapat memuat **banyak baris barang** (`purchase_items`). Header nota mencakup kode pembelian otomatis, nama vendor/supplier, tanggal penerimaan, total biaya akumulasi nota, dan catatan penerimaan; setiap baris item mencatat nama bahan, kuantitas, satuan, dan total biaya item. Tabel utama berbasis DataTables *server-side* menampilkan ringkasan hingga 3 item pertama per nota beserta indikator jumlah barang lainnya.
- **Sifat Finansial:** Setiap transaksi pembelian langsung diset sebagai **"Lunas"** dan secara otomatis dibukukan sebagai pos biaya pengeluaran operasional pada laporan keuangan.

#### B. Stok Porsi Menu
- **Hak Akses:** Owner, Supervisor, Gudang/Dapur.
- **Manajemen Porsi:** Pengelolaan kuantitas porsi hidangan prasmanan matang tanpa melibatkan hitungan bahan baku mentah (tanpa BOM), ditampilkan melalui tabel DataTables *server-side* dengan filter kategori/status dan tombol reset filter. Pemantauan dan pengurangan stok porsi hanya berlaku untuk item sajian **Prasmanan (Porsi Tunggal)**, sedangkan **Paket Menu** tidak memotong stok porsi.
- **Indikator Batas Minimum:** Setiap hidangan memiliki ambang batas (*low-stock threshold*). Peringatan visual aktif apabila saldo stok berada di bawah atau sama dengan ambang tersebut.
- **Penyesuaian Stok:** Mendukung pencatatan penambahan hasil olahan dapur baru (*restock*) maupun penyesuaian koreksi fisik.

#### C. Barang Rusak / Basi (Waste)
- **Hak Akses:** Owner, Supervisor, Gudang/Dapur.
- **Pencatatan Limbah:** Dokumentasi hidangan basi, tumpah, atau kualitas menurun yang mencakup waktu kejadian, nama item, jumlah porsi, kategori insiden (`Basi`, `Jatuh/Tumpah`, `Kualitas Menurun`, `Lainnya`), dan penanggung jawab input. Daftar *waste* ditampilkan menggunakan DataTables *server-side* dengan filter kategori dan tombol reset filter.
- **Dampak Inventaris & Finansial:** Mengurangi saldo porsi menu secara riil agar konsistensi antara hidangan matang dan hidangan terjual tetap valid. **Estimasi nilai kerugian *waste* (Rp) dihitung otomatis berdasarkan Harga Jual item menu** (`jumlah porsi waste × harga jual menu`).

---

### 4.4 Modul Reservasi & Event
- **Aturan Isolasi Data:** Seluruh pendapatan reservasi tidak digabungkan ke Laporan Penjualan Harian POS, dan paket konsumsi reservasi tidak memotong kuantitas stok etalase prasmanan harian dapur.

#### A. Daftar & Jadwal Reservasi
- **Hak Akses:** Owner, Supervisor, Pelayan.
- **Pencatatan Pesanan Acara:** Menangani pendaftaran acara berdasarkan master **Kategori Reservasi** (`reservation_categories`, bawaan: Wedding, Arisan, Corporate Meeting, Syukuran, Ulang Tahun) melalui modal formulir pada halaman Index dengan validasi error otomatis membuka kembali modal.
- **Atribut Data:** Kode pesanan, data kontak pemesan, kategori acara, tanggal & jam pelaksanaan, paket katering yang disepakati, jumlah pax, harga per pax, total nilai kontrak, status acara (`Terjadwal`, `Berlangsung`, `Selesai`, `Dibatalkan`), dan permintaan khusus.

#### B. Pembayaran, Pelunasan & Refund
- **Hak Akses:** Owner, Supervisor (CRUD penuh termasuk pencatatan DP, pelunasan, dan *refund*); **Pelayan (Hanya Lihat / *Read-Only* status DP & pelunasan)**.
- **Pengawasan Piutang:** Memantau penerimaan uang muka (DP) dan termin pelunasan.
- **Atribut Data:** Nilai kontrak, besaran DP, tanggal bayar DP, tanggal batas waktu (jatuh tempo) pelunasan, sisa pembayaran, status piutang (`Belum DP`, `DP Diterima`, `Mendekati Jatuh Tempo`, `Lunas`, `Direfund`), serta lampiran bukti transfer.
- **Mekanisme Pembatalan & Refund:** Apabila reservasi diubah statusnya menjadi **Dibatalkan** setelah dana DP atau termin masuk, Owner/Supervisor dapat memproses **Refund** (pengembalian dana penuh atau sebagian sesuai kesepakatan) dengan mencatat nominal *refund*, tanggal *refund*, alasan pembatalan, dan lampiran bukti transfer *refund*. Transaksi *refund* tercatat sebagai arus kas keluar / pengurang realisasi pendapatan event pada laporan keuangan.

#### C. Laporan Reservasi
- **Hak Akses:** Owner, Supervisor.
- **Fitur Analisis:**
  - Rentang tanggal fleksibel dan penyaringan per kategori acara.
  - Kartu KPI: Total Kontrak Reservasi, Total Realisasi Dana Masuk (DP + Pelunasan dikurangi Refund), Sisa Piutang, Total Acara Terlaksana, Total Pax Terlayani, dan Rata-rata Nilai Kontrak.
  - Tabel & visualisasi kontribusi kategori acara terhadap total pendapatan.
  - Pemantauan status tagihan jatuh tempo dan agenda kegiatan mendatang.

---

### 4.5 Modul SDM & Payroll

#### A. Absensi Harian
- **Hak Akses:** Seluruh Pengguna (Akses Khusus Data Mandiri).
- **Alur Presensi:** Tombol Clock-In dan Clock-Out langsung pada peramban web perangkat. Saat melakukan Clock-In, sistem secara otomatis memilihkan *shift default* pegawai, atau mengizinkan staf memilih *shift* aktif yang berlaku pada hari itu apabila terjadi pertukaran *shift* kerja (misalnya Shift Pagi, Shift Sore, atau Full Day). Sistem menegakkan aturan **maksimal 1 Clock-In (1 shift) per pegawai per hari** (`UNIQUE (employee_id, attendance_date)`); jam kerja tambahan dicatat sebagai lembur manual di Rekap Kehadiran.
- **Validasi Kamera Wajah:** Mewajibkan pengambilan swafoto (*selfie*) secara langsung via WebRTC API tanpa opsi memilih gambar dari galeri perangkat, dilengkapi indikator kesiapan kamera dan pesan penanganan error yang jelas bila izin kamera ditolak atau perangkat tidak tersedia.
- **Validasi Geofencing:** Memeriksa koordinat GPS perangkat terhadap *latitude/longitude* restoran. Transaksi ditolak atau ditandai jika posisi berada di luar radius toleransi yang ditetapkan.
- **Status Kehadiran:** Menentukan status `Tepat Waktu` atau `Terlambat` serta menghitung total durasi jam kerja berdasarkan jam masuk, jam pulang, dan batas toleransi keterlambatan dari *shift* kerja yang dipilih, serta menampilkan log presensi pribadi bulanan.

#### B. Rekap Kehadiran & Persetujuan Lembur
- **Hak Akses:** Owner, Supervisor (Lihat, Koreksi & Input/Persetujuan Lembur).
- **Monitoring Presensi:** Menampilkan log seluruh staf beserta Nama Shift yang dijalankan, bukti swafoto, jam masuk/keluar, jarak presensi dari titik resto, total durasi jam kerja, dan status (`Hadir`, `Terlambat`, `Izin`, `Sakit`, `Alpha`). Tersedia formulir koreksi presensi manual jika terjadi kendala teknis perangkat, termasuk koreksi pilihan *shift* apabila staf keliru memilih *shift* saat Clock-In.
- **Aturan Lembur (Input/Persetujuan Manual):** Durasi jam lembur yang dihitung ke *payroll* **tidak dihitung otomatis** dari kelebihan waktu *clock-out*, melainkan memerlukan **input dan persetujuan manual dari Supervisor atau Owner** pada halaman Rekap Kehadiran (mencatat jumlah jam lembur yang disetujui dan catatan alasan lembur).

#### C. Pengaturan Komponen Gaji
- **Hak Akses:** Khusus Owner.
- **Parameter Dinamis:** Memfasilitasi konfigurasi formula penggajian:
  - Gaji Pokok (Opsi skema Bulanan atau Harian).
  - Tunjangan Uang Makan & Uang Transport (Harian hadir atau Bulanan).
  - Kompensasi Lembur (Per jam kerja lembur yang telah disetujui di Rekap Kehadiran).
  - Penalti Keterlambatan dan Pemotongan Alpha.
  - Alokasi Bonus / Insentif / Tips Pelayanan.
  - Setiap variabel memuat nama komponen, tipe (Penambah/Pengurang), skema perhitungan, dan nilai *default*.

#### D. Payroll & Slip Gaji
- **Hak Akses:** Khusus Owner.
- **Kalkulasi & Penerbitan:** Memilih periode penggajian untuk menghasilkan draf rekapitulasi gaji otomatis berbasis data kehadiran riil, jam lembur yang telah disetujui, dan komponen gaji aktif.
- **Validasi Finansial:** Owner dapat meninjau rincian komponen, melakukan penyesuaian khusus jika diperlukan, dan menyetujui draf menjadi status `Final/Dibayarkan`.
- **Slip Gaji:** Cetak atau unduh dokumen slip gaji individu karyawan dengan rincian pendapatan, potongan, dan nominal gaji bersih (*take-home pay*). Nilai total penggajian langsung tercatat sebagai pos beban gaji pada laporan keuangan.

---

### 4.6 Modul Laporan & Keuangan (Pusat Laporan Berbasis Grid Card)
- **Konsep Halaman Pusat Laporan:** Satu halaman hub utama bergaya Nexora Dashboard dengan Filter Periode Global (*Hari Ini*, *7 Hari Terakhir*, *Bulan Ini*, *Custom*) di bagian atas. Halaman menampilkan *grid card* laporan yang masing-masing memuat angka ringkasan (*KPI preview*) dan dapat diklik untuk membuka halaman detail laporan lengkap (grafik tren, tabel interaktif DataTables, serta tombol **Ekspor Laporan**). *(Catatan: Sistem hanya menyediakan fitur Ekspor laporan dan tidak menyediakan fitur Import data).*
- **Hak Akses & Penyaringan Card (RBAC):** Owner dapat melihat seluruh 7 *card* laporan; Supervisor hanya melihat 4 *card* operasional (*card* Laba Rugi, Arus Kas, dan Absensi & Payroll disembunyikan otomatis oleh sistem).

#### Daftar 7 Card Laporan:
1. **Laba Rugi (*Profit & Loss*)** *(Khusus Owner)*:
   - *Preview:* Laba Bersih (Rp) & Persentase Margin (%).
   - *Detail:* Konsolidasi pendapatan (POS Bersih + Pembayaran Masuk Event neto setelah Refund) dikurangi beban operasional (Pembelian Supplier lunas, Beban Payroll terbayar, dan **estimasi nilai Waste berdasarkan harga jual**) beserta grafik pemasukan vs pengeluaran.
2. **Arus Kas (*Cash Flow*)** *(Khusus Owner)*:
   - *Preview:* Arus Kas Bersih (Rp), Total Kas Masuk, dan Total Kas Keluar.
   - *Detail:* Mutasi kas masuk berdasarkan kanal pembayaran (QRIS, Tunai, Mesin EDC, Transfer Bank Manual, serta DP/Pelunasan Event) dibandingkan arus kas keluar (Pembelian Supplier lunas, Pembayaran Gaji, & Refund Reservasi).
3. **Penjualan Harian (POS)** *(Owner, Supervisor)*:
   - *Preview:* Total Omzet POS Bersih (Rp) & Jumlah Transaksi.
   - *Detail:* Rekap transaksi sukses & Void, total pajak PB1, menu terlaris, serta rincian omzet per metode pembayaran (QRIS, Tunai, Mesin EDC, Transfer Bank Manual) untuk rekonsiliasi tutup kasir.
4. **Reservasi & Event** *(Owner, Supervisor)*:
   - *Preview:* Total Omzet Event (Rp) & Jumlah Acara.
   - *Detail:* Omzet terpisah per kategori acara (Wedding, Arisan, Meeting, dll.), total pax terlayani, realisasi DP masuk, nominal *refund*, dan sisa piutang pelunasan.
5. **Pembelian & Supplier** *(Owner, Supervisor)*:
   - *Preview:* Total Pengeluaran Belanja (Rp) & Jumlah Nota.
   - *Detail:* Riwayat barang datang lunas per supplier, klasifikasi komoditas bahan, dan ringkasan supplier dengan nilai transaksi terbesar.
6. **Stok & Waste (Dapur)** *(Owner, Supervisor)*:
   - *Preview:* Total Porsi Waste & Estimasi Kerugian berdasarkan Harga Jual (Rp).
   - *Detail:* Daftar menu yang paling sering menipis/habis serta riwayat pencatatan makanan rusak/basi beserta kategori alasannya.
7. **Absensi & Payroll** *(Khusus Owner)*:
   - *Preview:* Total Beban Gaji (Rp) & Persentase Kehadiran Staf.
   - *Detail:* Rekap tingkat kehadiran/keterlambatan/lembur pegawai dan ringkasan realisasi slip gaji pada periode terpilih.

---

### 4.7 Modul Master Data

#### A. Kategori Menu
- **Hak Akses:** Owner, Supervisor (DataTables + modal CRUD).
- **Manajemen Kategori:** Pengelolaan master kategori sajian (misalnya Lauk Utama, Sayur, Sambal & Pelengkap, Minuman Café, Paket Menu) untuk pengelompokan katalog dan filter cepat di layar Kasir (POS). Dilengkapi validasi nama kategori unik.

#### B. Menu & Paket
- **Hak Akses:** Owner, Supervisor (DataTables + modal CRUD).
- **Manajemen Katalog:** Pengelolaan data item hidangan prasmanan dan menu café (kode/nama menu unik, relasi Kategori Menu, jenis: *Porsi Tunggal* / *Paket Menu*, nominal harga jual, batas stok menipis, rincian menu dalam paket, dan status penjualan aktif/nonaktif).
- **Aturan Stok Tegas:** Stok porsi hanya berlaku untuk item Prasmanan (Porsi Tunggal), sedangkan Paket Menu tidak memotong stok porsi saat transaksi di POS.

#### C. Kategori Reservasi
- **Hak Akses:** Owner, Supervisor (DataTables + modal CRUD).
- **Manajemen Kategori Acara:** Pengelolaan master kategori acara reservasi (bawaan: Wedding, Arisan, Corporate Meeting, Syukuran, Ulang Tahun) yang sebelumnya disimpan sebagai daftar JSON di Pengaturan Resto. Mencakup nama kategori unik, urutan tampil, status aktif/nonaktif, dan *soft delete*.

#### D. Data Supplier
- **Hak Akses:** Owner, Supervisor, Gudang/Dapur (DataTables + modal CRUD).
- **Manajemen Pemasok:** Perekaman data rekanan penyedia bahan (nama perusahaan/rekanan, nama PIC, kontak seluler/WhatsApp, alamat fisik, klasifikasi komoditas bahan, dan status hubungan kerja).
- **Aturan Proteksi Penghapusan:** Apabila supplier sudah memiliki riwayat transaksi pembelian (`purchases`), sistem memblokir penghapusan dan menampilkan peringatan bahwa supplier tidak dapat dihapus (pengguna diarahkan untuk mengubah status supplier menjadi Nonaktif).

#### E. Metode Pembayaran
- **Hak Akses:** Khusus Owner (DataTables + modal CRUD).
- **Manajemen Metode Bayar:** Pengelolaan master metode pembayaran yang tampil di layar Kasir (POS), dengan data bawaan meliputi QRIS, Tunai, Mesin EDC, dan Transfer Bank Manual.
- **Aturan Validasi & Proteksi:** Nama metode pembayaran harus unik, dan sistem wajib menjaga minimal 1 metode pembayaran tetap berstatus aktif (mencegah penonaktifan atau penghapusan metode pembayaran aktif terakhir agar POS tidak terkunci).

#### F. Shift Kerja
- **Hak Akses:** Khusus Owner (DataTables + modal CRUD).
- **Manajemen Jadwal Shift:** Dipindahkan dari Pengaturan Resto menjadi menu mandiri di Master Data. Mengelola daftar jadwal *shift* operasional (misal: Shift Pagi 07:00–15:00, Shift Sore 14:00–22:00, Full Day 08:00–17:00) yang masing-masing mencakup nama *shift* unik, jam masuk, jam pulang, batas toleransi keterlambatan (menit), jumlah pegawai terkait, status aktif/nonaktif, dan *soft delete*. Sistem wajib menjaga minimal 1 *shift* tetap aktif.

---

### 4.8 Modul Pengaturan

#### A. Pegawai & Hak Akses
- **Hak Akses:** Khusus Owner (DataTables + modal CRUD, ditempatkan di grup menu Pengaturan).
- **Manajemen Akun Staf:** Pendaftaran profil staf kerja dengan **`username` login unik sebagai identitas utama** *(kolom `name` telah dihapus dari `users_employees` dan diseragamkan menggunakan `username`)*, nomor telepon, kata sandi terenkripsi, penugasan 1 dari 5 peran akses RBAC, atribut opsional Shift Default untuk penentuan shift otomatis saat absensi, nominal gaji pokok per pegawai, tanggal mulai bekerja, dan status keaktifan.
- **Proteksi Anti-Lockout:** Sistem wajib memastikan minimal 1 akun ber-role `Owner` tetap aktif (tidak dapat dihapus, dinonaktifkan, atau diubah rolenya jika merupakan satu-satunya Owner aktif).
- **Reset Password:** Tersedia tombol **"Reset Password"** di halaman/modal Edit Pegawai agar Owner dapat mengatur ulang kata sandi staf yang lupa akses.
- **Keterkaitan Payroll:** Nominal gaji pokok disimpan dan dikelola per profil pegawai, sedangkan komponen tunjangan dan potongan mengikuti Master Pengaturan Komponen Gaji.

#### B. Pengaturan Resto
- **Hak Akses:** Khusus Owner.
- **Parameter Operasional Resto:**
  - **Identitas Struk & Wi-Fi:** Nama resto, logo grafis, alamat gerai, telepon, catatan kaki struk kasir, **kredensial Wi-Fi opsional (`wifi_username` & `wifi_password`)** untuk dicetak di struk thermal, dan format lebar kertas struk (58mm atau 80mm).
  - **Konfigurasi Fiskal:** Tarif persentase PB1 (misal 10%) dan *toggle* status pajak. Perubahan tarif PB1 hanya berlaku untuk transaksi baru, sedangkan transaksi lama tetap menyimpan *snapshot* tarif PB1 saat transaksi dicatat.
  - **Parameter Geofencing:** Titik koordinat Latitude & Longitude resto dan radius toleransi absensi (meter). *(Pengelolaan Shift Kerja kini berada di Master Data > Shift Kerja, dan pengelolaan Kategori Reservasi berada di Master Data > Kategori Reservasi).*

---

## BAB 5. KEBUTUHAN NON-FUNGSIONAL (NFR)

1. **Arsitektur & Tech Stack:** Aplikasi dibangun menggunakan framework **Laravel 12 (PHP 8.2)** dengan **Tailwind CSS v4**, **Alpine.js**, **Chart.js**, **Yajra DataTables** (*server-side*), **Select2**, **AutoNumeric**, dan **Vite 7**, mendukung responsivitas antarmuka untuk *desktop workstation*, tablet 10 inci / **iPad** pada *counter* kasir POS, dan *smartphone* staf untuk presensi harian.
2. **Kecepatan & Performa:** Waktu respons katalog POS dan eksekusi transaksi di bawah 2 detik pada koneksi internet standar. Tabel data menggunakan paginasi sisi server (*server-side processing*) untuk menjaga stabilitas performa saat data bertumbuh.
3. **Keamanan Sistem & RBAC:** Mekanisme autentikasi berbasis sesi/token aman dengan algoritma *hashing* kata sandi standar industri (`bcrypt`/`Argon2`). Hak akses RBAC diverifikasi secara ketat pada *middleware*/endpoint backend Laravel.
4. **Jejak Audit (*Audit Trail*):** Pencatatan riwayat otomatis terhadap aktivitas penting, seperti pembatalan (*void*) transaksi kasir, modifikasi rekapitulasi presensi & persetujuan lembur oleh SPV/Owner, persetujuan *payroll*, *refund* reservasi, dan penghapusan data.
5. **Kompatibilitas Hardware, Printer Thermal & Browser:**
   - Integrasi HTML5 Geolocation API dan MediaDevices API wajib berjalan di atas protokol **HTTPS**.
   - Pencetakan struk thermal mendukung **Web Bluetooth** (untuk Android/Desktop) atau *utility print* browser. **Khusus untuk perangkat kasir iPad (iOS/iPadOS)**, pencetakan struk wajib mengandalkan **printer jaringan (LAN/Wi-Fi)** atau *print utility* yang kompatibel dengan iOS karena keterbatasan dukungan Web Bluetooth pada Safari/iOS.
6. **Optimasi Media:** Otomasi kompresi citra pada unggahan swafoto presensi dan bukti bayar/*refund* reservasi sebelum disimpan di direktori *storage* guna efisiensi *bandwidth* dan kapasitas penyimpanan.
7. **Perlindungan Anti Double-Input Lapis Server (*Idempotency*):** Seluruh endpoint API/form yang memproses transaksi atau mutasi data kritis (POS, Void, Pembelian, Waste, Pembayaran & Refund Reservasi, Absensi, dan Payroll) wajib menerapkan mekanisme **Idempotency Key** (token unik per percobaan pengiriman) untuk menolak atau mengembalikan respons identik atas permintaan yang terkirim ulang akibat gangguan jaringan atau klik ganda.
8. **Penanganan Race Condition & Konkurensi Data:** Sistem wajib melindungi integritas data dari akses simultan melalui penerapan *Database Transaction* (ACID), penguncian data (*Pessimistic Locking* seperti `SELECT ... FOR UPDATE` / `lockForUpdate()` di Laravel atau *Optimistic Locking*), serta *Unique Constraint* pada skenario kritis:
   - **Kasir (POS) vs Stok Porsi & Waste:** Mencegah *overselling* atau stok negatif saat dua transaksi kasir atau input *waste*/penyesuaian stok memotong porsi menu yang sama secara bersamaan.
   - **Eksekusi Void Transaksi:** Memastikan satu transaksi tidak dapat di-*void* lebih dari satu kali secara bersamaan agar pengembalian stok porsi tidak terjadi ganda.
   - **Pembayaran, Pelunasan & Refund Reservasi:** Mencegah pencatatan pembayaran atau *refund* ganda serta menjaga konsistensi kalkulasi sisa tagihan saat pembaruan termin dilakukan bersamaan.
   - **Absensi Harian & Payroll:** Menegakkan *Unique Constraint* pada kombinasi `(employee_id, attendance_date)` untuk memastikan 1 pegawai maksimal 1 shift per hari (tanpa *double-shift*; jam kerja tambahan dicatat sebagai lembur manual yang disetujui), serta kombinasi pegawai-periode pada tabel `payrolls_records` agar tidak terjadi penerbitan slip gaji ganda.
9. **Penanganan Konflik yang Aman (*Graceful Rollback*):** Apabila terjadi konflik konkurensi (misalnya stok porsi habis sesaat sebelum konfirmasi bayar), sistem wajib melakukan *rollback* transaksi secara penuh dan menampilkan pesan peringatan yang jelas agar pengguna menyegarkan ketersediaan data terbaru.
10. **Ketahanan State Sisi Klien (*POS Cart Session Resilience*):** Penyimpanan draf keranjang POS di sisi klien dirancang ringan, aman dari bentrokan antar-akun (*scoped per user ID*), memiliki batas kedaluwarsa harian otomatis, serta terintegrasi dengan sinkronisasi stok server saat pemulihan.
11. **Sinkronisasi Stok Real-Time (*POS Live Stock Sync*):** Pembaruan saldo stok porsi pada layar POS menggunakan mekanisme *polling* ringan melalui endpoint `GET /pos/stock-sync` dengan target latensi sinkronisasi antar-perangkat kasir dan dapur di bawah 2 detik.
12. **Aturan Penghapusan Global (*Soft Delete Policy*):** Seluruh entitas master dan operasional yang memiliki tombol Hapus Data di halaman/modal Edit wajib menerapkan mekanisme **Soft Delete** (`deleted_at`) di sisi backend agar integritas data historis di Pusat Laporan tetap utuh. Khusus Data Supplier yang masih memiliki riwayat transaksi, penghapusan diblokir secara penuh dengan peringatan.
13. **Validasi Unik (*Unique Constraint*):** Penegakan *Unique Constraint* di level aplikasi dan database pada `username` pegawai, nama metode pembayaran, nama kategori menu, nama kategori reservasi, nama shift kerja, serta nama/kode menu guna mencegah duplikasi.
14. **Ekspor Data:** Sistem hanya menyediakan fitur **Ekspor Laporan dalam format CSV** (`StreamedResponse`) pada modul Pusat Laporan (`GET /pusat-laporan/{slug}/ekspor`) dan Laporan Reservasi (`GET /reservasi/laporan/ekspor`), tanpa fitur *Import* data massal.

---

## BAB 6. RINGKASAN RANCANGAN ENTITAS DATA UTAMA

| Entitas / Tabel | Deskripsi & Relasi Utama |
| :--- | :--- |
| `users_employees` | Menyimpan profil identitas staf dengan **`username` unik** *(kolom `name` telah dihapus)*, kredensial autentikasi terenkripsi, status kerja, relasi peran RBAC, relasi opsional `default_shift_id` ke `work_shifts`, nominal gaji pokok (`base_salary`), dan `deleted_at` (*soft delete*). |
| `restaurant_settings` | Konfigurasi tunggal mencakup identitas struk thermal, kredensial Wi-Fi opsional (`wifi_username`, `wifi_password`), persentase PB1, koordinat GPS, dan radius presensi. |
| `work_shifts` | Master jadwal *multi-shift* operasional restoran (dikelola melalui Master Data > Shift Kerja: nama shift unik, jam masuk, jam pulang, batas toleransi keterlambatan dalam menit, status aktif, `deleted_at`). |
| `menu_categories` | Master kategori sajian untuk pengelompokan katalog dan filter cepat di POS (nama kategori unik, urutan tampil, status aktif, `deleted_at`). |
| `menu_items` | Katalog seluruh lauk prasmanan dan minuman café (kode/nama unik, relasi `category_id`, tipe: Porsi Tunggal Prasmanan vs Paket Menu — stok porsi hanya berlaku dan dipotong untuk item prasmanan, harga jual yang juga menjadi acuan perhitungan kerugian *waste*, ambang batas stok minimum, dan `deleted_at`). |
| `reservation_categories` | Master kategori acara reservasi (nama kategori unik, urutan tampil, status aktif, `deleted_at`) yang menggantikan daftar JSON sebelumnya pada `restaurant_settings`. |
| `suppliers` | Direktori data vendor pemasok bahan makanan dan operasional, dilengkapi dukungan `deleted_at` (*soft delete*). |
| `payment_methods` | Master data metode pembayaran aktif (nama unik: QRIS, Tunai, Mesin EDC, Transfer Bank Manual), tipe tunai/non-tunai, detail informasi rekening/terminal, opsi wajib nomor referensi, urutan tampil, status aktif, dan `deleted_at` (*soft delete*). |
| `purchases` | Header nota penerimaan barang datang dari supplier (`purchase_code`, `supplier_id`, `purchase_date`, `total_cost` akumulasi, `notes`, status lunas). |
| `purchase_items` | Detail rincian banyak barang per nota pembelian (`purchase_id`, `item_name`, `quantity`, `unit`, `total_cost`). |
| `stock_movements_waste` | Log audit perubahan inventaris: *restock* dapur, pengurangan transaksi POS, retur transaksi *void*, dan pencatatan *waste* (mencatat jumlah porsi serta snapshot nilai kerugian berdasarkan harga jual). |
| `pos_transactions` | Header transaksi kasir: relasi `payment_method_id`, total belanja, nilai PB1, atribut `pb1_rate_snapshot` untuk menyimpan snapshot persentase tarif PB1 saat transaksi dicatat, grand total, nominal bayar & uang kembalian (untuk Tunai), nomor referensi pembayaran (untuk EDC/Transfer/QRIS), status (`completed`/`void`), dan identitas kasir (`username`). |
| `pos_transaction_items` | Detail rincian menu dan kuantitas per transaksi kasir; berelasi langsung dengan tabel transaksi dan menu. |
| `reservations` | Rekapitulasi pesanan reservasi event: kategori acara (relasi/acuan `reservation_categories`), tanggal perhelatan, jumlah pax, nilai kontrak, status (`Terjadwal`/`Berlangsung`/`Selesai`/`Dibatalkan`), dan catatan khusus. |
| `reservation_payments` | Riwayat pembayaran bertahap (DP, pelunasan, dan catatan transaksi **refund** jika acara dibatalkan), tenggat jatuh tempo, bukti setor/refund dana, dan status pembayaran. |
| `attendances` | Catatan harian absensi masuk/pulang dengan constraint unik `(employee_id, attendance_date)` (maksimal 1 shift/hari), relasi `shift_id` ke `work_shifts` serta *snapshot* jam masuk/pulang shift saat absensi dicatat, koordinat *latitude-longitude*, path file swafoto, status kepatuhan waktu, serta **jam lembur yang disetujui manual (`approved_overtime_hours`)** oleh SPV/Owner. |
| `payroll_components` | Master aturan komponen gaji dinamis (tipe penambah/pengurang, metode kalkulasi, nominal dasar) yang dikelola Owner. |
| `payrolls_records` | Data rekapitulasi penghitungan gaji berkala per karyawan, akumulasi potongan, tunjangan, kompensasi lembur disetujui, dan slip gaji resmi. |

---

## BAB 7. METRIK KEBERHASILAN & RENCANA PENGEMBANGAN BERTAHAP

### 7.1 Metrik Keberhasilan (*Success Metrics*)
- **Kecepatan Layanan Kasir:** Durasi transaksi pelanggan di meja kasir rata-rata di bawah 30 detik; 100% pesanan tercatat rapi beserta pajak PB1 dan struk thermal.
- **Akurasi Stok & Minimalisasi Selisih:** Perbedaan antara porsi matang dapur dan porsi tercatat ditekan seminimal mungkin melalui pencatatan penjualan, *void*, dan *waste* secara *real-time*.
- **Pengawasan Piutang Reservasi:** *Zero default payment* atas tagihan pelunasan event berkat pelacakan jatuh tempo pembayaran DP dan pelunasan yang terstruktur.
- **Validitas Absensi & Otomasi Payroll:** Seluruh presensi staf terverifikasi valid via swafoto dan koordinat radius GPS; proses kalkulasi penggajian bulanan memangkas waktu kerja manual hingga 70%.

### 7.2 Tahapan Pengembangan (*Development Roadmap*)

| Fase | Fokus Modul & Deliverable | Output Utama | Status |
| :--- | :--- | :--- | :--- |
| **Fase 1** | Fondasi arsitektur **Laravel 12 (PHP 8.2)**, integrasi template Nexora UI, autentikasi berbasis `username` & *Landing Page Default* per role, Profile Dropdown, penegakan RBAC 5 role, modul Master Data (Kategori Menu, Menu & Paket, Kategori Reservasi, Supplier, Metode Pembayaran, Shift Kerja) & Pengaturan (Pegawai & Hak Akses, Pengaturan Resto). | Kerangka dasar sistem web dengan hak akses terisolasi per role. | Selesai |
| **Fase 2** | Antarmuka POS Kasir multi-metode bayar + kalkulasi PB1 + *polling* sinkronisasi stok (`GET /pos/stock-sync`) + *Cart Session Resilience*, modal pratinjau & cetak struk thermal (termasuk logo & info Wi-Fi), Riwayat Transaksi & Void (retur stok otomatis), Barang Datang multi-item (`purchase_items`), Stok Porsi Menu & Waste berbasis DataTables *server-side*. | Fungsionalitas operasional kasir, stok porsi, dan pembelian berjalan stabil. | Selesai |
| **Fase 3** | Pendaftaran dan Jadwal Reservasi Acara (modal form & master Kategori Reservasi), mekanisme Pembayaran DP, Pelunasan & **Refund pembatalan** (akses *read-only* status bagi Pelayan), serta Laporan Khusus Reservasi per kategori acara. | Tata kelola pemesanan event dan pengawasan piutang beroperasi mandiri. | Selesai |
| **Fase 4** | Absensi Harian staf berbasis swafoto (kesiapan kamera & penanganan error), verifikasi geofencing GPS, *multi-shift* kerja (unik 1 Clock-In/hari per pegawai), Rekap Kehadiran dengan **input/persetujuan lembur manual**, Konfigurasi Komponen Gaji dinamis, serta kalkulasi otomatis Payroll dan Slip Gaji. | Otomasi pemantauan presensi dan penghitungan gaji staf siap pakai. | Selesai |
| **Fase 5** | Konsolidasi Dashboard utama, Halaman Pusat Laporan berbasis *grid card* (7 laporan dengan ekspor CSV), penyempurnaan UI (DataTables *server-side*, AutoNumeric, logo/favicon Bu Ais, modal CRUD). | Sistem lengkap dan siap UAT/Go-Live pada outlet Bu Ais. | Selesai |

### 7.3 Catatan Revisi Dokumen (v1.1 → v1.2)
- **Standarisasi Identitas Pengguna:** Menghapus kolom `name` dari `users_employees` dan menyeragamkan seluruh tampilan serta autentikasi menggunakan `username` unik.
- **Restrukturisasi Navigasi Sidebar:** Memisahkan grup *Pembelian* dan *Stok* (menjadi 8 grup accordion), memindahkan *Pegawai & Hak Akses* ke grup *Pengaturan*, serta menambahkan *Kategori Reservasi* dan *Shift Kerja* ke grup *Master Data*.
- **Pola UI DataTables & Modal CRUD:** Beralih dari formulir halaman penuh ke dialog modal pada halaman Index berbasis `yajra/laravel-datatables-oracle` (*server-side*) dan **AutoNumeric** untuk input nominal/angka.
- **Pembelian Multi-Item:** Menambahkan tabel `purchase_items` sehingga 1 nota pembelian dapat memuat banyak barang.
- **Struk Thermal & Pengaturan Wi-Fi:** Menambahkan `wifi_username` dan `wifi_password` di `restaurant_settings`, modal pratinjau struk (`?modal=1`), serta logo Bu Ais pada struk thermal.
- **Penguatan Absensi Harian:** Menegakkan constraint unik `(employee_id, attendance_date)` (maksimal 1 Clock-In/hari per pegawai) serta peningkatan validasi kesiapan kamera WebRTC dan penanganan error.
- **Penyelarasan Teknis:** Menyesuaikan spesifikasi *tech stack* (Laravel 12, Tailwind CSS v4, Alpine.js, Chart.js, Yajra DataTables, Select2, AutoNumeric, Vite 7), sinkronisasi stok POS (`GET /pos/stock-sync`), dan format ekspor laporan (CSV `StreamedResponse`).
