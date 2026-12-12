<script setup lang="ts">
import NumberInput from '@/components/common/NumberInput.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import DatePicker from '@/components/common/DatePicker.vue'
import CompanyQuickCreate from '@/components/company/CompanyQuickCreate.vue'
import { usePermissions } from '@/composables/usePermissions'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { opportunitiesApi, type OpportunityItem } from '@/api/opportunities'
import { companiesApi, type Company } from '@/api/companies'
import { usersApi, type User } from '@/api/users'
import { principalsApi, type Principal } from '@/api/principals'
import { productsApi, type Product } from '@/api/products'
import { useUiStore } from '@/stores/ui'
import { useAuthStore } from '@/stores/auth'
import { useFormat } from '@/composables/useFormat'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import {
  OPPORTUNITY_STAGES,
  OPPORTUNITY_SOURCES,
  STAGE_PROBABILITY,
} from '@/constants'
import { Plus, Trash2 } from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const ui = useUiStore()
const auth = useAuthStore()
const { formatRupiah } = useFormat()
const { canCreateCompany } = usePermissions()
const quickCreateOpen = ref(false)

const companyOptions = computed(() =>
  companies.value.map((c) => ({
    value: c.id,
    label: c.name,
    hint: c.verification_status === 'UNVERIFIED' ? 'Prospek' : undefined,
  })),
)

function onCompanyCreated(company: Company) {
  if (!companies.value.some((c) => c.id === company.id)) {
    companies.value = [company, ...companies.value]
  }
  form.company_id = company.id
  form.client_name = company.name
  delete fieldErrors.company_id
}

const isEdit = computed(() => !!route.params.id)
const opportunityId = computed(() => Number(route.params.id))

const loading = ref(false)
const saving = ref(false)
const fieldErrors = reactive<Record<string, string>>({})

const companies = ref<Company[]>([])
const users = ref<User[]>([])
const principals = ref<Principal[]>([])
const products = ref<Product[]>([])

const form = reactive({
  company_id: null as number | null,
  sales_id: null as number | null,
  principal_id: null as number | null,
  title: '',
  project_name: '',
  client_name: '',
  description: '',
  value: 0,
  stage: 'LEAD',
  progress: 'LEAD',
  probability: STAGE_PROBABILITY.LEAD,
  expected_close_date: '',
  closing_date: '',
  sa_pic: '',
  license_type: 'New',
  deal_registration: '',
  source: 'OTHER',
  remarks: '',
  items: [] as OpportunityItem[],
})

const autoValue = computed(() => form.items.reduce((sum, i) => sum + (i.subtotal || 0), 0))

function onStageChange() {
  form.probability = STAGE_PROBABILITY[form.stage] ?? form.probability
  form.progress = form.stage
}

function onCompanyChange() {
  const comp = companies.value.find((c) => c.id === form.company_id)
  if (comp) {
    form.client_name = comp.name
  }
}

function addItem() {
  form.items.push({ product_id: null, quantity: 1, unit_price: 0, discount: 0, subtotal: 0 })
}

function removeItem(index: number) {
  form.items.splice(index, 1)
}

function recalcItem(item: OpportunityItem) {
  const product = products.value.find((p) => p.id === item.product_id)
  if (product && !item.unit_price) item.unit_price = product.price
  item.quantity = Number(item.quantity) || 1
  item.unit_price = Number(item.unit_price) || 0
  item.discount = Number(item.discount) || 0
  item.subtotal = item.quantity * item.unit_price - item.discount
  form.value = autoValue.value
}

