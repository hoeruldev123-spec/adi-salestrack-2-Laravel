<script setup lang="ts" generic="T extends number | null">
import { computed, nextTick, ref, watch } from 'vue'

/**
 * Input angka gaya Indonesia: menampilkan pemisah ribuan titik saat mengetik
 * (15.000.000) dan koma untuk desimal (12,5). Nilai v-model tetap number biasa
 * (atau null bila `nullable` dan kosong), sehingga payload API tidak berubah.
 */
const props = withDefaults(
  defineProps<{
    modelValue: T | string | undefined
    /** Jumlah digit desimal yang diizinkan (0 = bilangan bulat). */
    decimals?: number
    min?: number | null
    max?: number | null
    /** Kosong -> null. Jika false, kosong dianggap 0 (atau min) saat blur. */
    nullable?: boolean
    /** Teks kecil di kiri/kanan input, mis. "Rp" atau "%". */
    prefix?: string
    suffix?: string
    placeholder?: string
    size?: 'md' | 'sm'
    align?: 'left' | 'right'
    invalid?: boolean
    disabled?: boolean
    id?: string
    ariaLabel?: string
  }>(),
  {
    decimals: 0,
    min: null,
    max: null,
    nullable: false,
    prefix: undefined,
    suffix: undefined,
    placeholder: undefined,
    size: 'md',
    align: 'left',
    invalid: false,
    disabled: false,
    id: undefined,
    ariaLabel: undefined,
  },
)

const emit = defineEmits<{ 'update:modelValue': [value: T]; change: [value: T] }>()

const inputEl = ref<HTMLInputElement | null>(null)
const text = ref('')
const focused = ref(false)
let valueAtFocus: number | null = null

const allowNegative = computed(() => props.min === null || props.min < 0)

function toNumber(v: unknown): number | null {
  if (v === null || v === undefined || v === '') return null
  const n = Number(v)
  return Number.isFinite(n) ? n : null
}

function groupThousands(intDigits: string): string {
  return intDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
}

/** number -> "15.000.000" / "12,5" */
function formatValue(n: number | null): string {
  if (n === null) return ''
  const neg = n < 0
  const fixed = Math.abs(n).toFixed(props.decimals)
  let [intPart, frac = ''] = fixed.split('.')
  frac = frac.replace(/0+$/, '')
  return (neg ? '-' : '') + groupThousands(intPart.replace(/^0+(?=\d)/, '')) + (frac ? `,${frac}` : '')
}

/**
 * Normalisasi teks ketikan menjadi bentuk kanonik: hanya digit, satu koma desimal
 * (jika decimals > 0) dan tanda minus di depan (jika boleh negatif).
 */
function sanitize(raw: string): { canonical: string; neg: boolean; int: string; frac: string | null } {
  const neg = allowNegative.value && raw.trim().startsWith('-')
  let body = raw.replace(/[^\d,]/g, '')
  let frac: string | null = null
  if (props.decimals > 0) {
    const idx = body.indexOf(',')
    if (idx !== -1) {
      frac = body.slice(idx + 1).replace(/,/g, '').slice(0, props.decimals)
      body = body.slice(0, idx)
    }
  } else {
    body = body.replace(/,/g, '')
  }
  const int = body.replace(/^0+(?=\d)/, '')
  const canonical = (neg ? '-' : '') + groupThousands(int) + (frac !== null ? `,${frac}` : '')
  return { canonical, neg, int, frac }
}

function parts2number(p: { neg: boolean; int: string; frac: string | null }): number | null {
  if (!p.int && !p.frac) return null
  const n = Number(`${p.int || '0'}.${p.frac || '0'}`)
  return p.neg ? -n : n
}

/** Karakter "bermakna" (digit, koma, minus): dipakai untuk menjaga posisi kursor. */
const isSignificant = (ch: string) => /[\d,-]/.test(ch)

function emitValue(n: number | null) {
  emit('update:modelValue', n as T)
}

function setTextKeepingCaret(next: string, significantBefore: number) {
  text.value = next
  const el = inputEl.value
  if (el) el.value = next
  nextTick(() => {
    const target = inputEl.value
    if (!target || document.activeElement !== target) return
    let pos = 0
    let count = 0
    while (pos < next.length && count < significantBefore) {
      if (isSignificant(next[pos])) count++
      pos++
    }
    target.setSelectionRange(pos, pos)
  })
}

function onInput(e: Event) {
  const el = e.target as HTMLInputElement
  let raw = el.value
  const caret = el.selectionStart ?? raw.length
  // Banyak orang mengetik titik untuk desimal: bila field menerima desimal, ubah jadi koma.
  const typed = (e as InputEvent).data ?? ''
  if (props.decimals > 0 && typed.includes('.') && !typed.includes(',') && !text.value.includes(',')) {
    const from = Math.max(0, caret - typed.length)
    const dot = raw.lastIndexOf('.', caret - 1)
    if (dot >= from) raw = raw.slice(0, dot) + ',' + raw.slice(dot + 1)
  }
  const significantBefore = [...raw.slice(0, caret)].filter(isSignificant).length
  const parts = sanitize(raw)
  setTextKeepingCaret(parts.canonical, significantBefore)
  emitValue(parts2number(parts))
}

