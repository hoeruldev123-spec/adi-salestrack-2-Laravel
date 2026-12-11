<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { CalendarDays, ChevronDown, ChevronLeft, ChevronRight, X } from 'lucide-vue-next'

/**
 * Pemilih tanggal dengan popover kalender. Nilai v-model tetap string "YYYY-MM-DD"
 * (sama seperti <input type="date">) sehingga payload API tidak berubah.
 */
const props = withDefaults(
  defineProps<{
    modelValue: string | null | undefined
    placeholder?: string
    /** Batas bawah/atas "YYYY-MM-DD" (inklusif). */
    min?: string | null
    max?: string | null
    /** Tampilkan tombol hapus (X & "Kosongkan"). */
    clearable?: boolean
    invalid?: boolean
    disabled?: boolean
    width?: string
    ariaLabel?: string
  }>(),
  {
    placeholder: 'Pilih tanggal',
    min: null,
    max: null,
    clearable: true,
    invalid: false,
    disabled: false,
    width: 'w-full',
    ariaLabel: undefined,
  },
)

const emit = defineEmits<{ 'update:modelValue': [value: string]; change: [value: string] }>()

const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']

const pad = (n: number) => String(n).padStart(2, '0')
const toIso = (y: number, m: number, d: number) => `${y}-${pad(m + 1)}-${pad(d)}`
function parseIso(s: string | null | undefined): { y: number; m: number; d: number } | null {
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(s ?? '')
  if (!match) return null
  return { y: Number(match[1]), m: Number(match[2]) - 1, d: Number(match[3]) }
}
function todayIso() {
  const t = new Date()
  return toIso(t.getFullYear(), t.getMonth(), t.getDate())
}
function addDays(iso: string, delta: number) {
  const p = parseIso(iso)!
  const dt = new Date(p.y, p.m, p.d + delta)
  return toIso(dt.getFullYear(), dt.getMonth(), dt.getDate())
}
function addMonthsClamped(iso: string, delta: number) {
  const p = parseIso(iso)!
  const target = new Date(p.y, p.m + delta, 1)
  const last = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate()
  return toIso(target.getFullYear(), target.getMonth(), Math.min(p.d, last))
}

const uid = useId()
const root = ref<HTMLElement | null>(null)
const trigger = ref<HTMLButtonElement | null>(null)
const panel = ref<HTMLElement | null>(null)
const open = ref(false)
const mode = ref<'days' | 'months'>('days')
const viewYear = ref(new Date().getFullYear())
const viewMonth = ref(new Date().getMonth())
/** Tanggal yang sedang disorot keyboard. */
const focusIso = ref(todayIso())
/** Arah animasi saat ganti bulan. */
const slideDir = ref<'next' | 'prev'>('next')
const pos = ref({ top: 0, left: 0, placeUp: false })

const today = computed(() => todayIso())
const selected = computed(() => (parseIso(props.modelValue) ? String(props.modelValue).slice(0, 10) : ''))
const minIso = computed(() => (parseIso(props.min) ? String(props.min).slice(0, 10) : ''))
const maxIso = computed(() => (parseIso(props.max) ? String(props.max).slice(0, 10) : ''))

function isDisabledDate(iso: string) {
  return (!!minIso.value && iso < minIso.value) || (!!maxIso.value && iso > maxIso.value)
}

const displayLabel = computed(() => {
  const p = parseIso(selected.value)
  if (!p) return ''
  const dt = new Date(p.y, p.m, p.d)
  const day = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][dt.getDay()]
  return `${day}, ${p.d} ${MONTHS_SHORT[p.m]} ${p.y}`
})

type Cell = { iso: string; day: number; inMonth: boolean; disabled: boolean }
const weeks = computed<Cell[][]>(() => {
  const y = viewYear.value
  const m = viewMonth.value
  const offset = (new Date(y, m, 1).getDay() + 6) % 7 // Senin = 0
  const cells: Cell[] = []
  for (let i = 0; i < 42; i++) {
    const dt = new Date(y, m, 1 - offset + i)
    const iso = toIso(dt.getFullYear(), dt.getMonth(), dt.getDate())
    cells.push({ iso, day: dt.getDate(), inMonth: dt.getMonth() === m, disabled: isDisabledDate(iso) })
  }
  const rows: Cell[][] = []
  for (let i = 0; i < 6; i++) rows.push(cells.slice(i * 7, i * 7 + 7))
  // Buang baris terakhir bila seluruhnya milik bulan berikutnya, agar kalender ringkas.
  while (rows.length > 5 && rows[rows.length - 1].every((c) => !c.inMonth)) rows.pop()
  return rows
})

