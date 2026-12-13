<script setup lang="ts">
import { ref, watch } from 'vue'
import BaseModal from '@/components/common/BaseModal.vue'
import { forecastsApi } from '@/api/forecasts'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage, getFieldError } from '@/utils/form'

/** Ganti nama forecast. Parameter dan hasil simulasi sengaja tidak bisa diubah di sini. */
const props = defineProps<{ open: boolean; runId: number | null; currentName: string }>()
const emit = defineEmits<{ close: []; renamed: [name: string] }>()

const ui = useUiStore()
const name = ref('')
const error = ref('')
const saving = ref(false)

watch(
  () => props.open,
  (open) => {
    if (open) {
      name.value = props.currentName
      error.value = ''
    }
  },
)

async function save() {
  if (!props.runId || saving.value) return
  saving.value = true
  error.value = ''
  try {
    const run = await forecastsApi.rename(props.runId, name.value.trim())
    ui.celebrate('update', 'Nama forecast diperbarui.')
    emit('renamed', run.forecast_name || run.name)
    emit('close')
  } catch (e) {
    error.value = getFieldError(e, 'forecast_name') || getApiErrorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BaseModal :open="open" title="Ganti Nama Forecast" @close="emit('close')">
    <form class="space-y-4" @submit.prevent="save">
      <div>
        <label class="label">Nama Forecast</label>
        <input v-model="name" class="input" maxlength="255" autofocus />
        <p v-if="error" class="mt-1 text-xs text-red-600">{{ error }}</p>
      </div>
      <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
        Hanya nama yang diubah. Untuk mengganti parameter (periode, tren, target, jumlah iterasi),
        gunakan <span class="font-medium text-slate-700">Duplikat &amp; Ubah</span> agar hasil lama tetap tersimpan.
      </p>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" @click="emit('close')">Batal</button>
        <button type="submit" class="btn-primary" :disabled="saving || !name.trim()">
          {{ saving ? 'Menyimpan...' : 'Simpan' }}
        </button>
      </div>
    </form>
  </BaseModal>
</template>
