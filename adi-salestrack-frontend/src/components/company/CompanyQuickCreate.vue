<script setup lang="ts">
import { onBeforeUnmount, reactive, ref, watch } from 'vue'
import { companiesApi, type Company } from '@/api/companies'
import { useUiStore } from '@/stores/ui'
import { useAuthStore } from '@/stores/auth'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseBadge from '@/components/common/BaseBadge.vue'
import { AlertTriangle } from 'lucide-vue-next'

/**
 * Tambah company baru langsung dari form Opportunity (alur leads -> prospek
 * -> opportunity). Saat mengetik nama/NPWP, sistem mengecek company yang
 * mirip ("PT ABC" vs "PT. ABC") supaya tidak terjadi data ganda.
 * Company yang dibuat SALES berstatus prospek (belum diverifikasi).
 */
const props = defineProps<{ open: boolean; initialName?: string }>()
const emit = defineEmits<{
  close: []
  created: [company: Company]
  selected: [company: Company]
}>()

const ui = useUiStore()
const auth = useAuthStore()

const saving = ref(false)
const checking = ref(false)
const duplicates = ref<Company[]>([])
const fieldErrors = reactive<Record<string, string>>({})
const form = reactive({ name: '', npwp: '', industry: '', phone: '', email: '', address: '' })

let timer: ReturnType<typeof setTimeout> | undefined

watch(
  () => props.open,
  (open) => {
    if (!open) return
    Object.assign(form, { name: props.initialName ?? '', npwp: '', industry: '', phone: '', email: '', address: '' })
    Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k])
    duplicates.value = []
    if (form.name) scheduleCheck()
  },
)

watch(() => [form.name, form.npwp], scheduleCheck)

function scheduleCheck() {
  clearTimeout(timer)
  const name = form.name.trim()
  const npwp = form.npwp.replace(/\D/g, '')
  if (name.length < 2 && npwp.length < 15) {
    duplicates.value = []
    return
  }
  timer = setTimeout(async () => {
    checking.value = true
    try {
      duplicates.value = await companiesApi.duplicates({
        name: name || undefined,
        npwp: npwp.length >= 15 ? npwp : undefined,
      })
    } catch {
      duplicates.value = []
    } finally {
      checking.value = false
    }
  }, 350)
}

onBeforeUnmount(() => clearTimeout(timer))

function useExisting(company: Company) {
  emit('selected', company)
  emit('close')
}

async function save() {
  saving.value = true
  Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k])
  try {
    const payload: Record<string, string | null> = {}
    for (const [k, v] of Object.entries(form)) payload[k] = v.trim() || null
    const company = await companiesApi.create(payload as Partial<Company>)
    ui.celebrate(
      'create',
      company.verification_status === 'UNVERIFIED'
        ? 'Company ditambahkan sebagai prospek. Menunggu verifikasi Sales Manager.'
        : 'Company berhasil dibuat',
    )
    emit('created', company)
    emit('close')
  } catch (e) {
    for (const f of ['name', 'npwp', 'industry', 'email', 'phone', 'address']) {
      const msg = getFieldError(e, f)
      if (msg) fieldErrors[f] = msg
    }
    if (!Object.keys(fieldErrors).length) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BaseModal :open="open" title="Tambah Company Baru" width="max-w-xl" @close="emit('close')">
    <form class="space-y-4" @submit.prevent="save">
      <p v-if="auth.isSales" class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
        Company baru akan berstatus <b>Prospek (belum diverifikasi)</b> sampai diverifikasi Sales Manager.
        Anda tetap bisa langsung memakainya di opportunity.
      </p>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="label">Nama Company *</label>
          <input v-model="form.name" class="input" placeholder="PT Contoh Sejahtera" autofocus />
          <p v-if="fieldErrors.name" class="mt-1 text-xs text-red-600">{{ fieldErrors.name }}</p>
        </div>
        <div>
          <label class="label">NPWP</label>
          <input v-model="form.npwp" class="input" inputmode="numeric" placeholder="00.000.000.0-000.000" />
          <p v-if="fieldErrors.npwp" class="mt-1 text-xs text-red-600">{{ fieldErrors.npwp }}</p>
        </div>
      </div>

      <div v-if="duplicates.length" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
        <p class="mb-2 flex items-center gap-1.5 text-xs font-medium text-amber-800">
          <AlertTriangle class="h-3.5 w-3.5" /> Company serupa sudah terdaftar. Pakai yang ada?
        </p>
        <ul class="space-y-1.5">
          <li v-for="c in duplicates" :key="c.id" class="flex items-center justify-between gap-2 text-sm">
            <span class="flex min-w-0 items-center gap-2">
              <span class="truncate font-medium text-slate-800">{{ c.name }}</span>
              <BaseBadge :value="c.verification_status" size="xs">{{ c.verification_label }}</BaseBadge>
            </span>
            <button type="button" class="btn-secondary btn-sm shrink-0" @click="useExisting(c)">Pakai ini</button>
          </li>
        </ul>
      </div>
      <p v-else-if="checking" class="text-xs text-slate-400">Mengecek data serupa...</p>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="label">Industri</label>
          <input v-model="form.industry" class="input" placeholder="Perbankan" />
        </div>
        <div>
          <label class="label">Telepon</label>
          <input v-model="form.phone" class="input" placeholder="+62 21 555 0000" />
        </div>
      </div>
      <div>
        <label class="label">Email</label>
        <input v-model="form.email" type="email" class="input" placeholder="procurement@perusahaan.com" />
        <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">{{ fieldErrors.email }}</p>
      </div>
      <div>
        <label class="label">Alamat</label>
        <textarea v-model="form.address" class="input" rows="2" placeholder="Alamat kantor" />
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn-secondary" @click="emit('close')">Batal</button>
        <button type="submit" class="btn-primary" :disabled="saving || duplicates.length > 0">
          {{ saving ? 'Menyimpan...' : 'Simpan Company' }}
        </button>
      </div>
    </form>
  </BaseModal>
</template>
