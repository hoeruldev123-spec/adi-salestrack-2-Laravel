<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Briefcase, Camera, Check, ImageUp, KeyRound, Mail, MapPin, Phone, Sparkles, Trash2, UserRound } from 'lucide-vue-next'
import { profileApi } from '@/api/profile'
import { useAuthStore, type AuthUser } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { useFormat } from '@/composables/useFormat'
import { getApiErrorMessage, getFieldError } from '@/utils/form'
import { GENDER_OPTIONS, avatarOptions, avatarSrc, genderLabel, resolveAvatarFile } from '@/utils/avatar'
import { ACCEPTED_IMAGE_TYPES, MAX_SOURCE_MB, squareResize } from '@/utils/imageResize'
import BaseSelect from '@/components/common/BaseSelect.vue'
import UserAvatar from '@/components/common/UserAvatar.vue'

interface Performance {
  total_deals?: number
  won_deals?: number
  lost_deals?: number
  win_rate?: number
  total_revenue?: number
}

const auth = useAuthStore()
const router = useRouter()
const ui = useUiStore()
const { formatRupiahCompact, formatPercent, formatDate } = useFormat()

const loading = ref(true)
const saving = ref(false)
const savingPassword = ref(false)
const profile = ref<(AuthUser & { performance?: Performance; created_at?: string }) | null>(null)
const errors = reactive<Record<string, string>>({})
const pwErrors = reactive<Record<string, string>>({})

const form = reactive({
  name: '',
  email: '',
  gender: null as 'MALE' | 'FEMALE' | null,
  phone: '',
  position: '',
  address: '',
  bio: '',
  avatar: null as string | null,
})

const pw = reactive({ current_password: '', password: '', password_confirmation: '' })

const ROLE_LABEL: Record<string, string> = {
  ADMIN: 'Administrator',
  SALES: 'Sales',
  SALES_MANAGER: 'Sales Manager',
  MANAGEMENT: 'Management',
}
const roleLabel = computed(() => ROLE_LABEL[auth.roleName] ?? auth.roleName)
const isSales = computed(() => auth.roleName === 'SALES')

// Pratinjau memakai isian form (gender/foto) supaya perubahan langsung terlihat.
const previewUser = computed(() => ({
  id: profile.value?.id ?? auth.user?.id,
  name: form.name || auth.user?.name,
  role: auth.user?.role,
  gender: form.gender,
  avatar: form.avatar,
  avatar_upload: profile.value?.avatar_upload ?? null,
}))
const hasUpload = computed(() => !!profile.value?.avatar_upload)
const choices = computed(() => avatarOptions(auth.user?.role, form.gender))
const activeFile = computed(() => (hasUpload.value ? null : resolveAvatarFile(previewUser.value)))

// ---- Unggah foto dari perangkat ----
const fileInput = ref<HTMLInputElement | null>(null)
const uploading = ref(false)
const dragOver = ref(false)

function applyUser(u: AuthUser) {
  auth.setUser(u)
  profile.value = { ...(profile.value ?? {}), ...u } as typeof profile.value
}

async function handleFile(file?: File | null) {
  if (!file) return
  if (!ACCEPTED_IMAGE_TYPES.includes(file.type)) {
    ui.notify('error', 'Format foto harus JPG, PNG, atau WEBP.')
    return
  }
  if (file.size > MAX_SOURCE_MB * 1024 * 1024) {
    ui.notify('error', `Ukuran foto maksimal ${MAX_SOURCE_MB} MB.`)
    return
  }
  uploading.value = true
  try {
    const { blob, filename } = await squareResize(file)
    applyUser(await profileApi.uploadAvatar(blob, filename))
    ui.celebrate('update', 'Foto profil berhasil diunggah')
  } catch (e) {
    ui.notify('error', getFieldError(e, 'photo') ?? (e instanceof Error && !('response' in e) ? e.message : getApiErrorMessage(e)))
  } finally {
    uploading.value = false
    if (fileInput.value) fileInput.value.value = ''
  }
}

function onFileChange(e: Event) {
  handleFile((e.target as HTMLInputElement).files?.[0])
}

function onDrop(e: DragEvent) {
  dragOver.value = false
  handleFile(e.dataTransfer?.files?.[0])
}

