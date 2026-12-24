<script setup lang="ts">
import { h, onMounted, ref, watch } from 'vue'
import { History } from 'lucide-vue-next'
import { activityLogsApi } from '@/api/system'
import { usersApi, type User } from '@/api/users'
import { usePagination } from '@/composables/usePagination'
import { useFormat } from '@/composables/useFormat'
import { ROLE_LABELS } from '@/constants'
import BaseSelect from '@/components/common/BaseSelect.vue'
import CrudTable, { type ColumnDef } from '@/components/common/CrudTable.vue'
import DatePicker from '@/components/common/DatePicker.vue'
import Pagination from '@/components/common/Pagination.vue'

const { formatDate } = useFormat()

const filters = ref({
  user_id: undefined as number | undefined,
  module: undefined as string | undefined,
  from: '',
  to: '',
})
const page = usePagination((params) =>
  activityLogsApi.list({ ...params, ...filters.value, from: filters.value.from || undefined, to: filters.value.to || undefined }),
)
const users = ref<User[]>([])
const modules = ref<string[]>([])

const columns: ColumnDef[] = [
  { key: 'created_at', label: 'Waktu', width: '11rem', render: (r) => formatDate(r.created_at as string, true) },
  {
    key: 'user',
    label: 'Pengguna',
    render: (r) => {
      const user = r.user as { name: string; role?: string } | null
      if (!user) return '-'
      return h('div', { class: 'flex flex-col' }, [
        h('span', { class: 'font-medium text-slate-800' }, user.name),
        h('span', { class: 'text-xs text-slate-500' }, ROLE_LABELS[user.role ?? ''] ?? ''),
      ])
    },
  },
  { key: 'module', label: 'Modul' },
  { key: 'description', label: 'Aktivitas' },
  { key: 'ip_address', label: 'Alamat IP', render: (r) => r.ip_address || '-' },
]

watch(
  filters,
  () => {
    if (page.currentPage !== 1) page.currentPage = 1
    else page.load()
  },
  { deep: true },
)

onMounted(async () => {
  page.load()
  users.value = await usersApi.list({ per_page: 100 }).then((r) => r.data).catch(() => [])
  modules.value = await activityLogsApi.modules().catch(() => [])
})
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-end gap-3">
      <div>
        <label class="label">Pengguna</label>
        <BaseSelect v-model="filters.user_id" :options="users.map((u) => ({ value: u.id, label: u.name }))" all-label="Semua Pengguna" width="w-48" />
      </div>
      <div>
        <label class="label">Modul</label>
        <BaseSelect v-model="filters.module" :options="modules" all-label="Semua Modul" width="w-48" />
      </div>
      <div>
        <label class="label">Dari</label>
        <DatePicker v-model="filters.from" :max="filters.to" width="w-44" />
      </div>
      <div>
        <label class="label">Sampai</label>
        <DatePicker v-model="filters.to" :min="filters.from" width="w-44" />
      </div>
    </div>

    <div class="card overflow-hidden">
      <CrudTable
        :columns="columns"
        :rows="page.items as unknown[]"
        :loading="page.loading"
        empty-title="Belum ada aktivitas"
        empty-subtitle="Aktivitas pengguna akan tercatat otomatis di sini"
        :show-edit="false"
        :show-delete="false"
      >
        <template #empty-icon><History class="h-6 w-6" /></template>
      </CrudTable>
      <Pagination :current-page="page.currentPage" :last-page="page.lastPage" :total="page.total" :pages="page.pages" @change="page.go" />
    </div>
  </div>
</template>
