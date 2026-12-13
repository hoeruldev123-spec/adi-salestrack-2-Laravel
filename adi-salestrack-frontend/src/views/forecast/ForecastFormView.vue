<script setup lang="ts">
import NumberInput from '@/components/common/NumberInput.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import DatePicker from '@/components/common/DatePicker.vue'
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { forecastsApi, type ForecastConfiguration } from '@/api/forecasts'
import { useForecastStore } from '@/stores/forecast'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import { FORECAST_TYPES } from '@/constants'
import { Loader2, CheckCircle2, Circle, XCircle } from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()
/** Nama forecast sumber saat membuka form lewat "Duplikat & Ubah" (?from=<id>). */
const sourceName = ref('')
const forecastStore = useForecastStore()
const ui = useUiStore()

const loadingConfig = ref(true)
const saving = ref(false)
const configuration = ref<ForecastConfiguration | null>(null)
const fieldErrors = reactive<Record<string, string>>({})

// Status overlay proses forecast run
type RunPhase = 'idle' | 'creating' | 'queued' | 'processing' | 'completed' | 'failed' | 'timeout'
const POLL_INTERVAL_MS = 2000
const MAX_WAIT_MS = 10 * 60 * 1000
const phase = ref<RunPhase>('idle')
const createdRunId = ref<number | null>(null)
const runError = ref('')
const elapsedSeconds = ref(0)
let pollTimer: ReturnType<typeof setTimeout> | null = null
let elapsedTimer: ReturnType<typeof setInterval> | null = null
let unmounted = false

const showOverlay = computed(() => phase.value !== 'idle')
const busy = computed(() => ['creating', 'queued', 'processing', 'completed'].includes(phase.value))
const elapsedLabel = computed(() => {
  const m = Math.floor(elapsedSeconds.value / 60)
  const s = elapsedSeconds.value % 60
  return m > 0 ? `${m} menit ${s} detik` : `${s} detik`
})
const steps = computed(() => {
  const order: RunPhase[] = ['creating', 'queued', 'processing', 'completed']
  const current = order.indexOf(phase.value)
  return [
    { label: 'Menyimpan konfigurasi forecast', idx: 0 },
    { label: 'Menunggu antrean (queue)', idx: 1 },
    { label: `Menjalankan ${simCountLabel.value} iterasi Monte Carlo`, idx: 2 },
    { label: 'Menyiapkan halaman hasil', idx: 3 },
  ].map((step) => ({
    label: step.label,
    state: current > step.idx || phase.value === 'completed' ? 'done' : current === step.idx ? 'active' : 'todo',
  }))
})

function stopTimers() {
  if (pollTimer) clearTimeout(pollTimer)
  if (elapsedTimer) clearInterval(elapsedTimer)
  pollTimer = null
  elapsedTimer = null
}

function closeOverlay() {
  stopTimers()
  phase.value = 'idle'
  saving.value = false
}

async function pollRun(runId: number, startedAt: number) {
  if (unmounted) return
  try {
    const run = await forecastsApi.get(runId)
    if (unmounted) return
    if (run.status === 'COMPLETED') {
      phase.value = 'completed'
      stopTimers()
      ui.notify('success', 'Forecast run selesai diproses.')
      setTimeout(() => {
        if (!unmounted) router.push({ name: 'simulation-results', query: { run: String(runId) } })
      }, 600)
      return
    }
    if (run.status === 'FAILED') {
      phase.value = 'failed'
      runError.value = run.warnings?.[run.warnings.length - 1] || 'Terjadi kesalahan saat proses simulasi.'
      stopTimers()
      saving.value = false
      return
    }
    phase.value = run.status === 'PROCESSING' ? 'processing' : 'queued'
  } catch {
    // Gangguan jaringan sesaat: tetap lanjut polling sampai batas waktu.
  }
  if (Date.now() - startedAt >= MAX_WAIT_MS) {
    phase.value = 'timeout'
    stopTimers()
    saving.value = false
    return
  }
  pollTimer = setTimeout(() => pollRun(runId, startedAt), POLL_INTERVAL_MS)
}

const form = reactive({
  forecast_name: '',
  forecast_type: 'OPPORTUNITY',
  use_trend: false,
  historical_start_date: '',
  historical_end_date: '',
  forecast_start_date: '',
  forecast_end_date: '',
  principal_id: '' as number | '',
  revenue_category: 'ALL',
  simulation_count: 10000,
  target_revenue: null as number | null,
})

const simCountLabel = computed(() => form.simulation_count.toLocaleString('id-ID'))
const simulationMin = computed(() => configuration.value?.simulation.min ?? 100)
const simulationMax = computed(() => configuration.value?.simulation.max ?? 1000000)

