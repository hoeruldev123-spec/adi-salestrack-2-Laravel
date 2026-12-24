<script setup lang="ts">
/**
 * Bingkai tiruan aplikasi ADI SalesTrack (browser + sidebar slate-900) untuk tampilan
 * aplikasi dalam HTML, tanpa screenshot.
 */
import { BadgeCheck, BarChart3, Briefcase, CalendarDays, Flag, LayoutGrid, Lightbulb, LineChart, Megaphone, Printer, Receipt, Sparkles } from 'lucide-vue-next'
import { identity } from '../data'

defineProps<{ active: string; path: string; title: string }>()

const menu = [
  { key: 'dashboard', label: 'Dashboard', icon: LayoutGrid },
  { key: 'opportunity', label: 'Opportunity', icon: Briefcase },
  { key: 'activity', label: 'Activity', icon: CalendarDays },
  { key: 'transaction', label: 'Transaksi', icon: Receipt },
  { key: 'analytics', label: 'Analytics', icon: BarChart3 },
  { key: 'validation', label: 'Validasi Transaksi', icon: BadgeCheck },
  { key: 'target', label: 'Target Penjualan', icon: Flag },
  { key: 'forecast', label: 'Forecast', icon: LineChart },
  { key: 'simulation', label: 'Hasil Simulasi', icon: Sparkles },
  { key: 'reco', label: 'Rekomendasi', icon: Lightbulb },
  { key: 'published', label: 'Hasil Prediksi', icon: Megaphone },
  { key: 'report', label: 'Laporan', icon: Printer },
]
</script>

<template>
  <div class="mock flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl shadow-slate-900/15 ring-1 ring-slate-200">
    <div class="flex shrink-0 items-center gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2">
      <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
      <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
      <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
      <div class="ml-3 flex-1 truncate rounded-md bg-white px-3 py-1 text-[0.7rem] text-slate-500 ring-1 ring-slate-200">
        🔒 {{ identity.appUrl }}{{ path }}
      </div>
    </div>
    <div class="flex min-h-0 flex-1">
      <aside class="hidden w-[10.5rem] shrink-0 flex-col bg-slate-900 p-2.5 sm:flex">
        <div class="mb-1.5 flex items-center gap-2 px-1.5 py-1">
          <img src="/favicon.svg" alt="" class="h-6 w-6 rounded-md" />
          <span class="truncate text-[0.75rem] font-semibold text-white">ADI SalesTrack</span>
        </div>
        <div
          v-for="m in menu"
          :key="m.key"
          class="flex items-center gap-2 rounded-md px-2 py-1 text-[0.68rem] font-medium"
          :class="m.key === active ? 'bg-primary-600 text-white' : 'text-slate-400'"
        >
          <component :is="m.icon" class="h-3.5 w-3.5 shrink-0" />
          <span class="truncate">{{ m.label }}</span>
        </div>
      </aside>
      <div class="flex min-w-0 flex-1 flex-col bg-slate-100">
        <div class="flex shrink-0 items-center justify-between border-b border-slate-200 bg-white px-4 py-2">
          <p class="text-[0.8rem] font-semibold text-slate-800">{{ title }}</p>
          <div class="flex items-center gap-2">
            <span class="hidden rounded-full bg-primary-50 px-2 py-0.5 text-[0.6rem] font-semibold text-primary-700 md:inline">SALES MANAGER</span>
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-600 text-[0.6rem] font-bold text-white">SM</span>
          </div>
        </div>
        <div class="min-h-0 flex-1 overflow-hidden p-3">
          <slot />
        </div>
      </div>
    </div>
  </div>
</template>
