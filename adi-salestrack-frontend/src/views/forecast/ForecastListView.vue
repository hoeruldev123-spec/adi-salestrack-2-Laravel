<script setup lang="ts">
import { h, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { forecastsApi } from '@/api/forecasts'
import { usePagination } from '@/composables/usePagination'
import { useUiStore } from '@/stores/ui'
import { useFormat } from '@/composables/useFormat'
import { useAuthStore } from '@/stores/auth'
import { getApiErrorMessage } from '@/utils/form'
import { FORECAST_RUN_STATUSES, FORECAST_TYPES } from '@/constants'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import CrudTable from '@/components/common/CrudTable.vue'
import Pagination from '@/components/common/Pagination.vue'
import SearchInput from '@/components/common/SearchInput.vue'
import type { ColumnDef } from '@/components/common/CrudTable.vue'
import RenameForecastModal from '@/components/forecast/RenameForecastModal.vue'
import { CopyPlus, Pencil } from 'lucide-vue-next'

const router = useRouter()
const ui = useUiStore()
const auth = useAuthStore()
const { formatDate, formatRupiah } = useFormat()

const filters = ref<Record<string, unknown>>({})
const page = usePagination((params) => forecastsApi.list({ ...filters.value, ...params }))

const columns: ColumnDef[] = [
  {
    key: 'name',
    label: 'Nama Forecast',
    render: (r) => h('span', { class: 'font-medium text-slate-800' }, (r.forecast_name as string) || (r.name as string)),
  },
  { key: 'forecast_type', label: 'Tipe', render: (r) => h(BaseBadge, { value: r.forecast_type as string }) },
  {
    key: 'period',
    label: 'Periode Forecast',
    render: (r) => `${(r.forecast_start_date as string) ?? (r.period_start as string) ?? '-'} → ${(r.forecast_end_date as string) ?? (r.period_end as string) ?? '-'}`,
  },
  {
    key: 'predicted_revenue',
    label: 'Expected Revenue',
    render: (r) => formatRupiah(r.predicted_revenue as number | null),
  },
  {
    key: 'simulation_count',
    label: 'Simulasi',
    render: (r) => String((r.simulation_count as number) ?? 0).replace(/\B(?=(\d{3})+(?!\d))/g, '.'),
  },
  { key: 'status', label: 'Status', render: (r) => h(BaseBadge, { value: r.status as string }) },
  {
    key: 'published_at',
    label: 'Publikasi',
    render: (r) =>
      r.published_at ? h(BaseBadge, { value: 'VALIDATED' }, () => 'Dipublikasikan') : h('span', { class: 'text-slate-400' }, '-'),
  },
  { key: 'created_at', label: 'Dibuat', render: (r) => formatDate(r.created_at as string, true) },
]

const canManage = auth.isSalesManager
const renameTarget = ref<{ id: number; name: string } | null>(null)

function duplicate(row: Record<string, unknown>) {
  router.push({ name: 'forecast-new', query: { from: String(row.id) } })
}

function openRename(row: Record<string, unknown>) {
  renameTarget.value = { id: Number(row.id), name: (row.forecast_name as string) || (row.name as string) || '' }
}

function openDetail(row: Record<string, unknown>) {
  router.push({ name: 'forecast-detail', params: { id: Number(row.id) } })
}

async function remove(row: Record<string, unknown>) {
  const ok = await ui.askConfirmation({ message: `Yakin ingin menghapus forecast "${(row.forecast_name as string) || (row.name as string)}"?` })
  if (!ok) return
  try {
    await forecastsApi.remove(row.id as number)
    ui.celebrate('delete', 'Forecast run telah dihapus.')
    page.load()
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  }
}

watch(
  filters,
  () => {
    if (page.currentPage !== 1) {
      page.currentPage = 1
    } else {
      page.load()
    }
  },
  { deep: true },
)

onMounted(() => page.load())
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-end gap-3">
      <SearchInput v-model="page.search" class="w-full max-w-xs" placeholder="Cari nama run..." @search="page.load()" />
      <div>
        <label class="label">Tipe</label>
        <BaseSelect v-model="filters.forecast_type" :options="FORECAST_TYPES" all-label="Semua Tipe" width="w-44" />
      </div>
      <div>
        <label class="label">Status</label>
        <BaseSelect v-model="filters.status" :options="FORECAST_RUN_STATUSES" all-label="Semua Status" width="w-44" />
      </div>
      <button v-if="auth.isSalesManager" class="btn-primary" @click="router.push('/forecasts/new')">
        + Buat Forecast Run
      </button>
    </div>

    <div class="card overflow-hidden">
      <CrudTable
        :columns="columns"
        :rows="page.items as unknown[]"
        :loading="page.loading"
        action-label="Buat Forecast Run"
        :show-view="true"
        :show-edit="false"
        :show-delete="auth.isSalesManager"
        :row-can-delete="(row) => !row.published_at"
        @action="router.push('/forecasts/new')"
        @view="openDetail"
        @delete="remove"
      >
        <template v-if="canManage" #row-actions="{ row }">
          <button
            class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-indigo-600"
            title="Duplikat & Ubah (jalankan ulang dengan parameter yang disesuaikan)"
            @click="duplicate(row)"
          >
            <CopyPlus class="h-4 w-4" />
          </button>
          <button
            class="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-blue-600"
            title="Ganti nama"
            @click="openRename(row)"
          >
            <Pencil class="h-4 w-4" />
          </button>
        </template>
      </CrudTable>
      <Pagination
        :current-page="page.currentPage"
        :last-page="page.lastPage"
        :total="page.total"
        :pages="page.pages"
        @change="page.go"
      />
    </div>

    <RenameForecastModal
      :open="!!renameTarget"
      :run-id="renameTarget?.id ?? null"
      :current-name="renameTarget?.name ?? ''"
      @close="renameTarget = null"
      @renamed="page.load()"
    />
  </div>
</template>