function dayBefore(isoDate: string): string {
  const date = new Date(`${isoDate}T00:00:00`)
  date.setDate(date.getDate() - 1)
  return date.toISOString().slice(0, 10)
}

/**
 * Duplikat & Ubah: isi form dengan parameter forecast lama agar pengguna cukup
 * mengoreksi variabel yang salah. Hasilnya disimpan sebagai forecast baru, forecast
 * lama tidak berubah.
 */
async function prefillFromSource() {
  const fromId = Number(route.query.from)
  if (!fromId) return
  try {
    const source = await forecastsApi.get(fromId)
    sourceName.value = source.forecast_name || source.name
    form.forecast_name = `${sourceName.value} (revisi)`
    form.forecast_type = source.forecast_type
    form.use_trend = Boolean(source.use_trend)
    form.historical_start_date = source.historical_start_date ?? form.historical_start_date
    form.historical_end_date = source.historical_end_date ?? form.historical_end_date
    form.forecast_start_date = source.forecast_start_date ?? source.period_start ?? form.forecast_start_date
    form.forecast_end_date = source.forecast_end_date ?? source.period_end ?? form.forecast_end_date
    form.principal_id = source.principal_id ?? ''
    form.revenue_category = source.revenue_category || 'ALL'
    form.simulation_count = source.simulation_count || form.simulation_count
    form.target_revenue = source.target_revenue ?? null
  } catch {
    ui.notify('error', 'Forecast sumber tidak ditemukan, form diisi dengan nilai default.')
  }
}

async function loadConfiguration() {
  loadingConfig.value = true
  try {
    const config = await forecastsApi.configuration()
    configuration.value = config
    const forecastStart = config.forecast_period.suggested_start
    const availableEnd = config.historical_period.available_end
    form.historical_start_date = config.historical_period.available_start ?? ''
    form.historical_end_date = availableEnd && availableEnd < forecastStart ? availableEnd : dayBefore(forecastStart)
    form.forecast_start_date = forecastStart
    form.forecast_end_date = config.forecast_period.suggested_end
    form.simulation_count = config.simulation.default
    await prefillFromSource()
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  } finally {
    loadingConfig.value = false
  }
}

async function save() {
  if (busy.value) return
  saving.value = true
  phase.value = 'creating'
  runError.value = ''
  createdRunId.value = null
  elapsedSeconds.value = 0
  stopTimers()
  const startedAt = Date.now()
  elapsedTimer = setInterval(() => {
    elapsedSeconds.value = Math.floor((Date.now() - startedAt) / 1000)
  }, 1000)
  Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k])
  try {
    const run = await forecastStore.createRun({
      forecast_name: form.forecast_name,
      name: form.forecast_name,
      forecast_type: form.forecast_type,
      use_trend: form.forecast_type === 'HISTORICAL' && form.use_trend,
      historical_start_date: form.historical_start_date || null,
      historical_end_date: form.historical_end_date || null,
      forecast_start_date: form.forecast_start_date || null,
      forecast_end_date: form.forecast_end_date || null,
      period_start: form.forecast_start_date || null,
      period_end: form.forecast_end_date || null,
      principal_id: form.principal_id === '' ? null : Number(form.principal_id),
      revenue_category: form.revenue_category,
      simulation_count: form.simulation_count,
      target_revenue: form.target_revenue,
    })
    createdRunId.value = run.id
    phase.value = run.status === 'COMPLETED' ? 'processing' : 'queued'
    await pollRun(run.id, startedAt)
  } catch (e) {
    closeOverlay()
    for (const f of [
      'forecast_name', 'forecast_type', 'historical_start_date', 'historical_end_date',
      'forecast_start_date', 'forecast_end_date', 'principal_id', 'revenue_category',
      'simulation_count', 'target_revenue',
    ]) {
      const msg = getFieldError(e, f)
      if (msg) fieldErrors[f] = msg
    }
    if (!Object.keys(fieldErrors).length) ui.notify('error', getApiErrorMessage(e))
  }
}

watch(() => form.forecast_start_date, (start) => {
  if (start && form.historical_end_date && form.historical_end_date >= start) {
    form.historical_end_date = dayBefore(start)
  }
})

