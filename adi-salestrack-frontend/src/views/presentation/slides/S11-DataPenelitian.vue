<script lang="ts">
export const title = 'Data Penelitian'
export const notes = `
Data penelitian adalah data dummy (simulasi) yang mengikuti struktur data perusahaan, periode Januari 2020 sampai cut-off 30 September 2025. Data ini sama persis antara Google Sheet sumber dan database aplikasi.

Total 167 opportunity: 138 menang dengan pendapatan Rp 52,97 miliar, 15 kalah, dan 14 masih open dengan nilai pipeline Rp 6,77 miliar.

Grafik kiri menunjukkan pendapatan per tahun yang terus naik dari Rp 6,15 miliar ke Rp 12,12 miliar pada 2024. Tahun 2025 hanya berisi Januari–September. Pendapatan bulanan inilah (69 titik data) yang menjadi masukan Monte Carlo.
`
</script>

<script setup lang="ts">
import { computed } from 'vue'
import { Briefcase, CircleCheck, CircleX, Hourglass } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import PresChart from '../components/PresChart.vue'
import { dataset, palette, yearlyRevenue } from '../data'

const kpis = [
  { icon: Briefcase, label: 'Total opportunity', value: String(dataset.totalDeals), sub: '2020 – Sep 2025', color: 'bg-primary-100 text-primary-600' },
  { icon: CircleCheck, label: 'Menang (Won)', value: String(dataset.wonDeals), sub: 'Rp 52,97 M pendapatan', color: 'bg-emerald-100 text-emerald-600' },
  { icon: CircleX, label: 'Kalah (Lost)', value: String(dataset.lostDeals), sub: 'termasuk dropped', color: 'bg-red-100 text-red-600' },
  { icon: Hourglass, label: 'Open pipeline', value: String(dataset.openDeals), sub: 'Rp 6,77 M nilai estimasi', color: 'bg-amber-100 text-amber-600' },
]

const barConfig = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: yearlyRevenue.map((y) => y.year),
    datasets: [
      {
        label: 'Pendapatan (miliar Rp)',
        data: yearlyRevenue.map((y) => y.value),
        backgroundColor: yearlyRevenue.map((y) => (y.year.endsWith('*') ? palette.primarySoft : palette.primary)),
        borderRadius: 8,
        maxBarThickness: 56,
      },
    ],
  },
  options: {
    animation: { duration: 1200, easing: 'easeOutBack' as const, delay: (c: { dataIndex: number }) => c.dataIndex * 120 },
    plugins: {
      legend: { display: false },
      tooltip: { callbacks: { label: (c: { parsed: { y: number | null } }) => `Rp ${(c.parsed.y ?? 0).toLocaleString('id-ID')} M` } },
    },
    scales: {
      x: { grid: { display: false } },
      y: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { callback: (v: string | number) => `${v} M` } },
    },
  },
}))

const donutConfig = computed(() => ({
  type: 'doughnut' as const,
  data: {
    labels: ['Menang', 'Kalah', 'Open'],
    datasets: [
      {
        data: [dataset.wonDeals, dataset.lostDeals, dataset.openDeals],
        backgroundColor: [palette.emerald, palette.red, palette.amber],
        borderWidth: 3,
        borderColor: '#fff',
      },
    ],
  },
  options: {
    cutout: '68%',
    animation: { animateRotate: true, duration: 1400 },
    plugins: { legend: { position: 'bottom' as const, labels: { usePointStyle: true, padding: 14 } } },
  },
}))
</script>

<template>
  <SlideFrame kicker="Perancangan · Data" title="Data Penelitian 2020 – 2025" :subtitle="`Data dummy berstruktur data perusahaan · cut-off ${dataset.cutoff} · ${dataset.months} titik data bulanan`">
    <div class="flex h-full flex-col gap-4">
      <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <div v-for="(k, i) in kpis" :key="k.label" class="rv card flex items-start justify-between gap-3 p-4" :style="{ '--d': i + 2 }">
          <div>
            <p class="text-sm font-medium text-slate-500">{{ k.label }}</p>
            <p class="mt-1 text-[1.9rem] font-bold leading-none tabular-nums text-slate-900">{{ k.value }}</p>
            <p class="mt-1.5 text-xs text-slate-500">{{ k.sub }}</p>
          </div>
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" :class="k.color"><component :is="k.icon" class="h-5 w-5" /></span>
        </div>
      </div>
      <div class="grid min-h-0 flex-1 gap-4 md:grid-cols-[1.6fr_1fr]">
        <div class="rv card flex min-h-0 flex-col p-4" style="--d: 6">
          <p class="text-sm font-semibold text-slate-700">Pendapatan per tahun <span class="font-normal text-slate-400">(* 2025 = Jan–Sep)</span></p>
          <PresChart :config="barConfig" height="fill" class="mt-2 min-h-[14rem] flex-1" />
        </div>
        <div class="rv card flex min-h-0 flex-col p-4" style="--d: 7">
          <p class="text-sm font-semibold text-slate-700">Status deal</p>
          <PresChart :config="donutConfig" height="fill" class="mt-2 min-h-[14rem] flex-1" />
        </div>
      </div>
    </div>
  </SlideFrame>
</template>
