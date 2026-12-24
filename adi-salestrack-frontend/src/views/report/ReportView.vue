<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Download, FileText, Printer } from 'lucide-vue-next'
import { reportsApi, type ForecastReport, type SalesReport, type SalesReportFilter } from '@/api/reports'
import { publishedForecastsApi, type PublishedForecast } from '@/api/publishedForecasts'
import { usersApi, type User } from '@/api/users'
import { usePermissions } from '@/composables/usePermissions'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage } from '@/utils/form'
import BaseSelect from '@/components/common/BaseSelect.vue'
import DatePicker from '@/components/common/DatePicker.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ForecastReportPaper from '@/components/report/ForecastReportPaper.vue'
import SalesReportPaper from '@/components/report/SalesReportPaper.vue'

type ReportType = 'sales' | 'forecast'

const route = useRoute()
const ui = useUiStore()
const { isSalesManager, canViewAllSales } = usePermissions()

const requestedForecast = Number(route.query.forecast) || null
const type = ref<ReportType>(isSalesManager.value && requestedForecast ? 'forecast' : 'sales')

// Bawaan: satu tahun penuh terakhir.
const lastYear = new Date().getFullYear() - 1
const filter = reactive({
  start_date: `${lastYear}-01-01`,
  end_date: `${lastYear}-12-31`,
  sales_id: undefined as number | undefined,
})
const forecastId = ref<number | null>(requestedForecast)

const salesUsers = ref<User[]>([])
const forecasts = ref<PublishedForecast[]>([])

const salesReport = ref<SalesReport | null>(null)
const forecastReport = ref<ForecastReport | null>(null)
/** Filter yang dipakai laporan di layar, supaya unduhan selalu sama dengan pratinjau. */
const shownFilter = ref<SalesReportFilter | null>(null)
const loading = ref(false)

const hasContent = computed(() =>
  type.value === 'sales' ? !!salesReport.value?.rows.length : !!forecastReport.value?.forecast,
)
const isLoaded = computed(() => (type.value === 'sales' ? !!salesReport.value : !!forecastReport.value))
const canShow = computed(() => (type.value === 'sales' ? !!filter.start_date && !!filter.end_date : !!forecastId.value))

async function show() {
  loading.value = true
  try {
    if (type.value === 'sales') {
      const params = { ...filter }
      salesReport.value = await reportsApi.sales(params)
      shownFilter.value = params
    } else if (forecastId.value) {
      forecastReport.value = await reportsApi.forecast(forecastId.value)
    }
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  } finally {
    loading.value = false
  }
}

async function download() {
  try {
    if (type.value === 'sales' && shownFilter.value) await reportsApi.downloadSales(shownFilter.value)
    else if (forecastId.value) await reportsApi.downloadForecast(forecastId.value)
  } catch {
    ui.notify('error', 'Laporan gagal diunduh. Silakan coba lagi.')
  }
}

function print() {
  window.print()
}

watch(forecastId, () => (forecastReport.value = null))

onMounted(async () => {
  if (canShow.value) show()
  if (canViewAllSales.value) salesUsers.value = await usersApi.sales().catch(() => [])
  if (isSalesManager.value) {
    forecasts.value = await publishedForecastsApi.list({ per_page: 100 }).then((r) => r.data).catch(() => [])
  }
})
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-end gap-3">
      <div v-if="isSalesManager">
        <label class="label">Jenis Laporan</label>
        <BaseSelect
          v-model="type"
          :options="[
            { value: 'sales' as ReportType, label: 'Penjualan' },
            { value: 'forecast' as ReportType, label: 'Hasil Prediksi' },
          ]"
          width="w-44"
        />
      </div>
      <template v-if="type === 'sales'">
        <div>
          <label class="label">Dari</label>
          <DatePicker v-model="filter.start_date" :max="filter.end_date" :clearable="false" width="w-44" />
        </div>
        <div>
          <label class="label">Sampai</label>
          <DatePicker v-model="filter.end_date" :min="filter.start_date" :clearable="false" width="w-44" />
        </div>
        <div v-if="canViewAllSales">
          <label class="label">Sales</label>
          <BaseSelect v-model="filter.sales_id" :options="salesUsers.map((u) => ({ value: u.id, label: u.name }))" all-label="Semua Sales" width="w-44" />
        </div>
      </template>
      <div v-else>
        <label class="label">Prediksi</label>
        <BaseSelect v-model="forecastId" :options="forecasts.map((f) => ({ value: f.id, label: f.name }))" placeholder="Pilih prediksi" width="w-72" />
      </div>
      <button class="btn-primary" :disabled="!canShow || loading" @click="show">
        <FileText class="h-4 w-4" /> {{ loading ? 'Memuat...' : 'Tampilkan' }}
      </button>
      <div class="ml-auto flex gap-2">
        <button v-if="isSalesManager" class="btn-secondary" :disabled="!hasContent || loading" @click="download">
          <Download class="h-4 w-4" /> Unduh CSV
        </button>
        <button class="btn-secondary" :disabled="!hasContent || loading" @click="print"><Printer class="h-4 w-4" /> Cetak</button>
      </div>
    </div>

    <div v-if="hasContent" class="card overflow-x-auto p-6 sm:p-8">
      <div class="min-w-[640px]">
        <SalesReportPaper v-if="type === 'sales' && salesReport" :report="salesReport" />
        <ForecastReportPaper v-else-if="forecastReport" :report="forecastReport" />
      </div>
    </div>
    <EmptyState
      v-else-if="!loading"
      :title="isLoaded ? 'Belum ada data' : 'Pilih laporan'"
      :subtitle="isLoaded ? 'Tidak ada data pada periode atau prediksi yang dipilih' : 'Tentukan filter di atas lalu tekan Tampilkan'"
    >
      <template #icon><FileText class="h-6 w-6" /></template>
    </EmptyState>

    <!-- Salinan khusus cetak: saat mencetak, seluruh aplikasi disembunyikan (lihat style.css). -->
    <Teleport to="body">
      <div v-if="hasContent" class="print-sheet">
        <SalesReportPaper v-if="type === 'sales' && salesReport" :report="salesReport" />
        <ForecastReportPaper v-else-if="forecastReport" :report="forecastReport" />
      </div>
    </Teleport>
  </div>
</template>
