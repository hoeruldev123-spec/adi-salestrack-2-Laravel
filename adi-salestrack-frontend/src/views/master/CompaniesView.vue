<script setup lang="ts">
import { computed, h, onMounted, reactive, ref, watch } from 'vue'
import { companiesApi, type Company } from '@/api/companies'
import { usePagination } from '@/composables/usePagination'
import { usePermissions } from '@/composables/usePermissions'
import { useUiStore } from '@/stores/ui'
import { useFormat } from '@/composables/useFormat'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import { COMPANY_VERIFICATION_OPTIONS, ENTITY_STATUSES } from '@/constants'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import BaseModal from '@/components/common/BaseModal.vue'
import CrudTable from '@/components/common/CrudTable.vue'
import Pagination from '@/components/common/Pagination.vue'
import SearchInput from '@/components/common/SearchInput.vue'
import type { ColumnDef } from '@/components/common/CrudTable.vue'
import { BadgeCheck } from 'lucide-vue-next'

const ui = useUiStore()
const { formatDate } = useFormat()
const { isSales, canCreateCompany, canVerifyCompany } = usePermissions()

const filters = reactive({ verification_status: '' })
const page = usePagination((params) =>
  companiesApi.list({ ...params, verification_status: filters.verification_status || undefined }),
)
watch(() => filters.verification_status, () => {
  page.currentPage = 1
  page.load()
})

const modalOpen = ref(false)
const editing = ref<Company | null>(null)
const saving = ref(false)
const fieldErrors = reactive<Record<string, string>>({})

const form = reactive({
  name: '',
  npwp: '',
  industry: '',
  email: '',
  phone: '',
  address: '',
  status: 'ACTIVE',
})

const columns = computed<ColumnDef[]>(() => [
  { key: 'name', label: 'Nama', render: (r) => r.name },
  { key: 'npwp', label: 'NPWP', render: (r) => r.npwp || '-' },
  { key: 'industry', label: 'Industri', render: (r) => r.industry || '-' },
  { key: 'phone', label: 'Telepon', render: (r) => r.phone || '-' },
  {
    key: 'verification_status',
    label: 'Verifikasi',
    render: (r) => {
      const badge = h(BaseBadge, { value: r.verification_status as string, size: 'xs' }, () => r.verification_label as string)
      const can = r.can as Company['can']
      if (!canVerifyCompany.value || !can?.verify) return badge
      return h('div', { class: 'flex items-center gap-2' }, [
        badge,
        h(
          'button',
          {
            type: 'button',
            class: 'inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-xs font-medium text-sky-700 hover:bg-sky-50',
            title: 'Verifikasi company',
            onClick: () => verify(r),
          },
          [h(BadgeCheck, { class: 'h-3.5 w-3.5' }), 'Verifikasi'],
        ),
      ])
    },
  },
  { key: 'status', label: 'Status', render: (r) => h(BaseBadge, { value: r.status as string }) },
  { key: 'creator', label: 'Dibuat oleh', render: (r) => (r.creator as Company['creator'])?.name || '-' },
  { key: 'created_at', label: 'Dibuat', render: (r) => formatDate(r.created_at as string) },
])

const rowCanEdit = (row: Record<string, unknown>) => !!(row.can as Company['can'])?.update
const rowCanDelete = (row: Record<string, unknown>) => !!(row.can as Company['can'])?.delete

function resetErrors() {
  Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k])
}

function openCreate() {
  editing.value = null
  Object.assign(form, { name: '', npwp: '', industry: '', email: '', phone: '', address: '', status: 'ACTIVE' })
  resetErrors()
  modalOpen.value = true
}

function openEdit(row: Record<string, unknown>) {
  editing.value = row as unknown as Company
  Object.assign(form, {
    name: row.name ?? '',
    npwp: row.npwp ?? '',
    industry: row.industry ?? '',
    email: row.email ?? '',
    phone: row.phone ?? '',
    address: row.address ?? '',
    status: row.status ?? 'ACTIVE',
  })
  resetErrors()
  modalOpen.value = true
}

