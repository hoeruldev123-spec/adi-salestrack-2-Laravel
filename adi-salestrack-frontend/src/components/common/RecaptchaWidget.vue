<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'

/**
 * Google reCAPTCHA v2 ("I'm not a robot" checkbox).
 * Site key dibaca dari VITE_RECAPTCHA_SITE_KEY; bila kosong memakai TEST KEY resmi Google.
 */
interface GreCaptcha {
  render: (el: HTMLElement, params: Record<string, unknown>) => number
  reset: (id?: number) => void
}

declare global {
  interface Window {
    grecaptcha?: GreCaptcha
    __onRecaptchaLoad?: () => void
  }
}

const GOOGLE_TEST_SITE_KEY = '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI'
const SCRIPT_ID = 'google-recaptcha-script'

const props = withDefaults(defineProps<{ theme?: 'light' | 'dark' }>(), { theme: 'light' })
const emit = defineEmits<{ (e: 'verify', token: string): void; (e: 'expire'): void; (e: 'error'): void }>()

const container = ref<HTMLElement | null>(null)
const loadError = ref(false)
let widgetId: number | null = null

const siteKey = (import.meta.env.VITE_RECAPTCHA_SITE_KEY as string | undefined) || GOOGLE_TEST_SITE_KEY

let loader: Promise<GreCaptcha> | null = null
function loadScript(): Promise<GreCaptcha> {
  if (window.grecaptcha?.render) return Promise.resolve(window.grecaptcha)
  if (loader) return loader
  loader = new Promise((resolve, reject) => {
    window.__onRecaptchaLoad = () => resolve(window.grecaptcha as GreCaptcha)
    if (document.getElementById(SCRIPT_ID)) return
    const script = document.createElement('script')
    script.id = SCRIPT_ID
    script.src = 'https://www.google.com/recaptcha/api.js?onload=__onRecaptchaLoad&render=explicit&hl=id'
    script.async = true
    script.defer = true
    script.onerror = () => {
      loader = null
      script.remove()
      reject(new Error('Gagal memuat reCAPTCHA'))
    }
    document.head.appendChild(script)
  })
  return loader
}

onMounted(async () => {
  try {
    const grecaptcha = await loadScript()
    if (!container.value) return
    widgetId = grecaptcha.render(container.value, {
      sitekey: siteKey,
      theme: props.theme,
      callback: (token: string) => emit('verify', token),
      'expired-callback': () => emit('expire'),
      'error-callback': () => emit('error'),
    })
  } catch {
    loadError.value = true
    emit('error')
  }
})

onBeforeUnmount(() => {
  widgetId = null
})

function reset() {
  if (widgetId !== null) window.grecaptcha?.reset(widgetId)
}

defineExpose({ reset })
</script>

<template>
  <div>
    <div ref="container" />
    <p v-if="loadError" class="mt-2 text-xs text-red-400">
      reCAPTCHA gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.
    </p>
  </div>
</template>
