<script lang="ts">
export const title = 'Tampilan Aplikasi'
export const notes = `
Berikut tampilan utama ADI SalesTrack (dibuat ulang dalam HTML, isi angkanya sesuai data penelitian).

Dashboard: KPI total revenue, win rate, total pipeline, dan rata-rata nilai deal; grafik pipeline per stage dan status deal; top sales.
Opportunity: daftar peluang penjualan dengan stage, probabilitas, nilai, dan filter. Ini contoh 14 opportunity open per 30 September 2025.
Buat Forecast: manager memilih periode historis, periode forecast, jumlah iterasi, target revenue, dan opsi komponen tren. Simulasi berjalan di background (job queue).
Hasil Simulasi: distribusi probabilitas 10.000 iterasi dengan garis P10/P50/P90, tabel persentil, probabilitas mencapai target, dan estimasi per produk/jasa.

Jika waktu memungkinkan, saya bisa demo langsung di salestrack.digitalpresisi.com.
`
</script>

<script setup lang="ts">
import { computed } from 'vue'
import { Banknote, Briefcase, Percent, Target, TrendingUp } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import SlideTabs from '../components/SlideTabs.vue'
import AppMockFrame from '../components/AppMockFrame.vue'
import PresChart from '../components/PresChart.vue'
import { forecast2027, palette } from '../data'

const tabs = [
  { key: 'dashboard', label: 'Dashboard' },
  { key: 'opportunity', label: 'Opportunity' },
  { key: 'form', label: 'Buat Forecast' },
  { key: 'hasil', label: 'Hasil Simulasi' },
]

const stages = [
  { s: 'Introduction', n: 2, p: 10 },
  { s: 'Qualification', n: 3, p: 25 },
  { s: 'Proposal', n: 4, p: 40 },
  { s: 'Negotiation', n: 3, p: 60 },
  { s: 'Closing', n: 2, p: 90 },
]

const topSales = [
  { name: 'Lina Marlina', v: 13.9 },
  { name: 'Siti Rahmawati', v: 9.3 },
  { name: 'Ahmad Fauzan', v: 6.78 },
  { name: 'Agus Setiawan', v: 6.15 },
]

const opps = [
  { t: 'Real-time Event Streaming Platform', c: 'PT Telco Big Data', pr: 'Confluent', st: 'Closing', p: 90, v: 575, am: 'Ahmad Fauzan' },
  { t: 'Data Cloud Platform Expansion', c: 'PT Bank Digital Asia', pr: 'Snowflake', st: 'Negotiation', p: 60, v: 400, am: 'Siti Rahmawati' },
  { t: 'In-Memory Cache Cluster', c: 'PT Payment Gateway Asia', pr: 'Redis', st: 'Negotiation', p: 60, v: 275, am: 'Ahmad Fauzan' },
  { t: 'Data Center Refresh Phase 2', c: 'PT Coal Mining Industry', pr: 'HPE', st: 'Proposal', p: 40, v: 1050, am: 'Lina Marlina' },
  { t: 'Data Integration & ETL Modernization', c: 'PT Asuransi Jiwa Sejahtera', pr: 'Talend', st: 'Proposal', p: 40, v: 525, am: 'Nina Oktaviani' },
  { t: 'Data Virtualization Layer', c: 'PT Bank Syariah Digital', pr: 'Denodo', st: 'Qualification', p: 25, v: 750, am: 'Agus Setiawan' },
  { t: 'AI Quality Inspection Platform', c: 'PT Semiconductor Industry', pr: 'Dataiku', st: 'Introduction', p: 10, v: 925, am: 'Rizky Pratama' },
]

const stageColor: Record<string, string> = {
  Introduction: 'bg-slate-100 text-slate-600',
  Qualification: 'bg-cyan-50 text-cyan-700',
  Proposal: 'bg-blue-50 text-blue-700',
  Negotiation: 'bg-amber-50 text-amber-700',
  Closing: 'bg-emerald-50 text-emerald-700',
}

const fmtJt = (v: number) => `Rp ${v.toLocaleString('id-ID')} jt`

