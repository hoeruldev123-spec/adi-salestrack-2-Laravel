<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { LogIn, Mail, BarChart3, TrendingUp, ShieldCheck } from 'lucide-vue-next'
import AuthBackground from '@/components/auth/AuthBackground.vue'
import AuthBrand from '@/components/auth/AuthBrand.vue'
import { recaptchaEnabled } from '@/utils/captchaPass'

const route = useRoute()

// Alamat email admin untuk pertanyaan akun: atur VITE_ADMIN_EMAIL di .env frontend.
const adminEmail = (import.meta.env.VITE_ADMIN_EMAIL as string | undefined)?.trim() || 'admin@salestrack.app'
const mailto = computed(
  () =>
    `mailto:${adminEmail}?subject=${encodeURIComponent('Informasi akun ADI SalesTrack')}` +
    `&body=${encodeURIComponent('Halo Admin,\n\nSaya ingin menanyakan terkait akun ADI SalesTrack saya.\n\nNama:\nEmail:\nKeperluan:\n')}`,
)

// Lanjutkan redirect (mis. dari halaman yang butuh login) ke langkah berikutnya.
const nextStep = computed(() => ({
  name: recaptchaEnabled ? 'verify' : 'login',
  query: route.query.redirect ? { redirect: route.query.redirect } : {},
}))

const features = [
  { icon: BarChart3, title: 'Analitik Penjualan', text: 'Pantau pipeline, opportunity, dan transaksi secara real-time.' },
  { icon: TrendingUp, title: 'Forecast Pendapatan', text: 'Proyeksi pendapatan dengan simulasi Monte Carlo.' },
  { icon: ShieldCheck, title: 'Akses Berbasis Peran', text: 'Data aman sesuai peran: Admin, Sales, Manager, Management.' },
]
</script>

<template>
  <AuthBackground :side-gradient="false">
    <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-4 py-6 sm:px-8">
      <header class="flex items-center justify-between">
        <AuthBrand />
        <RouterLink
          :to="nextStep"
          class="hidden rounded-lg bg-white/15 px-4 py-2 text-sm font-medium text-white ring-1 ring-white/30 backdrop-blur-sm transition hover:bg-white/25 sm:inline-flex"
        >
          Masuk
        </RouterLink>
      </header>

      <main class="flex flex-1 items-end py-8 sm:items-center sm:py-10">
        <div
          class="w-full max-w-xl rounded-2xl border border-white/60 bg-white/85 p-6 shadow-2xl shadow-slate-900/30 backdrop-blur-md sm:p-10"
        >
          <span class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700 ring-1 ring-primary-100">
            Aplikasi Internal · All Data International
          </span>
          <h1 class="mt-4 text-2xl font-bold leading-tight text-slate-900 sm:text-4xl">
            Sales Management, Analytics &amp; Revenue Forecasting
          </h1>
          <p class="mt-3 text-base text-slate-600">
            ADI SalesTrack membantu tim penjualan mengelola opportunity dan transaksi, menganalisis kinerja, serta
            memprediksi pendapatan dalam satu platform.
          </p>

          <ul class="mt-6 hidden gap-4 sm:grid sm:grid-cols-3">
            <li v-for="f in features" :key="f.title" class="rounded-xl border border-slate-200/80 bg-white/70 p-4">
              <component :is="f.icon" class="h-5 w-5 text-primary-600" />
              <p class="mt-2 text-sm font-semibold text-slate-900">{{ f.title }}</p>
              <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ f.text }}</p>
            </li>
          </ul>

          <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <RouterLink :to="nextStep" class="btn-primary !px-6 !py-2.5 shadow-lg shadow-primary-600/30">
              <LogIn class="h-4 w-4" />
              Login
            </RouterLink>
            <a :href="mailto" class="btn-secondary !px-6 !py-2.5">
              <Mail class="h-4 w-4" />
              Hubungi Admin
            </a>
          </div>
          <p class="mt-3 text-xs text-slate-500">
            Belum punya akun atau lupa password? Hubungi admin di
            <a :href="mailto" class="font-medium text-primary-600 hover:underline">{{ adminEmail }}</a>.
          </p>
        </div>
      </main>

      <footer class="text-center text-xs text-white/80 [text-shadow:0_1px_6px_rgb(0_0_0/0.5)] sm:text-left">
        © {{ new Date().getFullYear() }} ADI SalesTrack · Internal Application
      </footer>
    </div>
  </AuthBackground>
</template>
