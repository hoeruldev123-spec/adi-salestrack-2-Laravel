<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { settingsApi, type SystemSettings } from '@/api/system'
import { useUiStore } from '@/stores/ui'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import NumberInput from '@/components/common/NumberInput.vue'

const ui = useUiStore()

const form = reactive<SystemSettings>({
  company_name: '',
  company_address: '',
  session_hours: 12,
  remember_days: 30,
  import_max_rows: 1000,
})
const errors = reactive<Partial<Record<keyof SystemSettings, string>>>({})
const loading = ref(true)
const loadError = ref('')
const saving = ref(false)

const FIELDS = ['company_name', 'company_address', 'session_hours', 'remember_days', 'import_max_rows'] as const

async function save() {
  saving.value = true
  FIELDS.forEach((f) => delete errors[f])
  try {
    Object.assign(form, await settingsApi.update({ ...form }))
    ui.celebrate('update', 'Konfigurasi berhasil disimpan')
  } catch (e) {
    for (const f of FIELDS) {
      const msg = getFieldError(e, f)
      if (msg) errors[f] = msg
    }
    if (!Object.keys(errors).length) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  try {
    Object.assign(form, await settingsApi.get())
  } catch (e) {
    loadError.value = getApiErrorMessage(e)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <div v-if="loading" class="card h-64 animate-pulse" />
    <div v-else-if="loadError" class="card p-6 text-sm text-red-600">{{ loadError }}</div>
    <form v-else class="card divide-y divide-slate-200" @submit.prevent="save">
      <section class="space-y-4 p-6">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Identitas Perusahaan</h2>
          <p class="text-sm text-slate-500">Tampil sebagai kop pada laporan yang dicetak.</p>
        </div>
        <div>
          <label class="label" for="company-name">Nama Perusahaan *</label>
          <input id="company-name" v-model="form.company_name" class="input" maxlength="150" />
          <p v-if="errors.company_name" class="mt-1 text-xs text-red-600">{{ errors.company_name }}</p>
        </div>
        <div>
          <label class="label" for="company-address">Alamat</label>
          <textarea id="company-address" v-model="form.company_address" class="input" rows="2" maxlength="500" placeholder="Alamat lengkap perusahaan" />
          <p v-if="errors.company_address" class="mt-1 text-xs text-red-600">{{ errors.company_address }}</p>
        </div>
      </section>

      <section class="space-y-4 p-6">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Sesi Login</h2>
          <p class="text-sm text-slate-500">Berlaku untuk login berikutnya.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="label">Lama Sesi Biasa (jam) *</label>
            <NumberInput v-model="form.session_hours" :min="1" :max="24" :invalid="!!errors.session_hours" />
            <p v-if="errors.session_hours" class="mt-1 text-xs text-red-600">{{ errors.session_hours }}</p>
          </div>
          <div>
            <label class="label">Lama Sesi "Ingat saya" (hari) *</label>
            <NumberInput v-model="form.remember_days" :min="1" :max="90" :invalid="!!errors.remember_days" />
            <p v-if="errors.remember_days" class="mt-1 text-xs text-red-600">{{ errors.remember_days }}</p>
          </div>
        </div>
      </section>

      <section class="space-y-4 p-6">
        <h2 class="text-base font-semibold text-slate-900">Impor Data</h2>
        <div class="sm:w-1/2 sm:pr-2">
          <label class="label">Baris Maksimal per File *</label>
          <NumberInput v-model="form.import_max_rows" :min="1" :max="5000" :invalid="!!errors.import_max_rows" />
          <p v-if="errors.import_max_rows" class="mt-1 text-xs text-red-600">{{ errors.import_max_rows }}</p>
        </div>
      </section>

      <div class="flex justify-end p-6">
        <button type="submit" class="btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
      </div>
    </form>
  </div>
</template>
