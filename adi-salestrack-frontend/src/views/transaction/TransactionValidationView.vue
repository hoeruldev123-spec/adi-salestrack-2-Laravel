<script setup lang="ts">
import { computed, h, onMounted, ref, watch } from 'vue'
import { BadgeCheck, RotateCcw } from 'lucide-vue-next'
import { transactionsApi, type SalesTransaction } from '@/api/transactions'
import { usersApi, type User } from '@/api/users'
import { usePagination } from '@/composables/usePagination'
import { useFormat } from '@/composables/useFormat'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import { VALIDATION_OPTIONS } from '@/constants'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import CrudTable, { type ColumnDef } from '@/components/common/CrudTable.vue'
import Pagination from '@/components/common/Pagination.vue'
import SearchInput from '@/components/common/SearchInput.vue'
import TransactionDetailModal from '@/components/transaction/TransactionDetailModal.vue'

const ui = useUiStore()
const { formatRupiah, formatDate } = useFormat()

const filters = ref<Record<string, unknown>>({ validation_status: 'PENDING', sales_id: undefined })
const page = usePagination((params) => transactionsApi.list({ ...filters.value, ...params }))
const salesUsers = ref<User[]>([])
const detail = ref<SalesTransaction | null>(null)
const selected = ref<Set<number>>(new Set())
const saving = ref(false)

const rows = computed(() => page.items as SalesTransaction[])
const pendingRows = computed(() => rows.value.filter((r) => r.validation_status === 'PENDING'))
const selectedRows = computed(() => pendingRows.value.filter((r) => selected.value.has(r.id)))
const allSelected = computed(() => pendingRows.value.length > 0 && selectedRows.value.length === pendingRows.value.length)
const selectedTotal = computed(() => selectedRows.value.reduce((sum, r) => sum + Number(r.total_amount), 0))

function toggle(id: number) {
  const next = new Set(selected.value)
  if (!next.delete(id)) next.add(id)
  selected.value = next
}

function toggleAll() {
  selected.value = allSelected.value ? new Set() : new Set(pendingRows.value.map((r) => r.id))
}

const columns: ColumnDef[] = [
  {
    key: 'select',
    label: '',
    width: '2.5rem',
    render: (r) =>
      r.validation_status === 'PENDING'
        ? h('input', {
            type: 'checkbox',
            class: 'h-4 w-4 rounded border-slate-300 accent-indigo-600',
            checked: selected.value.has(r.id as number),
            'aria-label': `Pilih transaksi ${r.transaction_number}`,
            onChange: () => toggle(r.id as number),
          })
        : '',
  },
  {
    key: 'transaction_number',
    label: 'Transaksi',
    render: (r) =>
      h('div', { class: 'flex flex-col' }, [
        h('span', { class: 'font-medium text-slate-800' }, (r.transaction_number as string) || `#${r.id}`),
        h('span', { class: 'text-xs text-slate-500' }, (r.company as { name?: string } | null)?.name || '-'),
      ]),
  },
  { key: 'sales', label: 'Sales', render: (r) => (r.sales as { name?: string } | null)?.name || '-' },
  { key: 'transaction_date', label: 'Tanggal', render: (r) => formatDate(r.transaction_date as string) },
  { key: 'status', label: 'Pembayaran', render: (r) => h(BaseBadge, { value: r.status as string }) },
  {
    key: 'validation_status',
    label: 'Validasi',
    render: (r) => h(BaseBadge, { value: r.validation_status as string }, () => r.validation_label as string),
  },
  { key: 'total_amount', label: 'Total', align: 'right', render: (r) => formatRupiah(r.total_amount as number) },
]

async function approve(targets: SalesTransaction[]) {
  const ok = await ui.askConfirmation({
    title: 'Setujui Transaksi',
    message: `Setujui ${targets.length} transaksi? Setelah divalidasi, Sales tidak dapat mengubahnya lagi.`,
    confirmLabel: 'Setujui',
    danger: false,
    variant: 'info',
  })
  if (!ok) return
  await decide(targets, 'VALIDATED')
}

// ---------- Penolakan ----------
const rejectTargets = ref<SalesTransaction[]>([])
const reason = ref('')
const reasonError = ref('')

function openReject(targets: SalesTransaction[]) {
  rejectTargets.value = targets
  reason.value = ''
  reasonError.value = ''
}

watch(reason, () => (reasonError.value = ''))

async function submitReject() {
  if (!reason.value.trim()) {
    reasonError.value = 'Alasan penolakan wajib diisi.'
    return
  }
  await decide(rejectTargets.value, 'REJECTED', reason.value.trim())
}

