<script lang="ts">
export const title = 'Algoritma Monte Carlo'
export const notes = `
Ini inti algoritma: Monte Carlo klasik, persis seperti di BAB I dan pseudocode BAB III. Tabel memakai data dummy penelitian (BAB I): 69 bulan pendapatan Jan 2020 – Sep 2025.

Langkah 1 – Distribusi frekuensi: pendapatan bulanan dibagi ke 10 kelas dengan lebar sama, lalu dihitung frekuensinya.
Langkah 2 – Probabilitas: frekuensi dibagi jumlah data (69), lalu dijumlahkan berurutan menjadi probabilitas kumulatif.
Langkah 3 – Interval bilangan acak: probabilitas kumulatif menjadi batas interval. Saya bisa klik "Bangkitkan R" untuk menunjukkan bilangan acak jatuh di kelas mana; nilai tengah kelas itu menjadi pendapatan bulan simulasi.
Langkah 4 – Simulasi: 12 bulan dijumlahkan menjadi satu tahun, diulang 10.000 kali. Dari 10.000 hasil diambil P10 (worst case), P50 (most likely), dan P90 (best case).

Catatan: demo di slide ini berjalan langsung di browser sehingga angkanya sedikit berubah tiap dijalankan. Angka resmi dari aplikasi ada di slide hasil (S18).
`
</script>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Dice5, Play } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'
import PresChart from '../components/PresChart.vue'
import { useSlideSteps } from '../context'
import { monthlyRevenue, palette } from '../data'

const STEPS = ['Distribusi frekuensi', 'Probabilitas & kumulatif', 'Interval bilangan acak', 'Simulasi 10.000×']
const step = ref(0)
useSlideSteps({
  next: () => (step.value < STEPS.length - 1 ? (step.value++, true) : false),
  prev: () => (step.value > 0 ? (step.value--, true) : false),
})

// ----- Tabel distribusi (dihitung dari data dummy penelitian) -----
const values = monthlyRevenue.map((m) => m.value)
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
  return classes.find((c) => r >= c.from && r < c.cum) ?? classes[classes.length - 1]!
}

// ----- Langkah 3: bilangan acak -----
const draws = ref<{ r: number; cls: number; mid: number }[]>([])
const lastR = ref<number | null>(null)
function drawOne() {
  const r = Math.random()
  const c = classOf(r)
  lastR.value = r
  draws.value = [...draws.value, { r, cls: c.i, mid: c.mid }].slice(-12)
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
  <SlideFrame kicker="Metodologi · Algoritma" title="Monte Carlo Klasik pada Data Pendapatan Bulanan" :subtitle="`Data dummy ${n} bulan (Jan 2020 – Sep 2025) · 10 kelas · 10.000 iterasi`">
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
                <td class="px-3 py-[0.28rem] text-slate-600">{{ fmt(c.lo) }} – {{ fmt(c.hi) }}</td>
                <td class="px-2 py-[0.28rem] text-right font-medium text-slate-800">{{ fmt(c.mid) }}</td>
                <td class="px-2 py-[0.28rem]">
                  <div class="flex items-center gap-2">
                    <div class="h-2.5 rounded-full bg-primary-500 transition-all duration-700" :style="{ width: `${(c.freq / maxFreq) * 4.5}rem` }"></div>
                    <span class="text-slate-700">{{ c.freq }}</span>
                  </div>
                </td>
                <td class="px-2 py-[0.28rem] text-right transition-opacity duration-500" :class="step >= 1 ? '' : 'opacity-0'">{{ fmt(c.prob, 3) }}</td>
                <td class="px-2 py-[0.28rem] text-right transition-opacity duration-500" :class="step >= 1 ? '' : 'opacity-0'">{{ fmt(c.cum, 3) }}</td>
                <td class="px-3 py-[0.28rem] text-right font-mono text-[0.72rem] text-primary-700 transition-opacity duration-500" :class="step >= 2 ? '' : 'opacity-0'">
                  {{ c.freq ? `${fmt(c.from, 3)} – ${fmt(c.cum, 3)}` : '—' }}
                </td>
              </tr>
              <tr class="border-t border-slate-200 bg-slate-50 font-semibold">
                <td class="px-3 py-1.5" colspan="2">Jumlah</td>
                <td class="px-2 py-1.5">{{ n }}</td>
                <td class="px-2 py-1.5 text-right" :class="step >= 1 ? '' : 'opacity-0'">1,000</td>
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
                = ({{ fmt(maxV) }} − {{ fmt(minV) }}) / 10 = <b class="text-primary-700">{{ fmt(width, 1) }} juta</b>
              </div>
              <p class="rv text-slate-500" style="--d: 2">Setiap kelas diwakili <b>nilai tengahnya</b>.</p>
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
              <button class="btn-primary self-start" @click="drawOne"><Dice5 class="h-4 w-4" /> Bangkitkan R</button>
              <div v-if="lastR !== null" class="rounded-2xl bg-amber-50 p-3 text-[0.95rem] ring-1 ring-amber-200">
                R = <b class="font-mono">{{ fmt(lastR, 3) }}</b> → kelas <b>{{ activeClass + 1 }}</b> → pendapatan bulan = <b>{{ fmt(classes[activeClass]!.mid) }} juta</b>
              </div>
              <div v-if="draws.length" class="flex flex-wrap gap-1">
                <span v-for="(d, i) in draws" :key="i" class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[0.7rem] ring-1 ring-slate-200">{{ fmt(d.mid) }}</span>
              </div>
              <p v-if="draws.length" class="text-sm text-slate-600">
                Σ {{ draws.length }} bulan = <b>{{ fmt(drawTotal) }} juta</b>
                <span v-if="draws.length === 12" class="text-emerald-600"> → 1 iterasi (1 tahun) selesai</span>
              </p>
            </div>
            <div v-else key="s3" class="flex h-full flex-col gap-2">
              <PresChart v-if="histConfig" :config="histConfig" height="13rem" />
              <div v-if="sim" class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-amber-50 p-2 ring-1 ring-amber-200"><p class="text-[0.65rem] font-bold uppercase text-amber-700">P10 worst</p><p class="font-bold tabular-nums">{{ fmt(sim.p10, 2) }} M</p></div>
                <div class="rounded-xl bg-primary-50 p-2 ring-1 ring-primary-200"><p class="text-[0.65rem] font-bold uppercase text-primary-700">P50 most likely</p><p class="font-bold tabular-nums">{{ fmt(sim.p50, 2) }} M</p></div>
                <div class="rounded-xl bg-emerald-50 p-2 ring-1 ring-emerald-200"><p class="text-[0.65rem] font-bold uppercase text-emerald-700">P90 best</p><p class="font-bold tabular-nums">{{ fmt(sim.p90, 2) }} M</p></div>
              </div>
              <div class="flex items-center gap-3">
                <button class="btn-secondary btn-sm" @click="runSimulation"><Play class="h-3.5 w-3.5" /> Jalankan ulang</button>
                <p class="text-xs text-slate-400">Demo di browser (tanpa tren), hasil berubah sedikit tiap dijalankan.</p>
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
