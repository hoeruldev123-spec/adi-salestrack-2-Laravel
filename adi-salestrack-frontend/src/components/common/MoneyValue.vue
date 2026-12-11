<script setup lang="ts">
import { computed } from 'vue'
import { formatRupiahCompact, useFormat } from '@/composables/useFormat'

/**
 * Menampilkan Rupiah ringkas ("Rp 15,66 M") supaya tidak meluber di kartu,
 * nilai penuh muncul di tooltip (title) dan opsional di bawahnya (showExact).
 */
const props = withDefaults(
  defineProps<{
    value: number | string | null | undefined
    showExact?: boolean
    exactClass?: string
  }>(),
  { showExact: false, exactClass: 'text-[11px] font-normal text-slate-400' },
)

const { formatRupiah } = useFormat()
const full = computed(() => formatRupiah(props.value))
const compact = computed(() => formatRupiahCompact(props.value))
</script>

<template>
  <span class="block min-w-0" :title="full">
    <span class="block truncate tabular-nums">{{ compact }}</span>
    <span v-if="showExact && compact !== full" class="mt-0.5 block truncate tabular-nums tracking-normal" :class="exactClass">{{ full }}</span>
  </span>
</template>