const canPrev = computed(() => {
  if (!minIso.value) return true
  const step = mode.value === 'days' ? toIso(viewYear.value, viewMonth.value, 1) : toIso(viewYear.value, 0, 1)
  return addDays(step, -1) >= minIso.value
})
const canNext = computed(() => {
  if (!maxIso.value) return true
  const next = mode.value === 'days' ? new Date(viewYear.value, viewMonth.value + 1, 1) : new Date(viewYear.value + 1, 0, 1)
  return toIso(next.getFullYear(), next.getMonth(), 1) <= maxIso.value
})

function isMonthDisabled(m: number) {
  const first = toIso(viewYear.value, m, 1)
  const last = toIso(viewYear.value, m, new Date(viewYear.value, m + 1, 0).getDate())
  return (!!minIso.value && last < minIso.value) || (!!maxIso.value && first > maxIso.value)
}

function showMonthOf(iso: string) {
  const p = parseIso(iso)!
  const before = viewYear.value * 12 + viewMonth.value
  const after = p.y * 12 + p.m
  if (after !== before) slideDir.value = after > before ? 'next' : 'prev'
  viewYear.value = p.y
  viewMonth.value = p.m
}

function shift(delta: number) {
  if (mode.value === 'months') {
    viewYear.value += delta
    return
  }
  slideDir.value = delta > 0 ? 'next' : 'prev'
  const dt = new Date(viewYear.value, viewMonth.value + delta, 1)
  viewYear.value = dt.getFullYear()
  viewMonth.value = dt.getMonth()
}

function pickMonth(m: number) {
  if (isMonthDisabled(m)) return
  slideDir.value = m >= viewMonth.value ? 'next' : 'prev'
  viewMonth.value = m
  const p = parseIso(focusIso.value)!
  const last = new Date(viewYear.value, m + 1, 0).getDate()
  focusIso.value = toIso(viewYear.value, m, Math.min(p.d, last))
  mode.value = 'days'
  nextTick(focusActiveDay)
}

function choose(iso: string) {
  if (isDisabledDate(iso)) return
  if (iso !== selected.value) {
    emit('update:modelValue', iso)
    emit('change', iso)
  }
  close(true)
}

function pickToday() {
  if (isDisabledDate(today.value)) {
    showMonthOf(today.value)
    return
  }
  choose(today.value)
}

function clear() {
  if (selected.value === '') return close(true)
  emit('update:modelValue', '')
  emit('change', '')
  close(true)
}

function updatePosition() {
  const el = trigger.value
  if (!el) return
  const r = el.getBoundingClientRect()
  const vw = window.innerWidth
  const vh = window.innerHeight
  const panelH = panel.value?.offsetHeight ?? 360
  const panelW = panel.value?.offsetWidth ?? 296
  const spaceBelow = vh - r.bottom - 8
  const spaceAbove = r.top - 8
  const placeUp = spaceBelow < panelH && spaceAbove > spaceBelow
  const left = Math.min(Math.max(8, r.left), Math.max(8, vw - panelW - 8))
  pos.value = { top: placeUp ? r.top - 6 : r.bottom + 6, left, placeUp }
}

/** Fokus ke hari aktif setelah animasi ganti bulan selesai (grid lama dilepas dulu). */
let pendingFocus = false
function onGridEntered() {
  if (!pendingFocus) return
  pendingFocus = false
  focusActiveDay()
}

function focusActiveDay() {
  panel.value?.querySelector<HTMLElement>(`[data-iso="${focusIso.value}"]`)?.focus({ preventScroll: true })
}

async function openPanel() {
  if (open.value || props.disabled) return
  let start = selected.value || today.value
  if (minIso.value && start < minIso.value) start = minIso.value
  if (maxIso.value && start > maxIso.value) start = maxIso.value
  focusIso.value = start
  const p = parseIso(start)!
  viewYear.value = p.y
  viewMonth.value = p.m
  mode.value = 'days'
  updatePosition()
  open.value = true
  await nextTick()
  updatePosition()
  focusActiveDay()
}