/** Backspace/Delete tepat di sebelah titik ribuan: lompati titiknya agar digit ikut terhapus. */
function onKeydown(e: KeyboardEvent) {
  const el = e.target as HTMLInputElement
  const start = el.selectionStart ?? 0
  const end = el.selectionEnd ?? 0
  if (start !== end) return
  if (e.key === 'Backspace' && start > 0 && el.value[start - 1] === '.') {
    el.setSelectionRange(start - 1, start - 1)
  } else if (e.key === 'Delete' && el.value[start] === '.') {
    el.setSelectionRange(start + 1, start + 1)
  } else if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
    e.preventDefault()
    const step = e.shiftKey ? 10 : 1
    const current = toNumber(props.modelValue) ?? 0
    const next = clamp(current + (e.key === 'ArrowUp' ? step : -step))
    text.value = formatValue(next)
    emitValue(next)
  }
}

/** Tempel teks seperti "Rp 15.000.000", "15,000,000.50" atau "1.5" dengan benar. */
function onPaste(e: ClipboardEvent) {
  const pasted = e.clipboardData?.getData('text') ?? ''
  if (!pasted) return
  e.preventDefault()
  const el = e.target as HTMLInputElement
  const n = parseLoose(pasted)
  if (n === null) return
  const start = el.selectionStart ?? 0
  const end = el.selectionEnd ?? 0
  // Jika seluruh isi diganti, langsung pakai hasil parse; jika tidak, sisipkan versi kanonik.
  if (start === 0 && end === el.value.length) {
    text.value = formatValue(n)
    el.value = text.value
    emitValue(n)
    return
  }
  const insert = formatValue(Math.abs(n)).replace(/\./g, '')
  el.setRangeText(insert, start, end, 'end')
  el.dispatchEvent(new Event('input', { bubbles: true }))
}

function parseLoose(s: string): number | null {
  const neg = /^\s*-|\(\s*[\d.,]/.test(s)
  let body = s.replace(/[^\d.,]/g, '')
  if (!body) return null
  const lastDot = body.lastIndexOf('.')
  const lastComma = body.lastIndexOf(',')
  let decimalSep: string | null = null
  if (lastDot !== -1 && lastComma !== -1) {
    decimalSep = lastDot > lastComma ? '.' : ','
  } else {
    const sep = lastDot !== -1 ? '.' : lastComma !== -1 ? ',' : null
    if (sep) {
      const occurrences = body.split(sep).length - 1
      const after = body.length - body.lastIndexOf(sep) - 1
      // "15.000" / "1.000.000" = ribuan; "12,5" / "1.25" = desimal
      if (occurrences === 1 && after !== 3) decimalSep = sep
    }
  }
  if (decimalSep) {
    const i = body.lastIndexOf(decimalSep)
    body = body.slice(0, i).replace(/[.,]/g, '') + '.' + body.slice(i + 1).replace(/[.,]/g, '')
  } else {
    body = body.replace(/[.,]/g, '')
  }
  let n = Number(body)
  if (!Number.isFinite(n)) return null
  const factor = 10 ** props.decimals
  n = Math.round(n * factor) / factor
  return neg && allowNegative.value ? -n : n
}

function clamp(n: number): number {
  let v = n
  if (props.min !== null && v < props.min) v = props.min
  if (props.max !== null && v > props.max) v = props.max
  return v
}

function onFocus() {
  focused.value = true
  valueAtFocus = toNumber(props.modelValue)
}

function onBlur() {
  focused.value = false
  let n = toNumber(props.modelValue)
  if (n === null && !props.nullable) n = clamp(0)
  if (n !== null) n = clamp(n)
  text.value = formatValue(n)
  if (n !== toNumber(props.modelValue)) emitValue(n)
  if (n !== valueAtFocus) emit('change', n as T)
}

// Sinkronkan bila nilai diubah dari luar (mis. harga terisi otomatis dari produk).
watch(
  () => props.modelValue,
  (v) => {
    const n = toNumber(v)
    if (focused.value && n === parts2number(sanitize(text.value))) return
    text.value = formatValue(n)
  },
  { immediate: true },
)

const sizeClass = computed(() => (props.size === 'sm' ? '!py-1.5 text-xs' : ''))
</script>

<template>
  <div class="relative">
    <span
      v-if="prefix"
      class="pointer-events-none absolute inset-y-0 left-0 flex items-center text-slate-400"
      :class="size === 'sm' ? 'pl-2 text-xs' : 'pl-3 text-sm'"
    >{{ prefix }}</span>
    <input
      :id="id"
      ref="inputEl"
      type="text"
      :inputmode="decimals > 0 || allowNegative ? 'decimal' : 'numeric'"
      autocomplete="off"
      class="input tabular-nums"
      :class="[
        sizeClass,
        align === 'right' ? 'text-right' : '',
        prefix ? (size === 'sm' ? '!pl-7' : '!pl-10') : '',
        suffix ? (size === 'sm' ? '!pr-6' : '!pr-8') : '',
        size === 'sm' ? '!px-2' : '',
        invalid ? '!border-red-400 focus:!ring-red-400' : '',
      ]"
      :value="text"
      :placeholder="placeholder"
      :disabled="disabled"
      :aria-label="ariaLabel"
      :aria-invalid="invalid || undefined"
      @input="onInput"
      @keydown="onKeydown"
      @paste="onPaste"
      @focus="onFocus"
      @blur="onBlur"
    />
    <span
      v-if="suffix"
      class="pointer-events-none absolute inset-y-0 right-0 flex items-center text-slate-400"
      :class="size === 'sm' ? 'pr-2 text-xs' : 'pr-3 text-sm'"
    >{{ suffix }}</span>
  </div>
</template>
