<script lang="ts">
export const title = 'Algoritma Monte Carlo'
export const notes = `
Ini inti algoritma: Monte Carlo klasik seperti di BAB I dan BAB III. Contohnya sama dengan perhitungan manual di subbab 4.3.1: data dummy 48 bulan (Januari 2020 – Desember 2023) untuk memprediksi pendapatan 2024, karena realisasi 2024 sudah diketahui.

Langkah 1 – Distribusi frekuensi: jangkauan 2.975 − 0 dibagi 10 kelas, sehingga lebar kelas 297,50 juta (Tabel 4.13).
Langkah 2 – Probabilitas: frekuensi dibagi 48, lalu dijumlahkan berurutan menjadi probabilitas kumulatif.
Langkah 3 – Interval bilangan acak: kelas terpilih jika R > batas bawah dan R ≤ batas atas. Tombol "R berikutnya" memakai 12 bilangan acak iterasi ke-1 dari Tabel 4.14 (sama dengan bilangan acak aplikasi), dan totalnya 9.520 juta. Iterasi ke-2 dan ke-3 menghasilkan 6.247,5 dan 6.545 juta (Tabel 4.15).
Langkah 4 – Simulasi: diulang 10.000 kali oleh aplikasi. Hasil aplikasi P10 Rp 5,95 M, P50 Rp 8,33 M, P90 Rp 11,01 M. Nilai harapan manual 8.330 juta, rata-rata aplikasi 8.346 juta (selisih 0,19%). Dibanding realisasi 2024 Rp 12,12 M, APE 31,28%; inilah alasan komponen tren di slide berikutnya.

Histogram di langkah 4 adalah ilustrasi yang dijalankan langsung di browser; angka resmi ada di kartu P10/P50/P90.
`
</script>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Dice5, Play } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import PresChart from '../components/PresChart.vue'
import { useSlideSteps } from '../context'
import { manualCalc as mc, monthlyRevenue, palette } from '../data'

const STEPS = ['Distribusi frekuensi', 'Probabilitas & kumulatif', 'Interval bilangan acak', 'Simulasi 10.000×']
const step = ref(0)
useSlideSteps({
  next: () => (step.value < STEPS.length - 1 ? (step.value++, true) : false),
  prev: () => (step.value > 0 ? (step.value--, true) : false),
})

// ----- Tabel distribusi (data dummy Jan 2020 – Des 2023 = Tabel 4.12/4.13) -----
const values = monthlyRevenue.filter((m) => m.month >= mc.trainFrom && m.month <= mc.trainTo).map((m) => m.value)
const n = values.length
const K = 10
const minV = Math.min(...values)
const maxV = Math.max(...values)
const width = (maxV - minV) / K

const classes = (() => {
  let cum = 0
  return Array.from({ length: K }, (_, i) => {
    const lo = minV + i * width
    const hi = lo + width
    const freq = values.filter((v) => (i === K - 1 ? v >= lo && v <= hi : v >= lo && v < hi)).length
    const prob = freq / n
    const from = cum
    cum += prob
    return { i, lo, hi, mid: (lo + hi) / 2, freq, prob, cum, from }
  })
})()
const maxFreq = Math.max(...classes.map((c) => c.freq))

const fmt = (v: number, d = 0) => v.toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d })
const colors = ['#c7d2fe', '#a5b4fc', '#818cf8', '#6366f1', '#4f46e5', '#4338ca', '#3730a3', '#312e81', '#1e1b4b', '#0f172a']

function classOf(r: number) {
  // Kelas terpilih jika R > batas bawah dan R ≤ batas atas interval (laporan 4.3.1 langkah 3).
  return classes.find((c) => c.freq > 0 && r > c.from && r <= c.cum + 1e-9) ?? classes[0]!
}

// ----- Langkah 3: bilangan acak -----
const draws = ref<{ r: number; cls: number; mid: number }[]>([])
const lastR = ref<number | null>(null)
function drawOne() {
  if (draws.value.length >= 12) draws.value = []
  const r = mc.r1[draws.value.length]!
  const c = classOf(r)
  lastR.value = r
  draws.value = [...draws.value, { r, cls: c.i, mid: c.mid }]
}
const drawTotal = computed(() => draws.value.reduce((s, d) => s + d.mid, 0))
const activeClass = computed(() => (step.value === 2 && lastR.value !== null ? classOf(lastR.value).i : -1))

