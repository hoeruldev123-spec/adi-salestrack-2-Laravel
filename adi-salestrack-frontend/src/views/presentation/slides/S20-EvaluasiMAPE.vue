<script lang="ts">
export const title = 'Evaluasi Akurasi (MAPE)'
export const notes = `
Untuk menjawab RM-03, akurasi diuji dengan backtest tahunan: pendapatan tiap tahun uji 2022–2025 diprediksi hanya dari data sebelum tahun tersebut, lalu P50 dibandingkan dengan realisasi.

Rumus MAPE = (1/n) × Σ |At − Ft| / At × 100%. Akurasi = 100% − MAPE.

Hasil (Tabel 4.29):
- Tanpa tren: MAPE 21,00% (akurasi 79,00%) → kategori cukup.
- Dengan tren: MAPE 18,72% (akurasi 81,28%) → kategori baik.

Komponen tren paling membantu pada 2023 dan 2024 (error 7,23% dan 4,21%). Tren lebih buruk pada 2022 dan 2025; 2025 hanya berisi Januari–September sehingga realisasinya di bawah garis tren.

Catatan tambahan: backtest dengan jeda satu tahun (mirip kasus prediksi 2027 dari data sampai 2025) memberi MAPE 26,45% tanpa tren dan 21,63% dengan tren, keduanya kategori cukup.
`
</script>

<script setup lang="ts">
import { computed } from 'vue'
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import PresChart from '../components/PresChart.vue'
import { backtest, mape, mapeScale, palette, pct } from '../data'

const tabs = [
  { key: 'hasil', label: 'Hasil MAPE' },
  { key: 'backtest', label: 'Backtest per Tahun' },
  { key: 'tabel', label: 'Tabel 4.29' },
]

const backtestConfig = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: backtest.map((b) => b.year),
    datasets: [
      { label: 'Realisasi', data: backtest.map((b) => b.actual), backgroundColor: '#0f172a', borderRadius: 6, maxBarThickness: 34 },
      { label: 'P50 tanpa tren', data: backtest.map((b) => b.plain), backgroundColor: palette.slate, borderRadius: 6, maxBarThickness: 34 },
      { label: 'P50 dengan tren', data: backtest.map((b) => b.trend), backgroundColor: palette.primary, borderRadius: 6, maxBarThickness: 34 },
    ],
  },
  options: {
    animation: { duration: 1200, delay: (c: { datasetIndex: number; dataIndex: number }) => c.dataIndex * 150 + c.datasetIndex * 80 },
    plugins: { legend: { position: 'top' as const, align: 'end' as const, labels: { usePointStyle: true } } },
    scales: {
      x: { grid: { display: false } },
      y: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { callback: (v: string | number) => `${v} M` } },
    },
  },
}))

// Posisi penanda pada skala 0–60%.
const pos = (v: number) => `${(Math.min(v, 60) / 60) * 100}%`
</script>

