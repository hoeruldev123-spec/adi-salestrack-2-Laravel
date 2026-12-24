<script setup lang="ts">
import { h, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { transactionsApi, type SalesTransaction } from '@/api/transactions'
import { usersApi, type User } from '@/api/users'
import { principalsApi, type Principal } from '@/api/principals'
import { usePagination } from '@/composables/usePagination'
import { useUiStore } from '@/stores/ui'
import { useFormat } from '@/composables/useFormat'
import { useAuthStore } from '@/stores/auth'
import { getApiErrorMessage } from '@/utils/form'
import { TRANSACTION_STATUSES, VALIDATION_OPTIONS, AVAILABLE_YEARS } from '@/constants'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import CrudTable from '@/components/common/CrudTable.vue'
import Pagination from '@/components/common/Pagination.vue'
import SearchInput from '@/components/common/SearchInput.vue'
import TransactionDetailModal from '@/components/transaction/TransactionDetailModal.vue'
import type { ColumnDef } from '@/components/common/CrudTable.vue'

const router = useRouter()
const ui = useUiStore()
const auth = useAuthStore()
const { formatRupiah, formatDate } = useFormat()

const filters = ref<Record<string, unknown>>({
  year: undefined,
  status: undefined,
  validation_status: undefined,
  sales_id: undefined,
  principal_id: undefined,
})

const page = usePagination((params) => transactionsApi.list({ ...filters.value, ...params }))

const users = ref<User[]>([])
const principals = ref<Principal[]>([])

const detail = ref<SalesTransaction | null>(null)

const columns: ColumnDef[] = [
  { key: 'transaction_number', label: 'Nomor', render: (r) => r.transaction_number || `#${r.id}` },
  {
    key: 'opportunity',
    label: 'Opportunity',
    render: (r) =>
      h(
        'div',
        { class: 'flex flex-col' },
        [
          h('span', { class: 'font-medium text-slate-800' }, (r.opportunity as { title?: string })?.title || '-'),
          h('span', { class: 'text-xs text-slate-500' }, (r.company as { name?: string })?.name || '-'),
        ],
      ),
  },
  {
    key: 'principal',
    label: 'Principal',
    render: (r) =>
      ((r.opportunity as { principal?: { name?: string } })?.principal?.name) || '-',
  },
  {
    key: 'sales',
    label: 'Sales',
    render: (r) =>
      (r.sales as { name?: string })?.name || (r.user as { name?: string })?.name || '-',
  },
  { key: 'transaction_date', label: 'Tanggal', render: (r) => formatDate(r.transaction_date as string) },
  {
    key: 'validation_status',
    label: 'Validasi',
    render: (r) =>
      h('div', { class: 'flex flex-col items-start gap-1' }, [
        h(BaseBadge, { value: r.validation_status as string }, () => r.validation_label as string),
        r.validation_status === 'REJECTED' && r.validation_note
          ? h('span', { class: 'line-clamp-2 max-w-[14rem] text-xs text-red-600', title: r.validation_note as string }, r.validation_note as string)
          : null,
      ]),
  },
  { key: 'status', label: 'Pembayaran', render: (r) => h(BaseBadge, { value: r.status as string }) },
  { key: 'total_amount', label: 'Total', align: 'right', render: (r) => formatRupiah(r.total_amount as number) },
]

function openDetail(row: Record<string, unknown>) {
  detail.value = row as unknown as SalesTransaction
}

function openEdit(row: Record<string, unknown>) {
  router.push({ name: 'transaction-edit', params: { id: Number(row.id) } })
}

// Transaksi yang sudah divalidasi terkunci; selebihnya masih boleh diperbaiki Sales.
function isUnlocked(row: Record<string, unknown>): boolean {
  return row.validation_status !== 'VALIDATED'
}

async function remove(row: Record<string, unknown>) {
  const ok = await ui.askConfirmation({ message: `Yakin ingin menghapus transaction "${row.transaction_number ?? row.id}"?` })
  if (!ok) return
  try {
    await transactionsApi.remove(row.id as number)
    ui.celebrate('delete', 'Transaction telah dihapus.')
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

onMounted(async () => {
  page.load()
  if (auth.isAdmin || auth.isSalesManager) {
    users.value = await usersApi.sales().catch(() => [])
  }
  principals.value = await principalsApi.list({ per_page: 100 }).then((r) => r.data).catch(() => [])
})
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-end gap-3">
      <SearchInput v-model="page.search" class="w-full max-w-xs" placeholder="Cari nomor/opportunity/klien..." @search="page.load()" />
      <div>
        <label class="label">Tahun</label>
        <BaseSelect v-model="filters.year" :options="AVAILABLE_YEARS" all-label="Semua Periode" width="w-36" />
      </div>
      <div>
        <label class="label">Validasi</label>
        <BaseSelect v-model="filters.validation_status" :options="VALIDATION_OPTIONS" all-label="Semua Validasi" width="w-44" />
      </div>
      <div>
        <label class="label">Pembayaran</label>
        <BaseSelect v-model="filters.status" :options="TRANSACTION_STATUSES" all-label="Semua Status" width="w-40" />
      </div>
      <div v-if="auth.isAdmin || auth.isSalesManager">
        <label class="label">Sales</label>
        <BaseSelect v-model="filters.sales_id" :options="users.map((u) => ({ value: u.id, label: u.name }))" all-label="Semua Sales" width="w-44" />
      </div>
      <div>
        <label class="label">Principal</label>
        <BaseSelect v-model="filters.principal_id" :options="principals.map((p) => ({ value: p.id, label: p.name }))" all-label="Semua Principal" width="w-44" />
      </div>
      <button
        v-if="auth.isSales"
        class="btn-primary ml-auto"
        @click="router.push('/transactions/new')"
      >
        + Buat Transaction
      </button>
    </div>

    <div class="card overflow-hidden">
      <CrudTable
        :columns="columns"
        :rows="page.items as unknown[]"
        :loading="page.loading"
        :action-label="auth.isSales ? 'Buat Transaction' : ''"
        :empty-subtitle="auth.isSales ? 'Mulai dengan menambahkan data baru' : 'Belum ada transaksi yang sesuai filter'"
        show-view
        :show-edit="auth.isSales"
        :show-delete="auth.isSales"
        :row-can-edit="isUnlocked"
        :row-can-delete="isUnlocked"
        @action="router.push('/transactions/new')"
        @view="openDetail"
        @edit="openEdit"
        @delete="remove"
      />
      <Pagination
        :current-page="page.currentPage"
        :last-page="page.lastPage"
        :total="page.total"
        :pages="page.pages"
        @change="page.go"
      />
    </div>

    <TransactionDetailModal :transaction="detail" @close="detail = null" />
  </div>
</template>
