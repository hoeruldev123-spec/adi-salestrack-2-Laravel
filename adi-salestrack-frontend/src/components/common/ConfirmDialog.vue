<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()

const cancelBtn = ref<HTMLButtonElement | null>(null)
const confirmBtn = ref<HTMLButtonElement | null>(null)
const nudging = ref(false)
let lastFocused: HTMLElement | null = null

const tone = computed(() => {
  switch (ui.confirm.variant) {
    case 'delete':
      return { ring: 'bg-red-400/30', bubble: 'bg-red-50 text-red-600 ring-red-100', glow: 'from-red-500/15' }
    case 'logout':
      return { ring: 'bg-amber-400/30', bubble: 'bg-amber-50 text-amber-600 ring-amber-100', glow: 'from-amber-500/15' }
    case 'warning':
      return { ring: 'bg-orange-400/30', bubble: 'bg-orange-50 text-orange-600 ring-orange-100', glow: 'from-orange-500/15' }
    default:
      return { ring: 'bg-primary-400/30', bubble: 'bg-primary-50 text-primary-600 ring-primary-100', glow: 'from-primary-500/15' }
  }
})

watch(
  () => ui.confirm.open,
  async (open) => {
    if (open) {
      lastFocused = document.activeElement as HTMLElement | null
      await nextTick()
      // Aksi berbahaya: fokus default ke "Batal" agar Enter tidak langsung menghapus.
      ;(ui.confirm.danger ? cancelBtn.value : confirmBtn.value)?.focus()
    } else {
      lastFocused?.focus?.()
      lastFocused = null
    }
  },
)

function onKeydown(e: KeyboardEvent) {
  if (!ui.confirm.open) return
  if (e.key === 'Escape') {
    ui.closeConfirm(false)
    return
  }
  if (e.key === 'Tab' && cancelBtn.value && confirmBtn.value) {
    // Focus trap sederhana di antara dua tombol.
    const first = cancelBtn.value
    const last = confirmBtn.value
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault()
      last.focus()
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault()
      first.focus()
    }
  }
}

function onBackdrop() {
  ui.closeConfirm(false)
}

