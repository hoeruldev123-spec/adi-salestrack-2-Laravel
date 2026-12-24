<script setup lang="ts">
import type { ReportCompany } from '@/api/reports'

defineProps<{ company: ReportCompany; title: string; subtitle: string }>()
</script>

<template>
  <header>
    <div class="border-b-2 border-slate-800 pb-3 text-center">
      <p class="text-lg font-bold text-slate-900">{{ company.name }}</p>
      <p v-if="company.address" class="mt-0.5 whitespace-pre-line text-xs text-slate-600">{{ company.address }}</p>
    </div>
    <h2 class="mt-5 text-center text-base font-semibold text-slate-900">{{ title }}</h2>
    <p class="mt-0.5 text-center text-sm text-slate-600">{{ subtitle }}</p>
  </header>
</template>