function close(focusTrigger = false) {
  open.value = false
  if (focusTrigger) trigger.value?.focus()
}

function toggle() {
  if (open.value) close()
  else openPanel()
}

function onTriggerKeydown(e: KeyboardEvent) {
  if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
    e.preventDefault()
    openPanel()
  } else if ((e.key === 'Backspace' || e.key === 'Delete') && props.clearable && selected.value) {
    e.preventDefault()
    clear()
  }
}

function moveFocus(next: string) {
  if (minIso.value && next < minIso.value) next = minIso.value
  if (maxIso.value && next > maxIso.value) next = maxIso.value
  const p = parseIso(next)!
  const monthChanges = p.y !== viewYear.value || p.m !== viewMonth.value
  focusIso.value = next
  showMonthOf(next)
  if (monthChanges) pendingFocus = true
  else nextTick(focusActiveDay)
}

function onPanelKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    e.preventDefault()
    e.stopPropagation()
    if (mode.value === 'months') mode.value = 'days'
    else close(true)
    return
  }
  if (e.key === 'Tab') {
    // Biarkan Tab berpindah antar tombol di dalam panel; tutup jika keluar panel.
    nextTick(() => {
      if (!panel.value?.contains(document.activeElement)) close()
    })
    return
  }
  if (mode.value !== 'days') return
  const target = e.target as HTMLElement
  if (!target.dataset.iso) return
  const map: Record<string, () => string> = {
    ArrowLeft: () => addDays(focusIso.value, -1),
    ArrowRight: () => addDays(focusIso.value, 1),
    ArrowUp: () => addDays(focusIso.value, -7),
    ArrowDown: () => addDays(focusIso.value, 7),
    PageUp: () => addMonthsClamped(focusIso.value, e.shiftKey ? -12 : -1),
    PageDown: () => addMonthsClamped(focusIso.value, e.shiftKey ? 12 : 1),
    Home: () => addDays(focusIso.value, 1 - parseIso(focusIso.value)!.d),
    End: () => {
      const p = parseIso(focusIso.value)!
      return toIso(p.y, p.m, new Date(p.y, p.m + 1, 0).getDate())
    },
  }
  if (map[e.key]) {
    e.preventDefault()
    moveFocus(map[e.key]())
  }
}

function onDocPointerDown(e: PointerEvent) {
  const t = e.target as Node
  if (root.value?.contains(t) || panel.value?.contains(t)) return
  close()
}
function onScrollOrResize() {
  updatePosition()
}
function unbind() {
  document.removeEventListener('pointerdown', onDocPointerDown, true)
  window.removeEventListener('scroll', onScrollOrResize, true)
  window.removeEventListener('resize', onScrollOrResize)
}
watch(open, (v) => {
  if (v) {
    document.addEventListener('pointerdown', onDocPointerDown, true)
    window.addEventListener('scroll', onScrollOrResize, true)
    window.addEventListener('resize', onScrollOrResize)
  } else unbind()
})
// Tinggi panel berubah (5/6 baris, mode bulan) -> hitung ulang posisi agar tetap pas.
watch([mode, weeks], () => open.value && nextTick(updatePosition))
onBeforeUnmount(unbind)
</script>

