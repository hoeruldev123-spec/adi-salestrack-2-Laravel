<script lang="ts">
export const title = 'Activity Diagram'
export const notes = `
Activity diagram disusun untuk setiap use case, jadi ada 18 diagram (Gambar 4.3 sampai 4.20). Setiap diagram punya dua swimlane: aktor yang menjalankan use case dan Sistem ADI SalesTrack, serta memuat skenario utama dan alternatif sesuai Tabel 4.1 sampai 4.18. Notasinya: initial node, action, decision dengan guard, dan activity final.

(UC-01 Login & Logout) Activity diagram Login dimulai saat pengguna (Sales, Manager Sales, atau Admin) membuka halaman awal dan menekan Login. Sistem menampilkan verifikasi reCAPTCHA; setelah lolos, form login ditampilkan. Pengguna mengisi email, password, dan opsi Ingat saya lalu menekan tombol Login. Jika kredensial salah, sistem menampilkan pesan login gagal dan pengguna mengisi ulang form. Jika akun nonaktif, sistem menampilkan pesan akun nonaktif. Jika valid, sistem membuat token akses (Sanctum) dan menampilkan dashboard serta menu sesuai role. Saat pengguna menekan Logout, sistem menghapus token dan kembali ke halaman awal.
(UC-02 Kelola Pengguna) Admin membuka menu Pengguna dan sistem menampilkan daftar pengguna. Aktor memilih Tambah/Ubah pengguna, mengisi nama, email, password dan role, lalu menekan Simpan. Sistem memvalidasi data (email unik dan field wajib). Jika data tidak valid, sistem menampilkan pesan galat dan aktor memperbaiki isian. Jika valid, sistem menyimpan data dan memperbarui daftar pengguna.
(UC-03 Kelola Master Data) Admin membuka menu Master Data, memilih jenis master data, lalu menambah, mengubah, atau menghapus data dan menekan Simpan. Sistem memvalidasi data dan menampilkan pesan galat jika data tidak valid. Pada penghapusan, sistem memeriksa apakah data masih dipakai opportunity atau transaksi; jika masih dipakai, penghapusan ditolak. Jika semua pemeriksaan lolos, sistem menyimpan perubahan dan menampilkan daftar terbaru.
(UC-04 Kelola Opportunity) Sales membuka menu Opportunity, memilih Tambah/Ubah opportunity, mengisi data opportunity beserta item produk, lalu menekan Simpan. Sistem memvalidasi data; jika tidak valid, pesan galat ditampilkan pada form. Jika valid, sistem menghitung subtotal dan mengunci harga (snapshot pricing), menyimpan opportunity beserta histori tahapnya, lalu menampilkannya pada daftar pipeline.
(UC-05 Catat Aktivitas) Sales membuka detail opportunity atau menu Aktivitas, memilih Tambah Aktivitas, mengisi jenis, tanggal dan catatan aktivitas, lalu menekan Simpan. Sistem memvalidasi data. Jika tidak valid, pesan galat ditampilkan. Jika valid, aktivitas disimpan dan ditampilkan pada riwayat opportunity.
(UC-06 Kelola Transaksi) Sales membuka menu Transaksi dan melihat daftar beserta status validasinya, lalu memilih Tambah atau Ubah Transaksi. Jika transaksi sudah divalidasi, sistem menolak perubahan. Jika belum, Sales memilih opportunity (opsional), mengisi tanggal, status pembayaran, dan item, lalu menekan Simpan. Data yang valid disimpan dengan status Menunggu Validasi.
(UC-07 Dashboard & Data) Sales, Manager Sales, atau Admin membuka menu Dashboard atau Transaksi. Sistem mengambil data sesuai role (Sales hanya datanya sendiri), lalu menampilkan KPI, grafik, tabel, serta target dan realisasi. Aktor dapat memilih filter periode. Jika data kosong, sistem menampilkan keterangan "Belum ada data".
(UC-08 Simulasi Monte Carlo) Manager Sales membuka menu Forecast, memilih Buat Forecast, mengisi nama, tipe forecast, periode, principal dan jumlah iterasi, lalu menekan Jalankan Simulasi. Sistem memvalidasi parameter; jika tidak valid, pesan galat ditampilkan. Jika valid, forecast run disimpan dan dimasukkan ke antrean (queue). Sistem mengambil data historis atau opportunity sesuai tipe forecast, menjalankan iterasi Monte Carlo dengan bilangan acak, lalu menghitung P10, P50, P90 dan rata-rata. Jika tidak ada data yang dapat disimulasikan, sistem mencatat peringatan. Hasil disimpan dengan status COMPLETED, kemudian grafik distribusi dan tabel persentil ditampilkan.
(UC-09 Rekomendasi & What-If) Manager Sales membuka menu Rekomendasi dan sistem mengambil rekomendasi dari forecast run. Jika belum ada, sistem menampilkan keterangan "Belum ada rekomendasi untuk filter ini." Jika ada, daftar rekomendasi beserta prioritas ditampilkan. Untuk What-If, aktor membuka Detail Forecast, memilih Buat Scenario, mengisi parameter, lalu menyimpan. Sistem menyimpan skenario, menjalankan simulasi dengan parameter skenario, kemudian menampilkan perbandingannya dengan baseline.
(UC-10 Evaluasi MAPE) Manager Sales membuka Detail Forecast dan memilih Evaluasi. Sistem mengambil nilai prediksi dan realisasi per bulan, menghitung APE dan MAPE, lalu menjalankan backtest tahunan. Jika belum ada transaksi realisasi, sistem menampilkan pesan "Belum ada transaksi untuk backtest tahunan." Jika ada, sistem menampilkan MAPE, akurasi, tabel dan grafik prediksi dibandingkan realisasi.
(UC-11 Impor Data Historis) Admin membuka menu Impor Data Historis, mengunduh template bila perlu, lalu memilih file CSV. Sistem memeriksa format file dan setiap baris, kemudian menampilkan pratinjau baris valid dan baris bermasalah. Setelah Admin menekan Impor, hanya baris valid yang disimpan dengan status Menunggu Validasi dan riwayat impornya dicatat.
(UC-12 Validasi Transaksi) Manager Sales membuka menu Validasi Transaksi, memilih satu atau beberapa transaksi, lalu menyetujui atau menolaknya dengan alasan. Transaksi yang disetujui berstatus Tervalidasi. Bila terkait opportunity dan sudah PAID, status opportunity berubah menjadi Won.
(UC-13 Kelola Target) Manager Sales membuka menu Target Penjualan, memilih Sales dan tahun, lalu mengisi nilai target. Sistem memastikan hanya ada satu target per Sales per tahun, menyimpannya, dan menghitung pencapaian dari realisasi dibagi target.
(UC-14 Publikasi Prediksi) Manager Sales membuka Detail Forecast dan memilih Setujui & Publikasikan. Sistem hanya mempublikasikan simulasi yang sudah selesai. Setelah dipublikasikan, hasilnya dapat dilihat Sales. Publikasi dapat dibatalkan.
(UC-15 Cetak Laporan) Aktor membuka menu Laporan dan memilih jenis serta periode. Sistem mengambil data sesuai role (Sales hanya datanya sendiri) dan menampilkan pratinjau. Laporan dapat dicetak oleh semua role, sedangkan unduhan CSV khusus Manager Sales.
(UC-16 Monitoring Aktivitas) Admin membuka menu Riwayat Aktivitas dan melihat waktu, pengguna, modul, serta aktivitasnya. Admin dapat memfilter berdasarkan pengguna, modul, atau tanggal.
(UC-17 Konfigurasi Sistem) Admin membuka menu Konfigurasi Sistem, mengubah nilai, lalu menekan Simpan. Sistem memvalidasi nilai, menyimpan dan menerapkannya, lalu menampilkan pesan berhasil.
(UC-18 Hasil Prediksi) Sales atau Manager Sales membuka menu Hasil Prediksi. Sales hanya melihat hasil yang sudah dipublikasikan. Setelah memilih satu hasil, sistem menampilkan P10, P50, P90, rata-rata, dan grafik distribusinya.

Daftar use case di kiri bisa dipilih langsung atau dilewati dengan panah kanan/kiri. Diagram bisa di-scroll atau di-drag, dan diperbesar dengan tombol + / −.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import DiagramView from '../components/DiagramView.vue'
import actUc01 from '../diagrams/actUc01'
import actUc02 from '../diagrams/actUc02'
import actUc03 from '../diagrams/actUc03'
import actUc04 from '../diagrams/actUc04'
import actUc05 from '../diagrams/actUc05'
import actUc06 from '../diagrams/actUc06'
import actUc07 from '../diagrams/actUc07'
import actUc08 from '../diagrams/actUc08'
import actUc09 from '../diagrams/actUc09'
import actUc10 from '../diagrams/actUc10'
import actUc11 from '../diagrams/actUc11'
import actUc12 from '../diagrams/actUc12'
import actUc13 from '../diagrams/actUc13'
import actUc14 from '../diagrams/actUc14'
import actUc15 from '../diagrams/actUc15'
import actUc16 from '../diagrams/actUc16'
import actUc17 from '../diagrams/actUc17'
import actUc18 from '../diagrams/actUc18'

const items = [
  { key: 'uc01', label: 'Login & Logout', fig: 'Gambar 4.3', d: actUc01 },
  { key: 'uc02', label: 'Kelola Pengguna', fig: 'Gambar 4.4', d: actUc02 },
  { key: 'uc03', label: 'Kelola Master Data', fig: 'Gambar 4.5', d: actUc03 },
  { key: 'uc04', label: 'Kelola Opportunity', fig: 'Gambar 4.6', d: actUc04 },
  { key: 'uc05', label: 'Catat Aktivitas', fig: 'Gambar 4.7', d: actUc05 },
  { key: 'uc06', label: 'Kelola Transaksi', fig: 'Gambar 4.8', d: actUc06 },
  { key: 'uc07', label: 'Dashboard & Data', fig: 'Gambar 4.9', d: actUc07 },
  { key: 'uc08', label: 'Simulasi Monte Carlo', fig: 'Gambar 4.10', d: actUc08 },
  { key: 'uc09', label: 'Rekomendasi & What-If', fig: 'Gambar 4.11', d: actUc09 },
  { key: 'uc10', label: 'Evaluasi MAPE', fig: 'Gambar 4.12', d: actUc10 },
  { key: 'uc11', label: 'Impor Data Historis', fig: 'Gambar 4.13', d: actUc11 },
  { key: 'uc12', label: 'Validasi Transaksi', fig: 'Gambar 4.14', d: actUc12 },
  { key: 'uc13', label: 'Kelola Target', fig: 'Gambar 4.15', d: actUc13 },
  { key: 'uc14', label: 'Publikasi Prediksi', fig: 'Gambar 4.16', d: actUc14 },
  { key: 'uc15', label: 'Cetak Laporan', fig: 'Gambar 4.17', d: actUc15 },
  { key: 'uc16', label: 'Monitoring Aktivitas', fig: 'Gambar 4.18', d: actUc16 },
  { key: 'uc17', label: 'Konfigurasi Sistem', fig: 'Gambar 4.19', d: actUc17 },
  { key: 'uc18', label: 'Hasil Prediksi', fig: 'Gambar 4.20', d: actUc18 },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Activity Diagram" subtitle="18 diagram, satu per use case (Gambar 4.3 – 4.20) · swimlane aktor dan sistem">
    <SlideTabs :tabs="items.map((i) => ({ key: i.key, label: i.label }))" vertical dense class="h-full">
      <template v-for="it in items" :key="it.key" #[it.key]>
        <div class="relative h-full">
          <span class="pointer-events-none absolute bottom-3 left-3 z-10 rounded-md bg-white/90 px-2 py-0.5 text-xs font-semibold text-slate-500 ring-1 ring-slate-200">{{ it.fig }}</span>
          <DiagramView :diagram="it.d" fit="width" :max-scale="1.05" />
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
