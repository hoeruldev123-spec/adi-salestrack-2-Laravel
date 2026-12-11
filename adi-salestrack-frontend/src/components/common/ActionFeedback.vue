<script setup lang="ts">
import { computed } from 'vue'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
const fb = computed(() => ui.feedback)

const tone = computed(() => {
  switch (fb.value?.kind) {
    case 'delete':
    case 'error':
      return 'text-red-500'
    case 'logout':
      return 'text-amber-500'
    case 'update':
      return 'text-primary-500'
    default:
      return 'text-emerald-500'
  }
})

// Partikel confetti untuk create/success: arah & warna tetap agar deterministik.
const confetti = [
  { x: -46, y: -38, c: '#10b981', r: 20 },
  { x: 44, y: -42, c: '#6366f1', r: -30 },
  { x: -54, y: 6, c: '#f59e0b', r: 45 },
  { x: 56, y: 2, c: '#ec4899', r: -15 },
  { x: -34, y: 44, c: '#6366f1', r: 60 },
  { x: 36, y: 46, c: '#10b981', r: -50 },
  { x: 0, y: -56, c: '#f59e0b', r: 10 },
  { x: -8, y: 56, c: '#ec4899', r: 35 },
]
// Debu kecil yang keluar dari tong sampah setelah tutup menutup.
const dust = [
  { x: -22, y: -10 },
  { x: -10, y: -18 },
  { x: 10, y: -18 },
  { x: 22, y: -10 },
]
</script>

<template>
  <Teleport to="body">
    <Transition name="fb" :duration="{ enter: 500, leave: 260 }">
      <div
        v-if="fb"
        :key="fb.id"
        class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/25 p-4 backdrop-blur-[2px]"
        role="status"
        aria-live="polite"
        @click="ui.dismissFeedback()"
      >
        <div
          class="fb-card relative w-full max-w-xs overflow-hidden rounded-3xl bg-white px-6 pb-6 pt-5 text-center shadow-2xl ring-1 ring-slate-900/5"
          :class="{ 'fb-shake': fb.kind === 'error' }"
        >
          <div class="relative mx-auto h-32 w-32" :class="tone">
            <!-- ========== DELETE: dokumen terbang masuk ke tong sampah ========== -->
            <svg v-if="fb.kind === 'delete'" viewBox="0 0 120 120" class="h-full w-full overflow-visible" fill="none">
              <ellipse cx="60" cy="108" rx="30" ry="4" class="fill-slate-200" />
              <!-- dokumen (digambar sebelum badan tong agar "masuk" ke dalamnya) -->
              <g class="fb-doc">
                <rect x="49" y="6" width="22" height="28" rx="3" class="fill-white stroke-slate-400" stroke-width="2" />
                <path d="M54 14h12M54 19h12M54 24h8" class="stroke-slate-300" stroke-width="2" stroke-linecap="round" />
              </g>
              <g class="fb-bin">
                <path d="M38 58h44l-4 44a6 6 0 0 1-6 5H48a6 6 0 0 1-6-5z" class="fill-red-50" stroke="currentColor" stroke-width="3" stroke-linejoin="round" />
                <path d="M52 68v28M60 68v28M68 68v28" stroke="currentColor" stroke-width="3" stroke-linecap="round" opacity=".55" />
              </g>
              <g class="fb-lid">
                <rect x="33" y="50" width="54" height="7" rx="3.5" class="fill-red-100" stroke="currentColor" stroke-width="3" />
                <path d="M52 50v-4a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v4" stroke="currentColor" stroke-width="3" />
              </g>
              <g transform="translate(60 52)">
                <circle v-for="(d, i) in dust" :key="i" class="fb-dust fill-slate-300" r="3" :style="{ '--dx': `${d.x}px`, '--dy': `${d.y}px` }" />
              </g>
              <g class="fb-badge">
                <circle cx="92" cy="92" r="13" class="fill-emerald-500" />
                <path d="M86 92l4 4 8-8" class="fb-badge-check stroke-white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
              </g>
            </svg>

            <!-- ========== CREATE / SUCCESS: lingkaran + centang + confetti ========== -->
            <svg v-else-if="fb.kind === 'create' || fb.kind === 'success'" viewBox="0 0 120 120" class="h-full w-full overflow-visible" fill="none">
              <g transform="translate(60 60)">
                <rect
                  v-for="(c, i) in confetti"
                  :key="i"
                  class="fb-confetti"
                  x="-3"
                  y="-5"
                  width="6"
                  height="10"
                  rx="1.5"
                  :fill="c.c"
                  :style="{ '--dx': `${c.x}px`, '--dy': `${c.y}px`, '--rot': `${c.r * 6}deg` }"
                />
              </g>
              <circle cx="60" cy="60" r="34" class="fb-fill fill-emerald-50" />
              <circle cx="60" cy="60" r="34" class="fb-ring" stroke="currentColor" stroke-width="5" stroke-linecap="round" pathLength="100" />
              <path d="M45 61l10 10 21-22" class="fb-check" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" pathLength="100" />
            </svg>

            <!-- ========== UPDATE: panah berputar lalu centang ========== -->
            <svg v-else-if="fb.kind === 'update'" viewBox="0 0 120 120" class="h-full w-full overflow-visible" fill="none">
              <circle cx="60" cy="60" r="38" class="fb-fill fill-primary-50" />
              <g class="fb-spin" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M88 52a29 29 0 0 0-50-14l-6 6" />
                <path d="M30 32v12h12" />
                <path d="M32 68a29 29 0 0 0 50 14l6-6" />
                <path d="M90 88V76H78" />
              </g>
              <path d="M46 61l9 9 19-20" class="fb-check fb-check-late" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" pathLength="100" />
            </svg>

            <!-- ========== LOGOUT: pintu terbuka, panah keluar, tangan melambai ========== -->
            <svg v-else-if="fb.kind === 'logout'" viewBox="0 0 120 120" class="h-full w-full overflow-visible" fill="none">
              <circle cx="60" cy="60" r="42" class="fb-fill fill-amber-50" />
              <rect x="34" y="28" width="34" height="64" rx="4" class="stroke-slate-400" stroke-width="4" />
              <g class="fb-door">
                <path d="M36 30l22 6v58l-22-4z" class="fill-amber-100" stroke="currentColor" stroke-width="4" stroke-linejoin="round" />
                <circle cx="52" cy="64" r="2.5" fill="currentColor" />
              </g>
              <g class="fb-arrow" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M62 60h28" />
                <path d="M80 50l10 10-10 10" />
              </g>
            </svg>

            <!-- ========== ERROR: X tergambar ========== -->
            <svg v-else viewBox="0 0 120 120" class="h-full w-full overflow-visible" fill="none">
              <circle cx="60" cy="60" r="34" class="fb-fill fill-red-50" />
              <circle cx="60" cy="60" r="34" class="fb-ring" stroke="currentColor" stroke-width="5" pathLength="100" />
              <path d="M48 48l24 24" class="fb-check" stroke="currentColor" stroke-width="6" stroke-linecap="round" pathLength="100" />
              <path d="M72 48L48 72" class="fb-check fb-check-late2" stroke="currentColor" stroke-width="6" stroke-linecap="round" pathLength="100" />
            </svg>
          </div>

          <h3 class="fb-rise mt-2 text-lg font-semibold text-slate-900">{{ fb.title }}</h3>
          <p class="fb-rise fb-rise-2 mt-1 text-sm text-slate-600">{{ fb.message }}</p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