const pipelineConfig = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: stages.map((s) => s.s),
    datasets: [{ data: stages.map((s) => s.n), backgroundColor: palette.primary, borderRadius: 4, maxBarThickness: 22 }],
  },
  options: {
    indexAxis: 'y' as const,
    plugins: { legend: { display: false }, tooltip: { enabled: false } },
    scales: { x: { display: false }, y: { grid: { display: false }, ticks: { font: { size: 10 } } } },
    animation: { duration: 1000 },
  },
}))

const donutConfig = computed(() => ({
  type: 'doughnut' as const,
  data: { labels: ['Menang', 'Kalah', 'Open'], datasets: [{ data: [138, 15, 14], backgroundColor: [palette.emerald, palette.red, palette.amber], borderWidth: 2 }] },
  options: { cutout: '65%', plugins: { legend: { display: false }, tooltip: { enabled: false } } },
}))

// Kurva distribusi ilustratif berbentuk lonceng yang dipusatkan pada P50 hasil tren.
const histConfig = computed(() => {
  const { p10, p50, p90 } = forecast2027.trend
  const sd = (p90 - p10) / 2.563
  const xs = Array.from({ length: 30 }, (_, i) => 6 + i * 0.6)
  return {
    type: 'bar' as const,
    data: {
      labels: xs.map((x) => x.toFixed(1)),
      datasets: [
        {
          data: xs.map((x) => Math.exp(-((x - p50) ** 2) / (2 * sd * sd))),
          backgroundColor: xs.map((x) => (x < p10 ? palette.amber : x > p90 ? palette.emerald : palette.primary)),
          barPercentage: 1,
          categoryPercentage: 0.9,
          borderRadius: 2,
        },
      ],
    },
    options: {
      plugins: { legend: { display: false }, tooltip: { enabled: false } },
      scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 6, font: { size: 9 } } }, y: { display: false } },
      animation: { duration: 1200 },
    },
  }
})
</script>

