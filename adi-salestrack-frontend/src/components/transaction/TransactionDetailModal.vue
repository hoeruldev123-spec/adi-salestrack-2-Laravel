<script setup lang="ts">
import { ref, watch } from 'vue'
import { transactionsApi, type SalesTransaction, type TransactionItem } from '@/api/transactions'
import { useFormat } from '@/composables/useFormat'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseModal from '@/components/common/BaseModal.vue'

const props = defineProps<{ transaction: SalesTransaction | null }>()
const emit = defineEmits<{ close: [] }>()

const { formatRupiah, formatDate } = useFormat()

const items = ref<TransactionItem[]>([])
const loading = ref(false)

watch(
  () => props.transaction?.id,
  async (id) => {
    items.value = []
    if (!id) return
    loading.value = true
    try {
      items.value = await transactionsApi.items(id)
    } catch {
      items.value = []
    } finally {
      loading.value = false
    }
  },
)
</script>

<template>
  <BaseModal :open="!!transaction" title="Detail Transaction" width="max-w-2xl" @close="emit('close')">
    <div v-if="transaction" class="space-y-4">
      <div
        v-if="transaction.validation_status === 'REJECTED' && transaction.validation_note"
        class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
      >
        <span class="font-medium">Alasan penolakan:</span> {{ transaction.validation_note }}
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <p class="text-xs text-slate-500">Nomor</p>
          <p class="text-sm font-medium text-slate-800">{{ transaction.transaction_number || `#${transaction.id}` }}</p>
        </div>
        <div>
          <p class="text-xs text-slate-500">Tanggal</p>
          <p class="text-sm font-medium text-slate-800">{{ formatDate(transaction.transaction_date) }}</p>
        </div>
        <div>
          <p class="text-xs text-slate-500">Status Pembayaran</p>
          <BaseBadge :value="transaction.status" />
        </div>
        <div>
          <p class="text-xs text-slate-500">Validasi</p>
          <BaseBadge :value="transaction.validation_status">{{ transaction.validation_label }}</BaseBadge>
          <p v-if="transaction.validator" class="mt-1 text-xs text-slate-500">
            {{ transaction.validator.name }}, {{ formatDate(transaction.validated_at, true) }}
          </p>
        </div>
        <div>
          <p class="text-xs text-slate-500">Opportunity</p>
          <p class="text-sm font-medium text-slate-800">{{ transaction.opportunity?.title || '-' }}</p>
        </div>
        <div>
          <p class="text-xs text-slate-500">Perusahaan / Klien</p>
          <p class="text-sm font-medium text-slate-800">{{ transaction.company?.name || '-' }}</p>
        </div>
        <div>
          <p class="text-xs text-slate-500">Sales</p>
          <p class="text-sm font-medium text-slate-800">{{ transaction.sales?.name || '-' }}</p>
        </div>
        <div>
          <p class="text-xs text-slate-500">Total</p>
          <p class="text-sm font-bold text-slate-800">{{ formatRupiah(transaction.total_amount) }}</p>
        </div>
      </div>
      <div>
        <p class="label">Item</p>
        <div v-if="items.length" class="overflow-x-auto">
          <table class="table-base">
            <thead>
              <tr>
                <th>Produk</th>
                <th class="w-16">Qty</th>
                <th class="w-28 text-right">Harga</th>
                <th class="w-28 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in items" :key="item.id">
                <td>{{ item.product?.name || '-' }}</td>
                <td>{{ item.quantity }}</td>
                <td class="text-right">{{ formatRupiah(item.unit_price) }}</td>
                <td class="text-right font-medium">{{ formatRupiah(item.subtotal) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="py-4 text-center text-sm text-slate-500">{{ loading ? 'Memuat item...' : 'Tidak ada item' }}</p>
      </div>
      <slot name="footer" />
    </div>
  </BaseModal>
</template>
