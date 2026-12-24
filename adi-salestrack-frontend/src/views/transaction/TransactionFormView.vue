<script setup lang="ts">
import NumberInput from '@/components/common/NumberInput.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import DatePicker from '@/components/common/DatePicker.vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { transactionsApi, type TransactionPayload } from '@/api/transactions'
import { companiesApi, type Company } from '@/api/companies'
import { opportunitiesApi, type Opportunity } from '@/api/opportunities'
import { productsApi, type Product } from '@/api/products'
import { useUiStore } from '@/stores/ui'
import { useFormat } from '@/composables/useFormat'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import { TRANSACTION_STATUSES } from '@/constants'
import { Plus, Trash2 } from 'lucide-vue-next'

type FormItem = TransactionPayload['items'][number] & { subtotal: number }

const route = useRoute()
const router = useRouter()
const ui = useUiStore()
const { formatRupiah } = useFormat()

const transactionId = Number(route.params.id) || null

const loading = ref(true)
const saving = ref(false)
const rejectionNote = ref('')
const fieldErrors = reactive<Record<string, string>>({})

const opportunities = ref<Opportunity[]>([])
const companies = ref<Company[]>([])
const products = ref<Product[]>([])

const form = reactive({
  opportunity_id: null as number | null,
  company_id: null as number | null,
  transaction_date: new Date().toISOString().slice(0, 10),
  status: 'PAID',
  items: [] as FormItem[],
})

const total = computed(() => form.items.reduce((sum, i) => sum + (i.subtotal || 0), 0))

/** Pelanggan mengikuti opportunity; item disalin dengan harga setelah diskon. */
async function onOpportunityChange() {
  if (!form.opportunity_id) return
  try {
    const op = await opportunitiesApi.get(form.opportunity_id)
    form.company_id = op.company_id
    if (op.items?.length) {
      form.items = op.items.map((i) => ({
        product_id: i.product_id,
        quantity: i.quantity,
        unit_price: i.discount ? Math.round((i.subtotal / i.quantity) * 100) / 100 : i.unit_price,
        subtotal: i.subtotal,
      }))
    }
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  }
}

function addItem() {
  form.items.push({ product_id: null, quantity: 1, unit_price: 0, subtotal: 0 })
}

function removeItem(index: number) {
  form.items.splice(index, 1)
}

function recalcItem(item: FormItem) {
  const product = products.value.find((p) => p.id === item.product_id)
  if (product && !item.unit_price) item.unit_price = product.price
  item.quantity = Number(item.quantity) || 1
  item.unit_price = Number(item.unit_price) || 0
  item.subtotal = item.quantity * item.unit_price
}

async function save() {
  saving.value = true
  Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k])
  const payload: TransactionPayload = {
    opportunity_id: form.opportunity_id,
    company_id: form.company_id,
    transaction_date: form.transaction_date,
    status: form.status,
    items: form.items.map(({ product_id, quantity, unit_price }) => ({ product_id, quantity, unit_price })),
  }
  try {
    if (transactionId) {
      await transactionsApi.update(transactionId, payload)
      ui.celebrate('update', 'Transaction diperbarui dan menunggu validasi Manager Sales')
    } else {
      await transactionsApi.create(payload)
      ui.celebrate('create', 'Transaction disimpan dan menunggu validasi Manager Sales')
    }
    router.push('/transactions')
  } catch (e) {
    for (const f of ['opportunity_id', 'company_id', 'transaction_date', 'status', 'items']) {
      const msg = getFieldError(e, f)
      if (msg) fieldErrors[f] = msg
    }
    if (!Object.keys(fieldErrors).length) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}

async function loadForEdit(id: number) {
  const [trx, items] = await Promise.all([transactionsApi.get(id), transactionsApi.items(id)])
  if (trx.validation_status === 'VALIDATED') {
    ui.notify('error', 'Transaksi sudah divalidasi sehingga tidak dapat diubah.')
    router.replace('/transactions')
    return
  }
  Object.assign(form, {
    opportunity_id: trx.opportunity_id,
    company_id: trx.company?.id ?? null,
    transaction_date: String(trx.transaction_date ?? '').slice(0, 10),
    status: trx.status,
    items: items.map(({ product_id, quantity, unit_price, subtotal }) => ({ product_id, quantity, unit_price, subtotal })),
  })
  rejectionNote.value = trx.validation_status === 'REJECTED' ? (trx.validation_note ?? '') : ''
}

