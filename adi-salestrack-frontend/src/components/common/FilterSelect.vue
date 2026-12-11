<script setup lang="ts" generic="T">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { Check, ChevronDown, Search, X } from 'lucide-vue-next'

type Option = { value: T; label: string }

const props = withDefaults(
  defineProps<{
    modelValue: T
    /** Nilai mentah (string/number) atau objek { value, label }. */
    options: ReadonlyArray<T | Option>
    /** Jika diisi, menambahkan opsi "semua" di paling atas (mis. "Semua Status"). */
    allLabel?: string
    /** Nilai untuk opsi "semua". Default: undefined. */
    allValue?: T
    placeholder?: string
    /** Kelas lebar tombol, mis. "w-44". */
    width?: string
    /** Tampilkan kolom cari. 'auto' = aktif bila opsi > 7. */
    searchable?: boolean | 'auto'
    formatLabel?: (value: T) => string
    ariaLabel?: string
  }>(),
  {
    allLabel: undefined,
    allValue: undefined,
    placeholder: 'Pilih...',
    width: 'w-44',
    searchable: 'auto',
    formatLabel: undefined,
    ariaLabel: undefined,
  },
)

const emit = defineEmits<{ 'update:modelValue': [value: T]; change: [value: T] }>()

const uid = useId()
const root = ref<HTMLElement | null>(null)
const trigger = ref<HTMLButtonElement | null>(null)
const searchInput = ref<HTMLInputElement | null>(null)
const listEl = ref<HTMLElement | null>(null)
const open = ref(false)
const query = ref('')
const activeIndex = ref(0)
const alignRight = ref(false)

function isOption(o: unknown): o is Option {
  return typeof o === 'object' && o !== null && 'value' in o && 'label' in o
}

const allOptions = computed<Option[]>(() => {
  const list: Option[] = props.options.map((o) =>
    isOption(o) ? o : { value: o as T, label: props.formatLabel ? props.formatLabel(o as T) : String(o) },
  )
  if (props.allLabel !== undefined) list.unshift({ value: props.allValue as T, label: props.allLabel })
  return list
})

const showSearch = computed(() =>
  props.searchable === 'auto' ? allOptions.value.length > 7 : props.searchable,
)

const filtered = computed(() => {
  const q = query.value.trim().toLowerCase()
  if (!q) return allOptions.value
  return allOptions.value.filter((o) => o.label.toLowerCase().includes(q))
})

const selected = computed(() => allOptions.value.find((o) => o.value === props.modelValue))
const isFiltered = computed(() => props.allLabel !== undefined && props.modelValue !== props.allValue)

function select(o: Option) {
  if (o.value !== props.modelValue) {
    emit('update:modelValue', o.value)
    emit('change', o.value)
  }
  close(true)
}

function clear() {
  select({ value: props.allValue as T, label: props.allLabel ?? '' })
}

async function openMenu() {
  if (open.value) return
  const rect = trigger.value?.getBoundingClientRect()
  alignRight.value = !!rect && rect.left + 288 > window.innerWidth - 8
  query.value = ''
  const idx = filtered.value.findIndex((o) => o.value === props.modelValue)
  activeIndex.value = idx >= 0 ? idx : 0
  open.value = true
  await nextTick()
  if (showSearch.value) searchInput.value?.focus()
  else listEl.value?.focus()
  scrollActiveIntoView()
}

function close(focusTrigger = false) {
  open.value = false
  if (focusTrigger) trigger.value?.focus()
}

function toggle() {
  if (open.value) close()
  else openMenu()
}

function scrollActiveIntoView() {
  nextTick(() => {
    listEl.value?.querySelector<HTMLElement>(`[data-index="${activeIndex.value}"]`)?.scrollIntoView({ block: 'nearest' })
  })
}

function move(delta: number) {
  const n = filtered.value.length
  if (!n) return
  activeIndex.value = (activeIndex.value + delta + n) % n
  scrollActiveIntoView()
}

function onTriggerKeydown(e: KeyboardEvent) {
  if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
    e.preventDefault()
    openMenu()
  }
}

function onMenuKeydown(e: KeyboardEvent) {
  switch (e.key) {
    case 'ArrowDown':
      e.preventDefault()
      move(1)
      break
    case 'ArrowUp':
      e.preventDefault()
      move(-1)
      break
    case 'Home':
      e.preventDefault()
      activeIndex.value = 0
      scrollActiveIntoView()
      break
    case 'End':
      e.preventDefault()
      activeIndex.value = filtered.value.length - 1
      scrollActiveIntoView()
      break
    case 'Enter': {
      e.preventDefault()
      const o = filtered.value[activeIndex.value]
      if (o) select(o)
      break
    }
    case 'Escape':
      e.preventDefault()
      e.stopPropagation()
      close(true)
      break
    case 'Tab':
      close()
      break
  }
}

watch(query, () => {
  activeIndex.value = 0
})

function onDocPointerDown(e: PointerEvent) {
  if (root.value && !root.value.contains(e.target as Node)) close()
}

