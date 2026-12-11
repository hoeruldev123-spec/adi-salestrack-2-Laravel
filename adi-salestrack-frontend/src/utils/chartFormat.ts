import { formatCompactNumber, useFormat } from '@/composables/useFormat'

const { formatRupiah } = useFormat()

/** Label sumbu chart untuk nilai Rupiah: "15,7 M", "850 jt", "0". */
export function rupiahAxisTick(value: number | string): string {
  const num = Number(value)
  if (num === 0) return '0'
  return formatCompactNumber(num, 1)
}

interface TooltipItemLike {
  label?: string
  parsed: unknown
  raw?: unknown
  dataset: { label?: string }
}

/**
 * Callback tooltip yang menampilkan nilai Rupiah penuh (presisi lengkap).
 * horizontal = true untuk bar chart dengan indexAxis 'y'.
 */
export function rupiahTooltipLabel(opts: { horizontal?: boolean; useLabel?: boolean } = {}) {
  return (item: TooltipItemLike): string => {
    const parsed = item.parsed as number | { x?: number; y?: number } | null
    let value: unknown = item.raw
    if (parsed != null && typeof parsed === 'object') value = opts.horizontal ? parsed.x : parsed.y
    else if (typeof parsed === 'number') value = parsed
    const name = opts.useLabel ? item.label : item.dataset.label
    return name ? `${name}: ${formatRupiah(value as number)}` : formatRupiah(value as number)
  }
}
