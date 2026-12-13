<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { forecastsApi, type AnnualBacktest, type ForecastEvaluation } from '@/api/forecasts'
import { useFormat } from '@/composables/useFormat'
import { rupiahAxisTick, rupiahTooltipLabel } from '@/utils/chartFormat'
import { getApiErrorMessage } from '@/utils/form'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseChart from '@/components/charts/BaseChart.vue'

const route = useRoute()
const router = useRouter()
const { formatRupiah, formatRupiahCompact, formatPercent } = useFormat()

const runId = Number(route.params.id)
const loading = ref(true)
const error = ref('')
const evaluation = ref<ForecastEvaluation | null>(null)
const annual = ref<AnnualBacktest | null>(null)
const annualError = ref('')
const annualLoading = ref(true)
const selectedVariant = ref('trend_1y')

const activeVariant = computed(
  () => annual.value?.variants.find((v) => v.key === selectedVariant.value) ?? annual.value?.variants[0] ?? null,
)

function mapeTone(mape: number | null) {
  if (mape == null) return 'text-slate-500'
  if (mape < 10) return 'text-emerald-600'
  if (mape < 20) return 'text-primary-600'
  if (mape < 50) return 'text-amber-600'
  return 'text-red-600'
}

async function loadAnnual() {
  annualLoading.value = true
  annualError.value = ''
  try {
    annual.value = await forecastsApi.annualBacktest(runId)
  } catch (e) {
    annualError.value = getApiErrorMessage(e)
  } finally {
    annualLoading.value = false
  }
}

