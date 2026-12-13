<script setup lang="ts">
import { computed } from 'vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import { AVAILABLE_YEARS } from '@/constants'
import type { YearPeriod } from '@/utils/period'

/**
 * Filter periode: "Semua Periode", satu tahun, atau rentang "dari – sampai".
 * Pilih tahun awal; tahun akhir default sama (satu tahun) dan bisa diperluas.
 */
const props = defineProps<{ modelValue: YearPeriod }>()
const emit = defineEmits<{
  (e: 'update:modelValue', value: YearPeriod): void
  (e: 'change', value: YearPeriod): void
}>()

const years = [...AVAILABLE_YEARS].sort((a, b) => a - b)

const toOptions = computed(() => {
  const from = props.modelValue.from
  return from === 'ALL' ? [] : years.filter((y) => y >= from).map((y) => ({ value: y, label: String(y) }))
})

function update(value: YearPeriod) {
  emit('update:modelValue', value)
  emit('change', value)
}

function onFrom(value: number | 'ALL') {
  if (value === 'ALL') return update({ from: 'ALL', to: 'ALL' })
  const to = props.modelValue.to
  update({ from: value, to: to === 'ALL' || to < value ? value : to })
}

function onTo(value: number | 'ALL') {
  update({ from: props.modelValue.from, to: value })
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <BaseSelect
      :model-value="modelValue.from"
      :options="years.map((y) => ({ value: y as number | 'ALL', label: String(y) }))"
      all-label="Semua Periode"
      :all-value="'ALL' as number | 'ALL'"
      width="w-40"
      aria-label="Tahun awal"
      @update:model-value="onFrom"
    />
    <template v-if="modelValue.from !== 'ALL'">
      <span class="text-sm text-slate-500">s.d.</span>
      <BaseSelect
        :model-value="modelValue.to === 'ALL' ? modelValue.from : modelValue.to"
        :options="toOptions"
        width="w-28"
        aria-label="Tahun akhir"
        @update:model-value="(v) => onTo(v as number)"
      />
    </template>
  </div>
</template>