async function save() {
  saving.value = true
  resetErrors()
  try {
    const payload: Record<string, unknown> = { ...form, npwp: form.npwp.trim() || null }
    // Status aktif/nonaktif hanya diatur Sales Manager / Admin.
    if (isSales.value) delete payload.status
    if (editing.value) {
      await companiesApi.update(editing.value.id, payload as Partial<Company>)
      ui.celebrate('update', 'Company berhasil diperbarui')
    } else {
      const created = await companiesApi.create(payload as Partial<Company>)
      ui.celebrate(
        'create',
        created.verification_status === 'UNVERIFIED'
          ? 'Company ditambahkan sebagai prospek. Menunggu verifikasi Sales Manager.'
          : 'Company berhasil dibuat',
      )
    }
    modalOpen.value = false
    page.load()
  } catch (e) {
    for (const f of ['name', 'npwp', 'industry', 'email', 'phone', 'address', 'status']) {
      const msg = getFieldError(e, f)
      if (msg) fieldErrors[f] = msg
    }
    if (!Object.keys(fieldErrors).length) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}

async function verify(row: Record<string, unknown>) {
  const ok = await ui.askConfirmation({
    message: `Verifikasi company "${row.name}"? Setelah diverifikasi, sales pembuatnya tidak bisa mengubahnya lagi.`,
    title: 'Verifikasi Company',
    confirmLabel: 'Verifikasi',
    danger: false,
    variant: 'info',
  })
  if (!ok) return
  try {
    await companiesApi.verify(row.id as number)
    ui.celebrate('update', 'Company telah diverifikasi')
    page.load()
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  }
}

async function remove(row: Record<string, unknown>) {
  const ok = await ui.askConfirmation({ message: `Yakin ingin menghapus company "${row.name}"?` })
  if (!ok) return
  try {
    await companiesApi.remove(row.id as number)
    ui.celebrate('delete', 'Company telah dihapus.')
    page.load()
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  }
}

onMounted(() => page.load())
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2">
        <SearchInput v-model="page.search" class="w-full max-w-xs" placeholder="Cari nama, NPWP, industri..." @search="page.load()" />
        <BaseSelect v-model="filters.verification_status" :options="COMPANY_VERIFICATION_OPTIONS" all-label="Semua verifikasi" all-value="" width="w-56" />
      </div>
      <button v-if="canCreateCompany" class="btn-primary" @click="openCreate">+ Tambah Company</button>
    </div>

    <p v-if="isSales" class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
      Company yang Anda tambahkan berstatus prospek sampai diverifikasi Sales Manager. Anda hanya dapat mengubah company
      buatan sendiri yang belum diverifikasi.
    </p>

    <div class="card overflow-hidden">
      <CrudTable
        :columns="columns"
        :rows="page.items as unknown[]"
        :loading="page.loading"
        :action-label="canCreateCompany ? 'Tambah Company' : ''"
        :show-view="false"
        :row-can-edit="rowCanEdit"
        :row-can-delete="rowCanDelete"
        @action="openCreate"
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

    <BaseModal :open="modalOpen" :title="editing ? 'Edit Company' : 'Tambah Company'" width="max-w-xl" @close="modalOpen = false">
      <form class="space-y-4" @submit.prevent="save">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="label">Nama *</label>
            <input v-model="form.name" class="input" placeholder="PT Contoh Sejahtera" />
            <p v-if="fieldErrors.name" class="mt-1 text-xs text-red-600">{{ fieldErrors.name }}</p>
          </div>
          <div>
            <label class="label">NPWP</label>
            <input v-model="form.npwp" class="input" inputmode="numeric" placeholder="00.000.000.0-000.000" />
            <p v-if="fieldErrors.npwp" class="mt-1 text-xs text-red-600">{{ fieldErrors.npwp }}</p>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="label">Industri</label>
            <input v-model="form.industry" class="input" placeholder="Teknologi" />
          </div>
          <div>
            <label class="label">Telepon</label>
            <input v-model="form.phone" class="input" placeholder="+62 812 3456 7890" />
          </div>
        </div>
        <div>
          <label class="label">Email</label>
          <input v-model="form.email" type="email" class="input" placeholder="cs@perusahaan.com" />
          <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">{{ fieldErrors.email }}</p>
        </div>
        <div>
          <label class="label">Alamat</label>
          <textarea v-model="form.address" class="input" rows="2" placeholder="Alamat lengkap" />
        </div>
        <div v-if="!isSales">
          <label class="label">Status</label>
          <BaseSelect v-model="form.status" :options="ENTITY_STATUSES" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-secondary" @click="modalOpen = false">Batal</button>
          <button type="submit" class="btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
