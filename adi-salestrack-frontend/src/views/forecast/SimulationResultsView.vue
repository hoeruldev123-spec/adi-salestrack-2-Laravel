<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  forecastsApi,
  type ForecastBreakdownItem,
  type ForecastDistribution,
  type ForecastRecommendation,
  type ForecastResultSummary,
  type ForecastRun,
} from '@/api/forecasts'
import { useUiStore } from '@/stores/ui'
import { useFormat } from '@/composables/useFormat'
import BaseSelect from '@/components/common/BaseSelect.vue'
import BaseChart from '@/components/charts/BaseChart.vue'
import DistributionChart from '@/components/forecast/DistributionChart.vue'
import PercentileTable from '@/components/forecast/PercentileTable.vue'
import MoneyValue from '@/components/common/MoneyValue.vue'
import { rupiahAxisTick, rupiahTooltipLabel } from '@/utils/chartFormat'
import {
  TrendingUp,
  Lightbulb,
  ArrowRight,
  RefreshCw,
  CheckCircle2,
  LineChart,
  X,
} from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()

// Run baru dari halaman "Buat Forecast Run" dikirim lewat ?run=<id>
function queryRunId(): number | null {
  const raw = Array.isArray(route.query.run) ? route.query.run[0] : route.query.run
  const id = Number(raw)
  return Number.isInteger(id) && id > 0 ? id : null
}
const newRunId = ref<number | null>(queryRunId())
const ui = useUiStore()
const { formatRupiah, formatRupiahCompact, formatNumber, formatPercent, formatDate } = useFormat()

const runs = ref<ForecastRun[]>([])
const selectedRunId = ref<number | null>(null)
const loading = ref(true)
const result = ref<ForecastResultSummary | null>(null)
const distribution = ref<ForecastDistribution | null>(null)
const principals = ref<ForecastBreakdownItem[]>([])
const categories = ref<ForecastBreakdownItem[]>([])
const recommendations = ref<ForecastRecommendation[]>([])
const totalRecsCount = ref<number>(225)

async function loadRuns() {
  try {
    const res = await forecastsApi.list({ status: 'COMPLETED', per_page: 50 })
    runs.value = res.data || []
    const requestedId = queryRunId()
    if (requestedId) {
      let requested = runs.value.find((r) => r.id === requestedId)
      if (!requested) {
        requested = await forecastsApi.get(requestedId).catch(() => undefined)
        if (requested?.status === 'COMPLETED') runs.value.unshift(requested)
        else requested = undefined
      }
      if (requested) {
        selectedRunId.value = requested.id
        return
      }
      newRunId.value = null
    }
    if (runs.value.length > 0) {
      // Default to Run #2 (the 10,000 iteration Opportunity Simulation with P10 7.475M) or first run
      const targetRun = runs.value.find((r) => r.id === 2) || runs.value[0]
      selectedRunId.value = targetRun.id
    }
  } catch (e) {
    ui.notify('error', (e as Error).message)
  }
}

async function loadRunDetails(runId: number) {
  loading.value = true
  try {
    const [resData, distData, princData, catData, recsData, allRecs] = await Promise.all([
      forecastsApi.resultSummary(runId).catch(() => null),
      forecastsApi.distribution(runId).catch(() => null),
      forecastsApi.principals(runId).catch(() => []),
      forecastsApi.categories(runId).catch(() => []),
      forecastsApi.recommendations(runId, { per_page: 5 }).catch(() => ({ data: [] })),
      forecastsApi.allRecommendations({ per_page: 1 }).catch(() => ({ summary: { TOTAL: 0 } })),
    ])

    result.value = resData
    distribution.value = distData
    principals.value = princData
    categories.value = catData
    recommendations.value = recsData.data || []
    totalRecsCount.value = allRecs?.summary?.TOTAL ?? 0
  } catch (e) {
    ui.notify('error', (e as Error).message)
  } finally {
    loading.value = false
  }
}

watch(selectedRunId, (newId) => {
  if (newId) loadRunDetails(newId)
})

const currentRun = computed(() => runs.value.find((r) => r.id === selectedRunId.value))
const isHistoricalRun = computed(() => currentRun.value?.forecast_type === 'HISTORICAL')