<template>
  <div ref="root" class="relative" :class="width">
    <button
      ref="trigger"
      type="button"
      class="group flex h-[38px] w-full items-center gap-2 rounded-lg border py-2 pl-3 pr-2 text-left text-sm shadow-sm transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400/60 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:opacity-70"
      :class="
        open
          ? 'border-primary-500 bg-white ring-2 ring-primary-500/15'
          : invalid
            ? 'border-red-400 bg-white ring-2 ring-red-500/10 hover:border-red-500'
            : 'border-slate-300 bg-white hover:border-slate-400'
      "
      :disabled="disabled"
      aria-haspopup="dialog"
      :aria-expanded="open"
      :aria-controls="`${uid}-cal`"
      :aria-label="ariaLabel"
      :aria-invalid="invalid || undefined"
      @click="toggle"
      @keydown="onTriggerKeydown"
    >
      <CalendarDays
        class="h-4 w-4 shrink-0 transition-colors"
        :class="open || selected ? 'text-primary-500' : 'text-slate-400 group-hover:text-slate-500'"
      />
      <span class="min-w-0 flex-1 truncate" :class="selected ? 'text-slate-800' : 'text-slate-400'">
        {{ displayLabel || placeholder }}
      </span>
      <span
        v-if="clearable && selected && !disabled"
        role="button"
        tabindex="-1"
        aria-label="Kosongkan tanggal"
        title="Kosongkan tanggal"
        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-slate-400 opacity-0 transition-all hover:bg-slate-100 hover:text-slate-600 group-hover:opacity-100 group-focus-visible:opacity-100"
        :class="{ 'opacity-100': open }"
        @click.stop="clear"
      >
        <X class="h-3.5 w-3.5" />
      </span>
    </button>

    <Teleport to="body">
      <Transition name="dp" :duration="{ enter: 260, leave: 100 }">
        <div
          v-if="open"
          :id="`${uid}-cal`"
          ref="panel"
          role="dialog"
          aria-modal="false"
          aria-label="Pilih tanggal"
          class="fixed z-[65] w-[296px] max-w-[calc(100vw-1rem)] select-none rounded-xl border border-slate-200 bg-white p-3 shadow-xl shadow-slate-900/10 ring-1 ring-slate-900/5"
          :class="pos.placeUp ? '-translate-y-full origin-bottom dp-up' : 'origin-top'"
          :style="{ top: `${pos.top}px`, left: `${pos.left}px` }"
          @keydown="onPanelKeydown"
        >
          <!-- Header: navigasi bulan -->
          <div class="mb-2 flex items-center gap-1">
            <button
              type="button"
              class="dp-nav"
              :disabled="!canPrev"
              :aria-label="mode === 'days' ? 'Bulan sebelumnya' : 'Tahun sebelumnya'"
              @click="shift(-1)"
            >
              <ChevronLeft class="h-4 w-4" />
            </button>
            <button
              type="button"
              class="flex flex-1 items-center justify-center gap-1 rounded-lg px-2 py-1.5 text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-100"
              :aria-label="mode === 'days' ? 'Pilih bulan' : 'Kembali ke kalender'"
              @click="mode = mode === 'days' ? 'months' : 'days'"
            >
              <span v-if="mode === 'days'">{{ MONTHS[viewMonth] }} {{ viewYear }}</span>
              <span v-else>{{ viewYear }}</span>
              <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': mode === 'months' }" />
            </button>
            <button
              type="button"
              class="dp-nav"
              :disabled="!canNext"
              :aria-label="mode === 'days' ? 'Bulan berikutnya' : 'Tahun berikutnya'"
              @click="shift(1)"
            >
              <ChevronRight class="h-4 w-4" />
            </button>
          </div>

          <!-- Grid tanggal -->
          <div v-if="mode === 'days'" class="overflow-hidden">
            <div class="mb-1 grid grid-cols-7">
              <span
                v-for="(w, i) in WEEKDAYS"
                :key="w"
                class="py-1 text-center text-[11px] font-medium uppercase tracking-wide"
                :class="i === 6 ? 'text-red-400' : 'text-slate-400'"
              >
                {{ w }}
              </span>
            </div>
            <Transition :name="`dp-slide-${slideDir}`" mode="out-in" @after-enter="onGridEntered">
              <div :key="`${viewYear}-${viewMonth}`" role="grid" class="space-y-0.5">
                <div v-for="(row, ri) in weeks" :key="ri" role="row" class="grid grid-cols-7 gap-0.5">
                  <button
                    v-for="c in row"
                    :key="c.iso"
                    type="button"
                    role="gridcell"
                    :data-iso="c.iso"
                    :tabindex="c.iso === focusIso ? 0 : -1"
                    :disabled="c.disabled"
                    :aria-selected="c.iso === selected"
                    :aria-current="c.iso === today ? 'date' : undefined"
                    class="relative mx-auto flex h-9 w-9 items-center justify-center rounded-lg text-sm tabular-nums transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400"
                    :class="[
                      c.iso === selected
                        ? 'dp-selected bg-primary-600 font-semibold text-white shadow-sm shadow-primary-600/30 hover:bg-primary-700'
                        : c.disabled
                          ? 'cursor-not-allowed text-slate-300'
                          : c.inMonth
                            ? 'text-slate-700 hover:bg-primary-50 hover:text-primary-700'
                            : 'text-slate-300 hover:bg-slate-50 hover:text-slate-500',
                      c.iso === today && c.iso !== selected ? 'font-semibold text-primary-600 ring-1 ring-inset ring-primary-200' : '',
                    ]"
                    @click="choose(c.iso)"
                    @focus="focusIso = c.iso"
                  >
                    {{ c.day }}
                    <span
                      v-if="c.iso === today"
                      class="absolute bottom-1 left-1/2 h-1 w-1 -translate-x-1/2 rounded-full"
                      :class="c.iso === selected ? 'bg-white/80' : 'bg-primary-500'"
                    />
                  </button>
                </div>
              </div>
            </Transition>
          </div>

          <!-- Grid bulan -->
          <div v-else class="grid grid-cols-3 gap-1.5 py-1">
            <button
              v-for="(mName, mi) in MONTHS_SHORT"
              :key="mName"
              type="button"
              :disabled="isMonthDisabled(mi)"
              class="rounded-lg py-2.5 text-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 disabled:cursor-not-allowed disabled:text-slate-300"
              :class="
                mi === viewMonth
                  ? 'bg-primary-600 font-semibold text-white hover:bg-primary-700'
                  : 'text-slate-700 hover:bg-primary-50 hover:text-primary-700'
              "
              @click="pickMonth(mi)"
            >
              {{ mName }}
            </button>
          </div>

          <!-- Footer -->
          <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2">
            <button
              v-if="clearable"
              type="button"
              class="rounded-md px-2 py-1 text-xs font-medium text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700"
              @click="clear"
            >
              Kosongkan
            </button>
            <span v-else />
            <button
              type="button"
              class="rounded-md px-2 py-1 text-xs font-semibold text-primary-600 transition-colors hover:bg-primary-50 hover:text-primary-700"
              @click="pickToday"
            >
              Hari ini
            </button>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.dp-nav {
  display: flex;
  height: 2rem;
  width: 2rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
  color: rgb(100 116 139);
  transition: background-color 0.15s, color 0.15s;
}
.dp-nav:hover:not(:disabled) {
  background: rgb(241 245 249);
  color: rgb(30 41 59);
}
.dp-nav:disabled {
  cursor: not-allowed;
  opacity: 0.35;
}