// ----- Langkah 4: simulasi -----
const sim = ref<{ p10: number; p50: number; p90: number; mean: number; bins: number[]; edges: number[] } | null>(null)
function runSimulation() {
  const N = 10000
  const totals = new Float64Array(N)
  for (let i = 0; i < N; i++) {
    let t = 0
    for (let m = 0; m < 12; m++) t += classOf(Math.random()).mid
    totals[i] = t / 1000 // miliar
  }
  const sorted = Array.from(totals).sort((a, b) => a - b)
  const q = (p: number) => sorted[Math.floor(p * (N - 1))]!
  const lo = sorted[0]!
  const hi = sorted[N - 1]!
  const B = 28
  const bw = (hi - lo) / B
  const bins = new Array(B).fill(0)
  for (const t of sorted) bins[Math.min(B - 1, Math.floor((t - lo) / bw))]++
  sim.value = {
    p10: q(0.1),
    p50: q(0.5),
    p90: q(0.9),
    mean: sorted.reduce((s, v) => s + v, 0) / N,
    bins,
    edges: bins.map((_, i) => lo + bw * (i + 0.5)),
  }
}

const histConfig = computed(() => {
  const s = sim.value
  if (!s) return null
  return {
    type: 'bar' as const,
    data: {
      labels: s.edges.map((e) => e.toFixed(1)),
      datasets: [
        {
          data: s.bins,
          backgroundColor: s.edges.map((e) => (e < s.p10 ? palette.amber : e > s.p90 ? palette.emerald : palette.primary)),
          borderRadius: 3,
          barPercentage: 1,
          categoryPercentage: 0.92,
        },
      ],
    },
    options: {
      animation: { duration: 900 },
      plugins: { legend: { display: false }, tooltip: { enabled: false } },
      scales: {
        x: { title: { display: true, text: 'Total pendapatan 12 bulan (miliar Rp)' }, grid: { display: false }, ticks: { maxTicksLimit: 8 } },
        y: { title: { display: true, text: 'Frekuensi' }, grid: { color: '#e2e8f0' } },
      },
    },
  }
})

function goStep(i: number) {
  step.value = i
}
watch(step, (i) => {
  if (i === 3 && !sim.value) runSimulation()
})
</script>