onMounted(loadConfiguration)
onUnmounted(() => {
  unmounted = true
  stopTimers()
})
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-4">
    <div class="card p-6">
      <h2 class="mb-1 text-base font-semibold text-slate-900">{{ sourceName ? 'Duplikat & Ubah Forecast' : 'Buat Forecast' }}</h2>
      <p v-if="sourceName" class="mb-3 rounded-lg bg-indigo-50 px-3 py-2 text-xs text-indigo-700">
        Parameter diambil dari "{{ sourceName }}". Ubah variabel yang perlu dikoreksi lalu jalankan:
        hasilnya disimpan sebagai forecast baru dan forecast lama tetap utuh.
      </p>
      <p class="mb-5 text-sm text-slate-500">
        Simulasi Monte Carlo menghitung prediksi revenue berdasarkan probabilitas historis per stage.
      </p>

      <div v-if="loadingConfig" class="h-64 animate-pulse rounded-lg bg-slate-100"></div>

      <form v-else class="space-y-5" @submit.prevent="save">
        <div>
          <label class="label">Nama Forecast *</label>
          <input v-model="form.forecast_name" class="input" placeholder="Forecast Revenue Q1 2027" />
          <p v-if="fieldErrors.forecast_name" class="mt-1 text-xs text-red-600">{{ fieldErrors.forecast_name }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="label">Tipe Forecast *</label>
            <BaseSelect v-model="form.forecast_type" :options="FORECAST_TYPES" :invalid="!!fieldErrors.forecast_type" />
            <p v-if="fieldErrors.forecast_type" class="mt-1 text-xs text-red-600">{{ fieldErrors.forecast_type }}</p>
          </div>
          <div>
            <label class="label">Revenue Category</label>
            <BaseSelect v-model="form.revenue_category" :options="configuration?.revenue_categories ?? ['ALL']" :invalid="!!fieldErrors.revenue_category" />
            <p v-if="fieldErrors.revenue_category" class="mt-1 text-xs text-red-600">{{ fieldErrors.revenue_category }}</p>
          </div>
        </div>

        <label
          v-if="form.forecast_type === 'HISTORICAL'"
          class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3"
        >
          <input v-model="form.use_trend" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300" />
          <span>
            <span class="block text-sm font-medium text-slate-700">Gunakan komponen tren</span>
            <span class="block text-xs text-slate-500">
              Monte Carlo diterapkan pada rasio pendapatan terhadap garis tren linear, sehingga pertumbuhan dari tahun ke tahun ikut diperhitungkan.
              Tanpa centang, simulasi memakai distribusi pendapatan bulanan apa adanya (Monte Carlo klasik).
            </span>
          </span>
        </label>

        <div>
          <label class="label">Principal</label>
          <BaseSelect v-model="form.principal_id" :options="(configuration?.principals ?? []).map((p) => ({ value: p.id, label: p.name }))" all-label="Semua Principal" all-value="" :invalid="!!fieldErrors.principal_id" />
          <p v-if="fieldErrors.principal_id" class="mt-1 text-xs text-red-600">{{ fieldErrors.principal_id }}</p>
        </div>

        <fieldset class="rounded-xl border border-slate-200 p-4">
          <legend class="px-1 text-sm font-medium text-slate-700">Periode Historis</legend>
          <p class="mb-3 text-xs text-slate-500">
            Digunakan untuk menghitung probabilitas WON/LOST per stage. Tidak boleh tumpang tindih dengan periode forecast.
          </p>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="label">Mulai *</label>
              <DatePicker v-model="form.historical_start_date" :max="form.historical_end_date" :clearable="false" :invalid="!!fieldErrors.historical_start_date" />
              <p v-if="fieldErrors.historical_start_date" class="mt-1 text-xs text-red-600">{{ fieldErrors.historical_start_date }}</p>
            </div>
            <div>
              <label class="label">Selesai *</label>
              <DatePicker v-model="form.historical_end_date" :min="form.historical_start_date" :clearable="false" :invalid="!!fieldErrors.historical_end_date" />
              <p v-if="fieldErrors.historical_end_date" class="mt-1 text-xs text-red-600">{{ fieldErrors.historical_end_date }}</p>
            </div>
          </div>
        </fieldset>

        <fieldset class="rounded-xl border border-slate-200 p-4">
          <legend class="px-1 text-sm font-medium text-slate-700">Periode Forecast</legend>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="label">Mulai *</label>
              <DatePicker v-model="form.forecast_start_date" :max="form.forecast_end_date" :clearable="false" :invalid="!!fieldErrors.forecast_start_date" />
              <p v-if="fieldErrors.forecast_start_date" class="mt-1 text-xs text-red-600">{{ fieldErrors.forecast_start_date }}</p>
            </div>
            <div>
              <label class="label">Selesai *</label>
              <DatePicker v-model="form.forecast_end_date" :min="form.forecast_start_date" :clearable="false" :invalid="!!fieldErrors.forecast_end_date" />
              <p v-if="fieldErrors.forecast_end_date" class="mt-1 text-xs text-red-600">{{ fieldErrors.forecast_end_date }}</p>
            </div>
          </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="label">Jumlah Simulasi *</label>
            <NumberInput
              v-model="form.simulation_count"
              :min="simulationMin"
              :max="simulationMax"
              :invalid="!!fieldErrors.simulation_count"
            />
            <p class="mt-1 text-xs text-slate-500">{{ simCountLabel }} iterasi Monte Carlo</p>
            <p v-if="fieldErrors.simulation_count" class="mt-1 text-xs text-red-600">{{ fieldErrors.simulation_count }}</p>
          </div>
          <div>
            <label class="label">Target Revenue</label>
            <NumberInput v-model="form.target_revenue" nullable :min="0" prefix="Rp" placeholder="Opsional" :invalid="!!fieldErrors.target_revenue" />
            <p class="mt-1 text-xs text-slate-500">Untuk menghitung probabilitas pencapaian target</p>
            <p v-if="fieldErrors.target_revenue" class="mt-1 text-xs text-red-600">{{ fieldErrors.target_revenue }}</p>
          </div>
        </div>

        <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs text-blue-700">
          Simulasi dijalankan melalui queue. Halaman detail akan memperbarui status secara otomatis.
          {{ configuration?.opportunity_data.open_count ?? 0 }} opportunity OPEN tersedia.
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-secondary" :disabled="busy" @click="router.back()">Batal</button>
          <button type="submit" class="btn-primary" :disabled="busy">
            <Loader2 v-if="busy" class="h-4 w-4 animate-spin" />
            {{ busy ? 'Menjalankan...' : 'Jalankan Simulasi' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Overlay loading proses forecast run -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0"
      >
        <div
          v-if="showOverlay"
          class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
          role="dialog"
          aria-modal="true"
          aria-live="polite"
        >
          <div class="card w-full max-w-md p-6 text-center">
            <template v-if="phase === 'failed' || phase === 'timeout'">
              <XCircle class="mx-auto h-14 w-14 text-red-500" />
              <h3 class="mt-3 text-base font-semibold text-slate-900">
                {{ phase === 'failed' ? 'Simulasi gagal' : 'Simulasi belum selesai' }}
              </h3>
              <p class="mt-1 text-sm text-slate-500">
                {{ phase === 'failed'
                  ? runError
                  : 'Proses melebihi 10 menit. Pastikan queue worker berjalan (php artisan queue:work), lalu cek status di halaman detail.' }}
              </p>
              <div class="mt-5 flex justify-center gap-2">
                <button type="button" class="btn-secondary" @click="closeOverlay">Tutup</button>
                <button
                  v-if="createdRunId"
                  type="button"
                  class="btn-primary"
                  @click="router.push({ name: 'forecast-detail', params: { id: createdRunId } })"
                >
                  Lihat Detail Run
                </button>
              </div>
            </template>

            <template v-else>
              <div class="relative mx-auto h-16 w-16">
                <div class="absolute inset-0 rounded-full border-4 border-primary-100"></div>
                <div
                  v-if="phase !== 'completed'"
                  class="absolute inset-0 animate-spin rounded-full border-4 border-transparent border-t-primary-600"
                ></div>
                <CheckCircle2 v-else class="absolute inset-0 m-auto h-16 w-16 text-emerald-500" />
              </div>
              <h3 class="mt-4 text-base font-semibold text-slate-900">
                {{ phase === 'completed' ? 'Simulasi selesai!' : 'Membuat Forecast Run...' }}
              </h3>
              <p class="mt-1 text-sm text-slate-500">
                {{ phase === 'completed'
                  ? 'Mengalihkan ke halaman hasil simulasi.'
                  : 'Mohon tunggu, jangan tutup halaman ini.' }}
              </p>

              <ul class="mt-5 space-y-2.5 text-left text-sm">
                <li v-for="step in steps" :key="step.label" class="flex items-center gap-2.5">
                  <CheckCircle2 v-if="step.state === 'done'" class="h-4 w-4 shrink-0 text-emerald-500" />
                  <Loader2 v-else-if="step.state === 'active'" class="h-4 w-4 shrink-0 animate-spin text-primary-600" />
                  <Circle v-else class="h-4 w-4 shrink-0 text-slate-300" />
                  <span
                    :class="{
                      'text-slate-400': step.state === 'todo',
                      'font-medium text-slate-900': step.state === 'active',
                      'text-slate-600': step.state === 'done',
                    }"
                  >{{ step.label }}</span>
                </li>
              </ul>

              <div class="mt-5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div
                  class="h-full rounded-full bg-primary-600 transition-all duration-500"
                  :class="{ 'animate-pulse': phase !== 'completed' }"
                  :style="{ width: phase === 'creating' ? '20%' : phase === 'queued' ? '40%' : phase === 'processing' ? '75%' : '100%' }"
                ></div>
              </div>
              <p class="mt-2 text-xs text-slate-400">
                <span v-if="createdRunId">Run #{{ createdRunId }} · </span>Waktu berjalan {{ elapsedLabel }}
              </p>
            </template>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