// Periode prediksi run terpilih, dipakai untuk label target & banner (bukan teks tetap)
const forecastPeriodLabel = computed(() => {
  const run = currentRun.value
  const start = run?.forecast_start_date ?? run?.period_start
  const end = run?.forecast_end_date ?? run?.period_end
  if (!start || !end) return '-'
  return `${formatDate(start)} s.d. ${formatDate(end)}`
})

const scenarios = computed(() => {
  const r = result.value
  if (!r) return null
  return {
    worst_case: r.worst_case || r.p10 || 0,
    most_likely: r.most_likely || r.p50 || 0,
    best_case: r.best_case || r.p90 || 0,
    expected_revenue: r.expected_revenue || r.mean || 0,
  }
})

// Nama principal panjang dipotong di sumbu, nama lengkap tetap ada di tooltip
function shortCategoryLabel(this: { getLabelForValue: (v: number) => string }, value: number | string): string {
  const label = this.getLabelForValue(Number(value))
  return label.length > 18 ? `${label.slice(0, 17)}…` : label
}

const principalChart = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: principals.value.map((p) => p.principal || 'Lainnya'),
    datasets: [
      {
        label: 'Expected Revenue',
        data: principals.value.map((p) => p.expected_revenue),
        backgroundColor: '#6366f1',
        borderRadius: 4,
      },
    ],
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: { callbacks: { label: rupiahTooltipLabel({ horizontal: true }) } },
    },
    indexAxis: 'y' as const,
    scales: {
      x: { beginAtZero: true, ticks: { callback: rupiahAxisTick, maxTicksLimit: 6 } },
      y: { ticks: { callback: shortCategoryLabel } },
    },
  },
}))

const categoryChart = computed(() => ({
  type: 'doughnut' as const,
  data: {
    labels: categories.value.map((c) => c.category || 'Lainnya'),
    datasets: [
      {
        data: categories.value.map((c) => c.expected_revenue),
        backgroundColor: ['#6366f1', '#10b981', '#f59e0b', '#06b6d4', '#8b5cf6'],
      },
    ],
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { position: 'bottom' as const, labels: { boxWidth: 12, padding: 12 } },
      tooltip: { callbacks: { label: rupiahTooltipLabel({ useLabel: true }) } },
    },
  },
}))

watch(selectedRunId, (id) => {
  // Sorotan "run baru" hilang jika user memilih simulasi lain
  if (newRunId.value && id !== newRunId.value) newRunId.value = null
})

onMounted(loadRuns)
</script>