async function removeUpload(ask = true): Promise<boolean> {
  if (ask) {
    const ok = await ui.askConfirmation({
      title: 'Hapus foto unggahan?',
      message: 'Foto profil akan kembali memakai foto bawaan sesuai role Anda.',
      confirmLabel: 'Ya, Hapus',
      danger: true,
      variant: 'delete',
    })
    if (!ok) return false
  }
  uploading.value = true
  try {
    applyUser(await profileApi.removeAvatar())
    return true
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
    return false
  } finally {
    uploading.value = false
  }
}

async function pickPreset(file: string) {
  if (hasUpload.value) {
    const ok = await ui.askConfirmation({
      title: 'Pakai foto bawaan?',
      message: 'Foto yang Anda unggah akan dihapus dan diganti foto bawaan ini.',
      confirmLabel: 'Ya, Ganti',
      variant: 'warning',
    })
    if (!ok || !(await removeUpload(false))) return
  }
  form.avatar = file
}

const bioLeft = computed(() => 1000 - (form.bio?.length ?? 0))

function fill(u: AuthUser) {
  Object.assign(form, {
    name: u.name ?? '',
    email: u.email ?? '',
    gender: u.gender ?? null,
    phone: u.phone ?? '',
    position: u.position ?? '',
    address: u.address ?? '',
    bio: u.bio ?? '',
    avatar: u.avatar ?? null,
  })
}

// Ada perubahan yang belum disimpan?
const isDirty = computed(() => {
  const p = profile.value
  if (!p) return false
  const norm = (v: unknown) => (v === null || v === undefined ? '' : String(v).trim())
  return (
    norm(form.name) !== norm(p.name) ||
    norm(form.email) !== norm(p.email) ||
    norm(form.gender) !== norm(p.gender) ||
    norm(form.phone) !== norm(p.phone) ||
    norm(form.position) !== norm(p.position) ||
    norm(form.address) !== norm(p.address) ||
    norm(form.bio) !== norm(p.bio) ||
    norm(form.avatar) !== norm(p.avatar)
  )
})

// Batal: buang perubahan yang belum disimpan lalu kembali ke halaman sebelumnya.
async function cancel() {
  if (isDirty.value) {
    const ok = await ui.askConfirmation({
      title: 'Batalkan perubahan?',
      message: 'Perubahan yang belum disimpan akan hilang.',
      confirmLabel: 'Ya, Batalkan',
      variant: 'warning',
    })
    if (!ok) return
  }
  if (profile.value) fill(profile.value)
  clear(errors)
  if (window.history.state?.back) router.back()
  else router.push({ name: 'dashboard' })
}

function clear(target: Record<string, string>) {
  Object.keys(target).forEach((k) => delete target[k])
}

function onGenderChange() {
  // Foto lama mungkin tidak cocok lagi dengan jenis kelamin baru.
  if (form.avatar && !choices.value.includes(form.avatar)) form.avatar = null
}

const nullIfBlank = (v: string) => (v.trim() === '' ? null : v.trim())

