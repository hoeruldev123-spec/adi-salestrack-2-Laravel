<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { CheckCircle2, Info, X, XCircle } from 'lucide-vue-next'
import type { Toast } from '@/stores/ui'

const props = defineProps<{ toast: Toast }>()
const emit = defineEmits<{ dismiss: [] }>()

const meta = computed(
  () =>
    ({
      success: { icon: CheckCircle2, title: 'Berhasil', accent: 'bg-emerald-500', bubble: 'bg-emerald-50 text-emerald-600', bar: 'bg-emerald-500' },
      error: { icon: XCircle, title: 'Gagal', accent: 'bg-red-500', bubble: 'bg-red-50 text-red-600', bar: 'bg-red-500' },
      info: { icon: Info, title: 'Info', accent: 'bg-primary-500', bubble: 'bg-primary-50 text-primary-600', bar: 'bg-primary-500' },
    })[props.toast.type],
)

// Timer yang bisa di-pause saat kursor di atas toast.
const paused = ref(false)
let remaining = props.toast.duration
let startedAt = 0
let timer: ReturnType<typeof setTimeout> | null = null

function start() {
  startedAt = Date.now()
  timer = setTimeout(() => emit('dismiss'), remaining)
}
function pause() {
  if (!timer) return
  clearTimeout(timer)
  timer = null
  remaining -= Date.now() - startedAt
  paused.value = true
}
function resume() {
  if (timer) return
  paused.value = false
  start()
}

onMounted(start)
onBeforeUnmount(() => timer && clearTimeout(timer))
</script>

<template>
  <div
    class="toast pointer-events-auto relative flex w-full items-start gap-3 overflow-hidden rounded-xl border border-slate-200/80 bg-white/95 py-3 pl-4 pr-3 shadow-lg shadow-slate-900/10 backdrop-blur"
    :class="{ 'toast-error': toast.type === 'error' }"
    :role="toast.type === 'error' ? 'alert' : 'status'"
    @mouseenter="pause"
    @mouseleave="resume"
    @focusin="pause"
    @focusout="resume"
  >
    <span class="absolute inset-y-0 left-0 w-1" :class="meta.accent" />
    <span class="toast-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-full" :class="meta.bubble">
      <component :is="meta.icon" class="h-[18px] w-[18px]" />
    </span>
    <div class="min-w-0 flex-1 pt-0.5">
      <p class="text-sm font-semibold text-slate-900">{{ meta.title }}</p>
      <p class="mt-0.5 break-words text-sm text-slate-600">{{ toast.message }}</p>
    </div>
    <button
      class="rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
      aria-label="Tutup notifikasi"
      @click="emit('dismiss')"
    >
      <X class="h-4 w-4" />
    </button>
    <span
      class="toast-bar absolute bottom-0 left-0 h-0.5 w-full origin-left opacity-70"
      :class="meta.bar"
      :style="{ animationDuration: `${toast.duration}ms`, animationPlayState: paused ? 'paused' : 'running' }"
    />
  </div>
</template>

<style scoped>
.toast-icon {
  animation: toast-pop 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both 0.12s;
}
.toast-error {
  animation: toast-shake 0.45s ease-in-out 0.3s;
}
.toast-bar {
  animation-name: toast-bar;
  animation-timing-function: linear;
  animation-fill-mode: forwards;
}
@keyframes toast-pop {
  from {
    transform: scale(0.2) rotate(-25deg);
    opacity: 0;
  }
  to {
    transform: scale(1) rotate(0);
    opacity: 1;
  }
}
@keyframes toast-shake {
  0%,
  100% {
    transform: translateX(0);
  }
  20% {
    transform: translateX(-6px);
  }
  40% {
    transform: translateX(5px);
  }
  60% {
    transform: translateX(-3px);
  }
  80% {
    transform: translateX(2px);
  }
}
@keyframes toast-bar {
  from {
    transform: scaleX(1);
  }
  to {
    transform: scaleX(0);
  }
}
@media (prefers-reduced-motion: reduce) {
  .toast-icon,
  .toast-error {
    animation: none;
  }
}
</style>
