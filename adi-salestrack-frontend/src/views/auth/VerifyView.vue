<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, ShieldCheck } from 'lucide-vue-next'
import type { AxiosError } from 'axios'
import AuthBackground from '@/components/auth/AuthBackground.vue'
import AuthBrand from '@/components/auth/AuthBrand.vue'
import RecaptchaWidget from '@/components/common/RecaptchaWidget.vue'
import { authApi } from '@/api/auth'
import { saveCaptchaPass } from '@/utils/captchaPass'

const route = useRoute()
const router = useRouter()

const recaptcha = ref<InstanceType<typeof RecaptchaWidget> | null>(null)
const loading = ref(false)
const error = ref((route.query.reason === 'expired' && 'Verifikasi keamanan sudah kedaluwarsa. Silakan verifikasi ulang.') || '')

async function onVerify(token: string) {
  loading.value = true
  error.value = ''
  try {
    const res = await authApi.verifyCaptcha(token)
    saveCaptchaPass(res.captcha_pass, res.expires_at)
    router.replace({ name: 'login', query: route.query.redirect ? { redirect: route.query.redirect } : {} })
  } catch (e) {
    const err = e as AxiosError<{ message?: string; errors?: Record<string, string[]> }>
    const data = err.response?.data
    error.value = data?.errors
      ? Object.values(data.errors).flat().join(', ')
      : data?.message || 'Verifikasi gagal. Silakan coba lagi.'
    // Token reCAPTCHA hanya sekali pakai.
    recaptcha.value?.reset()
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthBackground :side-gradient="false">
    <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-3 py-6 sm:px-8">
      <header><AuthBrand /></header>

      <main class="flex flex-1 items-center justify-center py-10">
        <div
          class="w-full max-w-sm rounded-2xl border border-white/60 bg-white/85 p-5 text-center shadow-2xl shadow-slate-900/30 backdrop-blur-md sm:p-8"
        >
          <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-primary-50 ring-1 ring-primary-100">
            <ShieldCheck class="h-6 w-6 text-primary-600" />
          </span>
          <h1 class="mt-4 text-xl font-semibold text-slate-900">Verifikasi Keamanan</h1>
          <p class="mt-1 text-sm text-slate-500">Centang kotak di bawah untuk melanjutkan ke halaman login.</p>

          <div v-if="error" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-left text-sm text-red-600" role="alert">
            {{ error }}
          </div>

          <div class="mt-6 flex min-h-[78px] justify-center overflow-hidden">
            <RecaptchaWidget
              ref="recaptcha"
              theme="light"
              @verify="onVerify"
              @expire="error = 'Verifikasi kedaluwarsa, silakan centang ulang.'"
            />
          </div>

          <p v-if="loading" class="mt-4 text-sm text-primary-600">Memverifikasi...</p>

          <RouterLink to="/welcome" class="mt-6 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700">
            <ArrowLeft class="h-4 w-4" />
            Kembali ke beranda
          </RouterLink>
        </div>
      </main>
    </div>
  </AuthBackground>
</template>