<template>
  <SlideFrame kicker="Hasil · RM-03" title="Evaluasi Akurasi dengan MAPE" subtitle="Backtest tahunan 2022–2025: prediksi P50 dari data sebelum tahun uji dibandingkan realisasi">
    <SlideTabs :tabs="tabs" class="h-full">
      <template #hasil>
        <div class="flex h-full flex-col gap-5">
          <div class="grid gap-4 md:grid-cols-2">
            <div class="rv rounded-2xl bg-white p-5 ring-1 ring-slate-200" style="--d: 0">
              <p class="text-sm font-semibold uppercase tracking-wider text-slate-500">Tanpa tren (klasik)</p>
              <div class="mt-2 flex items-end gap-3">
                <p class="text-[2.8rem] font-extrabold leading-none tabular-nums text-slate-700">{{ pct(mape.plain) }}</p>
                <span class="mb-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-sm font-bold text-amber-700">Cukup</span>
              </div>
              <p class="mt-1 text-slate-500">Akurasi {{ pct(100 - mape.plain) }}</p>
            </div>
            <div class="rv rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800 p-5 text-white shadow-xl shadow-primary-700/25" style="--d: 2">
              <p class="text-sm font-semibold uppercase tracking-wider text-primary-200">Dengan komponen tren</p>
              <div class="mt-2 flex items-end gap-3">
                <p class="text-[2.8rem] font-extrabold leading-none tabular-nums">{{ pct(mape.trend) }}</p>
                <span class="mb-1 rounded-full bg-white/20 px-2.5 py-0.5 text-sm font-bold">Baik</span>
              </div>
              <p class="mt-1 text-primary-100">Akurasi {{ pct(100 - mape.trend) }}</p>
            </div>
          </div>
          <!-- Skala MAPE -->
          <div class="rv rounded-2xl bg-white p-5 ring-1 ring-slate-200" style="--d: 4">
            <p class="text-sm font-semibold text-slate-700">Skala interpretasi MAPE (BAB I)</p>
            <div class="relative mt-8">
              <div class="flex h-4 overflow-hidden rounded-full">
                <div v-for="s in mapeScale" :key="s.label" :style="{ width: `${((s.to - s.from) / 60) * 100}%`, background: s.color }"></div>
              </div>
              <div class="marker absolute -top-7 -translate-x-1/2 text-center" :style="{ left: pos(mape.trend) }">
                <span class="rounded bg-primary-600 px-1.5 py-0.5 text-[0.7rem] font-bold text-white">Tren {{ pct(mape.trend) }}</span>
                <div class="mx-auto h-8 w-0.5 bg-primary-600"></div>
              </div>
              <div class="marker absolute top-5 -translate-x-1/2 text-center" :style="{ left: pos(mape.plain), animationDelay: '1.3s' }">
                <div class="mx-auto h-3 w-0.5 bg-slate-600"></div>
                <span class="rounded bg-slate-700 px-1.5 py-0.5 text-[0.7rem] font-bold text-white">Klasik {{ pct(mape.plain) }}</span>
              </div>
              <div class="mt-9 flex text-xs">
                <div v-for="s in mapeScale" :key="s.label" class="text-center" :style="{ width: `${((s.to - s.from) / 60) * 100}%` }">
                  <p class="font-semibold text-slate-700">{{ s.label }}</p>
                  <p class="text-slate-400">{{ s.range }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>

      <template #backtest>
        <div class="grid h-full gap-4 md:grid-cols-[1.6fr_1fr]">
          <div class="rv card flex min-h-0 flex-col p-4">
            <PresChart :config="backtestConfig" height="fill" class="min-h-[15rem] flex-1" />
            <p class="mt-1 text-center text-xs text-slate-400">* 2025 hanya Januari–September · nilai miliar Rupiah</p>
          </div>
          <div class="space-y-2">
            <div v-for="(b, i) in backtest" :key="b.year" class="rv-right rounded-xl bg-white p-3 ring-1 ring-slate-200" :style="{ '--d': i + 2 }">
              <p class="font-semibold text-slate-900">{{ b.year }}</p>
              <div class="mt-1.5 space-y-1 text-xs">
                <div class="flex items-center gap-2">
                  <span class="w-14 text-slate-500">Klasik</span>
                  <div class="h-2 flex-1 rounded-full bg-slate-100"><div class="bar h-2 rounded-full bg-slate-400" :style="{ width: `${Math.min(b.errPlain, 40) * 2.5}%` }"></div></div>
                  <span class="w-12 text-right tabular-nums">{{ pct(b.errPlain) }}</span>
                </div>
                <div class="flex items-center gap-2">
                  <span class="w-14 text-slate-500">Tren</span>
                  <div class="h-2 flex-1 rounded-full bg-slate-100"><div class="bar h-2 rounded-full bg-primary-600" :style="{ width: `${Math.min(b.errTrend, 40) * 2.5}%` }"></div></div>
                  <span class="w-12 text-right tabular-nums">{{ pct(b.errTrend) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>

      <template #tabel>
        <div class="rv overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
          <table class="w-full text-[1rem] tabular-nums">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
              <tr>
                <th class="px-5 py-3">Tahun uji</th>
                <th class="px-5 py-3 text-right">Realisasi</th>
                <th class="px-5 py-3 text-right">P50 tanpa tren</th>
                <th class="px-5 py-3 text-right">P50 dengan tren</th>
                <th class="px-5 py-3 text-right">Error tanpa / dengan tren</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(b, i) in backtest" :key="b.year" class="rv border-t border-slate-100" :style="{ '--d': i + 1 }">
                <td class="px-5 py-3 font-semibold">{{ b.year }}</td>
                <td class="px-5 py-3 text-right">Rp {{ b.actual.toLocaleString('id-ID', { minimumFractionDigits: 2 }) }} M</td>
                <td class="px-5 py-3 text-right text-slate-500">Rp {{ b.plain.toLocaleString('id-ID', { minimumFractionDigits: 2 }) }} M</td>
                <td class="px-5 py-3 text-right text-primary-700">Rp {{ b.trend.toLocaleString('id-ID', { minimumFractionDigits: 2 }) }} M</td>
                <td class="px-5 py-3 text-right">
                  <span class="text-slate-500">{{ pct(b.errPlain) }}</span> /
                  <span class="font-semibold" :class="b.errTrend < b.errPlain ? 'text-emerald-600' : 'text-red-500'">{{ pct(b.errTrend) }}</span>
                </td>
              </tr>
              <tr class="border-t-2 border-slate-200 bg-primary-50 font-bold">
                <td class="px-5 py-3" colspan="4">Rata-rata (MAPE)</td>
                <td class="px-5 py-3 text-right">{{ pct(mape.plain) }} / <span class="text-primary-700">{{ pct(mape.trend) }}</span></td>
              </tr>
            </tbody>
          </table>
          <p class="border-t border-slate-100 px-5 py-2.5 font-mono text-sm text-slate-500">MAPE = (1/n) Σ |Aₜ − Fₜ| / Aₜ × 100% · Akurasi = 100% − MAPE</p>
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>

<style scoped>
.marker {
  animation: drop 0.8s 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
@keyframes drop {
  from {
    opacity: 0;
    transform: translate(-50%, -0.75rem);
  }
  to {
    opacity: 1;
    transform: translate(-50%, 0);
  }
}
.bar {
  animation: grow 1s 0.4s cubic-bezier(0.2, 0.8, 0.2, 1) both;
  transform-origin: left;
}
@keyframes grow {
  from {
    transform: scaleX(0);
  }
}
</style>