.dp-enter-active {
  transition:
    opacity 0.16s ease-out,
    scale 0.2s cubic-bezier(0.22, 1, 0.36, 1),
    margin 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.dp-leave-active {
  transition:
    opacity 0.1s ease-in,
    scale 0.1s ease-in;
}
.dp-enter-from,
.dp-leave-to {
  opacity: 0;
  scale: 0.97;
  margin-top: -4px;
}
.dp-up.dp-enter-from,
.dp-up.dp-leave-to {
  margin-top: 4px;
}

.dp-slide-next-enter-active,
.dp-slide-prev-enter-active {
  transition:
    opacity 0.16s ease-out,
    transform 0.18s cubic-bezier(0.22, 1, 0.36, 1);
}
.dp-slide-next-leave-active,
.dp-slide-prev-leave-active {
  transition:
    opacity 0.08s ease-in,
    transform 0.08s ease-in;
}
.dp-slide-next-enter-from,
.dp-slide-prev-leave-to {
  opacity: 0;
  transform: translateX(14px);
}
.dp-slide-next-leave-to,
.dp-slide-prev-enter-from {
  opacity: 0;
  transform: translateX(-14px);
}

.dp-selected {
  animation: dp-pop 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes dp-pop {
  from {
    transform: scale(0.8);
  }
  to {
    transform: scale(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .dp-enter-active,
  .dp-leave-active {
    transition: opacity 0.1s ease;
  }
  .dp-enter-from,
  .dp-leave-to {
    scale: 1;
    margin-top: 0;
  }
  .dp-slide-next-enter-active,
  .dp-slide-prev-enter-active,
  .dp-slide-next-leave-active,
  .dp-slide-prev-leave-active {
    transition: none;
  }
  .dp-selected {
    animation: none;
  }
}
</style>
