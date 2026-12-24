<script setup lang="ts">
import { computed } from 'vue'
import type { ForecastReport } from '@/api/reports'
import { useFormat } from '@/composables/useFormat'
import ReportLetterhead from './ReportLetterhead.vue'

const props = defineProps<{ report: ForecastReport }>()
const { formatRupiah, formatNumber, formatDate, formatPercent } = useFormat()

const estimates = computed(() => {
  const f = props.report.forecast
  if (!f) return []
  return [
    { label: 'Worst Case (P10)', value: f.worst_case },
    { label: 'Most Likely (P50)', value: f.most_likely },
    { label: 'Best Case (P90)', value: f.best_case },
    { label: 'Rata-rata Simulasi', value: f.expected_revenue },
  ]
})
</script>

<template>
  <article v-if="report.forecast" class="space-y-5 text-sm text-slate-800">
    <ReportLetterhead
      :company="report.company"
      title="Laporan Hasil Prediksi Pendapatan"
      :subtitle="`Periode ${formatDate(report.forecast.forecast_period.start)} s.d. ${formatDate(report.forecast.forecast_period.end)}`"
    />
    <dl class="grid grid-cols-3 gap-4 rounded-lg border border-slate-200 p-4">
      <div>
        <dt class="text-xs text-slate-500">Nama Prediksi</dt>
        <dd class="mt-0.5 font-semibold">{{ report.forecast.forecast_name }}</dd>
      </div>
      <div>
        <dt class="text-xs text-slate-500">Data Historis</dt>
        <dd class="mt-0.5 font-semibold">
          {{ formatDate(report.forecast.historical_period.start) }} s.d. {{ formatDate(report.forecast.historical_period.end) }}
        </dd>
      </div>
      <div>
        <dt class="text-xs text-slate-500">Metode</dt>
        <dd class="mt-0.5 font-semibold">Monte Carlo, {{ formatNumber(report.forecast.simulation_count) }} iterasi</dd>
      </div>
    </dl>

    <section>
      <h3 class="mb-2 font-semibold">Estimasi Pendapatan</h3>
      <table class="report-table">
        <tbody>
          <tr v-for="row in estimates" :key="row.label">
            <td>{{ row.label }}</td>
            <td class="text-right tabular-nums">{{ formatRupiah(row.value) }}</td>
          </tr>
        </tbody>
      </table>
    </section>

    <section v-if="report.periods.length">
      <h3 class="mb-2 font-semibold">Prediksi dan Realisasi per Bulan</h3>
      <table class="report-table">
        <thead>
          <tr>
            <th>Bulan</th>
            <th class="!text-right">Prediksi</th>
            <th class="!text-right">Realisasi</th>
            <th class="!text-right">Error</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in report.periods" :key="row.label">
            <td>{{ row.label }}</td>
            <td class="text-right tabular-nums">{{ formatRupiah(row.forecast) }}</td>
            <td class="text-right tabular-nums">{{ row.status === 'NO_ACTUAL' ? '-' : formatRupiah(row.actual) }}</td>
            <td class="text-right tabular-nums">{{ formatPercent(row.error_percentage, 2) }}</td>
          </tr>
        </tbody>
      </table>
      <p class="mt-2 font-medium">MAPE per bulan: {{ report.mape !== null ? formatPercent(report.mape, 2) : 'belum dapat dihitung' }}</p>
    </section>
  </article>
</template>
