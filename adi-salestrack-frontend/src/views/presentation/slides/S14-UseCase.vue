<script lang="ts">
export const title = 'Use Case Diagram'
export const notes = `
Use case diagram ADI SalesTrack (Gambar 4.2) berisi 18 use case di dalam batas sistem dan tiga aktor: Sales, Manager Sales, dan Admin. Setiap aktor dihubungkan langsung dengan garis asosiasi sesuai hak akses di aplikasi, tanpa pewarisan antar aktor.

Dipakai ketiga aktor: UC-01 Login dan Logout, UC-07 Lihat Dashboard & Data Penjualan, UC-15 Cetak Laporan.
Sales: UC-04 Kelola Opportunity, UC-05 Catat Aktivitas Penjualan, UC-06 Kelola Transaksi Penjualan, UC-18 Lihat Hasil Prediksi (hanya yang sudah dipublikasikan).
Manager Sales: UC-08 Simulasi Monte Carlo, UC-09 Rekomendasi & What-If, UC-10 Evaluasi Akurasi (MAPE), UC-12 Validasi Transaksi, UC-13 Kelola Target Penjualan, UC-14 Publikasi Hasil Prediksi, UC-18 Lihat Hasil Prediksi.
Admin: UC-02 Kelola Pengguna dan Hak Akses, UC-03 Kelola Master Data, UC-11 Impor Data Historis, UC-16 Monitoring Aktivitas Pengguna, UC-17 Kelola Konfigurasi Sistem.

Rincian tiap use case ada di Tabel 4.1 sampai 4.18, dan matriks hak akses ada di Tabel 4.19.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import DiagramView from '../components/DiagramView.vue'
import useCase from '../diagrams/useCase'

const access = [
  { actor: 'Sales', ucs: 'UC-01, 04, 05, 06, 07, 15, 18', n: 7 },
  { actor: 'Manager Sales', ucs: 'UC-01, 07, 08, 09, 10, 12, 13, 14, 15, 18', n: 10 },
  { actor: 'Admin', ucs: 'UC-01, 02, 03, 07, 11, 15, 16, 17', n: 8 },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Use Case Diagram" subtitle="18 use case · 3 aktor (Sales, Manager Sales, Admin) · asosiasi langsung sesuai hak akses">
    <div class="flex h-full min-h-0 flex-col gap-5 md:flex-row">
      <div class="rv-zoom min-h-[22rem] flex-1 md:min-h-0" style="--d: 2">
        <DiagramView :diagram="useCase" fit="contain" edges-below />
      </div>
      <div class="flex shrink-0 flex-col justify-center gap-3 md:w-[15rem]">
        <div v-for="(a, i) in access" :key="a.actor" class="rv-right rounded-xl bg-white p-4 ring-1 ring-slate-200" :style="{ '--d': i + 3 }">
          <div class="flex items-baseline justify-between">
            <p class="font-bold text-slate-900">{{ a.actor }}</p>
            <p class="text-2xl font-extrabold tabular-nums text-primary-600">{{ a.n }}</p>
          </div>
          <p class="mt-1 text-sm text-slate-500">{{ a.ucs }}</p>
        </div>
        <p class="rv text-xs leading-relaxed text-slate-400" style="--d: 7">Gambar 4.2 · rincian pada Tabel 4.1 – 4.19</p>
      </div>
    </div>
  </SlideFrame>
</template>