<template>
  <SlideFrame kicker="Implementasi" title="Tampilan Aplikasi ADI SalesTrack">
    <SlideTabs :tabs="tabs" class="h-full">
      <!-- Dashboard -->
      <template #dashboard>
        <AppMockFrame active="dashboard" path="/" title="Dashboard">
          <div class="grid h-full grid-rows-[auto_1fr] gap-2.5">
            <div class="grid grid-cols-4 gap-2.5">
              <div v-for="(k, i) in [
                { t: 'Total Revenue', v: 'Rp 52,97 M', icon: Banknote, c: 'bg-emerald-100 text-emerald-600' },
                { t: 'Win Rate', v: '90,2%', icon: Percent, c: 'bg-indigo-100 text-indigo-600' },
                { t: 'Total Pipeline', v: 'Rp 6,77 M', icon: Briefcase, c: 'bg-amber-100 text-amber-600' },
                { t: 'Average Deal Size', v: 'Rp 383,9 jt', icon: TrendingUp, c: 'bg-blue-100 text-blue-600' },
              ]" :key="k.t" class="rv card flex items-start justify-between p-2.5" :style="{ '--d': i }">
                <div class="min-w-0">
                  <p class="truncate text-[0.65rem] text-slate-500">{{ k.t }}</p>
                  <p class="text-[0.95rem] font-bold tabular-nums text-slate-900">{{ k.v }}</p>
                </div>
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md" :class="k.c"><component :is="k.icon" class="h-3.5 w-3.5" /></span>
              </div>
            </div>
            <div class="grid min-h-0 grid-cols-3 gap-2.5">
              <div class="card flex min-h-0 flex-col p-2.5">
                <p class="text-[0.7rem] font-semibold text-slate-700">Pipeline per Stage</p>
                <PresChart :config="pipelineConfig" height="fill" class="min-h-0 flex-1" />
              </div>
              <div class="card flex min-h-0 flex-col p-2.5">
                <p class="text-[0.7rem] font-semibold text-slate-700">Status Deal</p>
                <PresChart :config="donutConfig" height="fill" class="min-h-0 flex-1" />
              </div>
              <div class="card p-2.5">
                <p class="text-[0.7rem] font-semibold text-slate-700">Top Sales</p>
                <div v-for="(s, i) in topSales" :key="s.name" class="mt-1.5 flex items-center gap-2">
                  <span class="flex h-5 w-5 items-center justify-center rounded-full bg-primary-100 text-[0.55rem] font-bold text-primary-700">{{ i + 1 }}</span>
                  <span class="flex-1 truncate text-[0.68rem] text-slate-700">{{ s.name }}</span>
                  <span class="text-[0.65rem] font-semibold tabular-nums text-slate-900">Rp {{ s.v.toLocaleString('id-ID') }} M</span>
                </div>
              </div>
            </div>
          </div>
        </AppMockFrame>
      </template>

      <!-- Opportunity -->
      <template #opportunity>
        <AppMockFrame active="opportunity" path="/opportunities" title="Opportunity">
          <div class="card flex h-full flex-col overflow-hidden">
            <div class="flex items-center gap-2 border-b border-slate-200 p-2">
              <div class="flex-1 rounded-md border border-slate-300 bg-white px-2 py-1 text-[0.65rem] text-slate-400">Cari judul/klien...</div>
              <span class="rounded-md border border-slate-300 bg-white px-2 py-1 text-[0.65rem] text-slate-600">Semua Stage ▾</span>
              <span class="rounded-md border border-slate-300 bg-white px-2 py-1 text-[0.65rem] text-slate-600">Status: Open ▾</span>
              <span class="rounded-md bg-primary-600 px-2 py-1 text-[0.65rem] font-medium text-white">+ Buat Opportunity</span>
            </div>
            <table class="w-full text-[0.65rem]">
              <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wide text-slate-500">
                <tr><th class="px-2 py-1.5">Opportunity</th><th class="px-2">Principal</th><th class="px-2">Stage</th><th class="px-2 text-right">Prob.</th><th class="px-2 text-right">Nilai</th><th class="px-2">Sales</th></tr>
              </thead>
              <tbody>
                <tr v-for="(o, i) in opps" :key="o.t" class="rv border-t border-slate-100" :style="{ '--d': i * 0.6 }">
                  <td class="px-2 py-1.5"><p class="font-medium text-slate-800">{{ o.t }}</p><p class="text-slate-400">{{ o.c }}</p></td>
                  <td class="px-2 text-slate-600">{{ o.pr }}</td>
                  <td class="px-2"><span class="rounded-full px-1.5 py-0.5 font-medium" :class="stageColor[o.st]">{{ o.st }}</span></td>
                  <td class="px-2 text-right tabular-nums">{{ o.p }}%</td>
                  <td class="px-2 text-right tabular-nums text-slate-800">{{ fmtJt(o.v) }}</td>
                  <td class="px-2 text-slate-600">{{ o.am }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </AppMockFrame>
      </template>

      <!-- Form forecast -->
      <template #form>
        <AppMockFrame active="forecast" path="/forecasts/new" title="Buat Forecast">
          <div class="card mx-auto max-w-[40rem] space-y-2.5 p-4 text-[0.7rem]">
            <div>
              <p class="mb-0.5 font-medium text-slate-700">Nama forecast</p>
              <div class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-slate-800">Proyeksi Pendapatan 2027 (Tren)</div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
              <div>
                <p class="mb-0.5 font-medium text-slate-700">Metode</p>
                <div class="rounded-md border border-primary-500 bg-primary-50 px-2 py-1.5 font-medium text-primary-700">Historis (Monte Carlo klasik)</div>
              </div>
              <div>
                <p class="mb-0.5 font-medium text-slate-700">Jumlah iterasi</p>
                <div class="rounded-md border border-slate-300 bg-white px-2 py-1.5 tabular-nums">10.000</div>
              </div>
              <div>
                <p class="mb-0.5 font-medium text-slate-700">Periode Historis</p>
                <div class="rounded-md border border-slate-300 bg-white px-2 py-1.5">01 Jan 2020 – 30 Sep 2025</div>
              </div>
              <div>
                <p class="mb-0.5 font-medium text-slate-700">Periode Forecast</p>
                <div class="rounded-md border border-slate-300 bg-white px-2 py-1.5">01 Jan 2027 – 31 Des 2027</div>
              </div>
              <div>
                <p class="mb-0.5 font-medium text-slate-700">Target Revenue</p>
                <div class="rounded-md border border-slate-300 bg-white px-2 py-1.5 tabular-nums">Rp 12.000.000.000</div>
              </div>
              <div>
                <p class="mb-0.5 font-medium text-slate-700">Principal</p>
                <div class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-slate-500">Semua Principal ▾</div>
              </div>
            </div>
            <label class="flex items-center gap-2 rounded-md bg-amber-50 px-2 py-1.5 ring-1 ring-amber-200">
              <span class="flex h-3.5 w-3.5 items-center justify-center rounded bg-primary-600 text-[0.55rem] text-white">✓</span>
              <span class="font-medium text-slate-800">Gunakan komponen tren</span>
              <span class="text-slate-500">— T(t) × rasio terhadap tren</span>
            </label>
            <div class="flex justify-end gap-2 pt-1">
              <span class="rounded-md border border-slate-300 px-3 py-1.5 text-slate-600">Batal</span>
              <span class="pulse-btn rounded-md bg-primary-600 px-3 py-1.5 font-medium text-white">Jalankan Simulasi</span>
            </div>
          </div>
        </AppMockFrame>
      </template>

      <!-- Hasil -->
      <template #hasil>
        <AppMockFrame active="simulation" path="/simulation-results" title="Hasil Simulasi Monte Carlo">
          <div class="grid h-full grid-cols-[1.5fr_1fr] gap-2.5">
            <div class="card flex min-h-0 flex-col p-2.5">
              <p class="text-[0.7rem] font-semibold text-slate-700">Distribusi Probabilitas Monte Carlo <span class="font-normal text-slate-400">(ilustrasi)</span></p>
              <PresChart :config="histConfig" height="fill" class="min-h-0 flex-1" />
              <div class="flex justify-center gap-3 text-[0.6rem]">
                <span class="text-amber-600">■ &lt; P10</span><span class="text-primary-600">■ P10–P90</span><span class="text-emerald-600">■ &gt; P90</span>
              </div>
            </div>
            <div class="flex flex-col gap-2">
              <div v-for="r in [
                { l: 'Worst Case (P10)', v: forecast2027.trend.p10, c: 'text-amber-600' },
                { l: 'Most Likely (P50)', v: forecast2027.trend.p50, c: 'text-primary-600' },
                { l: 'Best Case (P90)', v: forecast2027.trend.p90, c: 'text-emerald-600' },
              ]" :key="r.l" class="card px-2.5 py-2">
                <p class="text-[0.62rem] text-slate-500">{{ r.l }}</p>
                <p class="text-[0.95rem] font-bold tabular-nums" :class="r.c">Rp {{ r.v.toLocaleString('id-ID') }} M</p>
              </div>
              <div class="card flex items-center gap-2 px-2.5 py-2">
                <Target class="h-4 w-4 text-primary-600" />
                <div>
                  <p class="text-[0.62rem] text-slate-500">Peluang mencapai target Rp 12 M</p>
                  <p class="text-[0.95rem] font-bold text-slate-900">{{ forecast2027.targetProbability.toLocaleString('id-ID') }}%</p>
                </div>
              </div>
            </div>
          </div>
        </AppMockFrame>
      </template>
    </SlideTabs>
  </SlideFrame>
</template>

<style scoped>
.pulse-btn {
  animation: pulse-ring 1.8s ease-out infinite;
}
@keyframes pulse-ring {
  0% {
    box-shadow: 0 0 0 0 rgb(79 70 229 / 0.5);
  }
  100% {
    box-shadow: 0 0 0 0.6rem rgb(79 70 229 / 0);
  }
}
</style>