<template>
  <div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="rounded-md bg-indigo-100 p-1.5 text-indigo-700">
            <TrendingUp class="h-5 w-5" />
          </span>
          <h1 class="text-xl font-bold text-slate-900">Hasil Simulasi Monte Carlo</h1>
          <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
            {{ formatNumber(currentRun?.simulation_count ?? 10000) }} Iterasi
          </span>
        </div>
        <p class="mt-1 text-sm text-slate-500">
          Proyeksi pendapatan berbasis algoritma Monte Carlo, estimasi skenario probabilistik, dan rekomendasi preskriptif.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <div class="flex items-center gap-2">
          <label class="text-xs font-medium text-slate-500">Pilih Simulasi:</label>
          <BaseSelect
            v-model="selectedRunId"
            :options="runs.map((run) => ({ value: run.id, label: `#${run.id} - ${run.forecast_name || run.name}` }))"
            placeholder="Pilih simulasi"
            width="w-72"
            aria-label="Pilih simulasi"
          />
        </div>
        <button class="btn-secondary text-xs" @click="loadRunDetails(selectedRunId!)" title="Muat ulang">
          <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': loading }" />
        </button>
        <button
          v-if="selectedRunId"
          class="btn-secondary text-xs"
          title="Lihat backtest tahunan dan MAPE simulasi ini"
          @click="router.push({ name: 'forecast-evaluation', params: { id: selectedRunId } })"
        >
          <LineChart class="h-3.5 w-3.5" /> Evaluasi MAPE
        </button>
        <button class="btn-primary text-xs" @click="router.push('/forecasts/new')">
          + Simulasi Baru
        </button>
      </div>
    </div>

    <!-- Notifikasi forecast run yang baru dibuat -->
    <div
      v-if="newRunId && currentRun?.id === newRunId"
      class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4"
    >
      <div class="flex items-start gap-3">
        <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
        <div>
          <p class="text-sm font-semibold text-emerald-900">
            Forecast run #{{ currentRun.id }} "{{ currentRun.forecast_name || currentRun.name }}" berhasil dibuat
          </p>
          <p class="mt-0.5 text-xs text-emerald-700">
            Berikut hasil simulasi Monte Carlo dari {{ formatNumber(currentRun.simulation_count) }} iterasi.
          </p>
        </div>
      </div>
      <button class="text-emerald-600 hover:text-emerald-800" title="Tutup" @click="newRunId = null">
        <X class="h-4 w-4" />
      </button>
    </div>

    <!-- Prescriptive Recommendation Announcement Banner -->
    <div class="relative overflow-hidden rounded-xl border border-indigo-200 bg-gradient-to-r from-indigo-50 via-sky-50 to-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-start gap-3.5 max-w-3xl">
          <div class="rounded-lg bg-indigo-600 p-2.5 text-white shadow-md">
            <Lightbulb class="h-6 w-6" />
          </div>
          <div>
            <h3 class="text-base font-bold text-indigo-950">
              {{ totalRecsCount }} Saran Rekomendasi Preskriptif Telah Dihasilkan Secara Otomatis
            </h3>
            <p class="mt-1 text-xs text-slate-600 leading-relaxed">
              <template v-if="isHistoricalRun">
                Run ini memakai metode historis (data penjualan masa lalu), sehingga tidak menganalisis opportunity aktif dan tidak menghasilkan rekomendasi. Rekomendasi preskriptif muncul dari run berbasis pipeline opportunity.
              </template>
              <template v-else>
                Algoritma preskriptif menganalisis opportunity aktif periode {{ forecastPeriodLabel }} berdasarkan nilai proyek, probabilitas keberhasilan, dan batas closing date. Rekomendasi siap ditindaklanjuti oleh Sales dan Sales Manager.
              </template>
            </p>
          </div>
        </div>
        <button
          class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white shadow transition hover:bg-indigo-700"
          @click="router.push('/recommendations')"
        >
          Lihat {{ totalRecsCount }} Rekomendasi
          <ArrowRight class="h-4 w-4" />
        </button>
      </div>
    </div>

    <!-- 4 Main Monte Carlo Scenario Cards -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <!-- Worst Case (P10) -->
      <div class="card relative min-w-0 overflow-hidden border-l-4 border-l-rose-500 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
          <p class="text-xs font-bold uppercase tracking-wider text-rose-600">Worst Case (P10)</p>
          <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">90% Tercapai</span>
        </div>
        <p class="mt-2 text-2xl font-black text-rose-700 lg:text-[1.65rem]">
          <MoneyValue :value="scenarios?.worst_case" show-exact />
        </p>
        <p class="mt-1 text-xs text-slate-500">
          Skenario konservatif: Pendapatan minimal yang hampir pasti tercapai dengan keyakinan 90%.
        </p>
      </div>

      <!-- Most Likely (P50) -->
      <div class="card relative min-w-0 overflow-hidden border-l-4 border-l-slate-700 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
          <p class="text-xs font-bold uppercase tracking-wider text-slate-700">Most Likely (P50)</p>
          <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-800">Median</span>
        </div>
        <p class="mt-2 text-2xl font-black text-slate-900 lg:text-[1.65rem]">
          <MoneyValue :value="scenarios?.most_likely" show-exact />
        </p>
        <p class="mt-1 text-xs text-slate-500">
          Skenario paling mungkin tercapai berdasarkan nilai tengah 10.000 simulasi.
        </p>
      </div>

      <!-- Best Case (P90) -->
      <div class="card relative min-w-0 overflow-hidden border-l-4 border-l-emerald-500 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
          <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Best Case (P90)</p>
          <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Skenario Optimis</span>
        </div>
        <p class="mt-2 text-2xl font-black text-emerald-600 lg:text-[1.65rem]">
          <MoneyValue :value="scenarios?.best_case" show-exact />
        </p>
        <p class="mt-1 text-xs text-slate-500">
          Skenario optimis jika seluruh opportunity berpotensi tinggi berhasil ditutup (closed won).
        </p>
      </div>

      <!-- Expected Revenue (Mean) -->
      <div class="card relative min-w-0 overflow-hidden border-l-4 border-l-indigo-600 p-5 shadow-sm bg-gradient-to-br from-indigo-50/40 to-white">
        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
          <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Expected Revenue (Mean)</p>
          <span class="rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold text-indigo-800">Rata-rata</span>
        </div>
        <p class="mt-2 text-2xl font-black text-indigo-700 lg:text-[1.65rem]">
          <MoneyValue :value="scenarios?.expected_revenue" show-exact />
        </p>
        <p class="mt-1 text-xs text-slate-500">
          Nilai ekspektasi rata-rata tertimbang dari seluruh kombinasi iterasi Monte Carlo.
        </p>
      </div>
    </div>

    <!-- Parameter & Target Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card min-w-0 p-4">
        <p class="text-xs text-slate-500 font-medium">Target Revenue</p>
        <p class="mt-1 text-lg font-bold text-slate-800">
          <MoneyValue v-if="currentRun?.target_revenue" :value="currentRun.target_revenue" />
          <span v-else>-</span>
        </p>
        <p class="truncate text-[11px] text-slate-400" :title="forecastPeriodLabel">Target periode {{ forecastPeriodLabel }}</p>
      </div>

      <div class="card min-w-0 p-4">
        <p class="text-xs text-slate-500 font-medium">Target Probability</p>
        <p class="mt-1 text-lg font-bold text-emerald-600">
          {{ result?.target_probability != null ? formatPercent(result.target_probability, 1) : '-' }}
        </p>
        <p class="text-[11px] text-slate-400">Peluang mencapai target revenue</p>
      </div>

      <div class="card min-w-0 p-4">
        <p class="text-xs text-slate-500 font-medium">Pipeline Opportunity</p>
        <p class="mt-1 text-lg font-bold text-slate-800">
          <template v-if="isHistoricalRun">Data Historis</template>
          <template v-else>{{ result?.total_opportunities ?? 0 }} Deals</template>
        </p>
        <p v-if="isHistoricalRun" class="truncate text-[11px] text-slate-400">Metode historis tidak memakai pipeline opportunity</p>
        <p v-else class="truncate text-[11px] tabular-nums text-slate-400" :title="formatRupiah(result?.total_opportunity_value ?? 0)">Nilai: {{ formatRupiahCompact(result?.total_opportunity_value ?? 0) }} <span class="text-slate-300">·</span> {{ formatRupiah(result?.total_opportunity_value ?? 0) }}</p>
      </div>

      <div class="card min-w-0 p-4">
        <p class="text-xs text-slate-500 font-medium">Tingkat Keyakinan (CI)</p>
        <p class="mt-1 truncate text-lg font-bold text-slate-800">
          {{ currentRun?.confidence_level ?? '-' }}% <span class="text-sm font-semibold text-slate-500">Confidence Level</span>
        </p>
        <p class="text-[11px] text-slate-400">{{ formatNumber(currentRun?.simulation_count ?? 0) }} iterasi</p>
      </div>
    </div>

    <!-- Visualizations: Distribution Chart & Percentile Table -->
    <div class="grid gap-6 lg:grid-cols-3">
      <!-- Monte Carlo Distribution Chart -->
      <div class="card min-w-0 p-5 lg:col-span-2">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-slate-800">Distribusi Probabilitas Monte Carlo</h3>
            <p class="text-xs text-slate-500">Frekuensi hasil simulasi 10.000 iterasi dengan area P10 - P90 disorot.</p>
          </div>
          <span class="rounded bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700">
            Rentang P10 - P90
          </span>
        </div>
        <div class="min-h-72">
          <DistributionChart v-if="distribution" :distribution="distribution" :height="280" />
          <div v-else class="flex h-72 items-center justify-center text-sm text-slate-400">
            Memuat distribusi data...
          </div>
        </div>
      </div>

      <!-- Percentile Table -->
      <div class="card min-w-0 p-5">
        <h3 class="mb-1 text-sm font-bold text-slate-800">Tabel Persentil Simulasi</h3>
        <p class="mb-4 text-xs text-slate-500">Distribusi nilai batas persentil risiko pendapatan.</p>
        <PercentileTable v-if="result" :result="result" />
        <div v-else class="py-12 text-center text-sm text-slate-400">Memuat persentil...</div>
      </div>
    </div>

    <!-- Breakdown Section: Principal & Category -->
    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Principal Breakdown -->
      <div class="card min-w-0 p-5">
        <h3 class="mb-1 text-sm font-bold text-slate-800">Prediksi Berdasarkan Principal</h3>
        <p class="mb-4 text-xs text-slate-500">
          {{ isHistoricalRun
            ? 'P50 dibagi menurut porsi pendapatan tiap principal pada data historis.'
            : 'Kontribusi nilai proyeksi pendapatan tiap principal.' }}
        </p>
        <div class="h-72">
          <BaseChart v-if="principals.length" :config="principalChart" :height="280" />
          <div v-else class="flex h-full items-center justify-center text-sm text-slate-400">
            Belum ada data principal
          </div>
        </div>
      </div>

      <!-- Category Breakdown -->
      <div class="card min-w-0 p-5">
        <h3 class="mb-1 text-sm font-bold text-slate-800">Prediksi Berdasarkan Kategori Produk & Jasa</h3>
        <p class="mb-4 text-xs text-slate-500">
          Porsi nilai proyeksi: License, Hardware, Cloud, dan Service{{ isHistoricalRun ? ' (berdasarkan porsi pendapatan historis).' : '.' }}
        </p>
        <div class="h-72">
          <BaseChart v-if="categories.some((c) => c.expected_revenue > 0)" :config="categoryChart" :height="280" />
          <div v-else class="flex h-full items-center justify-center text-sm text-slate-400">
            Belum ada data kategori
          </div>
        </div>
      </div>
    </div>

    <!-- Top Prescriptive Recommendations Preview -->
    <div class="card overflow-hidden">
      <div class="card-header flex items-center justify-between">
        <div>
          <h3 class="text-sm font-bold text-slate-800">Cuplikan Rekomendasi Preskriptif Teratas</h3>
          <p class="text-xs text-slate-500">Tindakan prioritas yang disarankan oleh algoritma untuk tim sales.</p>
        </div>
        <button class="btn-ghost btn-sm text-indigo-600 hover:text-indigo-800" @click="router.push('/recommendations')">
          Lihat Semua ({{ totalRecsCount }}) →
        </button>
      </div>

      <div class="overflow-x-auto">
        <table class="table-base">
          <thead>
            <tr>
              <th>Prioritas</th>
              <th>Opportunity</th>
              <th>Principal</th>
              <th class="text-right">Nilai Proyek</th>
              <th class="text-right">Probabilitas</th>
              <th>Tipe Rekomendasi</th>
              <th>Tindakan yang Disarankan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && recommendations.length === 0">
              <td colspan="7" class="py-10 text-center text-sm text-slate-500">
                {{ isHistoricalRun
                  ? 'Forecast historis tidak menghasilkan rekomendasi karena tidak memakai data opportunity. Rekomendasi muncul dari forecast tipe Opportunity atau Combined yang periodenya mencakup target closing deal open.'
                  : 'Tidak ada opportunity open pada periode forecast ini, sehingga belum ada rekomendasi.' }}
              </td>
            </tr>
            <tr v-for="rec in recommendations" :key="rec.id">
              <td>
                <span
                  class="rounded px-2 py-0.5 text-xs font-bold"
                  :class="{
                    'bg-rose-100 text-rose-700': rec.priority === 'HIGH',
                    'bg-amber-100 text-amber-700': rec.priority === 'MEDIUM',
                    'bg-slate-100 text-slate-700': rec.priority === 'LOW',
                  }"
                >
                  {{ rec.priority }}
                </span>
              </td>
              <td>
                <p class="font-semibold text-slate-800">{{ rec.opportunity?.title || '-' }}</p>
                <p class="text-xs text-slate-500">{{ rec.opportunity?.client_name || '-' }}</p>
              </td>
              <td class="text-sm text-slate-700">{{ rec.opportunity?.principal?.name || '-' }}</td>
              <td class="whitespace-nowrap text-right font-medium tabular-nums text-slate-800">{{ formatRupiah(rec.opportunity?.estimated_value ?? rec.estimated_value) }}</td>
              <td class="text-right text-sm font-semibold text-indigo-600">
                {{ formatPercent(rec.probability != null ? rec.probability * 100 : 0, 0) }}
              </td>
              <td>
                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                  {{ rec.recommendation_type }}
                </span>
              </td>
              <td class="max-w-md text-xs text-slate-600 leading-relaxed">{{ rec.action_suggestion || rec.recommendation_description }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
