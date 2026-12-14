<script lang="ts">
export const title = 'Rumusan Masalah'
export const notes = `
Rumusan masalah penelitian ini ada empat (dikutip dari BAB I yang sudah disetujui):

1. Bagaimana menerapkan algoritma Monte Carlo untuk memprediksi pendapatan penjualan produk dan jasa berdasarkan data historis penjualan?
2. Bagaimana merancang dan membangun sistem berbasis web yang dapat mengolah data penjualan dan menampilkan hasil prediksi pendapatan dengan algoritma Monte Carlo?
3. Seberapa akurat hasil prediksi pendapatan dari algoritma Monte Carlo jika dibandingkan dengan data penjualan aktual, diukur dengan MAPE?
4. Bagaimana sistem ini dapat membantu merencanakan stok, target penjualan, dan strategi pemasaran berdasarkan hasil prediksi?
`
</script>

<script setup lang="ts">
import { Calculator, Gauge, Monitor, Target } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'

// Kutipan BAB I (sudah disetujui dosen) — jangan diubah.
const items = [
  {
    icon: Calculator,
    q: 'Bagaimana menerapkan algoritma Monte Carlo untuk memprediksi pendapatan penjualan produk dan jasa berdasarkan data historis penjualan?',
  },
  {
    icon: Monitor,
    q: 'Bagaimana merancang dan membangun sistem berbasis web yang dapat mengolah data penjualan dan menampilkan hasil prediksi pendapatan dengan algoritma Monte Carlo?',
  },
  {
    icon: Gauge,
    q: 'Seberapa akurat hasil prediksi pendapatan dari algoritma Monte Carlo jika dibandingkan dengan data penjualan aktual, diukur dengan tingkat akurasi atau nilai error seperti MAPE?',
  },
  {
    icon: Target,
    q: 'Bagaimana sistem ini dapat membantu pemilik usaha merencanakan stok, target penjualan, dan strategi pemasaran berdasarkan hasil prediksi?',
  },
]
</script>

<template>
  <SlideFrame kicker="Pendahuluan · 1.3" title="Rumusan Masalah">
    <div class="grid h-full content-center gap-4 md:grid-cols-2">
      <div
        v-for="(it, i) in items"
        :key="i"
        class="rv group flex gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:ring-primary-300"
        :style="{ '--d': i * 1.5 }"
      >
        <div class="flex flex-col items-center gap-2">
          <span class="font-mono text-xs font-bold text-primary-600">RM-0{{ i + 1 }}</span>
          <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary-50 text-primary-600 transition-colors group-hover:bg-primary-600 group-hover:text-white">
            <component :is="it.icon" class="h-6 w-6" />
          </span>
        </div>
        <p class="text-[1.08rem] leading-relaxed text-slate-700">{{ it.q }}</p>
      </div>
    </div>
  </SlideFrame>
</template>
