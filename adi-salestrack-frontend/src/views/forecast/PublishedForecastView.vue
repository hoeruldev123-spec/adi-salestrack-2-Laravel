<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Megaphone } from 'lucide-vue-next'
import { publishedForecastsApi, type PublishedForecast, type PublishedForecastDetail } from '@/api/publishedForecasts'
import type { ForecastDistribution } from '@/api/forecasts'
import { usePagination } from '@/composables/usePagination'
import { usePermissions } from '@/composables/usePermissions'
import { useFormat } from '@/composables/useFormat'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage } from '@/utils/form'
import BaseBadge from '@/components/common/BaseBadge.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import MoneyValue from '@/components/common/MoneyValue.vue'
import Pagination from '@/components/common/Pagination.vue'
import DistributionChart from '@/components/forecast/DistributionChart.vue'

const ui = useUiStore()
const { isSalesManager } = usePermissions()
const { formatDate, formatNumber, formatRupiahCompact } = useFormat()

const page = usePagination((params) => publishedForecastsApi.list(params))
const forecasts = computed(() => page.items as PublishedForecast[])
const detail = ref<PublishedForecastDetail | null>(null)

const estimates = computed(() => {
  const f = detail.value?.forecast
  if (!f) return []
  return [
    { label: 'Worst Case (P10)', value: f.p10, tone: 'text-red-600' },
    { label: 'Most Likely (P50)', value: f.p50, tone: 'text-slate-900' },
    { label: 'Best Case (P90)', value: f.p90, tone: 'text-emerald-600' },
  ]
})

const distribution = computed<ForecastDistribution | null>(() => {
  if (!detail.value) return null
  const { forecast, histogram } = detail.value
  return {
    forecast_run_id: forecast.id,
    iteration_count: forecast.simulation_count,
    histogram,
    bins: histogram,
    p10: forecast.p10,
    p50: forecast.p50,
    p90: forecast.p90,
    mean: forecast.mean,
    series: [],
  }
})

const period = (f: PublishedForecast) => `${formatDate(f.forecast_start_date)} s.d. ${formatDate(f.forecast_end_date)}`

async function open(id: number) {
  try {
    detail.value = await publishedForecastsApi.get(id)
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  }
}

async function load() {
  await page.load()
  if (forecasts.value.length) await open(forecasts.value[0].id)
}

onMounted(load)
</script>

<template>
  <div>
    <div v-if="page.loading && !forecasts.length" class="card h-64 animate-pulse" />
    <EmptyState
      v-else-if="!forecasts.length"
      title="Belum ada hasil prediksi yang dipublikasikan."
      :subtitle="isSalesManager ? 'Jalankan forecast terlebih dahulu, lalu publikasikan hasilnya' : 'Hasil prediksi muncul di sini setelah disetujui Manager Sales'"
    >
      <template #icon><Megaphone class="h-6 w-6" /></template>
    </EmptyState>

    <div v-else class="grid items-start gap-4 lg:grid-cols-[20rem_1fr]">
      <div class="card overflow-hidden">
        <ul class="divide-y divide-slate-100">
          <li v-for="f in forecasts" :key="f.id">
            <button
              type="button"
              class="w-full px-4 py-3 text-left transition-colors hover:bg-slate-50"
              :class="detail?.forecast.id === f.id ? 'bg-primary-50 hover:bg-primary-50' : ''"
              :aria-current="detail?.forecast.id === f.id"
              @click="open(f.id)"
            >
              <p class="text-sm font-medium text-slate-900">{{ f.name }}</p>
              <p class="mt-0.5 text-xs text-slate-500">{{ period(f) }}</p>
              <div class="mt-1.5 flex items-center justify-between gap-2">
                <span class="text-sm font-semibold tabular-nums text-slate-800">{{ formatRupiahCompact(f.p50) }}</span>
                <BaseBadge v-if="isSalesManager" :value="f.published_at ? 'VALIDATED' : 'PENDING'" size="xs">
                  {{ f.published_at ? 'Dipublikasikan' : 'Belum dipublikasikan' }}
                </BaseBadge>
              </div>
            </button>
          </li>
        </ul>
        <Pagination :current-page="page.currentPage" :last-page="page.lastPage" :total="page.total" :pages="page.pages" @change="page.go" />
      </div>

      <div v-if="detail" class="min-w-0 space-y-4">
        <div class="card p-5">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h2 class="text-lg font-semibold text-slate-900">{{ detail.forecast.name }}</h2>
              <p class="mt-1 text-sm text-slate-500">Periode {{ period(detail.forecast) }}</p>
              <p class="mt-1 text-xs text-slate-500">
                Simulasi Monte Carlo {{ formatNumber(detail.forecast.simulation_count) }} iterasi
                <template v-if="detail.forecast.published_at">
                  · Dipublikasikan {{ formatDate(detail.forecast.published_at, true) }}
                  <template v-if="detail.forecast.publisher"> oleh {{ detail.forecast.publisher.name }}</template>
                </template>
              </p>
            </div>
            <RouterLink v-if="isSalesManager" :to="{ name: 'forecast-detail', params: { id: detail.forecast.id } }" class="btn-secondary btn-sm">
              {{ detail.forecast.published_at ? 'Buka detail' : 'Buka untuk dipublikasikan' }}
            </RouterLink>
          </div>
          <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <div v-for="item in estimates" :key="item.label" class="rounded-lg border border-slate-200 p-4">
              <p class="text-xs text-slate-500">{{ item.label }}</p>
              <MoneyValue :value="item.value" class="mt-1 text-xl font-bold" :class="item.tone" />
            </div>
          </div>
        </div>
        <div class="card p-5">
          <h3 class="mb-4 text-sm font-semibold text-slate-800">Distribusi Hasil Simulasi</h3>
          <DistributionChart v-if="distribution" :distribution="distribution" />
        </div>
      </div>
    </div>
  </div>
</template>
