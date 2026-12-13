<script setup lang="ts">
import type { Component } from 'vue'

withDefaults(
  defineProps<{
    title: string
    value: string
    /** Nilai lengkap (mis. Rupiah penuh) ditampilkan kecil di bawah angka ringkas + tooltip */
    exact?: string
    icon?: Component
    color?: 'indigo' | 'emerald' | 'blue' | 'amber' | 'purple' | 'cyan' | 'red'
    hint?: string
    loading?: boolean
  }>(),
  { color: 'indigo', loading: false },
)

const colorMap: Record<string, string> = {
  indigo: 'bg-indigo-100 text-indigo-600',
  emerald: 'bg-emerald-100 text-emerald-600',
  blue: 'bg-blue-100 text-blue-600',
  amber: 'bg-amber-100 text-amber-600',
  purple: 'bg-purple-100 text-purple-600',
  cyan: 'bg-cyan-100 text-cyan-600',
  red: 'bg-red-100 text-red-600',
}
</script>

<template>
  <div class="card min-w-0 p-4 sm:p-5">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-slate-500" :title="title">{{ title }}</p>
        <p v-if="loading" class="mt-2 h-7 w-28 max-w-full animate-pulse rounded bg-slate-200"></p>
        <template v-else>
          <p class="mt-1 truncate text-xl font-bold tabular-nums text-slate-900 sm:text-2xl" :title="exact || value">{{ value }}</p>
          <p v-if="exact && exact !== value" class="mt-0.5 truncate text-xs tabular-nums text-slate-400" :title="exact">{{ exact }}</p>
        </template>
        <p v-if="hint && !loading" class="mt-1 text-xs text-slate-500">{{ hint }}</p>
      </div>
      <div v-if="icon" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" :class="colorMap[color]">
        <component :is="icon" class="h-5 w-5" />
      </div>
    </div>
  </div>
</template>
