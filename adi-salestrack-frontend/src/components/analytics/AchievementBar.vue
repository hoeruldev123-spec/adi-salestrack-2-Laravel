<script setup lang="ts">
import { computed } from 'vue'
import { useFormat } from '@/composables/useFormat'

/** Bar pencapaian target. Nilai dalam persen; null = target belum ditetapkan. */
const props = defineProps<{ value: number | null }>()
const { formatPercent } = useFormat()

const tone = computed(() => {
  const v = props.value ?? 0
  if (v >= 100) return 'bg-emerald-500'
  return v >= 50 ? 'bg-primary-500' : 'bg-amber-500'
})
</script>

<template>
  <div v-if="value !== null" class="flex items-center gap-2">
    <div
      class="h-2 min-w-20 flex-1 overflow-hidden rounded-full bg-slate-100"
      role="progressbar"
      :aria-valuenow="Math.round(value)"
      aria-valuemin="0"
      aria-valuemax="100"
    >
      <div class="h-full rounded-full transition-[width]" :class="tone" :style="{ width: `${Math.min(100, value)}%` }" />
    </div>
    <span class="w-14 shrink-0 text-right text-sm font-medium tabular-nums text-slate-700">{{ formatPercent(value) }}</span>
  </div>
  <span v-else class="text-sm text-slate-400">-</span>
</template>
