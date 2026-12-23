<script lang="ts">
export const title = 'Saran'
export const notes = `
[DRAFT — BAB V belum ditulis. Sesuaikan setelah BAB V selesai.]

Saran untuk pengembangan berikutnya:
1. Menguji model dengan data riil perusahaan dan periode yang lebih panjang, karena penelitian ini memakai data simulasi.
2. Menambahkan faktor eksternal (musim, kondisi ekonomi, kebijakan principal) atau membandingkan dengan metode lain seperti regresi atau ARIMA.
3. Melengkapi modul manajemen target penjualan dan pembandingan realisasi vs target secara otomatis.
4. Melakukan pengujian performa, beban, dan keamanan yang belum dicakup penelitian ini.
`
</script>

<script setup lang="ts">
import { Database, FlaskConical, Lock, Target } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'

const items = [
  { icon: Database, t: 'Data riil & periode lebih panjang', d: 'Validasi model memakai data asli perusahaan, bukan data dummy.' },
  { icon: FlaskConical, t: 'Faktor eksternal & metode pembanding', d: 'Musim, ekonomi, kebijakan principal; bandingkan dengan regresi atau ARIMA.' },
  { icon: Target, t: 'Manajemen target penjualan', d: 'Target per sales/periode dan perbandingan otomatis dengan realisasi.' },
  { icon: Lock, t: 'Uji performa & keamanan', d: 'Load testing, skalabilitas, dan pengujian keamanan menyeluruh.' },
]
</script>

<template>
  <SlideFrame kicker="Penutup · BAB V" title="Saran" draft>
    <div class="grid h-full content-center gap-4 md:grid-cols-2">
      <div
        v-for="(it, i) in items"
        :key="it.t"
        class="rv group flex gap-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition-all hover:-translate-y-0.5 hover:shadow-lg"
        :style="{ '--d': i * 1.5 }"
      >
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600 transition-colors group-hover:bg-primary-600 group-hover:text-white">
          <component :is="it.icon" class="h-6 w-6" />
        </span>
        <div>
          <p class="text-lg font-bold text-slate-900">{{ it.t }}</p>
          <p class="mt-1 text-[1rem] text-slate-600">{{ it.d }}</p>
        </div>
      </div>
    </div>
  </SlideFrame>
</template>
