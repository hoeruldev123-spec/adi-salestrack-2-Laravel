<script lang="ts">
export const title = 'Metodologi Penelitian'
export const notes = `
Penelitian ini memakai pendekatan eksperimen untuk menerapkan dan mengevaluasi Monte Carlo, dan pengembangan sistemnya memakai metode Incremental Development.

Tahapannya: identifikasi masalah, pengumpulan informasi dan analisis kebutuhan (observasi, wawancara sales dan manager sales, studi pustaka), pengumpulan dan pengolahan data 2020–2025, perancangan sistem dan model prediksi, pengembangan bertahap, pengujian (Black Box dan MAPE), lalu analisis hasil dan kesimpulan.

Setiap increment melalui empat aktivitas: analisis kebutuhan, perancangan, implementasi, dan pengujian, sebelum digabung dengan modul lain.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'

const steps = [
  'Identifikasi masalah',
  'Pengumpulan informasi & analisis kebutuhan',
  'Pengumpulan & pengolahan data 2020–2025',
  'Perancangan sistem & model prediksi',
  'Pengembangan & implementasi (incremental)',
  'Pengujian: Black Box & MAPE',
  'Analisis hasil & kesimpulan',
]

const cycle = ['Analisis kebutuhan', 'Perancangan', 'Implementasi', 'Pengujian']
const increments = ['Auth & master data', 'Opportunity & aktivitas', 'Transaksi & dashboard', 'Forecast Monte Carlo', 'Evaluasi MAPE & rekomendasi']
</script>

<template>
  <SlideFrame kicker="Metodologi · BAB III" title="Tahapan Penelitian" subtitle="Pendekatan eksperimen · pengembangan sistem dengan Incremental Development">
    <div class="grid h-full gap-6 md:grid-cols-[1.1fr_1fr]">
      <!-- Tahapan -->
      <ol class="relative space-y-2">
        <div class="absolute bottom-4 left-[1.05rem] top-4 w-0.5 bg-primary-100"></div>
        <li
          v-for="(s, i) in steps"
          :key="s"
          class="rv-left relative flex items-center gap-3"
          :style="{ '--d': i }"
        >
          <span
            class="relative z-10 flex h-[2.1rem] w-[2.1rem] shrink-0 items-center justify-center rounded-full text-sm font-bold ring-4 ring-slate-50"
            :class="i === 4 ? 'bg-primary-600 text-white' : 'bg-white text-primary-700 ring-1'"
          >
            {{ i + 1 }}
          </span>
          <span
            class="flex-1 rounded-xl px-4 py-2 text-[1rem] font-medium"
            :class="i === 4 ? 'bg-primary-600 text-white shadow-md shadow-primary-600/25' : 'bg-white text-slate-700 ring-1 ring-slate-200'"
          >
            {{ s }}
          </span>
        </li>
      </ol>

      <!-- Siklus incremental -->
      <div class="rv-zoom flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" style="--d: 4">
        <p class="text-sm font-bold uppercase tracking-wider text-primary-600">Incremental Development</p>
        <div class="relative mx-auto my-3 aspect-square w-[15rem]">
          <svg viewBox="0 0 200 200" class="absolute inset-0 h-full w-full" aria-hidden="true">
            <circle cx="100" cy="100" r="78" fill="none" stroke="#e0e7ff" stroke-width="10" />
            <circle cx="100" cy="100" r="78" fill="none" stroke="#6366f1" stroke-width="10" stroke-linecap="round" stroke-dasharray="120 370" class="spin-arc" />
          </svg>
          <div
            v-for="(c, i) in cycle"
            :key="c"
            class="absolute flex w-[5.5rem] -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-lg bg-primary-50 px-2 py-1 text-center text-[0.72rem] font-semibold leading-tight text-primary-800 ring-1 ring-primary-200"
            :style="{
              left: `${50 + 40 * Math.sin((i * Math.PI) / 2)}%`,
              top: `${50 - 40 * Math.cos((i * Math.PI) / 2)}%`,
            }"
          >
            {{ c }}
          </div>
          <div class="absolute inset-0 flex items-center justify-center text-center text-xs font-semibold text-slate-400">tiap<br />increment</div>
        </div>
        <div class="mt-auto flex flex-wrap gap-1.5">
          <span
            v-for="(inc, i) in increments"
            :key="inc"
            class="rv rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600"
            :style="{ '--d': i + 7 }"
          >
            #{{ i + 1 }} {{ inc }}
          </span>
        </div>
      </div>
    </div>
  </SlideFrame>
</template>

<style scoped>
.spin-arc {
  transform-origin: 100px 100px;
  animation: spin 4s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