const chartConfig = computed(() => {
  const periods = evaluation.value?.periods ?? []
  if (!periods.length) return null
  return {
    type: 'line' as const,
    data: {
      labels: periods.map((p) => p.label),
      datasets: [
        {
          label: 'Forecast',
          data: periods.map((p) => p.forecast),
          borderColor: '#6366f1',
          backgroundColor: 'rgba(99, 102, 241, 0.1)',
          tension: 0.3,
        },
        {
          label: 'Actual',
          data: periods.map((p) => p.actual),
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.1)',
          tension: 0.3,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index' as const, intersect: false },
      plugins: { tooltip: { callbacks: { label: rupiahTooltipLabel() } } },
      scales: {
        y: { beginAtZero: true, ticks: { callback: rupiahAxisTick } },
      },
    },
  }
})

onMounted(async () => {
  void loadAnnual()
  loading.value = true
  error.value = ''
  try {
    evaluation.value = await forecastsApi.monthlyEvaluation(runId)
  } catch (e) {
    error.value = getApiErrorMessage(e)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-base font-semibold text-slate-900">Evaluasi Forecast</h2>
        <p class="text-xs text-slate-500">
          Backtest tahunan dan perbandingan forecast vs pendapatan aktual per bulan.
        </p>
      </div>
      <button class="btn-secondary btn-sm" @click="router.push({ name: 'forecast-detail', params: { id: runId } })">
        Kembali ke Hasil Prediksi
      </button>
    </div>

    <div class="card overflow-hidden">
      <div class="card-header">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">Backtest Tahunan (MAPE per Tahun)</h3>
          <p class="text-xs text-slate-500">
            Setiap tahun diprediksi hanya dari data sebelum tahun itu, lalu P50 dibandingkan dengan pendapatan aktual.
            Akurasi = 100% − MAPE.
          </p>
        </div>
      </div>

      <div v-if="annualLoading" class="h-40 animate-pulse bg-slate-50"></div>
      <p v-else-if="annualError" class="p-5 text-sm text-slate-500">{{ annualError }}</p>

      <template v-else-if="annual && activeVariant">
        <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-4">
          <button
            v-for="variant in annual.variants"
            :key="variant.key"
            type="button"
            class="rounded-xl border p-3 text-left transition"
            :class="variant.key === activeVariant.key ? 'border-primary-400 bg-primary-50/60 ring-1 ring-primary-200' : 'border-slate-200 hover:border-slate-300'"
            @click="selectedVariant = variant.key"
          >
            <p class="text-xs font-medium text-slate-600">{{ variant.label }}</p>
            <p class="mt-1 text-lg font-bold tabular-nums" :class="mapeTone(variant.mape)">
              MAPE {{ variant.mape != null ? formatPercent(variant.mape, 2) : '-' }}
            </p>
            <p class="text-xs text-slate-500">
              {{ variant.interpretation || '-' }} · akurasi {{ variant.accuracy != null ? formatPercent(variant.accuracy, 2) : '-' }}
            </p>
            <p class="text-xs text-slate-400">Aktual dalam rentang P10–P90: {{ formatPercent(variant.interval_coverage, 0) }}</p>
          </button>
        </div>

        <div class="overflow-x-auto">
          <table class="table-base">
            <thead>
              <tr>
                <th>Tahun Uji</th>
                <th>Data Latih</th>
                <th class="text-right">Aktual</th>
                <th class="text-right">Prediksi (P50)</th>
                <th class="text-right">Rentang P10–P90</th>
                <th class="text-right">Error (%)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in activeVariant.rows" :key="row.year">
                <td class="font-medium text-slate-800">
                  {{ row.year }}<span v-if="row.months < 12" class="text-xs text-slate-400"> ({{ row.months }} bln)</span>
                </td>
                <td class="text-xs text-slate-500">{{ row.training_period.start }} s.d. {{ row.training_period.end }}</td>
                <td class="text-right tabular-nums">{{ formatRupiah(row.actual) }}</td>
                <td class="text-right font-medium tabular-nums">{{ formatRupiah(row.forecast) }}</td>
                <td class="text-right text-xs tabular-nums" :class="row.within_p10_p90 ? 'text-emerald-600' : 'text-red-600'">
                  {{ formatRupiahCompact(row.p10) }} – {{ formatRupiahCompact(row.p90) }}
                </td>
                <td class="text-right tabular-nums">{{ row.error_percentage != null ? formatPercent(row.error_percentage, 2) : '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-if="annual.note" class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">{{ annual.note }}</p>
      </template>
    </div>

    <div v-if="loading" class="card h-64 animate-pulse"></div>

    <div v-else-if="error" class="card p-8 text-center">
      <p class="text-sm text-red-600">{{ error }}</p>
    </div>

    <template v-else-if="evaluation">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
          <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</p>
          <div class="mt-2"><BaseBadge :value="evaluation.status" /></div>
          <p class="mt-2 text-xs text-slate-500">{{ evaluation.interpretation }}</p>
        </div>
        <div class="card p-5">
          <p class="text-xs font-medium uppercase tracking-wide text-slate-500">MAPE</p>
          <p class="mt-2 text-xl font-bold text-slate-900">
            {{ evaluation.mape != null ? formatPercent(evaluation.mape, 2) : '-' }}
          </p>
          <p class="mt-1 text-xs text-slate-500">{{ evaluation.evaluated_periods }} periode dievaluasi</p>
        </div>
        <div class="card p-5">
          <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Forecast</p>
          <p class="mt-2 truncate text-xl font-bold tabular-nums text-primary-600" :title="formatRupiah(evaluation.total_forecast)">{{ formatRupiahCompact(evaluation.total_forecast) }}</p>
          <p class="truncate text-xs tabular-nums text-slate-400">{{ formatRupiah(evaluation.total_forecast) }}</p>
        </div>
        <div class="card p-5">
          <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Actual</p>
          <p class="mt-2 truncate text-xl font-bold tabular-nums text-emerald-600" :title="formatRupiah(evaluation.total_actual)">{{ formatRupiahCompact(evaluation.total_actual) }}</p>
          <p class="truncate text-xs tabular-nums text-slate-400">{{ formatRupiah(evaluation.total_actual) }}</p>
        </div>
      </div>

      <div class="card p-5">
        <h3 class="mb-4 text-sm font-semibold text-slate-800">Forecast vs Actual per Bulan</h3>
        <BaseChart v-if="chartConfig" :config="chartConfig" :height="320" />
        <p v-else class="py-16 text-center text-sm text-slate-500">Belum ada data</p>
      </div>

      <div class="card overflow-hidden">
        <div class="card-header">
          <h3 class="text-sm font-semibold text-slate-800">Rincian Periode</h3>
        </div>
        <div class="overflow-x-auto">
          <table class="table-base">
            <thead>
              <tr>
                <th>Periode</th>
                <th class="text-right">Forecast</th>
                <th class="text-right">Actual</th>
                <th class="text-right">Error (%)</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="period in evaluation.periods" :key="period.period">
                <td class="font-medium text-slate-800">{{ period.label }}</td>
                <td class="text-right">{{ formatRupiah(period.forecast) }}</td>
                <td class="text-right">{{ formatRupiah(period.actual) }}</td>
                <td class="text-right">{{ period.error_percentage != null ? formatPercent(period.error_percentage, 2) : '-' }}</td>
                <td><BaseBadge :value="period.status" /></td>
              </tr>
              <tr v-if="!evaluation.periods.length">
                <td colspan="5" class="py-8 text-center text-sm text-slate-500">Belum ada periode</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>