async function load() {
  loading.value = true
  try {
    const data = await profileApi.show()
    profile.value = data as typeof profile.value
    fill(data)
    auth.setUser(data)
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  clear(errors)
  try {
    const updated = await profileApi.update({
      name: form.name.trim(),
      email: form.email.trim(),
      gender: form.gender,
      phone: nullIfBlank(form.phone),
      position: nullIfBlank(form.position),
      address: nullIfBlank(form.address),
      bio: nullIfBlank(form.bio),
      avatar: form.avatar,
    })
    auth.setUser(updated)
    profile.value = { ...(profile.value ?? {}), ...updated } as typeof profile.value
    fill(updated)
    ui.celebrate('update', 'Profil berhasil diperbarui')
  } catch (e) {
    for (const f of ['name', 'email', 'gender', 'phone', 'position', 'address', 'bio', 'avatar']) {
      const msg = getFieldError(e, f)
      if (msg) errors[f] = msg
    }
    if (!Object.keys(errors).length) ui.notify('error', getApiErrorMessage(e))
  } finally {
    saving.value = false
  }
}

async function changePassword() {
  savingPassword.value = true
  clear(pwErrors)
  try {
    await profileApi.update({
      name: profile.value?.name ?? form.name,
      email: profile.value?.email ?? form.email,
      gender: profile.value?.gender ?? null,
      phone: profile.value?.phone ?? null,
      position: profile.value?.position ?? null,
      address: profile.value?.address ?? null,
      bio: profile.value?.bio ?? null,
      avatar: profile.value?.avatar ?? null,
      ...pw,
    })
    Object.assign(pw, { current_password: '', password: '', password_confirmation: '' })
    ui.celebrate('update', 'Password berhasil diganti. Sesi di perangkat lain telah dikeluarkan.')
  } catch (e) {
    for (const f of ['current_password', 'password']) {
      const msg = getFieldError(e, f)
      if (msg) pwErrors[f] = msg
    }
    if (!Object.keys(pwErrors).length) ui.notify('error', getApiErrorMessage(e))
  } finally {
    savingPassword.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="mx-auto max-w-6xl space-y-6">
    <!-- Header profil -->
    <div class="card overflow-hidden">
      <div class="h-24 bg-gradient-to-r from-primary-700 via-primary-600 to-sky-500 sm:h-28" />
      <div class="flex flex-col gap-4 px-5 pb-5 sm:flex-row sm:items-end sm:px-6">
        <div class="-mt-12 sm:-mt-14">
          <UserAvatar :user="previewUser" size="xl" ring class="ring-4" />
        </div>
        <div class="min-w-0 flex-1">
          <h2 class="truncate text-xl font-semibold text-slate-900">{{ form.name || auth.user?.name }}</h2>
          <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500">
            <span class="inline-flex items-center gap-1.5"><Briefcase class="h-4 w-4" />{{ form.position || roleLabel }}</span>
            <span class="inline-flex items-center gap-1.5"><Mail class="h-4 w-4" />{{ form.email }}</span>
            <span v-if="form.phone" class="inline-flex items-center gap-1.5"><Phone class="h-4 w-4" />{{ form.phone }}</span>
          </div>
        </div>
        <span class="inline-flex w-fit items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-primary-200">
          {{ roleLabel }}
        </span>
      </div>
    </div>

    <div v-if="loading" class="card p-10 text-center text-sm text-slate-500">Memuat profil...</div>

    <div v-else class="grid gap-6 lg:grid-cols-3">
      <!-- Kolom kiri: foto + ringkasan -->
      <div class="space-y-6">
        <div class="card">
          <div class="card-header">
            <h3 class="text-sm font-semibold text-slate-900">Foto Profil</h3>
          </div>
          <div class="space-y-4 p-5">
            <!-- Unggah dari perangkat -->
            <div
              class="flex items-center gap-4 rounded-xl border-2 border-dashed p-3 transition-colors"
              :class="dragOver ? 'border-primary-400 bg-primary-50' : 'border-slate-200'"
              @dragover.prevent="dragOver = true"
              @dragleave.prevent="dragOver = false"
              @drop.prevent="onDrop"
            >
              <div class="relative">
                <UserAvatar :user="previewUser" size="lg" />
                <span
                  v-if="uploading"
                  class="absolute inset-0 flex items-center justify-center rounded-full bg-slate-900/40"
                >
                  <span class="h-5 w-5 animate-spin rounded-full border-2 border-white border-t-transparent" />
                </span>
              </div>
              <div class="min-w-0 flex-1">
                <input
                  ref="fileInput"
                  type="file"
                  class="hidden"
                  accept="image/jpeg,image/png,image/webp"
                  @change="onFileChange"
                />
                <button type="button" class="btn-secondary btn-sm" :disabled="uploading" @click="fileInput?.click()">
                  <ImageUp class="h-4 w-4" /> {{ hasUpload ? 'Ganti foto' : 'Unggah foto' }}
                </button>
                <button
                  v-if="hasUpload"
                  type="button"
                  class="ml-1 inline-flex items-center gap-1 rounded-lg px-2 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"
                  :disabled="uploading"
                  @click="removeUpload()"
                >
                  <Trash2 class="h-3.5 w-3.5" /> Hapus
                </button>
                <p class="mt-1.5 text-[11px] leading-snug text-slate-500">
                  JPG, PNG, atau WEBP, maks. {{ MAX_SOURCE_MB }} MB. Foto otomatis dipotong persegi. Bisa juga seret foto ke sini.
                </p>
              </div>
            </div>

            <div>
              <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <Camera class="h-3.5 w-3.5" /> Atau pilih foto bawaan
              </p>
              <p v-if="isSales && !form.gender" class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-amber-200">
                Pilih <b>jenis kelamin</b> di form Informasi Pribadi agar foto bawaan Sales dapat dipilih.
              </p>
              <p v-else-if="!choices.length" class="text-xs text-slate-500">
                Belum ada foto bawaan untuk role {{ roleLabel }}.
              </p>
              <template v-else>
                <div class="grid grid-cols-4 gap-3 sm:grid-cols-5 lg:grid-cols-3 xl:grid-cols-4">
                  <button
                    v-for="file in choices"
                    :key="file"
                    type="button"
                    class="group relative aspect-square overflow-hidden rounded-full ring-2 ring-offset-2 transition"
                    :class="activeFile === file ? 'ring-primary-500' : 'ring-transparent hover:ring-slate-300'"
                    :aria-pressed="activeFile === file"
                    :aria-label="`Pilih foto ${file}`"
                    :disabled="uploading"
                    @click="pickPreset(file)"
                  >
                    <img :src="avatarSrc(file)" alt="" class="h-full w-full object-cover" loading="lazy" />
                    <span
                      v-if="activeFile === file"
                      class="absolute inset-0 flex items-center justify-center bg-primary-600/35"
                    >
                      <Check class="h-5 w-5 text-white drop-shadow" />
                    </span>
                  </button>
                </div>
                <p class="mt-2 text-[11px] text-slate-500">
                  {{ hasUpload ? 'Saat ini memakai foto unggahan.' : 'Setelah memilih, klik Simpan Profil.' }}
                </p>
                <button
                  v-if="!hasUpload && choices.length > 1 && form.avatar"
                  type="button"
                  class="mt-1 text-xs font-medium text-primary-600 hover:underline"
                  @click="form.avatar = null"
                >
                  Kembalikan ke pilihan otomatis
                </button>
              </template>
            </div>
          </div>
        </div>

        <div class="card p-5 text-sm">
          <h3 class="mb-3 text-sm font-semibold text-slate-900">Ringkasan Akun</h3>
          <dl class="space-y-2">
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Role</dt><dd class="font-medium text-slate-800">{{ roleLabel }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd class="font-medium text-emerald-700">{{ profile?.status === 'ACTIVE' ? 'Aktif' : profile?.status }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-slate-500">Jenis kelamin</dt><dd class="font-medium text-slate-800">{{ genderLabel(profile?.gender) }}</dd></div>
            <div v-if="profile?.created_at" class="flex justify-between gap-3"><dt class="text-slate-500">Bergabung</dt><dd class="font-medium text-slate-800">{{ formatDate(profile.created_at) }}</dd></div>
          </dl>
          <p class="mt-3 text-xs text-slate-400">Role dan status akun hanya dapat diubah oleh Admin.</p>
        </div>

        <div v-if="isSales && profile?.performance" class="card p-5">
          <h3 class="mb-3 text-sm font-semibold text-slate-900">Performa Saya</h3>
          <div class="grid grid-cols-2 gap-3">
            <div class="rounded-lg bg-slate-50 p-3">
              <p class="text-xs text-slate-500">Total Deal</p>
              <p class="text-lg font-semibold text-slate-900">{{ profile.performance.total_deals ?? 0 }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
              <p class="text-xs text-slate-500">Win Rate</p>
              <p class="text-lg font-semibold text-slate-900">{{ formatPercent(profile.performance.win_rate ?? 0) }}</p>
            </div>
            <div class="rounded-lg bg-emerald-50 p-3">
              <p class="text-xs text-emerald-700">Won</p>
              <p class="text-lg font-semibold text-emerald-800">{{ profile.performance.won_deals ?? 0 }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
              <p class="text-xs text-slate-500">Revenue</p>
              <p class="text-lg font-semibold text-slate-900">{{ formatRupiahCompact(profile.performance.total_revenue ?? 0) }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Kolom kanan: form -->
      <div class="space-y-6 lg:col-span-2">
        <form class="card" @submit.prevent="save">
          <div class="card-header">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><UserRound class="h-4 w-4 text-primary-600" /> Informasi Pribadi</h3>
          </div>
          <div class="grid gap-4 p-5 sm:grid-cols-2">
            <div>
              <label class="label" for="pf-name">Nama lengkap <span class="text-red-500">*</span></label>
              <input id="pf-name" v-model="form.name" class="input" :class="errors.name ? 'border-red-400' : ''" placeholder="Nama lengkap" />
              <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name }}</p>
            </div>
            <div>
              <label class="label" for="pf-email">Email <span class="text-red-500">*</span></label>
              <input id="pf-email" v-model="form.email" type="email" class="input" :class="errors.email ? 'border-red-400' : ''" placeholder="nama@perusahaan.com" />
              <p v-if="errors.email" class="mt-1 text-xs text-red-600">{{ errors.email }}</p>
            </div>
            <div>
              <label class="label">Jenis kelamin</label>
              <BaseSelect
                v-model="form.gender"
                :options="GENDER_OPTIONS"
                placeholder="Pilih jenis kelamin"
                :invalid="!!errors.gender"
                @change="onGenderChange"
              />
              <p v-if="errors.gender" class="mt-1 text-xs text-red-600">{{ errors.gender }}</p>
            </div>
            <div>
              <label class="label" for="pf-phone">Nomor telepon</label>
              <div class="relative">
                <Phone class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input id="pf-phone" v-model="form.phone" type="tel" inputmode="tel" class="input pl-9" :class="errors.phone ? 'border-red-400' : ''" placeholder="08xx-xxxx-xxxx" />
              </div>
              <p v-if="errors.phone" class="mt-1 text-xs text-red-600">{{ errors.phone }}</p>
            </div>
            <div class="sm:col-span-2">
              <label class="label" for="pf-position">Jabatan</label>
              <div class="relative">
                <Briefcase class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input id="pf-position" v-model="form.position" class="input pl-9" :class="errors.position ? 'border-red-400' : ''" placeholder="mis. Account Executive" maxlength="100" />
              </div>
              <p v-if="errors.position" class="mt-1 text-xs text-red-600">{{ errors.position }}</p>
            </div>
            <div class="sm:col-span-2">
              <label class="label" for="pf-address">Alamat</label>
              <div class="relative">
                <MapPin class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                <textarea id="pf-address" v-model="form.address" class="input pl-9" rows="2" maxlength="500" placeholder="Alamat kantor atau domisili" />
              </div>
              <p v-if="errors.address" class="mt-1 text-xs text-red-600">{{ errors.address }}</p>
            </div>
            <div class="sm:col-span-2">
              <label class="label" for="pf-bio">Tentang saya</label>
              <div class="relative">
                <Sparkles class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                <textarea id="pf-bio" v-model="form.bio" class="input pl-9" rows="3" maxlength="1000" placeholder="Ceritakan singkat keahlian atau fokus kerja Anda" />
              </div>
              <div class="mt-1 flex justify-between text-xs">
                <span class="text-red-600">{{ errors.bio }}</span>
                <span class="text-slate-400">{{ bioLeft }} karakter tersisa</span>
              </div>
            </div>
          </div>
          <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
            <span v-if="isDirty" class="mr-auto self-center text-xs text-amber-600">Ada perubahan yang belum disimpan</span>
            <button type="button" class="btn-secondary" :disabled="saving" @click="cancel">Batal</button>
            <button type="submit" class="btn-primary" :disabled="saving || !isDirty">{{ saving ? 'Menyimpan...' : 'Simpan Profil' }}</button>
          </div>
        </form>

        <form class="card" autocomplete="off" @submit.prevent="changePassword">
          <div class="card-header">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><KeyRound class="h-4 w-4 text-primary-600" /> Ganti Password</h3>
          </div>
          <div class="grid gap-4 p-5 sm:grid-cols-3">
            <div>
              <label class="label" for="pw-current">Password lama</label>
              <input id="pw-current" v-model="pw.current_password" type="password" autocomplete="current-password" class="input" :class="pwErrors.current_password ? 'border-red-400' : ''" />
              <p v-if="pwErrors.current_password" class="mt-1 text-xs text-red-600">{{ pwErrors.current_password }}</p>
            </div>
            <div>
              <label class="label" for="pw-new">Password baru</label>
              <input id="pw-new" v-model="pw.password" type="password" autocomplete="new-password" class="input" :class="pwErrors.password ? 'border-red-400' : ''" placeholder="Minimal 8 karakter" />
              <p v-if="pwErrors.password" class="mt-1 text-xs text-red-600">{{ pwErrors.password }}</p>
            </div>
            <div>
              <label class="label" for="pw-confirm">Konfirmasi password baru</label>
              <input id="pw-confirm" v-model="pw.password_confirmation" type="password" autocomplete="new-password" class="input" />
            </div>
          </div>
          <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4">
            <p class="text-xs text-slate-500">Setelah password diganti, sesi login di perangkat lain akan dikeluarkan.</p>
            <button type="submit" class="btn-primary shrink-0" :disabled="savingPassword || !pw.current_password || !pw.password">
              {{ savingPassword ? 'Menyimpan...' : 'Ganti Password' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
