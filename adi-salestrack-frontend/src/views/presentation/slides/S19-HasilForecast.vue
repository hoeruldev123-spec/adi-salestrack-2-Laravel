<script lang="ts">
export const title = 'Hasil Proyeksi 2027'
export const notes = `
Proyeksi pendapatan tahun 2027 dari data Januari 2020 – September 2025, 10.000 iterasi.

Dengan komponen tren: worst case (P10) Rp 10,02 miliar, most likely (P50) Rp 13,63 miliar, best case (P90) Rp 17,42 miliar, rata-rata Rp 13,68 miliar. Peluang mencapai target Rp 12 miliar sebesar 71,31%.
Tanpa tren (klasik murni): P10 Rp 6,55 M, P50 Rp 8,93 M, P90 Rp 11,60 M — lebih rendah dari pendapatan 2024 yang sudah Rp 12,12 M, sehingga kurang realistis.

Per kelompok (P50, dengan tren): produk (lisensi, hardware, cloud) Rp 11,47 miliar dan jasa (implementasi, support) Rp 2,34 miliar. Persentil tidak dijumlahkan, jadi totalnya sedikit berbeda dari P50 total.

Untuk perencanaan (RM-04): P50 dapat dipakai sebagai target penjualan, P10 sebagai batas bawah anggaran, P90 sebagai skenario optimis, dan estimasi produk/jasa untuk perencanaan stok lisensi dan kapasitas tim jasa.
`
</script>

<script setup lang="ts">
import { computed } from 'vue'
import { Boxes, ShieldCheck, Target, Wrench } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import PresChart from '../components/PresChart.vue'
import { forecast2027 as f, palette, rp } from '../data'

const tabs = [
  { key: 'skenario', label: 'Skenario P10 · P50 · P90' },
  { key: 'statistik', label: 'Statistik Simulasi' },
  { key: 'kategori', label: 'Produk vs Jasa' },
  { key: 'rencana', label: 'Pemanfaatan' },
]

const rangeConfig = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: ['Tanpa tren', 'Dengan tren'],
    datasets: [
      {
        label: 'Rentang P10–P90',
        data: [
          [f.plain.p10, f.plain.p90] as [number, number],
          [f.trend.p10, f.trend.p90] as [number, number],
        ],
        backgroundColor: ['rgba(148,163,184,0.45)', 'rgba(99,102,241,0.35)'],
        borderColor: [palette.slate, palette.primary],
        borderWidth: 2,
        borderRadius: 10,
        borderSkipped: false,
        barThickness: 46,
      },
      {
        type: 'scatter' as const,
        label: 'P50 (most likely)',
        data: [
          { x: f.plain.p50, y: 0 },
          { x: f.trend.p50, y: 1 },
        ],
        backgroundColor: palette.amber,
        borderColor: '#fff',
        borderWidth: 3,
        pointRadius: 11,
        pointStyle: 'rectRot',
      },
    ],
  },
  options: {
    indexAxis: 'y' as const,
    animation: { duration: 1300, easing: 'easeOutQuart' as const },
    plugins: { legend: { position: 'bottom' as const, labels: { usePointStyle: true } } },
    scales: {
      x: { min: 4, max: 20, grid: { color: '#e2e8f0' }, ticks: { callback: (v: string | number) => `Rp ${v} M` } },
      y: { grid: { display: false }, ticks: { font: { weight: 'bold' as const } } },
    },
  },
}))

const catConfig = computed(() => ({
  type: 'doughnut' as const,
  data: {
    labels: ['Produk (lisensi, hardware, cloud)', 'Jasa (implementasi, support)'],
    datasets: [{ data: [f.produk, f.jasa], backgroundColor: [palette.primary, palette.cyan], borderWidth: 4, borderColor: '#fff' }],
  },
  options: { cutout: '62%', animation: { animateRotate: true, duration: 1300 }, plugins: { legend: { display: false } } },
}))

const stats = [
  { l: 'Minimum', v: f.trendDetail.min, n: 'hasil terendah dari 10.000 iterasi' },
  { l: 'P10 · Worst case', v: f.trend.p10, n: '90% iterasi di atas nilai ini', hl: 'amber' },
  { l: 'P25', v: f.trendDetail.p25, n: 'kuartil bawah' },
  { l: 'P50 · Most likely', v: f.trend.p50, n: 'median, paling realistis untuk target', hl: 'primary' },
  { l: 'Rata-rata', v: f.trendDetail.mean, n: 'expected revenue' },
  { l: 'P75', v: f.trendDetail.p75, n: 'kuartil atas' },
  { l: 'P90 · Best case', v: f.trend.p90, n: 'hanya 10% iterasi melampaui', hl: 'emerald' },
  { l: 'Maksimum', v: f.trendDetail.max, n: 'hasil tertinggi' },
]
</script>

