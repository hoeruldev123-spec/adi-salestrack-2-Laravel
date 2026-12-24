<script lang="ts">
export const title = 'Arsitektur Sistem'
export const notes = `
ADI SalesTrack memakai arsitektur client–server tiga lapis yang dihubungkan REST API.

Client tier: SPA Vue 3 + Vite + Tailwind CSS. Ada Vue Router dengan route guard per role, Pinia untuk state, Axios yang menyisipkan token, dan Chart.js untuk grafik.

Application tier: Laravel 13 (PHP 8.5) sebagai REST API. Alurnya routes → middleware auth:sanctum dan cek role (RBAC) → controller → service layer. Logika prediksi ada di service: StageProbabilityService, HistoricalForecastService, MonteCarloService (10.000 iterasi, P10/P50/P90), RecommendationService, dan ForecastEvaluationService (MAPE). Simulasi dijalankan asinkron lewat antrean Laravel yang disimpan di tabel jobs MySQL. Di Hostinger, cron setiap menit menjalankan queue worker untuk memproses antrean itu.

Data tier: MySQL ternormalisasi (3NF).

Request dikirim HTTPS berformat JSON dengan Bearer token Sanctum. Aplikasi sudah di-deploy di salestrack.digitalpresisi.com.
`
</script>

<script setup lang="ts">
import { Database, Globe, Monitor, Server } from 'lucide-vue-next'
import SlideFrame from '../components/SlideFrame.vue'

const services = ['StageProbabilityService', 'HistoricalForecastService', 'MonteCarloService', 'RecommendationService', 'ForecastEvaluationService']
</script>

<template>
  <SlideFrame kicker="Perancangan · 4.2.1" title="Arsitektur Perangkat Lunak" subtitle="Client–server three-tier yang dihubungkan REST API (JSON + Bearer token Sanctum)">
    <div class="grid h-full items-stretch gap-3 md:grid-cols-[1fr_auto_1.35fr_auto_0.9fr]">
      <!-- Client -->
      <div class="rv-left flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" style="--d: 1">
        <div class="flex items-center gap-2">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-100 text-primary-600"><Monitor class="h-5 w-5" /></span>
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Client tier</p>
            <p class="font-bold text-slate-900">Vue 3 SPA</p>
          </div>
        </div>
        <div class="mt-4 space-y-2 text-sm">
          <div v-for="(c, i) in ['Vite + Tailwind CSS', 'Views: Dashboard, Transaksi, Validasi, Forecast', 'Vue Router + guard per role', 'Pinia (state)', 'Axios http.ts (token, 401/403/422)', 'Chart.js']" :key="c" class="rv rounded-lg bg-slate-50 px-3 py-1.5 text-slate-700 ring-1 ring-slate-100" :style="{ '--d': i + 2 }">{{ c }}</div>
        </div>
        <p class="mt-auto flex items-center gap-1.5 pt-3 text-xs text-slate-400"><Globe class="h-3.5 w-3.5" /> Browser</p>
      </div>

      <!-- Konektor -->
      <div class="connector hidden w-14 flex-col items-center justify-center gap-2 md:flex">
        <div class="pipe"><span></span></div>
        <span class="rounded-md bg-primary-600 px-1.5 py-0.5 text-center text-[0.6rem] font-bold leading-tight text-white">REST<br />JSON</span>
        <div class="pipe reverse"><span></span></div>
      </div>

      <!-- Application -->
      <div class="rv flex flex-col rounded-2xl bg-slate-900 p-5 text-white shadow-xl" style="--d: 4">
        <div class="flex items-center gap-2">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500/20 text-primary-300"><Server class="h-5 w-5" /></span>
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Application tier</p>
            <p class="font-bold">Laravel 13 · PHP 8.5 REST API</p>
          </div>
        </div>
        <div class="mt-4 flex items-center gap-1.5 text-[0.75rem] font-semibold">
          <span class="rounded-md bg-white/10 px-2 py-1">Routes</span>→
          <span class="rounded-md bg-white/10 px-2 py-1">auth:sanctum + RBAC</span>→
          <span class="rounded-md bg-white/10 px-2 py-1">Controllers</span>
        </div>
        <p class="mt-4 text-xs font-bold uppercase tracking-wider text-primary-300">Service layer (logika prediksi)</p>
        <div class="mt-2 grid gap-1.5">
          <div
            v-for="(s, i) in services"
            :key="s"
            class="rv-right flex items-center gap-2 rounded-lg px-3 py-1.5 font-mono text-[0.8rem]"
            :class="s === 'MonteCarloService' ? 'bg-primary-600 text-white shadow-lg shadow-primary-600/40' : 'bg-white/5 text-slate-200 ring-1 ring-white/10'"
            :style="{ '--d': i + 6 }"
          >
            <span class="h-1.5 w-1.5 rounded-full" :class="s === 'MonteCarloService' ? 'bg-amber-300' : 'bg-primary-400'"></span>{{ s }}
          </div>
        </div>
        <div class="mt-auto flex gap-2 pt-3 text-[0.72rem] text-slate-400">
          <span class="rounded bg-white/5 px-2 py-0.5">Eloquent ORM</span>
          <span class="rounded bg-white/5 px-2 py-0.5">Job queue (tabel jobs MySQL + cron)</span>
        </div>
      </div>

      <div class="connector hidden w-14 flex-col items-center justify-center gap-2 md:flex">
        <div class="pipe"><span></span></div>
        <span class="rounded-md bg-slate-700 px-1.5 py-0.5 text-[0.6rem] font-bold text-white">SQL</span>
        <div class="pipe reverse"><span></span></div>
      </div>

      <!-- Data -->
      <div class="rv-right flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200" style="--d: 7">
        <div class="flex items-center gap-2">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-100 text-cyan-600"><Database class="h-5 w-5" /></span>
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Data tier</p>
            <p class="font-bold text-slate-900">MySQL (3NF)</p>
          </div>
        </div>
        <div class="mt-4 space-y-1.5 text-sm text-slate-600">
          <p v-for="t in ['users & roles', 'master data', 'opportunities', 'sales_transactions', 'sales_targets', 'forecast_runs', 'forecast_results', 'user_activity_logs']" :key="t" class="font-mono text-[0.8rem]">▸ {{ t }}</p>
        </div>
        <p class="mt-auto pt-3 text-xs text-slate-400">Deploy: salestrack.digitalpresisi.com</p>
      </div>
    </div>
  </SlideFrame>
</template>

<style scoped>
.pipe {
  position: relative;
  height: 0.35rem;
  width: 100%;
  overflow: hidden;
  border-radius: 9999px;
  background: #e0e7ff;
}
.pipe span {
  position: absolute;
  inset: 0;
  width: 40%;
  border-radius: 9999px;
  background: linear-gradient(90deg, transparent, #6366f1, transparent);
  animation: pipe 1.6s linear infinite;
}
.pipe.reverse span {
  animation-direction: reverse;
  background: linear-gradient(90deg, transparent, #06b6d4, transparent);
}
@keyframes pipe {
  from {
    transform: translateX(-100%);
  }
  to {
    transform: translateX(250%);
  }
}
</style>