watch(open, (v) => {
  if (v) document.addEventListener('pointerdown', onDocPointerDown, true)
  else document.removeEventListener('pointerdown', onDocPointerDown, true)
})

onBeforeUnmount(() => document.removeEventListener('pointerdown', onDocPointerDown, true))
</script>

<template>
  <div ref="root" class="relative" :class="width">
    <button
      ref="trigger"
      type="button"
      class="group flex h-[38px] w-full items-center gap-2 rounded-lg border bg-white py-2 pl-3 pr-2 text-left text-sm shadow-sm transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400/60"
      :class="[
        open
          ? 'border-primary-500 ring-2 ring-primary-500/15'
          : isFiltered
            ? 'border-primary-300 bg-primary-50/70 hover:border-primary-400'
            : 'border-slate-300 hover:border-slate-400',
      ]"
      aria-haspopup="listbox"
      :aria-expanded="open"
      :aria-controls="`${uid}-list`"
      :aria-label="ariaLabel"
      @click="toggle"
      @keydown="onTriggerKeydown"
    >
      <span
        class="min-w-0 flex-1 truncate"
        :class="selected ? (isFiltered ? 'font-medium text-primary-700' : 'text-slate-800') : 'text-slate-400'"
      >
        {{ selected?.label ?? placeholder }}
      </span>
      <span
        v-if="isFiltered"
        role="button"
        tabindex="-1"
        aria-label="Hapus filter"
        title="Hapus filter"
        class="fs-clear flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-primary-500 transition-colors hover:bg-primary-100 hover:text-primary-700"
        @click.stop="clear"
      >
        <X class="h-3.5 w-3.5" />
      </span>
      <ChevronDown
        class="h-4 w-4 shrink-0 transition-transform duration-200"
        :class="[open ? 'rotate-180 text-primary-500' : 'text-slate-400 group-hover:text-slate-500']"
      />
    </button>

    <Transition name="fs" :duration="{ enter: 320, leave: 100 }">
      <div
        v-if="open"
        class="absolute top-full z-40 mt-1.5 w-max min-w-full max-w-[18rem] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10 ring-1 ring-slate-900/5"
        :class="alignRight ? 'right-0 origin-top-right' : 'left-0 origin-top-left'"
        @keydown="onMenuKeydown"
      >
        <div v-if="showSearch" class="border-b border-slate-100 p-2">
          <div class="relative">
            <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
            <input
              ref="searchInput"
              v-model="query"
              class="w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pl-8 pr-2 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-400 focus:bg-white focus:outline-none"
              placeholder="Cari..."
              :aria-controls="`${uid}-list`"
              :aria-activedescendant="filtered.length ? `${uid}-opt-${activeIndex}` : undefined"
            />
          </div>
        </div>
        <ul
          :id="`${uid}-list`"
          ref="listEl"
          role="listbox"
          tabindex="-1"
          class="max-h-64 overflow-y-auto overscroll-contain p-1 focus:outline-none"
          :aria-activedescendant="filtered.length ? `${uid}-opt-${activeIndex}` : undefined"
        >
          <li
            v-for="(o, i) in filtered"
            :id="`${uid}-opt-${i}`"
            :key="String(o.value) + o.label"
            role="option"
            :data-index="i"
            :aria-selected="o.value === modelValue"
            class="fs-option flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-sm transition-colors"
            :class="[
              i === activeIndex ? 'bg-slate-100' : '',
              o.value === modelValue ? 'font-medium text-primary-700' : 'text-slate-700',
            ]"
            :style="{ animationDelay: `${Math.min(i, 8) * 18}ms` }"
            @mouseenter="activeIndex = i"
            @mousedown.prevent
            @click="select(o)"
          >
            <span class="min-w-0 flex-1 truncate">{{ o.label }}</span>
            <Check v-if="o.value === modelValue" class="fs-check h-4 w-4 shrink-0 text-primary-600" />
          </li>
          <li v-if="!filtered.length" class="px-3 py-6 text-center text-sm text-slate-400">Tidak ada hasil</li>
        </ul>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.fs-enter-active {
  transition:
    opacity 0.16s ease-out,
    transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.fs-leave-active {
  transition:
    opacity 0.1s ease-in,
    transform 0.1s ease-in;
}
.fs-enter-from,
.fs-leave-to {
  opacity: 0;
  transform: translateY(-4px) scale(0.97);
}
.fs-enter-active .fs-option {
  animation: fs-in 0.22s ease-out both;
}
.fs-check {
  animation: fs-check 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes fs-in {
  from {
    opacity: 0;
    transform: translateY(-3px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}
@keyframes fs-check {
  from {
    transform: scale(0.3);
    opacity: 0;
  }
  to {
    transform: scale(1);
    opacity: 1;
  }
}
@media (prefers-reduced-motion: reduce) {
  .fs-enter-active,
  .fs-leave-active {
    transition: opacity 0.1s ease;
  }
  .fs-enter-from,
  .fs-leave-to {
    transform: none;
  }
  .fs-enter-active .fs-option,
  .fs-check {
    animation: none;
  }
}
</style>
