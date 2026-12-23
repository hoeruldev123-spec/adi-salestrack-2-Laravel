<script lang="ts">
export const title = 'Use Case Diagram'
export const notes = `
Use case diagram ADI SalesTrack (Gambar 4.2) berisi 10 use case di dalam batas sistem dan tiga aktor: Sales, Manager Sales, dan Admin. Setiap aktor dihubungkan langsung dengan garis asosiasi sesuai hak akses di aplikasi, tanpa pewarisan antar aktor.

Ketiga aktor terhubung ke UC-01 Login.
Sales: UC-04 Kelola Opportunity, UC-05 Catat Aktivitas Penjualan, UC-06 Catat Transaksi Penjualan, UC-07 Lihat Dashboard & Laporan.
Manager Sales: UC-02 Kelola Pengguna (khusus akun Sales), UC-03 Kelola Master Data, UC-04, UC-05, UC-07, UC-08 Jalankan Simulasi Monte Carlo, UC-09 Lihat Rekomendasi & What-If, UC-10 Evaluasi Akurasi (MAPE). Manager hanya melihat transaksi, tidak mencatatnya.
Admin terhubung ke seluruh use case.

Rincian tiap use case ada di Tabel 4.1 sampai 4.10.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import DiagramView from '../components/DiagramView.vue'
import useCase from '../diagrams/useCase'

const access = [
  { actor: 'Sales', ucs: 'UC-01, 04, 05, 06, 07', n: 5 },
  { actor: 'Manager Sales', ucs: 'Semua kecuali UC-06', n: 9 },
  { actor: 'Admin', ucs: 'UC-01 s.d. UC-10', n: 10 },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Use Case Diagram" subtitle="10 use case · 3 aktor (Sales, Manager Sales, Admin) · asosiasi langsung sesuai hak akses">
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
        <p class="rv text-xs leading-relaxed text-slate-400" style="--d: 7">Gambar 4.2 · rincian pada Tabel 4.1 – 4.10</p>
      </div>
    </div>
  </SlideFrame>
</template>
