<script lang="ts">
export const title = 'Tujuan Penelitian'
export const notes = `
Setiap rumusan masalah punya tujuan dan bukti capaian (Tabel tujuan BAB I).

RM-01: menerapkan Monte Carlo untuk memprediksi pendapatan produk dan jasa. Buktinya terbentuk distribusi probabilitas, probabilitas kumulatif, interval bilangan acak, dan estimasi per produk/jasa serta total.
RM-02: merancang dan membangun ADI SalesTrack. Buktinya hasil Black Box Testing.
RM-03: mengevaluasi tingkat kesalahan prediksi dengan MAPE terhadap realisasi.
RM-04: menyediakan informasi estimasi pendapatan lewat dashboard dan laporan sebagai bahan pertimbangan manajemen.
`
</script>

<script setup lang="ts">
import { CheckCircle2 } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'

// Kutipan tabel tujuan BAB I.
const goals = [
  {
    key: 'rm1',
    label: 'RM-01 · Algoritma',
    goal: 'Menerapkan algoritma Monte Carlo untuk memprediksi potensi pendapatan penjualan produk dan jasa berdasarkan data historis penjualan PT All Data International.',
    proof: 'Terbentuknya distribusi probabilitas, probabilitas kumulatif, interval bilangan acak, serta hasil simulasi yang menghasilkan estimasi pendapatan per produk/jasa dan total pendapatan.',
  },
  {
    key: 'rm2',
    label: 'RM-02 · Sistem Web',
    goal: 'Merancang dan membangun sistem manajemen penjualan berbasis web ADI SalesTrack yang dapat mengelola data penjualan serta mengintegrasikan fitur prediksi pendapatan menggunakan algoritma Monte Carlo.',
    proof: 'Hasil pengujian fungsional menggunakan Black Box Testing yang menunjukkan bahwa fungsi sistem berjalan sesuai kebutuhan dan skenario pengujian yang telah ditentukan.',
  },
  {
    key: 'rm3',
    label: 'RM-03 · Akurasi',
    goal: 'Mengevaluasi tingkat kesalahan hasil prediksi pendapatan menggunakan algoritma Monte Carlo dengan membandingkan hasil prediksi terhadap realisasi pendapatan penjualan pada periode yang sama menggunakan metode MAPE.',
    proof: 'Nilai MAPE yang diperoleh dari perbandingan hasil prediksi dengan realisasi pendapatan pada periode yang sama. Nilai tersebut menunjukkan tingkat kesalahan prediksi.',
  },
  {
    key: 'rm4',
    label: 'RM-04 · Pendukung Keputusan',
    goal: 'Menyediakan informasi estimasi potensi pendapatan melalui fitur dashboard dan laporan ADI SalesTrack sebagai bahan pertimbangan bagi manajemen PT All Data International.',
    proof: 'Tersedianya informasi estimasi pendapatan, skenario prediksi, dashboard, dan laporan yang dapat diakses oleh manajemen untuk mendukung perencanaan target pendapatan, evaluasi peluang penjualan, dan penentuan strategi penjualan.',
  },
]
</script>

<template>
  <SlideFrame kicker="Pendahuluan · 1.5" title="Tujuan Penelitian">
    <SlideTabs :tabs="goals.map((g) => ({ key: g.key, label: g.label }))" vertical class="h-full">
      <template v-for="g in goals" :key="g.key" #[g.key]>
        <div class="grid h-full content-start gap-4">
          <div class="rv rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200" style="--d: 0">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-primary-600">Tujuan</p>
            <p class="mt-2 text-[1.3rem] font-semibold leading-snug text-slate-900">{{ g.goal }}</p>
          </div>
          <div class="rv flex gap-4 rounded-2xl bg-emerald-50 p-6 ring-1 ring-emerald-200" style="--d: 2">
            <CheckCircle2 class="h-7 w-7 shrink-0 text-emerald-600" />
            <div>
              <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">Bukti capaian</p>
              <p class="mt-1.5 text-[1.05rem] leading-relaxed text-slate-700">{{ g.proof }}</p>
            </div>
          </div>
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
