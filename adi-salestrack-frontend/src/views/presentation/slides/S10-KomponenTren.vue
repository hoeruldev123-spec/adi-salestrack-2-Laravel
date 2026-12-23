<script lang="ts">
export const title = 'Komponen Tren'
export const notes = `
Masalah Monte Carlo klasik: ia mengambil sampel dari distribusi masa lalu, sehingga mengabaikan pertumbuhan. Padahal pendapatan naik dari Rp 6,15 miliar (2020) menjadi Rp 12,12 miliar (2024).

Karena itu aplikasi menyediakan opsi komponen tren (tetap Monte Carlo klasik):
1. Hitung garis tren linear T(t) = a + b·t dengan kuadrat terkecil dari pendapatan bulanan.
2. Ubah tiap nilai menjadi rasio r(t) = pendapatan(t) / T(t).
3. Rasio inilah yang dibuat distribusi frekuensi, probabilitas, dan interval bilangan acak.
4. Saat simulasi, nilai bulan m = T(m) × rasio terpilih.

Garis pada grafik adalah tren yang dihitung langsung dari 69 bulan data. Pada contoh perhitungan manual 4.3.1 (data 2020–2023) diperoleh T(t) = 498,15 + 8,55·t juta; iterasi ke-1 varian tren menghasilkan 14.505,53 juta dan P50 aplikasi Rp 11,61 M untuk 2024 (APE 4,21%, jauh lebih dekat dengan realisasi Rp 12,12 M). Metode tanpa tren tetap disimpan sebagai pembanding.
`
</script>

<script setup lang="ts">
import { computed } from 'vue'
import { TrendingUp } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import PresChart from '../components/PresChart.vue'
import { monthlyRevenue, palette } from '../data'

// Regresi linear kuadrat terkecil pada 69 titik bulanan (juta Rp).
const ys = monthlyRevenue.map((m) => m.value)
const n = ys.length
const xs = ys.map((_, i) => i + 1)
const xMean = xs.reduce((s, v) => s + v, 0) / n
const yMean = ys.reduce((s, v) => s + v, 0) / n
const b = xs.reduce((s, x, i) => s + (x - xMean) * (ys[i]! - yMean), 0) / xs.reduce((s, x) => s + (x - xMean) ** 2, 0)
const a = yMean - b * xMean
const trend = xs.map((x) => a + b * x)

const fmt = (v: number, d = 1) => v.toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d })

const config = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: monthlyRevenue.map((m) => m.month),
    datasets: [
      {
        type: 'line' as const,
        label: 'Tren T(t)',
        data: trend,
        borderColor: palette.amber,
        borderWidth: 3,
        pointRadius: 0,
        tension: 0,
        order: 0,
      },
      {
        type: 'bar' as const,
        label: 'Pendapatan bulanan (juta Rp)',
        data: ys,
        backgroundColor: 'rgba(99,102,241,0.75)',
        borderRadius: 3,
        order: 1,
      },
    ],
  },
  options: {
    animation: { duration: 1400, easing: 'easeOutQuart' as const },
    plugins: { legend: { position: 'top' as const, align: 'end' as const } },
    scales: {
      x: {
        grid: { display: false },
        ticks: {
          autoSkip: false,
          maxRotation: 0,
          callback: (_: unknown, i: number) => (i % 12 === 0 ? monthlyRevenue[i]!.month.slice(0, 4) : ''),
        },
      },
      y: { grid: { color: '#e2e8f0' }, ticks: { callback: (v: string | number) => `${Number(v) / 1000} M` } },
    },
  },
}))
</script>

<template>
  <SlideFrame kicker="Metodologi · Pengembangan" title="Monte Carlo dengan Komponen Tren" subtitle="Pendapatan tumbuh tiap tahun — distribusi klasik saja cenderung meremehkan periode berikutnya">
    <div class="grid h-full gap-5 md:grid-cols-[1.45fr_1fr]">
      <div class="rv flex min-h-0 flex-col rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200" style="--d: 2">
        <PresChart :config="config" height="fill" class="min-h-[16rem] flex-1" />
        <p class="mt-2 text-center text-xs text-slate-400">
          69 bulan (Jan 2020 – Sep 2025) · T(t) = {{ fmt(a, 0) }} + {{ fmt(b, 2) }}·t juta Rp
        </p>
      </div>
      <div class="flex flex-col gap-3">
        <div
          v-for="(s, i) in [
            { k: '1', t: 'Garis tren', f: 'T(t) = a + b·t', d: 'Kuadrat terkecil. Contoh 4.3.1 (2020–2023): a = 498,15; b = 8,55 juta' },
            { k: '2', t: 'Rasio terhadap tren', f: 'r(t) = pendapatan(t) / T(t)', d: 'Rasio dibuat distribusi frekuensi → probabilitas → interval' },
            { k: '3', t: 'Simulasi', f: 'nilai(m) = T(m) × r̂', d: 'r̂ dipilih dengan bilangan acak, 10.000 iterasi' },
          ]"
          :key="s.k"
          class="rv-right flex gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200"
          :style="{ '--d': i * 2 + 3 }"
        >
          <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-sm font-bold text-amber-700">{{ s.k }}</span>
          <div>
            <p class="font-semibold text-slate-900">{{ s.t }}</p>
            <p class="mt-0.5 font-mono text-[0.95rem] text-primary-700">{{ s.f }}</p>
            <p class="mt-0.5 text-sm text-slate-500">{{ s.d }}</p>
          </div>
        </div>
        <div class="rv-right mt-auto flex items-center gap-3 rounded-2xl bg-primary-600 p-4 text-white" style="--d: 10">
          <TrendingUp class="h-7 w-7 shrink-0" />
          <p class="text-[0.95rem]">Rp 6,15 M (2020) → Rp 12,12 M (2024): garis tren menambah ± <b>Rp {{ fmt((b * 144) / 1000, 2) }} M per tahun</b></p>
        </div>
      </div>
    </div>
  </SlideFrame>
</template>
