<script setup lang="ts">
/**
 * Presentasi sidang TA — halaman publik /presentasi.
 *
 * Setiap slide = satu file di ./slides/SNN-Nama.vue (nomor file = nomor slide).
 * Tiap file mengekspor `title` dan `notes` (catatan pembicara) dari blok <script> biasa.
 *
 * Kontrol: → / Spasi / PageDown = maju, ← / PageUp = mundur (tab di dalam slide dilalui dulu;
 * Shift+panah langsung pindah slide), Home/End, F = layar penuh, N = catatan pembicara,
 * O = daftar slide, angka + Enter = lompat ke slide, ? = bantuan.
 */
import { computed, onBeforeUnmount, onMounted, provide, ref, shallowRef, watch, type Component } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ChevronLeft,
  ChevronRight,
  Keyboard,
  LayoutGrid,
  Maximize,
  Minimize,
  StickyNote,
  X,
} from 'lucide-vue-next'
import { PRESENTATION_KEY, type StepHandler } from './context'

interface SlideModule {
  default: Component
  title?: string
  notes?: string
  dark?: boolean
}

interface Slide {
  no: number
  code: string
  file: string
  title: string
  notes: string
  dark: boolean
  component: Component
}

const modules = import.meta.glob<SlideModule>('./slides/S*.vue', { eager: true })

const slides: Slide[] = Object.entries(modules)
  .map(([path, mod]) => {
    const file = path.split('/').pop() ?? path
    const no = Number(/^S(\d+)/.exec(file)?.[1] ?? 0)
    return {
      no,
      code: `S${String(no).padStart(2, '0')}`,
      file,
      title: mod.title ?? file.replace(/^S\d+-|\.vue$/g, ''),
      notes: (mod.notes ?? '').trim(),
      dark: mod.dark === true,
      component: mod.default,
    }
  })
  .sort((a, b) => a.no - b.no)

const route = useRoute()
const router = useRouter()

function initialIndex() {
  const n = Number(route.query.s)
  if (Number.isFinite(n) && n >= 1 && n <= slides.length) return n - 1
  return 0
}

const index = ref(initialIndex())
const direction = ref<'next' | 'prev'>('next')
const current = computed(() => slides[index.value]!)
const showNotes = ref(false)
const showOverview = ref(false)
const showHelp = ref(false)
const isFullscreen = ref(false)
const jumpBuffer = ref('')
const chromeVisible = ref(true)

// ---- Skala: 1rem mengikuti ukuran layar (desain 80rem x 45rem, rasio 16:9) ----
const remPx = ref(16)
const compact = ref(false)
const originalFontSize = document.documentElement.style.fontSize

function rescale() {
  const w = window.innerWidth
  const h = window.innerHeight
  compact.value = w < 1024 || h < 520
  remPx.value = compact.value ? 16 : Math.max(10, Math.min(30, Math.min(w / 80, h / 45)))
  document.documentElement.style.fontSize = `${remPx.value}px`
}

// ---- Langkah di dalam slide (tab) ----
const stepHandlers = shallowRef<StepHandler[]>([])
provide(PRESENTATION_KEY, {
  registerStep(handler) {
    stepHandlers.value = [...stepHandlers.value, handler]
    return () => {
      stepHandlers.value = stepHandlers.value.filter((h) => h !== handler)
    }
  },
  remPx,
  compact,
})

function goTo(i: number) {
  const target = Math.max(0, Math.min(slides.length - 1, i))
  if (target === index.value) return
  direction.value = target > index.value ? 'next' : 'prev'
  stepHandlers.value = []
  index.value = target
}

function next(skipSteps = false) {
  if (!skipSteps) {
    for (const h of stepHandlers.value) if (h.next()) return
  }
  goTo(index.value + 1)
}

function prev(skipSteps = false) {
  if (!skipSteps) {
    for (const h of [...stepHandlers.value].reverse()) if (h.prev()) return
  }
  goTo(index.value - 1)
}

watch(index, (i) => {
  router.replace({ query: { ...route.query, s: String(i + 1) } })
  document.title = `${slides[i]!.code} · ${slides[i]!.title} — Presentasi Sidang`
})

// ---- Layar penuh ----
async function toggleFullscreen() {
  try {
    if (document.fullscreenElement) await document.exitFullscreen()
    else await document.documentElement.requestFullscreen()
  } catch {
    /* browser menolak (mis. iOS Safari) */
  }
}
function onFullscreenChange() {
  isFullscreen.value = !!document.fullscreenElement
}