/* ---------- masuk / keluar ---------- */
.fb-enter-active,
.fb-leave-active {
  transition: opacity 0.25s ease;
}
.fb-enter-from,
.fb-leave-to {
  opacity: 0;
}
.fb-enter-active .fb-card {
  transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.fb-leave-active .fb-card {
  transition: transform 0.25s ease-in;
}
.fb-enter-from .fb-card {
  transform: scale(0.7) translateY(20px);
}
.fb-leave-to .fb-card {
  transform: scale(0.9) translateY(-8px);
}

.fb-rise {
  animation: fb-rise 0.4s ease-out both 0.25s;
}
.fb-rise-2 {
  animation-delay: 0.35s;
}
.fb-shake {
  animation: fb-shake 0.5s ease-in-out 0.45s;
}

/* Semua elemen SVG memakai kotaknya sendiri sebagai acuan transform */
svg * {
  transform-box: fill-box;
}

/* ---------- DELETE ---------- */
.fb-doc {
  transform-origin: center;
  opacity: 0;
  animation: fb-doc 1.15s cubic-bezier(0.45, 0, 0.55, 1) both 0.1s;
}
.fb-lid {
  transform-origin: 0% 100%;
  animation: fb-lid 1.5s ease-in-out both 0.05s;
}
.fb-bin {
  transform-origin: 50% 100%;
  animation: fb-bin 0.45s ease-in-out both 1.15s;
}
.fb-dust {
  opacity: 0;
  animation: fb-dust 0.6s ease-out both 1.2s;
}
.fb-badge {
  transform-origin: center;
  animation: fb-badge 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both 1.45s;
}
.fb-badge-check {
  stroke-dasharray: 20;
  animation: fb-draw-20 0.35s ease-out both 1.7s;
}

/* ---------- CREATE / SUCCESS / ERROR ---------- */
.fb-fill {
  transform-origin: center;
  animation: fb-grow 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both 0.1s;
}
.fb-ring {
  transform-origin: center;
  transform: rotate(-90deg);
  stroke-dasharray: 100;
  animation: fb-draw 0.6s ease-out both 0.15s;
}
.fb-check {
  stroke-dasharray: 100;
  animation: fb-draw 0.4s ease-out both 0.6s;
}
.fb-check-late {
  animation-delay: 1s;
}
.fb-check-late2 {
  animation-delay: 0.8s;
}
.fb-confetti {
  transform-origin: center;
  opacity: 0;
  animation: fb-confetti 1s cubic-bezier(0.2, 0.7, 0.3, 1) both 0.55s;
}

/* ---------- UPDATE ---------- */
.fb-spin {
  transform-origin: center;
  opacity: 0;
  animation: fb-spin 1.05s cubic-bezier(0.5, 0, 0.3, 1) both 0.1s;
}

/* ---------- LOGOUT ---------- */
.fb-door {
  transform-origin: 0% 50%;
  animation: fb-door 1.6s ease-in-out both 0.15s;
}
.fb-arrow {
  animation: fb-arrow 1.6s ease-in-out both 0.35s;
}

/* ---------- keyframes ---------- */
@keyframes fb-rise {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
@keyframes fb-shake {
  0%,
  100% {
    transform: translateX(0);
  }
  20% {
    transform: translateX(-8px);
  }
  40% {
    transform: translateX(7px);
  }
  60% {
    transform: translateX(-4px);
  }
  80% {
    transform: translateX(3px);
  }
}
/* Dokumen melambung membentuk busur lalu jatuh ke dalam tong */
@keyframes fb-doc {
  0% {
    opacity: 0;
    transform: translate(-46px, 34px) rotate(-30deg) scale(0.8);
  }
  12% {
    opacity: 1;
    transform: translate(-40px, 14px) rotate(-22deg) scale(0.9);
  }
  35% {
    transform: translate(-20px, -6px) rotate(-6deg) scale(0.95);
  }
  52% {
    opacity: 1;
    transform: translate(0, -4px) rotate(12deg) scale(0.9);
  }
  78% {
    opacity: 1;
    transform: translate(0, 40px) rotate(24deg) scale(0.7);
  }
  90%,
  100% {
    opacity: 0;
    transform: translate(0, 58px) rotate(28deg) scale(0.55);
  }
}
@keyframes fb-lid {
  0% {
    transform: rotate(0);
  }
  14%,
  60% {
    transform: rotate(-42deg) translateY(-2px);
  }
  70% {
    transform: rotate(6deg);
  }
  77% {
    transform: rotate(-3deg);
  }
  84%,
  100% {
    transform: rotate(0);
  }
}
@keyframes fb-bin {
  0%,
  100% {
    transform: rotate(0) scaleY(1);
  }
  25% {
    transform: rotate(-4deg) scaleY(0.96);
  }
  50% {
    transform: rotate(3deg) scaleY(1.02);
  }
  75% {
    transform: rotate(-1.5deg);
  }
}
@keyframes fb-dust {
  0% {
    opacity: 0.9;
    transform: translate(0, 0) scale(0.6);
  }
  100% {
    opacity: 0;
    transform: translate(var(--dx), var(--dy)) scale(1.3);
  }
}
@keyframes fb-badge {
  from {
    opacity: 0;
    transform: scale(0) rotate(-45deg);
  }
  to {
    opacity: 1;
    transform: scale(1) rotate(0);
  }
}
@keyframes fb-draw-20 {
  from {
    stroke-dashoffset: 20;
  }
  to {
    stroke-dashoffset: 0;
  }
}
@keyframes fb-grow {
  from {
    opacity: 0;
    transform: scale(0.3);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}
@keyframes fb-draw {
  from {
    stroke-dashoffset: 100;
  }
  to {
    stroke-dashoffset: 0;
  }
}
@keyframes fb-confetti {
  0% {
    opacity: 1;
    transform: translate(0, 0) rotate(0) scale(0.4);
  }
  70% {
    opacity: 1;
  }
  100% {
    opacity: 0;
    transform: translate(var(--dx), calc(var(--dy) + 14px)) rotate(var(--rot)) scale(1);
  }
}
@keyframes fb-spin {
  0% {
    opacity: 0;
    transform: rotate(-180deg) scale(0.6);
  }
  25% {
    opacity: 1;
  }
  75% {
    opacity: 1;
    transform: rotate(180deg) scale(1);
  }
  100% {
    opacity: 0.18;
    transform: rotate(200deg) scale(1.08);
  }
}
@keyframes fb-door {
  0%,
  100% {
    transform: scaleX(1) skewY(0);
  }
  30%,
  70% {
    transform: scaleX(0.45) skewY(-10deg);
  }
}
@keyframes fb-arrow {
  0% {
    opacity: 0;
    transform: translateX(-18px);
  }
  30% {
    opacity: 1;
    transform: translateX(0);
  }
  55% {
    opacity: 1;
    transform: translateX(8px);
  }
  75%,
  100% {
    opacity: 1;
    transform: translateX(2px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .fb-card,
  .fb-rise,
  .fb-shake,
  .fb-lid,
  .fb-bin,
  .fb-badge,
  .fb-badge-check,
  .fb-fill,
  .fb-ring,
  .fb-check,
  .fb-door,
  .fb-arrow {
    animation: none !important;
  }
  .fb-doc,
  .fb-dust,
  .fb-confetti {
    animation: none !important;
    opacity: 0;
  }
  .fb-spin {
    animation: none !important;
    opacity: 0.18;
  }
  .fb-enter-from .fb-card,
  .fb-leave-to .fb-card {
    transform: none;
  }
}
</style>
