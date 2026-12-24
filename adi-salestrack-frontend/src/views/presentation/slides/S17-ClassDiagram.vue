<script lang="ts">
export const title = 'Class Diagram'
export const notes = `
Class diagram memodelkan 24 kelas entitas (model Eloquent) dalam lima domain:
1. Pengguna & hak akses: Role, User.
2. Master data: Company, MasterPrincipal, ProductCategory, Product, ProductSpecification, PriceList.
3. Penjualan: Opportunity, OpportunityItem, Activity, OpportunityLog, OpportunityStageHistory, SalesTransaction, SalesTransactionItem, SalesTarget, SalesImport.
4. Forecasting: ForecastRun, ForecastResult, ForecastScenario, ForecastSimulation, ForecastRecommendation.
5. Sistem: UserActivityLog, SystemSetting.

Kelas «enumeration» OpportunityStage berisi nilai stage beserta probabilitas default.

Komposisi (belah ketupat hitam) dipakai jika bagian tidak bermakna tanpa induknya, misalnya item, log, riwayat stage, dan aktivitas terhadap Opportunity, atau hasil, skenario, simulasi, dan rekomendasi terhadap ForecastRun. Garis biasa = asosiasi antar entitas yang berdiri sendiri.

Gunakan tombol + untuk memperbesar bagian tertentu, lalu geser dengan drag.
`
</script>

<script setup lang="ts">
import SlideFrame from '../components/SlideFrame.vue'
import DiagramView from '../components/DiagramView.vue'
import classDiagram from '../diagrams/classDiagram'

const domains = [
  { t: 'Pengguna & hak akses', c: 'Role, User' },
  { t: 'Master data', c: 'Company, MasterPrincipal, ProductCategory, Product, ProductSpecification, PriceList' },
  { t: 'Penjualan', c: 'Opportunity, OpportunityItem, Activity, OpportunityLog, OpportunityStageHistory, SalesTransaction, SalesTransactionItem, SalesTarget, SalesImport' },
  { t: 'Forecasting', c: 'ForecastRun, ForecastResult, ForecastScenario, ForecastSimulation, ForecastRecommendation' },
  { t: 'Sistem', c: 'UserActivityLog, SystemSetting' },
]
</script>

<template>
  <SlideFrame kicker="Perancangan · Pemodelan Perangkat Lunak" title="Class Diagram" subtitle="24 kelas entitas (model Eloquent) dalam 5 domain · ◆ komposisi · — asosiasi">
    <div class="flex h-full flex-col gap-3">
      <div class="flex flex-wrap gap-2">
        <span
          v-for="(d, i) in domains"
          :key="d.t"
          class="rv rounded-full bg-white px-3 py-1 text-[0.8rem] ring-1 ring-slate-200"
          :style="{ '--d': i + 2 }"
          :title="d.c"
        >
          <b class="text-primary-700">{{ i + 1 }}. {{ d.t }}</b>
          <span class="text-slate-500"> · {{ d.c.split(', ').length }} kelas</span>
        </span>
      </div>
      <div class="rv-zoom min-h-0 flex-1" style="--d: 3">
        <DiagramView :diagram="classDiagram" fit="width" :max-scale="1" />
      </div>
    </div>
  </SlideFrame>
</template>