function onConfirm() {
  nudging.value = true
  ui.closeConfirm(true)
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <Transition name="cd" :duration="{ enter: 450, leave: 220 }" @after-leave="nudging = false">
      <div
        v-if="ui.confirm.open"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[3px]"
        @click.self="onBackdrop"
      >
          <div
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="confirm-title"
            aria-describedby="confirm-message"
            class="cd-panel relative w-full max-w-sm overflow-hidden rounded-2xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-900/5"
            :class="{ 'cd-confirmed': nudging }"
          >
            <!-- Cahaya lembut di atas -->
            <div class="pointer-events-none absolute inset-x-0 top-0 h-28 bg-gradient-to-b to-transparent" :class="tone.glow" />

            <!-- Ikon beranimasi -->
            <div class="relative mx-auto mb-4 flex h-16 w-16 items-center justify-center">
              <span class="cd-ripple absolute inset-0 rounded-full" :class="tone.ring" />
              <span class="cd-ripple cd-ripple-2 absolute inset-0 rounded-full" :class="tone.ring" />
              <div class="cd-icon relative flex h-16 w-16 items-center justify-center rounded-full ring-8" :class="tone.bubble">
                <!-- Tong sampah: tutup bergoyang -->
                <svg v-if="ui.confirm.variant === 'delete'" viewBox="0 0 24 24" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <g class="cd-lid">
                    <path d="M3 6h18" />
                    <path d="M8 6V4.5A1.5 1.5 0 0 1 9.5 3h5A1.5 1.5 0 0 1 16 4.5V6" />
                  </g>
                  <path d="M5.5 6l1 13a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2l1-13" />
                  <path d="M10 11v6M14 11v6" />
                </svg>
                <!-- Logout: panah keluar dari pintu -->
                <svg v-else-if="ui.confirm.variant === 'logout'" viewBox="0 0 24 24" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                  <g class="cd-exit">
                    <path d="M16 17l5-5-5-5" />
                    <path d="M21 12H9" />
                  </g>
                </svg>
                <!-- Peringatan -->
                <svg v-else-if="ui.confirm.variant === 'warning'" viewBox="0 0 24 24" class="cd-wobble h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" />
                  <path d="M12 9v4" />
                  <path d="M12 17h.01" />
                </svg>
                <!-- Pertanyaan -->
                <svg v-else viewBox="0 0 24 24" class="cd-wobble h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10" />
                  <path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3" />
                  <path d="M12 17h.01" />
                </svg>
              </div>
            </div>

            <h3 id="confirm-title" class="cd-rise relative text-lg font-semibold text-slate-900">{{ ui.confirm.title }}</h3>
            <p id="confirm-message" class="cd-rise cd-rise-2 relative mt-1.5 text-sm leading-relaxed text-slate-600">
              {{ ui.confirm.message }}
            </p>
            <p v-if="ui.confirm.variant === 'delete'" class="cd-rise cd-rise-2 relative mt-2 text-xs text-slate-400">
              Tindakan ini tidak dapat dibatalkan.
            </p>

            <div class="cd-rise cd-rise-3 relative mt-6 grid grid-cols-2 gap-2.5">
              <button ref="cancelBtn" class="btn-secondary cd-btn" @click="ui.closeConfirm(false)">Batal</button>
              <button
                ref="confirmBtn"
                class="cd-btn"
                :class="ui.confirm.danger ? 'btn-danger' : 'btn-primary'"
                @click="onConfirm"
              >
                {{ ui.confirm.confirmLabel }}
              </button>
            </div>
          </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.cd-enter-active,
.cd-leave-active {
  transition: opacity 0.22s ease;
}
.cd-enter-from,
.cd-leave-to {
  opacity: 0;
}
.cd-enter-active .cd-panel {
  transition:
    transform 0.45s cubic-bezier(0.34, 1.56, 0.64, 1),
    opacity 0.2s ease;
}
.cd-leave-active .cd-panel {
  transition:
    transform 0.2s ease-in,
    opacity 0.2s ease-in;
}
.cd-enter-from .cd-panel {
  opacity: 0;
  transform: translateY(16px) scale(0.88);
}
.cd-leave-to .cd-panel {
  opacity: 0;
  transform: scale(0.94);
}
/* Setelah dikonfirmasi: panel "tertarik" sedikit ke bawah sebelum hilang */
.cd-leave-to .cd-panel.cd-confirmed {
  transform: translateY(12px) scale(0.9);
}

.cd-icon {
  animation: cd-pop 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) both 0.05s;
}
.cd-ripple {
  animation: cd-ripple 2.2s ease-out infinite 0.4s;
}
.cd-ripple-2 {
  animation-delay: 1.5s;
}
.cd-lid {
  transform-box: fill-box;
  transform-origin: 15% 100%;
  animation: cd-lid 2.4s ease-in-out infinite 0.5s;
}
.cd-exit {
  animation: cd-exit 1.6s ease-in-out infinite 0.5s;
}
.cd-wobble {
  transform-origin: 50% 60%;
  animation: cd-wobble 2.4s ease-in-out infinite 0.5s;
}
.cd-rise {
  animation: cd-rise 0.4s ease-out both 0.1s;
}
.cd-rise-2 {
  animation-delay: 0.16s;
}
.cd-rise-3 {
  animation-delay: 0.22s;
}
.cd-btn {
  transition:
    transform 0.15s ease,
    box-shadow 0.15s ease,
    background-color 0.15s ease;
}
.cd-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 16px -6px rgb(15 23 42 / 0.25);
}
.cd-btn:active {
  transform: translateY(0) scale(0.97);
}

@keyframes cd-pop {
  from {
    transform: scale(0.3) rotate(-12deg);
    opacity: 0;
  }
  to {
    transform: scale(1) rotate(0);
    opacity: 1;
  }
}
@keyframes cd-ripple {
  0% {
    transform: scale(1);
    opacity: 0.7;
  }
  100% {
    transform: scale(1.9);
    opacity: 0;
  }
}
@keyframes cd-lid {
  0%,
  55%,
  100% {
    transform: rotate(0) translateY(0);
  }
  65% {
    transform: rotate(-22deg) translateY(-1px);
  }
  75% {
    transform: rotate(-14deg) translateY(-1px);
  }
  85% {
    transform: rotate(-20deg) translateY(-1px);
  }
}
@keyframes cd-exit {
  0%,
  100% {
    transform: translateX(0);
    opacity: 1;
  }
  45% {
    transform: translateX(3px);
    opacity: 1;
  }
  50% {
    transform: translateX(4px);
    opacity: 0;
  }
  51% {
    transform: translateX(-3px);
    opacity: 0;
  }
  70% {
    transform: translateX(0);
    opacity: 1;
  }
}
@keyframes cd-wobble {
  0%,
  60%,
  100% {
    transform: rotate(0);
  }
  68% {
    transform: rotate(-8deg);
  }
  76% {
    transform: rotate(6deg);
  }
  84% {
    transform: rotate(-3deg);
  }
}
@keyframes cd-rise {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .cd-icon,
  .cd-ripple,
  .cd-lid,
  .cd-exit,
  .cd-wobble,
  .cd-rise {
    animation: none;
  }
  .cd-ripple {
    display: none;
  }
  .cd-enter-from .cd-panel,
  .cd-leave-to .cd-panel,
  .cd-leave-to .cd-panel.cd-confirmed {
    transform: none;
  }
}
</style>
