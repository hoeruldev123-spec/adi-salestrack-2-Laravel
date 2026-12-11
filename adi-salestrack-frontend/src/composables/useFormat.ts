const COMPACT_UNITS: Array<[number, string]> = [
  [1e12, 'T'],
  [1e9, 'M'],
  [1e6, 'jt'],
  [1e3, 'rb'],
]

/**
 * Angka ringkas gaya Indonesia: 15.656.635.000 -> "15,66 M", 850.000.000 -> "850 jt".
 * T = triliun, M = miliar, jt = juta, rb = ribu.
 */
export function formatCompactNumber(value: number | string | null | undefined, maxDigits = 2): string {
  const num = Number(value)
  if (value === null || value === undefined || value === '' || Number.isNaN(num)) return '-'
  const abs = Math.abs(num)
  let idx = COMPACT_UNITS.findIndex(([size]) => abs >= size)
  if (idx === -1) return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(num)
  // 999.999.999 dibulatkan jadi "1.000 jt" -> naikkan ke satuan berikutnya ("1 M")
  const digitsFor = (x: number) => (Math.abs(x) >= 100 ? Math.min(1, maxDigits) : maxDigits)
  const round = (x: number, d: number) => Math.round(x * 10 ** d) / 10 ** d
  let scaled = num / COMPACT_UNITS[idx][0]
  if (idx > 0 && Math.abs(round(scaled, digitsFor(scaled))) >= 1000) {
    idx -= 1
    scaled = num / COMPACT_UNITS[idx][0]
  }
  // 15,66 M / 156,7 M / 850 jt
  const text = new Intl.NumberFormat('id-ID', { maximumFractionDigits: digitsFor(scaled) }).format(scaled)
  return `${text} ${COMPACT_UNITS[idx][1]}`
}

/** Rupiah ringkas untuk kartu/label sempit: "Rp 15,66 M". Nilai penuh tetap pakai formatRupiah. */
export function formatRupiahCompact(value: number | string | null | undefined, maxDigits = 2): string {
  const text = formatCompactNumber(value, maxDigits)
  if (text === '-') return text
  return text.startsWith('-') ? `-Rp ${text.slice(1)}` : `Rp ${text}`
}

export function useFormat() {
  const formatRupiah = (value: number | string | null | undefined): string => {
    const num = Number(value)
    if (value === null || value === undefined || Number.isNaN(num)) return '-'
    return new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      maximumFractionDigits: 0,
    }).format(num)
  }

  const formatNumber = (value: number | string | null | undefined): string => {
    const num = Number(value)
    if (value === null || value === undefined || Number.isNaN(num)) return '-'
    return new Intl.NumberFormat('id-ID').format(num)
  }

  const formatPercent = (value: number | string | null | undefined, digits = 1): string => {
    const num = Number(value)
    if (value === null || value === undefined || Number.isNaN(num)) return '-'
    return `${num.toFixed(digits)}%`
  }

  const formatDate = (value: string | null | undefined, withTime = false): string => {
    if (!value) return '-'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return value
    return new Intl.DateTimeFormat('id-ID', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
    }).format(date)
  }

  return { formatRupiah, formatRupiahCompact, formatCompactNumber, formatNumber, formatPercent, formatDate }
}