async function loadForEdit() {
  loading.value = true
  try {
    const op = await opportunitiesApi.get(opportunityId.value)
    Object.assign(form, {
      company_id: op.company_id,
      sales_id: op.sales_id ?? (op as Record<string, unknown>).user_id,
      principal_id: op.principal_id,
      title: op.title || (op as Record<string, unknown>).project_name || '',
      project_name: (op as Record<string, unknown>).project_name || op.title || '',
      client_name: (op as Record<string, unknown>).client_name || op.company?.name || '',
      description: op.description ?? '',
      value: op.value,
      stage: op.stage,
      progress: (op as Record<string, unknown>).progress || op.stage,
      probability: op.probability,
      expected_close_date: op.expected_close_date ? String(op.expected_close_date).slice(0, 10) : '',
      closing_date: (op as Record<string, unknown>).closing_date ? String((op as Record<string, unknown>).closing_date).slice(0, 10) : '',
      sa_pic: (op as Record<string, unknown>).sa_pic || '',
      license_type: (op as Record<string, unknown>).license_type || 'New',
      deal_registration: (op as Record<string, unknown>).deal_registration || '',
      source: op.source ?? 'OTHER',
      remarks: (op as Record<string, unknown>).remarks || '',
      items: (op.items ?? []).map((i) => ({ ...i })),
    })
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
    router.back()
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k])
  try {
    const payload = {
      ...form,
      title: form.title || form.project_name,
      project_name: form.project_name || form.title,
      client_name: form.client_name,
      value: form.items.length ? autoValue.value : form.value,
      estimated_value: form.items.length ? autoValue.value : form.value,
      expected_close_date: form.expected_close_date || form.closing_date || null,
      closing_date: form.closing_date || form.expected_close_date || null,
      company_id: form.company_id || null,
      sales_id: form.sales_id || (auth.isSales ? auth.user?.id : null),
      principal_id: form.principal_id || null,
    }
    if (isEdit.value) {
      await opportunitiesApi.update(opportunityId.value, payload)
      ui.celebrate('update', 'Opportunity berhasil diperbarui')
    } else {
      await opportunitiesApi.create(payload)
      ui.celebrate('create', 'Opportunity berhasil dibuat')
    }
    router.push(isEdit.value ? `/opportunities/${opportunityId.value}` : '/opportunities')
  } catch (e) {
    for (const f of ['title', 'project_name', 'company_id', 'client_name', 'sales_id', 'value', 'stage', 'expected_close_date']) {
      const msg = getFieldError(e, f)
      if (msg) fieldErrors[f] = msg
    }
    const msg = getApiErrorMessage(e)
    if (!Object.keys(fieldErrors).length) ui.notify('error', msg)
    else ui.notify('error', msg)
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  const promises: Promise<unknown>[] = [
    companiesApi.list({ per_page: 100 }).then((r) => (companies.value = r.data)).catch(() => []),
    principalsApi.list({ per_page: 100 }).then((r) => (principals.value = r.data)).catch(() => []),
    productsApi.list({ per_page: 100 }).then((r) => (products.value = r.data)).catch(() => []),
  ]

  if (auth.isAdmin || auth.isSalesManager) {
    promises.push(
      usersApi.list({ per_page: 100 }).then((r) => (users.value = r.data)).catch(() => [])
    )
  } else if (auth.user) {
    users.value = [auth.user as unknown as User]
    form.sales_id = auth.user.id
  }

  await Promise.all(promises)

  if (isEdit.value) await loadForEdit()
  else addItem()
})
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-4">
    <div class="card p-6">
      <h2 class="mb-5 text-base font-semibold text-slate-900">{{ isEdit ? 'Edit Opportunity' : 'Buat Opportunity Baru' }}</h2>
      <form class="space-y-4" @submit.prevent="save">
        <div v-if="loading" class="py-10 text-center text-sm text-slate-500">Memuat data...</div>
        <template v-else>
          <div>
            <label class="label">Judul *</label>
            <input v-model="form.title" class="input" placeholder="Nama opportunity" />
            <p v-if="fieldErrors.title" class="mt-1 text-xs text-red-600">{{ fieldErrors.title }}</p>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <div class="mb-1 flex items-center justify-between">
                <label class="label !mb-0">Company *</label>
                <button v-if="canCreateCompany" type="button" class="text-xs font-medium text-primary-600 hover:text-primary-700" @click="quickCreateOpen = true">
                  + Company baru
                </button>
              </div>
              <BaseSelect v-model="form.company_id" :options="companyOptions" placeholder="Pilih company" :invalid="!!fieldErrors.company_id" @change="onCompanyChange" />
              <p v-if="fieldErrors.company_id" class="mt-1 text-xs text-red-600">{{ fieldErrors.company_id }}</p>
            </div>
            <div>
              <label class="label">Sales Owner *</label>
              <BaseSelect v-model="form.sales_id" :options="users.map((u) => ({ value: u.id, label: u.name }))" placeholder="Pilih sales" :invalid="!!fieldErrors.sales_id" />
              <p v-if="fieldErrors.sales_id" class="mt-1 text-xs text-red-600">{{ fieldErrors.sales_id }}</p>
            </div>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="label">Principal</label>
              <BaseSelect v-model="form.principal_id" :options="principals.map((p) => ({ value: p.id, label: p.name }))" placeholder="Pilih principal" />
            </div>
            <div>
              <label class="label">Sumber</label>
              <BaseSelect v-model="form.source" :options="OPPORTUNITY_SOURCES" />
            </div>
          </div>

          <div>
            <label class="label">Deskripsi</label>
            <textarea v-model="form.description" class="input" rows="2" placeholder="Deskripsi opportunity" />
          </div>

          <div class="grid gap-4 sm:grid-cols-3">
            <div>
              <label class="label">Solution Architect (SA PIC)</label>
              <input v-model="form.sa_pic" class="input" placeholder="Nama SA PIC" />
            </div>
            <div>
              <label class="label">Tipe Lisensi</label>
              <BaseSelect v-model="form.license_type" :options="['New', 'Renewal', 'Expansion']" />
            </div>
            <div>
              <label class="label">Deal Registration</label>
              <input v-model="form.deal_registration" class="input" placeholder="No. Registrasi Deal" />
            </div>
          </div>

          <div>
            <label class="label">Catatan / Remarks</label>
            <textarea v-model="form.remarks" class="input" rows="2" placeholder="Catatan progress atau remark" />
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="label">Stage</label>
              <BaseSelect v-model="form.stage" :options="OPPORTUNITY_STAGES" @change="onStageChange" />
            </div>
            <div>
              <label class="label">Probability (%)</label>
              <NumberInput v-model="form.probability" :min="0" :max="100" suffix="%" />
            </div>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="label">Expected Close Date</label>
              <DatePicker v-model="form.expected_close_date" placeholder="Pilih tanggal close" :invalid="!!fieldErrors.expected_close_date" />
              <p v-if="fieldErrors.expected_close_date" class="mt-1 text-xs text-red-600">{{ fieldErrors.expected_close_date }}</p>
            </div>
            <div>
              <label class="label">Nilai (manual jika tanpa item)</label>
              <NumberInput v-model="form.value" :min="0" prefix="Rp" placeholder="0" :invalid="!!fieldErrors.value" :disabled="form.items.length > 0" />
              <p v-if="fieldErrors.value" class="mt-1 text-xs text-red-600">{{ fieldErrors.value }}</p>
            </div>
          </div>

          <div>
            <div class="mb-2 flex items-center justify-between">
              <label class="label !mb-0">Item</label>
              <button type="button" class="btn-secondary btn-sm" @click="addItem">
                <Plus class="h-3.5 w-3.5" /> Tambah Item
              </button>
            </div>
            <div v-if="form.items.length" class="overflow-x-auto rounded-lg border border-slate-200">
              <table class="table-base [&_td]:px-2 [&_td]:py-2 [&_th]:px-2 [&_td:first-child]:pl-3 [&_th:first-child]:pl-3">
                <thead>
                  <tr>
                    <th class="min-w-[10rem]">Product</th>
                    <th class="w-20 min-w-[4.25rem]">Qty</th>
                    <th class="w-36 min-w-[8.5rem]">Unit Price</th>
                    <th class="w-32 min-w-[7.5rem]">Disc (Rp)</th>
                    <th class="w-32 min-w-[7.5rem] text-right">Subtotal</th>
                    <th class="w-10"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in form.items" :key="idx">
                    <td>
                      <BaseSelect v-model="item.product_id" :options="products.map((p) => ({ value: p.id, label: p.name, hint: formatRupiah(p.price) }))" placeholder="Pilih product" size="sm" width="w-full min-w-[11rem]" @change="recalcItem(item)" />
                    </td>
                    <td>
                      <NumberInput v-model="item.quantity" :min="1" size="sm" align="right" aria-label="Qty" @change="recalcItem(item)" />
                    </td>
                    <td>
                      <NumberInput v-model="item.unit_price" :min="0" size="sm" align="right" prefix="Rp" aria-label="Unit price" @change="recalcItem(item)" />
                    </td>
                    <td>
                      <NumberInput v-model="item.discount" :min="0" size="sm" align="right" prefix="Rp" aria-label="Diskon" @change="recalcItem(item)" />
                    </td>
                    <td class="whitespace-nowrap text-right text-xs font-medium">{{ formatRupiah(item.subtotal) }}</td>
                    <td>
                      <button type="button" class="rounded p-1 text-slate-400 hover:text-red-600" @click="removeItem(idx)">
                        <Trash2 class="h-3.5 w-3.5" />
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p v-if="form.items.length" class="mt-2 text-right text-sm">
              Total: <span class="font-semibold">{{ formatRupiah(autoValue) }}</span>
            </p>
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="btn-secondary" @click="router.back()">Batal</button>
            <button type="submit" class="btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
          </div>
        </template>
      </form>
    </div>

    <CompanyQuickCreate
      :open="quickCreateOpen"
      @close="quickCreateOpen = false"
      @created="onCompanyCreated"
      @selected="onCompanyCreated"
    />
  </div>
</template>