<template>
  <SlideFrame kicker="Hasil · RM-01 & RM-04" title="Proyeksi Pendapatan Tahun 2027" subtitle="Data historis Jan 2020 – Sep 2025 · 10.000 iterasi · nilai dalam miliar Rupiah">
    <SlideTabs :tabs="tabs" class="h-full">
      <template #skenario>
        <div class="grid h-full gap-5 md:grid-cols-[1.5fr_1fr]">
          <div class="rv card flex min-h-0 flex-col p-4">
            <PresChart :config="rangeConfig" height="fill" class="min-h-[15rem] flex-1" />
          </div>
          <div class="flex flex-col gap-3">
            <div v-for="(s, i) in [
              { l: 'Worst case · P10', v: f.trend.p10, c: 'from-amber-400 to-amber-500' },
              { l: 'Most likely · P50', v: f.trend.p50, c: 'from-primary-500 to-primary-700' },
              { l: 'Best case · P90', v: f.trend.p90, c: 'from-emerald-400 to-emerald-600' },
            ]" :key="s.l" class="rv-right flex items-center justify-between rounded-2xl bg-gradient-to-r p-4 text-white shadow-lg" :class="s.c" :style="{ '--d': i * 2 + 2 }">
              <span class="text-sm font-semibold uppercase tracking-wider text-white/85">{{ s.l }}</span>
              <span class="text-[1.7rem] font-extrabold tabular-nums">{{ rp(s.v) }}</span>
            </div>
            <div class="rv-right flex items-center gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200" style="--d: 8">
              <Target class="h-8 w-8 shrink-0 text-primary-600" />
              <p class="text-[0.95rem] text-slate-600">Peluang mencapai target <b>Rp 12 M</b>: <b class="text-[1.2rem] text-primary-700">{{ f.targetProbability.toLocaleString('id-ID') }}%</b> (dengan tren)</p>
            </div>
          </div>
        </div>
      </template>

      <template #statistik>
        <div class="grid h-full content-start gap-2.5 md:grid-cols-2">
          <div
            v-for="(s, i) in stats"
            :key="s.l"
            class="rv flex items-center justify-between rounded-xl px-4 py-2.5 ring-1"
            :class="{
              'bg-amber-50 ring-amber-200': s.hl === 'amber',
              'bg-primary-50 ring-primary-200': s.hl === 'primary',
              'bg-emerald-50 ring-emerald-200': s.hl === 'emerald',
              'bg-white ring-slate-200': !s.hl,
            }"
            :style="{ '--d': i * 0.7 }"
          >
            <div>
              <p class="font-semibold text-slate-900">{{ s.l }}</p>
              <p class="text-sm text-slate-500">{{ s.n }}</p>
            </div>
            <p class="text-[1.35rem] font-bold tabular-nums text-slate-900">{{ rp(s.v) }}</p>
          </div>
        </div>
      </template>

      <template #kategori>
        <div class="grid h-full items-center gap-6 md:grid-cols-[1fr_1.2fr]">
          <div class="rv-zoom relative">
            <PresChart :config="catConfig" height="17rem" />
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
              <p class="text-xs uppercase tracking-wider text-slate-400">P50 per kelompok</p>
              <p class="text-xl font-bold text-slate-900">2027</p>
            </div>
          </div>
          <div class="space-y-3">
            <div class="rv-right flex items-center gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200" style="--d: 2">
              <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary-100 text-primary-600"><Boxes class="h-6 w-6" /></span>
              <div class="flex-1">
                <p class="font-semibold text-slate-900">Produk</p>
                <p class="text-sm text-slate-500">Lisensi, hardware, cloud</p>
              </div>
              <p class="text-[1.7rem] font-extrabold tabular-nums text-primary-700">{{ rp(f.produk) }}</p>
            </div>
            <div class="rv-right flex items-center gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200" style="--d: 4">
              <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-cyan-100 text-cyan-600"><Wrench class="h-6 w-6" /></span>
              <div class="flex-1">
                <p class="font-semibold text-slate-900">Jasa</p>
                <p class="text-sm text-slate-500">Implementasi, support</p>
              </div>
              <p class="text-[1.7rem] font-extrabold tabular-nums text-cyan-700">{{ rp(f.jasa) }}</p>
            </div>
            <p class="rv text-sm text-slate-500" style="--d: 6">Simulasi dijalankan terpisah per kelompok; persentil tidak dijumlahkan sehingga totalnya sedikit berbeda dari P50 total.</p>
          </div>
        </div>
      </template>

      <template #rencana>
        <div class="grid h-full content-center gap-4 md:grid-cols-4">
          <div v-for="(p, i) in [
            { icon: Target, t: 'Target penjualan', v: rp(f.trend.p50), d: 'Gunakan P50 sebagai target realistis' },
            { icon: ShieldCheck, t: 'Batas bawah anggaran', v: rp(f.trend.p10), d: 'P10 untuk perencanaan konservatif' },
            { icon: Boxes, t: 'Stok & lisensi', v: rp(f.produk), d: 'Estimasi produk untuk pengadaan' },
            { icon: Wrench, t: 'Kapasitas tim jasa', v: rp(f.jasa), d: 'Estimasi jasa implementasi/support' },
          ]" :key="p.t" class="rv-zoom rounded-2xl bg-white p-5 text-center shadow-sm ring-1 ring-slate-200" :style="{ '--d': i * 1.5 }">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-primary-50 text-primary-600"><component :is="p.icon" class="h-6 w-6" /></span>
            <p class="mt-3 font-semibold text-slate-900">{{ p.t }}</p>
            <p class="mt-1 text-[1.35rem] font-extrabold tabular-nums text-primary-700">{{ p.v }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ p.d }}</p>
          </div>
        </div>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>