<template>
  <SlideFrame kicker="Metodologi · Algoritma" title="Monte Carlo Klasik pada Data Pendapatan Bulanan" :subtitle="`Contoh perhitungan manual (4.3.1): data dummy ${n} bulan Jan 2020 – Des 2023 → prediksi 2024 · 10 kelas`">
    <div class="flex h-full flex-col gap-4">
      <!-- Stepper -->
      <div class="rv flex flex-wrap gap-2" style="--d: 2">
        <button
          v-for="(s, i) in STEPS"
          :key="s"
          class="flex items-center gap-2 rounded-xl px-3 py-1.5 text-sm font-semibold transition-all"
          :class="i === step ? 'bg-primary-600 text-white shadow-md shadow-primary-600/30' : i < step ? 'bg-primary-100 text-primary-700' : 'bg-white text-slate-500 ring-1 ring-slate-200'"
          @click="goStep(i)"
        >
          <span class="flex h-5 w-5 items-center justify-center rounded-full bg-black/10 text-[0.7rem]">{{ i + 1 }}</span>{{ s }}
        </button>
      </div>

      <div class="grid min-h-0 flex-1 gap-5 md:grid-cols-[1.25fr_1fr]">
        <!-- Tabel -->
        <div class="rv min-h-0 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200" style="--d: 3">
          <table class="w-full text-[0.8rem] tabular-nums">
            <thead class="bg-slate-50 text-left text-[0.68rem] font-semibold uppercase tracking-wide text-slate-500">
              <tr>
                <th class="px-3 py-2">Kelas (juta Rp)</th>
                <th class="px-2 py-2 text-right">Tengah</th>
                <th class="px-2 py-2">Frekuensi</th>
                <th class="px-2 py-2 text-right transition-opacity" :class="step >= 1 ? '' : 'opacity-0'">Prob.</th>
                <th class="px-2 py-2 text-right transition-opacity" :class="step >= 1 ? '' : 'opacity-0'">Kumulatif</th>
                <th class="px-3 py-2 text-right transition-opacity" :class="step >= 2 ? '' : 'opacity-0'">Interval R</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="c in classes"
                :key="c.i"
                class="border-t border-slate-100 transition-colors duration-300"
                :class="activeClass === c.i ? 'bg-amber-100' : ''"
              >
                <td class="whitespace-nowrap px-3 py-[0.28rem] text-slate-600">{{ fmt(c.lo, 2) }} – {{ fmt(c.hi, 2) }}</td>
                <td class="px-2 py-[0.28rem] text-right font-medium text-slate-800">{{ fmt(c.mid, 2) }}</td>
                <td class="px-2 py-[0.28rem]">
                  <div class="flex items-center gap-2">
                    <div class="h-2.5 rounded-full bg-primary-500 transition-all duration-700" :style="{ width: `${(c.freq / maxFreq) * 4.5}rem` }"></div>
                    <span class="text-slate-700">{{ c.freq }}</span>
                  </div>
                </td>
                <td class="px-2 py-[0.28rem] text-right transition-opacity duration-500" :class="step >= 1 ? '' : 'opacity-0'">{{ fmt(c.prob, 4) }}</td>
                <td class="px-2 py-[0.28rem] text-right transition-opacity duration-500" :class="step >= 1 ? '' : 'opacity-0'">{{ fmt(c.cum, 4) }}</td>
                <td class="px-3 py-[0.28rem] text-right font-mono text-[0.72rem] text-primary-700 transition-opacity duration-500" :class="step >= 2 ? '' : 'opacity-0'">
                  {{ c.freq ? `${fmt(c.from, 4)} – ${fmt(c.cum, 4)}` : '—' }}
                </td>
              </tr>
              <tr class="border-t border-slate-200 bg-slate-50 font-semibold">
                <td class="px-3 py-1.5" colspan="2">Jumlah</td>
                <td class="px-2 py-1.5">{{ n }}</td>
                <td class="px-2 py-1.5 text-right" :class="step >= 1 ? '' : 'opacity-0'">1,0000</td>
                <td colspan="2"></td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Panel per langkah -->
        <div class="min-h-0">
          <Transition name="fade" mode="out-in">
            <div v-if="step === 0" key="s0" class="flex h-full flex-col justify-center gap-3">
              <p class="rv text-[1.1rem] leading-relaxed text-slate-700">Pendapatan bulanan dikelompokkan ke <b>10 kelas</b> berlebar sama:</p>
              <div class="rv rounded-2xl bg-white p-4 font-mono text-[0.95rem] ring-1 ring-slate-200" style="--d: 1">
                lebar = (maks − min) / 10<br />
                = ({{ fmt(maxV, 2) }} − {{ fmt(minV, 2) }}) / 10 = <b class="text-primary-700">{{ fmt(width, 2) }} juta</b>
              </div>
              <p class="rv text-slate-500" style="--d: 2">Setiap kelas diwakili <b>nilai tengahnya</b>. Tabel di kiri = Tabel 4.13 laporan.</p>
            </div>
            <div v-else-if="step === 1" key="s1" class="flex h-full flex-col justify-center gap-3">
              <div class="rv rounded-2xl bg-white p-4 font-mono text-[0.95rem] ring-1 ring-slate-200">
                P(kelas) = frekuensi / {{ n }}<br />
                Kumulatif(k) = Σ P(1..k)
              </div>
              <p class="rv text-[0.95rem] text-slate-500" style="--d: 1">Probabilitas kumulatif membagi garis 0–1 menjadi potongan sesuai peluang tiap kelas:</p>
              <div class="rv flex h-9 overflow-hidden rounded-xl ring-1 ring-slate-200" style="--d: 2">
                <div
                  v-for="c in classes.filter((x) => x.freq)"
                  :key="c.i"
                  class="flex items-center justify-center text-[0.65rem] font-bold text-white"
                  :style="{ width: `${c.prob * 100}%`, background: colors[c.i] }"
                  :title="`Kelas ${c.i + 1}`"
                >
                  {{ c.prob > 0.06 ? c.i + 1 : '' }}
                </div>
              </div>
              <div class="flex justify-between text-xs text-slate-400"><span>0</span><span>1</span></div>
            </div>
            <div v-else-if="step === 2" key="s2" class="flex h-full flex-col gap-3">
              <div class="relative mt-2">
                <div class="flex h-9 overflow-hidden rounded-xl ring-1 ring-slate-200">
                  <div
                    v-for="c in classes.filter((x) => x.freq)"
                    :key="c.i"
                    class="transition-opacity"
                    :class="activeClass === -1 || activeClass === c.i ? '' : 'opacity-30'"
                    :style="{ width: `${c.prob * 100}%`, background: colors[c.i] }"
                  ></div>
                </div>
                <div
                  v-if="lastR !== null"
                  class="absolute -top-2 h-[3.25rem] w-1 -translate-x-1/2 rounded-full bg-amber-500 shadow transition-all duration-500"
                  :style="{ left: `${lastR * 100}%` }"
                ></div>
              </div>
              <div class="flex items-center gap-3">
                <button class="btn-primary" @click="drawOne"><Dice5 class="h-4 w-4" /> {{ draws.length >= 12 ? 'Ulangi' : `R berikutnya (${draws.length + 1}/12)` }}</button>
                <span class="text-xs text-slate-400">Bilangan acak iterasi ke-1 (Tabel 4.14), sama dengan aplikasi</span>
              </div>
              <div v-if="lastR !== null" class="rounded-2xl bg-amber-50 p-3 text-[0.95rem] ring-1 ring-amber-200">
                R = <b class="font-mono">{{ fmt(lastR, 4) }}</b> → kelas <b>{{ activeClass + 1 }}</b> → pendapatan bulan = <b>{{ fmt(classes[activeClass]!.mid, 2) }} juta</b>
              </div>
              <div v-if="draws.length" class="flex flex-wrap gap-1">
                <span v-for="(d, i) in draws" :key="i" class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[0.7rem] ring-1 ring-slate-200">{{ fmt(d.mid, 2) }}</span>
              </div>
              <p v-if="draws.length" class="text-sm text-slate-600">
                Σ {{ draws.length }} bulan = <b>{{ fmt(drawTotal, 2) }} juta</b>
                <span v-if="draws.length === 12" class="text-emerald-600"> → iterasi ke-1 (prediksi 2024) selesai</span>
              </p>
              <div v-if="draws.length === 12" class="overflow-hidden rounded-xl bg-white text-[0.75rem] ring-1 ring-slate-200">
                <p class="bg-slate-50 px-3 py-1 text-[0.65rem] font-semibold uppercase tracking-wide text-slate-500">Tabel 4.15 · Iterasi ke-1 s.d. ke-3</p>
                <div v-for="it in mc.iterations" :key="it.no" class="flex justify-between border-t border-slate-100 px-3 py-1 tabular-nums">
                  <span class="text-slate-500">#{{ it.no }} <span class="font-mono">{{ it.classes }}</span></span>
                  <b>{{ fmt(it.total, 2) }}</b>
                </div>
              </div>
            </div>
            <div v-else key="s3" class="flex h-full flex-col gap-2">
              <PresChart v-if="histConfig" :config="histConfig" height="11rem" />
              <div v-if="sim" class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-amber-50 p-2 ring-1 ring-amber-200"><p class="text-[0.65rem] font-bold uppercase text-amber-700">P10 worst</p><p class="font-bold tabular-nums">Rp {{ fmt(mc.app.p10 / 1000, 2) }} M</p></div>
                <div class="rounded-xl bg-primary-50 p-2 ring-1 ring-primary-200"><p class="text-[0.65rem] font-bold uppercase text-primary-700">P50 most likely</p><p class="font-bold tabular-nums">Rp {{ fmt(mc.app.p50 / 1000, 2) }} M</p></div>
                <div class="rounded-xl bg-emerald-50 p-2 ring-1 ring-emerald-200"><p class="text-[0.65rem] font-bold uppercase text-emerald-700">P90 best</p><p class="font-bold tabular-nums">Rp {{ fmt(mc.app.p90 / 1000, 2) }} M</p></div>
              </div>
              <p class="text-[0.8rem] leading-snug text-slate-600">
                Hasil aplikasi (10.000 iterasi). Nilai harapan manual <b>{{ fmt(mc.expected, 2) }}</b> juta ≈ rata-rata aplikasi {{ fmt(mc.appMean, 2) }} juta.
                Realisasi 2024 <b>Rp {{ fmt(mc.actual2024 / 1000, 2) }} M</b> → APE <b class="text-red-600">{{ fmt(mc.ape2024, 2) }}%</b>.
              </p>
              <div class="flex items-center gap-3">
                <button class="btn-secondary btn-sm" @click="runSimulation"><Play class="h-3.5 w-3.5" /> Jalankan ulang</button>
                <p class="text-xs text-slate-400">Histogram = ilustrasi di browser; angka di kartu = hasil aplikasi.</p>
              </div>
            </div>
          </Transition>
        </div>
      </div>
    </div>
  </SlideFrame>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition:
    opacity 0.25s ease,
    transform 0.3s ease;
}
.fade-enter-from {
  opacity: 0;
  transform: translateY(0.5rem);
}
.fade-leave-to {
  opacity: 0;
}
</style>