// ---- Timer untuk catatan pembicara ----
const startedAt = ref(Date.now())
const now = ref(Date.now())
const elapsed = computed(() => {
  const s = Math.floor((now.value - startedAt.value) / 1000)
  return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`
})
let timer: number | undefined

// ---- Keyboard ----
function onKey(e: KeyboardEvent) {
  if (e.metaKey || e.ctrlKey || e.altKey) return
  const target = e.target as HTMLElement | null
  if (target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return

  if (/^[0-9]$/.test(e.key)) {
    jumpBuffer.value = (jumpBuffer.value + e.key).slice(-2)
    return
  }
  switch (e.key) {
    case 'ArrowRight':
    case 'ArrowDown':
    case 'PageDown':
    case ' ':
      e.preventDefault()
      next(e.shiftKey)
      break
    case 'ArrowLeft':
    case 'ArrowUp':
    case 'PageUp':
    case 'Backspace':
      e.preventDefault()
      prev(e.shiftKey)
      break
    case 'Enter':
      if (jumpBuffer.value) {
        goTo(Number(jumpBuffer.value) - 1)
        jumpBuffer.value = ''
        showOverview.value = false
      } else next()
      break
    case 'Home':
      goTo(0)
      break
    case 'End':
      goTo(slides.length - 1)
      break
    case 'f':
    case 'F':
      toggleFullscreen()
      break
    case 'n':
    case 'N':
      showNotes.value = !showNotes.value
      break
    case 'o':
    case 'O':
      showOverview.value = !showOverview.value
      break
    case 't':
    case 'T':
      startedAt.value = Date.now()
      break
    case '?':
      showHelp.value = !showHelp.value
      break
    case 'Escape':
      showOverview.value = false
      showHelp.value = false
      jumpBuffer.value = ''
      break
  }
}

// ---- Sentuh (geser kiri/kanan) ----
let touchX = 0
let touchY = 0
function onTouchStart(e: TouchEvent) {
  touchX = e.touches[0]?.clientX ?? 0
  touchY = e.touches[0]?.clientY ?? 0
}
function onTouchEnd(e: TouchEvent) {
  const dx = (e.changedTouches[0]?.clientX ?? 0) - touchX
  const dy = (e.changedTouches[0]?.clientY ?? 0) - touchY
  if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) {
    if (dx < 0) next()
    else prev()
  }
}

// ---- Tombol kontrol menghilang saat mouse diam ----
let idleTimer: number | undefined
function onMouseMove() {
  chromeVisible.value = true
  window.clearTimeout(idleTimer)
  idleTimer = window.setTimeout(() => (chromeVisible.value = false), 2500)
}

onMounted(() => {
  rescale()
  window.addEventListener('resize', rescale)
  window.addEventListener('keydown', onKey)
  window.addEventListener('mousemove', onMouseMove)
  document.addEventListener('fullscreenchange', onFullscreenChange)
  timer = window.setInterval(() => (now.value = Date.now()), 1000)
  onMouseMove()
  document.title = `${current.value.code} · ${current.value.title} — Presentasi Sidang`
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', rescale)
  window.removeEventListener('keydown', onKey)
  window.removeEventListener('mousemove', onMouseMove)
  document.removeEventListener('fullscreenchange', onFullscreenChange)
  window.clearInterval(timer)
  window.clearTimeout(idleTimer)
  document.documentElement.style.fontSize = originalFontSize
})

const progress = computed(() => ((index.value + 1) / slides.length) * 100)
</script>

<template>
  <div
    class="pres fixed inset-0 select-none overflow-hidden"
    :class="[current.dark ? 'bg-slate-950 text-white' : 'bg-slate-50 text-slate-800', compact ? 'is-compact' : '']"
    @touchstart.passive="onTouchStart"
    @touchend.passive="onTouchEnd"
  >
    <!-- Latar dekoratif -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
      <div class="pres-blob pres-blob-a" :class="current.dark ? 'opacity-60' : 'opacity-40'"></div>
      <div class="pres-blob pres-blob-b" :class="current.dark ? 'opacity-50' : 'opacity-30'"></div>
      <div class="pres-grid absolute inset-0" :class="current.dark ? 'opacity-[0.07]' : 'opacity-[0.35]'"></div>
    </div>

    <!-- Slide -->
    <main
      class="absolute inset-0"
      :class="[compact ? 'overflow-y-auto' : 'overflow-hidden', showNotes ? 'bottom-[30vh]' : '']"
    >
      <Transition :name="`slide-${direction}`">
        <section :key="current.code" class="pres-slide absolute inset-0" :class="compact ? 'relative min-h-full' : ''">
          <component :is="current.component" />
        </section>
      </Transition>
    </main>

    <!-- Nomor slide (penanda revisi) -->
    <div
      class="pointer-events-none absolute bottom-3 right-4 z-20 flex items-center gap-2 text-xs font-semibold tabular-nums"
      :class="[current.dark ? 'text-slate-400' : 'text-slate-500', showNotes ? 'bottom-[calc(30vh+0.75rem)]' : '']"
    >
      <span
        class="rounded-md px-1.5 py-0.5 font-mono"
        :class="current.dark ? 'bg-white/10 text-white' : 'bg-primary-600 text-white'"
        :title="current.file"
      >
        {{ current.code }}
      </span>
      <span>{{ index + 1 }} / {{ slides.length }}</span>
    </div>

    <!-- Penanda lompat ke nomor -->
    <Transition name="fade">
      <div
        v-if="jumpBuffer"
        class="absolute left-1/2 top-6 z-40 -translate-x-1/2 rounded-xl bg-slate-900/90 px-4 py-2 text-sm text-white shadow-xl"
      >
        Lompat ke slide <b class="font-mono">{{ jumpBuffer }}</b> — tekan Enter
      </div>
    </Transition>

    <!-- Kontrol (muncul saat mouse bergerak) -->
    <div
      class="absolute bottom-3 left-4 z-30 flex items-center gap-1 transition-opacity duration-500"
      :class="[chromeVisible || compact ? 'opacity-100' : 'opacity-0', showNotes ? 'bottom-[calc(30vh+0.75rem)]' : '']"
    >
      <button class="pres-btn" :class="current.dark ? 'is-dark' : ''" title="Sebelumnya (←)" @click="prev()">
        <ChevronLeft class="h-4 w-4" />
      </button>
      <button class="pres-btn" :class="current.dark ? 'is-dark' : ''" title="Berikutnya (→)" @click="next()">
        <ChevronRight class="h-4 w-4" />
      </button>
      <button class="pres-btn" :class="current.dark ? 'is-dark' : ''" title="Daftar slide (O)" @click="showOverview = true">
        <LayoutGrid class="h-4 w-4" />
      </button>
      <button class="pres-btn" :class="current.dark ? 'is-dark' : ''" title="Catatan pembicara (N)" @click="showNotes = !showNotes">
        <StickyNote class="h-4 w-4" />
      </button>
      <button class="pres-btn" :class="current.dark ? 'is-dark' : ''" title="Layar penuh (F)" @click="toggleFullscreen">
        <component :is="isFullscreen ? Minimize : Maximize" class="h-4 w-4" />
      </button>
      <button class="pres-btn hidden sm:flex" :class="current.dark ? 'is-dark' : ''" title="Bantuan (?)" @click="showHelp = true">
        <Keyboard class="h-4 w-4" />
      </button>
    </div>

    <!-- Progress -->
    <div class="absolute inset-x-0 bottom-0 z-20 h-1" :class="current.dark ? 'bg-white/10' : 'bg-slate-200/70'">
      <div class="h-full bg-gradient-to-r from-primary-500 to-primary-300 transition-all duration-500" :style="{ width: `${progress}%` }"></div>
    </div>

    <!-- Catatan pembicara -->
    <Transition name="notes">
      <aside
        v-if="showNotes"
        class="absolute inset-x-0 bottom-0 z-30 flex h-[30vh] flex-col border-t border-slate-700 bg-slate-900 text-slate-100 shadow-2xl"
      >
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-800 px-5 py-2 text-xs">
          <div class="flex min-w-0 items-center gap-2">
            <span class="rounded bg-primary-600 px-1.5 py-0.5 font-mono font-semibold">{{ current.code }}</span>
            <span class="truncate font-semibold">{{ current.title }}</span>
            <span class="hidden truncate text-slate-500 md:inline">· {{ current.file }}</span>
          </div>
          <div class="flex shrink-0 items-center gap-3 text-slate-400">
            <span v-if="slides[index + 1]">Berikutnya: <b class="text-slate-200">{{ slides[index + 1]!.title }}</b></span>
            <span class="rounded bg-slate-800 px-2 py-0.5 font-mono text-slate-200" title="Tekan T untuk reset">⏱ {{ elapsed }}</span>
            <button class="rounded p-1 hover:bg-slate-800" @click="showNotes = false"><X class="h-4 w-4" /></button>
          </div>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto whitespace-pre-line px-5 py-3 text-[15px] leading-relaxed text-slate-200">
          {{ current.notes || 'Belum ada catatan untuk slide ini.' }}
        </div>
      </aside>
    </Transition>

    <!-- Daftar slide -->
    <Transition name="fade">
      <div
        v-if="showOverview"
        class="absolute inset-0 z-50 overflow-y-auto bg-slate-950/85 p-6 backdrop-blur-md md:p-10"
        @click.self="showOverview = false"
      >
        <div class="mx-auto max-w-6xl">
          <div class="mb-5 flex items-center justify-between text-white">
            <h3 class="text-lg font-semibold">Daftar Slide</h3>
            <button class="rounded-lg p-1.5 hover:bg-white/10" @click="showOverview = false"><X class="h-5 w-5" /></button>
          </div>
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <button
              v-for="(s, i) in slides"
              :key="s.code"
              class="ov-card group rounded-xl p-3 text-left ring-1 transition-all hover:-translate-y-0.5"
              :class="i === index ? 'bg-primary-600 text-white ring-primary-400' : 'bg-white/5 text-slate-200 ring-white/10 hover:bg-white/10'"
              :style="{ '--d': i }"
              @click="goTo(i); showOverview = false"
            >
              <span class="font-mono text-xs opacity-70">{{ s.code }}</span>
              <p class="mt-1 text-sm font-semibold leading-snug">{{ s.title }}</p>
              <p class="mt-1 truncate text-[11px] opacity-50">{{ s.file }}</p>
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <!-- Bantuan keyboard -->
    <Transition name="fade">
      <div v-if="showHelp" class="absolute inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-6 backdrop-blur" @click.self="showHelp = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 text-sm text-slate-700 shadow-2xl">
          <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-slate-900">Kontrol Presentasi</h3>
            <button class="rounded p-1 hover:bg-slate-100" @click="showHelp = false"><X class="h-4 w-4" /></button>
          </div>
          <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
            <dt><kbd>→</kbd> <kbd>Spasi</kbd> <kbd>PgDn</kbd></dt><dd>Berikutnya (tab dulu, lalu slide)</dd>
            <dt><kbd>←</kbd> <kbd>PgUp</kbd></dt><dd>Sebelumnya</dd>
            <dt><kbd>Shift</kbd> + <kbd>→</kbd>/<kbd>←</kbd></dt><dd>Langsung pindah slide</dd>
            <dt><kbd>Home</kbd> / <kbd>End</kbd></dt><dd>Slide pertama / terakhir</dd>
            <dt><kbd>12</kbd> <kbd>Enter</kbd></dt><dd>Lompat ke slide 12</dd>
            <dt><kbd>F</kbd></dt><dd>Layar penuh</dd>
            <dt><kbd>N</kbd></dt><dd>Catatan pembicara + timer</dd>
            <dt><kbd>T</kbd></dt><dd>Reset timer</dd>
            <dt><kbd>O</kbd></dt><dd>Daftar slide</dd>
            <dt><kbd>Esc</kbd></dt><dd>Tutup panel</dd>
          </dl>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style>
/* ---------- Animasi masuk elemen (dipakai di semua slide) ---------- */
.pres .rv,
.pres .rv-left,
.pres .rv-right,
.pres .rv-zoom,
.pres .rv-fade {
  animation-duration: 0.75s;
  animation-timing-function: cubic-bezier(0.2, 0.8, 0.2, 1);
  animation-fill-mode: both;
  animation-delay: calc(var(--d, 0) * 90ms + 150ms);
}
.pres .rv {
  animation-name: rv-up;
}
.pres .rv-left {
  animation-name: rv-left;
}
.pres .rv-right {
  animation-name: rv-right;
}
.pres .rv-zoom {
  animation-name: rv-zoom;
}
.pres .rv-fade {
  animation-name: rv-fade;
}
.pres .rv-line {
  animation: rv-line 0.9s 0.35s cubic-bezier(0.2, 0.8, 0.2, 1) both;
  transform-origin: left;
}
@keyframes rv-up {
  from {
    opacity: 0;
    transform: translateY(1.25rem);
  }
}
@keyframes rv-left {
  from {
    opacity: 0;
    transform: translateX(-1.75rem);
  }
}
@keyframes rv-right {
  from {
    opacity: 0;
    transform: translateX(1.75rem);
  }
}
@keyframes rv-zoom {
  from {
    opacity: 0;
    transform: scale(0.85);
  }
}
@keyframes rv-fade {
  from {
    opacity: 0;
  }
}
@keyframes rv-line {
  from {
    transform: scaleX(0);
  }
}
/* Garis/jalur SVG yang "tergambar" */
.pres .draw {
  stroke-dasharray: var(--len, 600);
  stroke-dashoffset: var(--len, 600);
  animation: draw 1.2s calc(var(--d, 0) * 120ms + 300ms) ease forwards;
}
@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}
/* Titik data yang mengalir di jalur */
.pres .flow-dot {
  animation: flow 2.4s linear infinite;
  animation-delay: calc(var(--d, 0) * 400ms);
}
@keyframes flow {
  from {
    offset-distance: 0%;
  }
  to {
    offset-distance: 100%;
  }
}
.pres .float-slow {
  animation: float 6s ease-in-out infinite;
}
@keyframes float {
  50% {
    transform: translateY(-0.5rem);
  }
}

/* ---------- Transisi antar slide ---------- */
.slide-next-enter-active,
.slide-next-leave-active,
.slide-prev-enter-active,
.slide-prev-leave-active {
  transition:
    opacity 0.45s ease,
    transform 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.slide-next-enter-from {
  opacity: 0;
  transform: translateX(4%) scale(0.98);
}
.slide-next-leave-to {
  opacity: 0;
  transform: translateX(-4%) scale(0.98);
}
.slide-prev-enter-from {
  opacity: 0;
  transform: translateX(-4%) scale(0.98);
}
.slide-prev-leave-to {
  opacity: 0;
  transform: translateX(4%) scale(0.98);
}
.is-compact .slide-next-leave-active,
.is-compact .slide-prev-leave-active {
  position: absolute;
  inset: 0;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
.notes-enter-active,
.notes-leave-active {
  transition: transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.notes-enter-from,
.notes-leave-to {
  transform: translateY(100%);
}

/* ---------- Latar ---------- */
.pres-blob {
  position: absolute;
  border-radius: 9999px;
  filter: blur(80px);
  transition: opacity 0.6s ease;
}
.pres-blob-a {
  width: 45vw;
  height: 45vw;
  top: -15vw;
  right: -10vw;
  background: radial-gradient(circle, #818cf8, transparent 70%);
  animation: blob 18s ease-in-out infinite;
}
.pres-blob-b {
  width: 38vw;
  height: 38vw;
  bottom: -18vw;
  left: -10vw;
  background: radial-gradient(circle, #22d3ee, transparent 70%);
  animation: blob 22s ease-in-out infinite reverse;
}
@keyframes blob {
  50% {
    transform: translate(-4vw, 3vw) scale(1.1);
  }
}
.pres-grid {
  background-image:
    linear-gradient(to right, rgb(148 163 184 / 0.25) 1px, transparent 1px),
    linear-gradient(to bottom, rgb(148 163 184 / 0.25) 1px, transparent 1px);
  background-size: 3rem 3rem;
  mask-image: radial-gradient(ellipse at center, black 30%, transparent 75%);
}

.pres-btn {
  display: flex;
  height: 2rem;
  width: 2rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
  background: rgb(255 255 255 / 0.85);
  color: #475569;
  box-shadow: 0 1px 3px rgb(15 23 42 / 0.12);
  transition: all 0.2s ease;
}
.pres-btn:hover {
  background: #4f46e5;
  color: white;
}
.pres-btn.is-dark {
  background: rgb(255 255 255 / 0.08);
  color: #cbd5e1;
}
.pres-btn.is-dark:hover {
  background: #4f46e5;
  color: white;
}
.pres kbd {
  display: inline-block;
  min-width: 1.5rem;
  border-radius: 0.375rem;
  border: 1px solid #cbd5e1;
  border-bottom-width: 2px;
  background: #f8fafc;
  padding: 0 0.35rem;
  text-align: center;
  font-family: ui-monospace, monospace;
  font-size: 0.75rem;
  color: #334155;
}
.ov-card {
  animation: rv-up 0.5s calc(var(--d, 0) * 30ms) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}

@media (prefers-reduced-motion: reduce) {
  .pres *,
  .pres *::before,
  .pres *::after {
    animation-duration: 0.01ms !important;
    animation-delay: 0ms !important;
    transition-duration: 0.01ms !important;
  }
}
</style>