onMounted(async () => {
  try {
    const [opRes, companyRes, prodRes] = await Promise.all([
      opportunitiesApi.list({ per_page: 100 }),
      companiesApi.list({ per_page: 100 }),
      productsApi.list({ per_page: 100 }),
    ])
    opportunities.value = opRes.data
    companies.value = companyRes.data
    products.value = prodRes.data
    if (transactionId) await loadForEdit(transactionId)
    else addItem()
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-4">
    <div class="card p-6">
      <h2 class="mb-5 text-base font-semibold text-slate-900">{{ transactionId ? 'Edit Transaction' : 'Buat Transaction Baru' }}</h2>
      <form class="space-y-4" @submit.prevent="save">
        <div v-if="loading" class="py-10 text-center text-sm text-slate-500">Memuat data...</div>
        <template v-else>
          <p v-if="rejectionNote" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <span class="font-medium">Ditolak Manager Sales:</span> {{ rejectionNote }}
          </p>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="label">Opportunity</label>
              <BaseSelect v-model="form.opportunity_id" :options="opportunities.map((o) => ({ value: o.id, label: o.title, hint: formatRupiah(o.value) }))" all-label="Tanpa opportunity" :all-value="null" :invalid="!!fieldErrors.opportunity_id" @change="onOpportunityChange" />
              <p v-if="fieldErrors.opportunity_id" class="mt-1 text-xs text-red-600">{{ fieldErrors.opportunity_id }}</p>
            </div>
            <div>
              <label class="label">Company *</label>
              <BaseSelect v-model="form.company_id" :options="companies.map((c) => ({ value: c.id, label: c.name }))" placeholder="Pilih company" :invalid="!!fieldErrors.company_id" :disabled="!!form.opportunity_id" />
              <p v-if="fieldErrors.company_id" class="mt-1 text-xs text-red-600">{{ fieldErrors.company_id }}</p>
              <p v-else-if="form.opportunity_id" class="mt-1 text-xs text-slate-500">Mengikuti company pada opportunity.</p>
            </div>
            <div>
              <label class="label">Tanggal *</label>
              <DatePicker v-model="form.transaction_date" :clearable="false" :invalid="!!fieldErrors.transaction_date" />
              <p v-if="fieldErrors.transaction_date" class="mt-1 text-xs text-red-600">{{ fieldErrors.transaction_date }}</p>
            </div>
            <div>
              <label class="label">Status Pembayaran</label>
              <BaseSelect v-model="form.status" :options="TRANSACTION_STATUSES" />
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
                    <th class="w-36 min-w-[8.5rem]">Harga</th>
                    <th class="w-32 min-w-[7.5rem] text-right">Subtotal</th>
                    <th class="w-10"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in form.items" :key="idx">
                    <td>
                      <BaseSelect v-model="item.product_id" :options="products.map((p) => ({ value: p.id, label: p.name, hint: formatRupiah(p.price) }))" placeholder="Pilih product" size="sm" width="w-full min-w-[11rem] max-w-[16rem]" @change="recalcItem(item)" />
                    </td>
                    <td>
                      <NumberInput v-model="item.quantity" :min="1" size="sm" align="right" aria-label="Qty" @change="recalcItem(item)" />
                    </td>
                    <td>
                      <NumberInput v-model="item.unit_price" :min="0" size="sm" align="right" prefix="Rp" aria-label="Harga" @change="recalcItem(item)" />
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
            <p v-if="fieldErrors.items" class="mt-1 text-xs text-red-600">{{ fieldErrors.items }}</p>
            <p v-if="form.items.length" class="mt-2 text-right text-sm">
              Total: <span class="font-semibold">{{ formatRupiah(total) }}</span>
            </p>
          </div>

          <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
            Transaksi baru dihitung sebagai revenue setelah divalidasi Manager Sales. Setelah divalidasi, transaksi tidak dapat diubah.
          </p>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="btn-secondary" @click="router.back()">Batal</button>
            <button type="submit" class="btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
          </div>
        </template>
      </form>
    </div>
  </div>
</template>
