<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { LogIn, Mail, Lock, Eye, EyeOff, TrendingUp, BarChart3, ShieldCheck } from 'lucide-vue-next'
import type { AxiosError } from 'axios'
import RecaptchaWidget from '@/components/common/RecaptchaWidget.vue'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const loading = ref(false)
const showPassword = ref(false)
const error = ref('')
// Set VITE_RECAPTCHA_ENABLED=false bila backend memakai RECAPTCHA_ENABLED=false.
const recaptchaEnabled = import.meta.env.VITE_RECAPTCHA_ENABLED !== 'false'
const recaptchaToken = ref('')
const recaptcha = ref<InstanceType<typeof RecaptchaWidget> | null>(null)

function resetRecaptcha() {
  recaptchaToken.value = ''
  recaptcha.value?.reset()
}

async function submit() {
  if (!email.value || !password.value) {
    error.value = 'Email dan password wajib diisi'
    return
  }
  if (recaptchaEnabled && !recaptchaToken.value) {
    error.value = 'Silakan centang "Saya bukan robot" terlebih dahulu'
    return
  }
  loading.value = true
  error.value = ''
  try {
    await auth.login(email.value, password.value, recaptchaEnabled ? recaptchaToken.value : undefined)
    ui.notify('success', `Selamat datang, ${auth.user?.name}!`)
    const redirect = route.query.redirect as string | undefined
    router.push(redirect || '/')
  } catch (e) {
    const err = e as AxiosError<{ message?: string; errors?: Record<string, string[]> }>
    const data = err.response?.data
    error.value = data?.errors
      ? Object.values(data.errors).flat().join(', ')
      : data?.message || 'Login gagal. Periksa kembali email dan password Anda'
    // Token reCAPTCHA hanya sekali pakai: minta pengguna mencentang ulang.
    resetRecaptcha()
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="relative min-h-screen overflow-hidden bg-slate-900">
    <!-- Background foto lobi + overlay tipis -->
    <div
      class="absolute inset-0 bg-cover bg-[position:55%_center]"
      style="background-image: url('/loby-all-data-international.jpeg')"
      aria-hidden="true"
    />
    <div class="absolute inset-0 bg-slate-900/20" aria-hidden="true" />
    <div
      class="absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-slate-950/70 via-slate-950/25 to-transparent lg:inset-y-0 lg:left-0 lg:right-auto lg:h-auto lg:w-3/5 lg:bg-gradient-to-r lg:from-slate-950/60 lg:via-slate-950/20"
      aria-hidden="true"
    />

    <div
      class="relative z-10 mx-auto flex min-h-screen w-full max-w-7xl flex-col justify-between gap-8 px-3 py-6 sm:px-8 lg:flex-row lg:items-center lg:gap-12 lg:px-12"
    >
      <!-- Sisi branding (di atas foto) -->
      <section class="flex flex-col text-white lg:min-h-[85vh] lg:max-w-lg lg:justify-between lg:py-6">
        <div class="flex items-center gap-3">
          <img src="/favicon.svg" alt="ADI SalesTrack" class="h-11 w-11 rounded-xl shadow-lg ring-1 ring-white/30" />
          <div class="leading-tight [text-shadow:0_1px_8px_rgb(0_0_0/0.45)]">
            <p class="text-base font-semibold">ADI SalesTrack 2.0</p>
            <p class="text-xs text-white/80">All Data International</p>
          </div>
        </div>

        <div class="hidden lg:block [text-shadow:0_2px_12px_rgb(0_0_0/0.45)]">
          <h1 class="text-4xl font-bold leading-tight xl:text-5xl">
            Kelola penjualan,<br />prediksi pendapatan.
          </h1>
          <p class="mt-4 max-w-md text-base text-white/85">
            Sales Management, Analytics &amp; Revenue Forecasting dalam satu platform terpadu.
          </p>
          <ul class="mt-8 space-y-3 text-sm text-white/90">
            <li class="flex items-center gap-3">
              <span class="grid h-8 w-8 place-items-center rounded-lg bg-white/15 backdrop-blur-sm ring-1 ring-white/25">
                <BarChart3 class="h-4 w-4" />
              </span>
              Pipeline &amp; analitik penjualan real-time
            </li>
            <li class="flex items-center gap-3">
              <span class="grid h-8 w-8 place-items-center rounded-lg bg-white/15 backdrop-blur-sm ring-1 ring-white/25">
                <TrendingUp class="h-4 w-4" />
              </span>
              Forecast pendapatan dengan simulasi Monte Carlo
            </li>
            <li class="flex items-center gap-3">
              <span class="grid h-8 w-8 place-items-center rounded-lg bg-white/15 backdrop-blur-sm ring-1 ring-white/25">
                <ShieldCheck class="h-4 w-4" />
              </span>
              Akses aman berbasis peran
            </li>
          </ul>
        </div>

        <p class="hidden text-xs text-white/70 lg:block">
          © {{ new Date().getFullYear() }} ADI SalesTrack · Internal Application
        </p>
      </section>

      <!-- Kartu form login -->
      <section class="w-full lg:max-w-md">
        <form
          class="rounded-2xl border border-white/60 bg-white/85 shadow-2xl shadow-slate-900/30 backdrop-blur-md sm:p-8 p-5"
          @submit.prevent="submit"
        >
          <div class="mb-6">
            <h2 class="text-2xl font-semibold text-slate-900">Selamat datang 👋</h2>
            <p class="mt-1 text-sm text-slate-500">Masuk ke akun Anda untuk melanjutkan.</p>
          </div>

          <div v-if="error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-600" role="alert">
            {{ error }}
          </div>

          <div class="mb-4">
            <label class="label" for="email">Email</label>
            <div class="relative">
              <Mail class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
              <input
                id="email"
                v-model="email"
                type="email"
                autocomplete="email"
                class="input !py-2.5 !pl-10"
                placeholder="nama@perusahaan.com"
              />
            </div>
          </div>

          <div class="mb-5">
            <label class="label" for="password">Password</label>
            <div class="relative">
              <Lock class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                class="input !py-2.5 !pl-10 !pr-10"
                placeholder="••••••••"
              />
              <button
                type="button"
                class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-slate-400 hover:text-slate-600 focus:outline-none focus:ring-2 focus:ring-primary-400"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                @click="showPassword = !showPassword"
              >
                <EyeOff v-if="showPassword" class="h-4 w-4" />
                <Eye v-else class="h-4 w-4" />
              </button>
            </div>
          </div>

          <div v-if="recaptchaEnabled" class="mb-6 flex justify-center overflow-hidden">
            <RecaptchaWidget
              ref="recaptcha"
              theme="light"
              @verify="(t) => (recaptchaToken = t)"
              @expire="recaptchaToken = ''"
              @error="recaptchaToken = ''"
            />
          </div>

          <div v-else class="mb-2" />

          <button type="submit" class="btn-primary w-full !py-2.5 shadow-lg shadow-primary-600/30" :disabled="loading">
            <LogIn class="h-4 w-4" />
            {{ loading ? 'Memproses...' : 'Masuk' }}
          </button>
        </form>

        <p class="mt-5 text-center text-xs text-white/80 [text-shadow:0_1px_6px_rgb(0_0_0/0.5)] lg:hidden">
          © {{ new Date().getFullYear() }} ADI SalesTrack · Internal Application
        </p>
      </section>
    </div>
  </div>
</template>
