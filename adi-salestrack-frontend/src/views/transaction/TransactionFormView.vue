<script setup lang="ts">
import NumberInput from '@/components/common/NumberInput.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import DatePicker from '@/components/common/DatePicker.vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { transactionsApi, type TransactionItem } from '@/api/transactions'
import { opportunitiesApi, type Opportunity } from '@/api/opportunities'
import { productsApi, type Product } from '@/api/products'
import { useUiStore } from '@/stores/ui'
import { useFormat } from '@/composables/useFormat'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import { TRANSACTION_STATUSES } from '@/constants'
import { Plus, Trash2 } from 'lucide-vue-next'

const router = useRouter()
const ui = useUiStore()
const { formatRupiah } = useFormat()

const loading = ref(true)
const saving = ref(false)
const fieldErrors = reactive<Record<string, string>>({})

const opportunities = ref<Opportunity[]>([])
const products = ref<Product[]>([])

const form = reactive({
  opportunity_id: null as number | null,
  transaction_date: new Date().toISOString().slice(0, 10),
  status: 'PAID',
  items: [] as TransactionItem[],
})

const total = computed(() => form.items.reduce((sum, i) => sum + (i.subtotal || 0), 0))

function onOpportunityChange() {
  const op = opportunities.value.find((o) => o.id === form.opportunity_id)
  if (op?.items?.length) {
    form.items = op.items.map((i) => ({
      product_id: i.product_id,
      name: i.name,
      quantity: i.quantity,
      unit_price: i.unit_price,
      discount: i.discount,
      subtotal: i.subtotal,
    }))
  }
}

function addItem() {
  form.items.push({ product_id: null, quantity: 1, unit_price: 0, discount: 0, subtotal: 0 })
}

function removeItem(index: number) {
  form.items.splice(index, 1)
}

function recalcItem(item: TransactionItem) {
  const product = products.value.find((p) => p.id === item.product_id)
  if (product && !item.unit_price) item.unit_price = product.price
  item.quantity = Number(item.quantity) || 1
  item.unit_price = Number(item.unit_price) || 0
  item.discount = Number(item.discount) || 0
  item.subtotal = item.quantity * item.unit_price - item.discount
}

async function save() {
  saving.value = true
  Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k])
  try {
    await transactionsApi.create({
      opportunity_id: form.opportunity_id,
      transaction_date: form.transaction_date,
      status: form.status,
      total_amount: total.value,
      items: form.items,
    })
    ui.celebrate('create', 'Transaction berhasil dibuat')
    router.push('/transactions')
  } catch (e) {
    for (const f of ['opportunity_id', 'transaction_date', 'status', 'total_amount', 'items']) {
      const msg = getFieldError(e, f)
      if (msg) fieldErrors[f] = msg
    }
    if (!Object.keys(fieldErrors).length) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  try {
    const [opRes, prodRes] = await Promise.all([
      opportunitiesApi.list({ per_page: 100 }),
      productsApi.list({ per_page: 100 }),
    ])
    opportunities.value = opRes.data
    products.value = prodRes.data
    addItem()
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
      <h2 class="mb-5 text-base font-semibold text-slate-900">Buat Transaction Baru</h2>
      <form class="space-y-4" @submit.prevent="save">
        <div v-if="loading" class="py-10 text-center text-sm text-slate-500">Memuat data...</div>
        <template v-else>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="label">Opportunity *</label>
              <BaseSelect v-model="form.opportunity_id" :options="opportunities.map((o) => ({ value: o.id, label: o.title, hint: formatRupiah(o.value) }))" placeholder="Pilih opportunity" :invalid="!!fieldErrors.opportunity_id" @change="onOpportunityChange" />
              <p v-if="fieldErrors.opportunity_id" class="mt-1 text-xs text-red-600">{{ fieldErrors.opportunity_id }}</p>
            </div>
            <div>
              <label class="label">Tanggal *</label>
              <DatePicker v-model="form.transaction_date" :clearable="false" :invalid="!!fieldErrors.transaction_date" />
              <p v-if="fieldErrors.transaction_date" class="mt-1 text-xs text-red-600">{{ fieldErrors.transaction_date }}</p>
            </div>
          </div>

          <div>
            <label class="label">Status</label>
            <BaseSelect v-model="form.status" :options="TRANSACTION_STATUSES" width="w-48" />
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
                      <NumberInput v-model="item.unit_price" :min="0" size="sm" align="right" prefix="Rp" aria-label="Harga" @change="recalcItem(item)" />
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
              Total: <span class="font-semibold">{{ formatRupiah(total) }}</span>
            </p>
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="btn-secondary" @click="router.back()">Batal</button>
            <button type="submit" class="btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
          </div>
        </template>
      </form>
    </div>
  </div>
</template>