async function decide(targets: SalesTransaction[], decision: 'VALIDATED' | 'REJECTED', note?: string) {
  saving.value = true
  try {
    await transactionsApi.validate({ ids: targets.map((t) => t.id), decision, reason: note })
    ui.celebrate(
      'update',
      decision === 'VALIDATED' ? `${targets.length} transaksi tervalidasi` : `${targets.length} transaksi dikembalikan ke Sales`,
    )
    rejectTargets.value = []
    detail.value = null
    selected.value = new Set()
    await page.load()
  } catch (e) {
    reasonError.value = getFieldError(e, 'reason') ?? ''
    if (!reasonError.value) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}

watch(
  filters,
  () => {
    selected.value = new Set()
    if (page.currentPage !== 1) page.currentPage = 1
    else page.load()
  },
  { deep: true },
)

function goToPage(target: number) {
  selected.value = new Set()
  page.go(target)
}

onMounted(async () => {
  page.load()
  salesUsers.value = await usersApi.sales().catch(() => [])
})
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-end gap-3">
      <SearchInput v-model="page.search" class="w-full max-w-xs" placeholder="Cari nomor/opportunity/klien..." @search="page.load()" />
      <div>
        <label class="label">Validasi</label>
        <BaseSelect v-model="filters.validation_status" :options="VALIDATION_OPTIONS" all-label="Semua" width="w-48" />
      </div>
      <div>
        <label class="label">Sales</label>
        <BaseSelect v-model="filters.sales_id" :options="salesUsers.map((u) => ({ value: u.id, label: u.name }))" all-label="Semua Sales" width="w-44" />
      </div>
    </div>

    <div class="card overflow-hidden">
      <div v-if="pendingRows.length && !page.loading" class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3">
        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
          <input type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-indigo-600" :checked="allSelected" @change="toggleAll" />
          <span v-if="selectedRows.length">{{ selectedRows.length }} dipilih · {{ formatRupiah(selectedTotal) }}</span>
          <span v-else>Pilih semua di halaman ini</span>
        </label>
        <div class="flex gap-2">
          <button class="btn-secondary btn-sm" :disabled="!selectedRows.length || saving" @click="openReject(selectedRows)">Tolak</button>
          <button class="btn-primary btn-sm" :disabled="!selectedRows.length || saving" @click="approve(selectedRows)">
            <BadgeCheck class="h-3.5 w-3.5" /> Setujui
          </button>
        </div>
      </div>
      <CrudTable
        :columns="columns"
        :rows="page.items as unknown[]"
        :loading="page.loading"
        empty-title="Tidak ada transaksi"
        :empty-subtitle="filters.validation_status === 'PENDING' ? 'Semua transaksi sudah diperiksa' : 'Belum ada transaksi yang sesuai filter'"
        show-view
        :show-edit="false"
        :show-delete="false"
        @view="detail = $event as unknown as SalesTransaction"
      >
        <template #empty-icon><BadgeCheck class="h-6 w-6" /></template>
      </CrudTable>
      <Pagination :current-page="page.currentPage" :last-page="page.lastPage" :total="page.total" :pages="page.pages" @change="goToPage" />
    </div>

    <TransactionDetailModal :transaction="detail" @close="detail = null">
      <template v-if="detail" #footer>
        <div v-if="detail.validation_status === 'PENDING'" class="flex justify-end gap-2 border-t border-slate-200 pt-4">
          <button class="btn-secondary" :disabled="saving" @click="openReject([detail])">Tolak</button>
          <button class="btn-primary" :disabled="saving" @click="approve([detail])">Setujui</button>
        </div>
        <div
          v-else-if="detail.validation_status === 'VALIDATED' && detail.status === 'UNPAID'"
          class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-4"
        >
          <p class="text-xs text-slate-500">Kembalikan ke Sales bila status pembayarannya perlu diperbarui.</p>
          <button class="btn-secondary btn-sm" :disabled="saving" @click="openReject([detail])">
            <RotateCcw class="h-3.5 w-3.5" /> Kembalikan
          </button>
        </div>
      </template>
    </TransactionDetailModal>

    <BaseModal :open="rejectTargets.length > 0" title="Kembalikan ke Sales" @close="rejectTargets = []">
      <form class="space-y-4" @submit.prevent="submitReject">
        <div>
          <label class="label" for="reject-reason">Alasan penolakan ({{ rejectTargets.length }} transaksi) *</label>
          <textarea id="reject-reason" v-model="reason" class="input" rows="3" maxlength="500" placeholder="Contoh: jumlah item tidak sesuai dengan PO" />
          <p v-if="reasonError" class="mt-1 text-xs text-red-600">{{ reasonError }}</p>
          <p v-else class="mt-1 text-xs text-slate-500">Alasan ini terlihat oleh Sales agar transaksi dapat diperbaiki.</p>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-secondary" @click="rejectTargets = []">Batal</button>
          <button type="submit" class="btn-danger" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Tolak Transaksi' }}</button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
