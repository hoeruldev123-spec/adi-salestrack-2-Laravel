<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { Flag, Pencil, Plus } from 'lucide-vue-next'
import { salesTargetsApi, type SalesTargetRow } from '@/api/salesTargets'
import { useFormat } from '@/composables/useFormat'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import { AVAILABLE_YEARS } from '@/constants'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import NumberInput from '@/components/common/NumberInput.vue'
import Skeleton from '@/components/common/Skeleton.vue'
import UserAvatar from '@/components/common/UserAvatar.vue'
import AchievementBar from '@/components/analytics/AchievementBar.vue'

const ui = useUiStore()
const { formatRupiah, formatRupiahCompact } = useFormat()

const currentYear = new Date().getFullYear()
// Target boleh disusun untuk tahun depan.
const years = [currentYear + 1, ...AVAILABLE_YEARS.filter((y) => y <= currentYear)]

const year = ref<number>(currentYear)
const rows = ref<SalesTargetRow[]>([])
const loading = ref(true)

const totals = computed(() => {
  const withTarget = rows.value.filter((r) => r.target_amount !== null)
  const target = withTarget.reduce((sum, r) => sum + (r.target_amount ?? 0), 0)
  const realization = withTarget.reduce((sum, r) => sum + r.realization, 0)
  return { target, realization, achievement: target > 0 ? (realization / target) * 100 : null }
})

async function load() {
  loading.value = true
  try {
    rows.value = await salesTargetsApi.list(year.value)
  } catch (e) {
    rows.value = []
    ui.notify('error', getApiErrorMessage(e))
  } finally {
    loading.value = false
  }
}

const editing = ref<SalesTargetRow | null>(null)
const amount = ref<number | null>(null)
const amountError = ref('')
const saving = ref(false)

function openForm(row: SalesTargetRow) {
  editing.value = row
  amount.value = row.target_amount
  amountError.value = ''
}

async function save() {
  const row = editing.value
  if (!row) return
  if (!amount.value || amount.value <= 0) {
    amountError.value = 'Nilai target harus lebih dari 0.'
    return
  }
  saving.value = true
  try {
    if (row.id) {
      await salesTargetsApi.update(row.id, amount.value)
      ui.celebrate('update', `Target ${row.user.name} diperbarui`)
    } else {
      await salesTargetsApi.create({ user_id: row.user.id, year: row.year, target_amount: amount.value })
      ui.celebrate('create', `Target ${row.user.name} disimpan`)
    }
    editing.value = null
    await load()
  } catch (e) {
    amountError.value = getFieldError(e, 'target_amount') ?? ''
    if (!amountError.value) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}

watch(year, load)
onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <label class="label">Tahun</label>
        <BaseSelect v-model="year" :options="years" width="w-36" aria-label="Tahun target" />
      </div>
    </div>

    <div v-if="totals.target > 0" class="card p-5">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h3 class="text-sm font-semibold text-slate-800">Pencapaian Tim {{ year }}</h3>
        <p class="text-sm tabular-nums text-slate-600">
          {{ formatRupiahCompact(totals.realization) }} dari {{ formatRupiahCompact(totals.target) }}
        </p>
      </div>
      <AchievementBar class="mt-3" :value="totals.achievement" />
    </div>

    <div class="card overflow-hidden">
      <Skeleton v-if="loading" :rows="5" :cols="5" />
      <EmptyState v-else-if="!rows.length" title="Belum ada Sales" subtitle="Akun Sales yang aktif akan muncul di sini">
        <template #icon><Flag class="h-6 w-6" /></template>
      </EmptyState>
      <div v-else class="overflow-x-auto">
        <table class="table-base">
          <thead>
            <tr>
              <th>Sales</th>
              <th class="text-right">Target {{ year }}</th>
              <th class="text-right">Realisasi</th>
              <th class="w-56">Pencapaian</th>
              <th class="w-36 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rows" :key="row.user.id">
              <td>
                <div class="flex items-center gap-3">
                  <UserAvatar :user="row.user" size="sm" />
                  <span class="font-medium text-slate-900">{{ row.user.name }}</span>
                </div>
              </td>
              <td class="text-right tabular-nums">
                <span v-if="row.target_amount !== null">{{ formatRupiah(row.target_amount) }}</span>
                <span v-else class="text-slate-400">Belum ditetapkan</span>
              </td>
              <td class="text-right tabular-nums">{{ formatRupiah(row.realization) }}</td>
              <td><AchievementBar :value="row.achievement" /></td>
              <td class="text-right">
                <button class="btn-secondary btn-sm whitespace-nowrap" @click="openForm(row)">
                  <component :is="row.id ? Pencil : Plus" class="h-3.5 w-3.5" /> {{ row.id ? 'Ubah' : 'Tetapkan' }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <p class="text-xs text-slate-500">Realisasi dihitung dari transaksi yang sudah dibayar dan tervalidasi.</p>

    <BaseModal :open="!!editing" :title="editing?.id ? 'Ubah Target' : 'Tetapkan Target'" @close="editing = null">
      <form v-if="editing" class="space-y-4" @submit.prevent="save">
        <p class="text-sm text-slate-600">
          Target penjualan <span class="font-medium text-slate-900">{{ editing.user.name }}</span> tahun {{ editing.year }}.
        </p>
        <div>
          <label class="label">Nilai Target *</label>
          <NumberInput v-model="amount" nullable :min="0" prefix="Rp" placeholder="0" :invalid="!!amountError" />
          <p v-if="amountError" class="mt-1 text-xs text-red-600">{{ amountError }}</p>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-secondary" @click="editing = null">Batal</button>
          <button type="submit" class="btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
