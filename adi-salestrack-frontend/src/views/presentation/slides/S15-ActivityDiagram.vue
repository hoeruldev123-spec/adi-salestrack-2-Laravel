<script lang="ts">
export const title = 'Activity Diagram'
export const notes = `
Activity diagram disusun untuk setiap use case, jadi ada 10 diagram (Gambar 4.3 sampai 4.12). Setiap diagram punya dua swimlane: aktor yang menjalankan use case dan Sistem ADI SalesTrack, serta memuat skenario utama dan alternatif sesuai Tabel 4.1 sampai 4.10. Notasinya: initial node, action, decision dengan guard, dan activity final.

(UC-01 Login) Activity diagram Login dimulai saat pengguna (Sales, Manager Sales, atau Admin) membuka halaman awal dan menekan Login. Sistem menampilkan verifikasi reCAPTCHA; setelah lolos, form login ditampilkan. Pengguna mengisi email, password, dan opsi Ingat saya lalu menekan tombol Login. Jika kredensial salah, sistem menampilkan pesan login gagal dan pengguna mengisi ulang form. Jika akun nonaktif, sistem menampilkan pesan akun nonaktif. Jika valid, sistem membuat token akses (Sanctum) dan menampilkan dashboard serta menu sesuai role.
(UC-02 Kelola Pengguna) Admin atau Manager Sales membuka menu Pengguna dan sistem menampilkan daftar pengguna. Aktor memilih Tambah/Ubah pengguna, mengisi nama, email, password dan role, lalu menekan Simpan. Sistem memvalidasi data (email unik dan field wajib). Jika data tidak valid, sistem menampilkan pesan galat dan aktor memperbaiki isian. Jika valid, sistem menyimpan data dan memperbarui daftar pengguna.
(UC-03 Kelola Master Data) Admin atau Manager Sales membuka menu Master Data, memilih jenis master data, lalu menambah, mengubah, atau menghapus data dan menekan Simpan. Sistem memvalidasi data dan menampilkan pesan galat jika data tidak valid. Pada penghapusan, sistem memeriksa apakah data masih dipakai opportunity atau transaksi; jika masih dipakai, penghapusan ditolak. Jika semua pemeriksaan lolos, sistem menyimpan perubahan dan menampilkan daftar terbaru.
(UC-04 Kelola Opportunity) Sales, Manager Sales, atau Admin membuka menu Opportunity, memilih Tambah/Ubah opportunity, mengisi data opportunity beserta item produk, lalu menekan Simpan. Sistem memvalidasi data; jika tidak valid, pesan galat ditampilkan pada form. Jika valid, sistem menghitung subtotal dan mengunci harga (snapshot pricing), menyimpan opportunity beserta histori tahapnya, lalu menampilkannya pada daftar pipeline.
(UC-05 Catat Aktivitas) Sales, Manager Sales, atau Admin membuka detail opportunity atau menu Aktivitas, memilih Tambah Aktivitas, mengisi jenis, tanggal dan catatan aktivitas, lalu menekan Simpan. Sistem memvalidasi data. Jika tidak valid, pesan galat ditampilkan. Jika valid, aktivitas disimpan dan ditampilkan pada riwayat opportunity.
(UC-06 Catat Transaksi) Sales atau Admin membuka menu Transaksi, memilih Tambah Transaksi, memilih opportunity terkait (opsional), mengisi nilai, tanggal, status dan item, lalu menekan Simpan. Sistem memvalidasi data; jika tidak valid, pesan galat ditampilkan. Jika valid, sistem membuat nomor transaksi dan menyimpan transaksi beserta item. Bila transaksi terkait opportunity dan berstatus PAID, sistem otomatis mengubah status opportunity menjadi Won, lalu transaksi ditampilkan pada daftar.
(UC-07 Dashboard & Laporan) Sales, Manager Sales, atau Admin membuka menu Dashboard/Laporan. Sistem mengambil data sesuai role (Sales hanya melihat datanya sendiri) lalu menampilkan KPI, grafik dan tabel. Aktor dapat memilih filter periode (tahun atau rentang tahun). Jika data pada periode tersebut kosong, sistem menampilkan keterangan "Belum ada data". Jika tersedia, laporan ditampilkan sesuai filter.
(UC-08 Simulasi Monte Carlo) Manager Sales atau Admin membuka menu Forecast, memilih Buat Forecast, mengisi nama, tipe forecast, periode, principal dan jumlah iterasi, lalu menekan Jalankan Simulasi. Sistem memvalidasi parameter; jika tidak valid, pesan galat ditampilkan. Jika valid, forecast run disimpan dan dimasukkan ke antrean (queue). Sistem mengambil data historis atau opportunity sesuai tipe forecast, menjalankan iterasi Monte Carlo dengan bilangan acak, lalu menghitung P10, P50, P90 dan rata-rata. Jika tidak ada data yang dapat disimulasikan, sistem mencatat peringatan. Hasil disimpan dengan status COMPLETED, kemudian grafik distribusi dan tabel persentil ditampilkan.
(UC-09 Rekomendasi & What-If) Manager Sales atau Admin membuka menu Rekomendasi dan sistem mengambil rekomendasi dari forecast run. Jika belum ada, sistem menampilkan keterangan "Belum ada rekomendasi untuk filter ini." Jika ada, daftar rekomendasi beserta prioritas ditampilkan. Untuk What-If, aktor membuka Detail Forecast, memilih Buat Scenario, mengisi parameter, lalu menyimpan. Sistem menyimpan skenario, menjalankan simulasi dengan parameter skenario, kemudian menampilkan perbandingannya dengan baseline.
(UC-10 Evaluasi MAPE) Manager Sales atau Admin membuka Detail Forecast dan memilih Evaluasi. Sistem mengambil nilai prediksi dan realisasi per bulan, menghitung APE dan MAPE, lalu menjalankan backtest tahunan. Jika belum ada transaksi realisasi, sistem menampilkan pesan "Belum ada transaksi untuk backtest tahunan." Jika ada, sistem menampilkan MAPE, akurasi, tabel dan grafik prediksi dibandingkan realisasi.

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

const items = [
  { key: 'uc01', label: 'Login', fig: 'Gambar 4.3', d: actUc01 },
  { key: 'uc02', label: 'Kelola Pengguna', fig: 'Gambar 4.4', d: actUc02 },
  { key: 'uc03', label: 'Kelola Master Data', fig: 'Gambar 4.5', d: actUc03 },
  { key: 'uc04', label: 'Kelola Opportunity', fig: 'Gambar 4.6', d: actUc04 },
  { key: 'uc05', label: 'Catat Aktivitas', fig: 'Gambar 4.7', d: actUc05 },
  { key: 'uc06', label: 'Catat Transaksi', fig: 'Gambar 4.8', d: actUc06 },
  { key: 'uc07', label: 'Dashboard & Laporan', fig: 'Gambar 4.9', d: actUc07 },
  { key: 'uc08', label: 'Simulasi Monte Carlo', fig: 'Gambar 4.10', d: actUc08 },
  { key: 'uc09', label: 'Rekomendasi & What-If', fig: 'Gambar 4.11', d: actUc09 },
  { key: 'uc10', label: 'Evaluasi MAPE', fig: 'Gambar 4.12', d: actUc10 },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Activity Diagram" subtitle="10 diagram, satu per use case (Gambar 4.3 – 4.12) · swimlane aktor dan sistem">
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
