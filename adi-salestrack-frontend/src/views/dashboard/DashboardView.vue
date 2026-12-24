<script setup lang="ts">
import UserAvatar from '@/components/common/UserAvatar.vue'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { analyticsApi } from '@/api/analytics'
import { useFormat } from '@/composables/useFormat'
import { useUiStore } from '@/stores/ui'
import { useAuthStore } from '@/stores/auth'
import {
  Banknote,
  Layers,
  Trophy,
  Percent,
  Briefcase,
  TrendingUp,
  Target,
} from 'lucide-vue-next'
import PeriodFilter from '@/components/common/PeriodFilter.vue'
import { periodLabel, periodParams, isAllPeriod } from '@/utils/period'
import { usePeriodFilter } from '@/composables/usePeriodFilter'
import BaseChart from '@/components/charts/BaseChart.vue'
import AchievementBar from '@/components/analytics/AchievementBar.vue'
import KpiCard from '@/components/analytics/KpiCard.vue'
import BaseBadge from '@/components/common/BaseBadge.vue'
import type { DashboardData } from '@/api/analytics'
import { rupiahAxisTick, rupiahTooltipLabel } from '@/utils/chartFormat'

const { formatRupiah, formatRupiahCompact, formatPercent } = useFormat()
const ui = useUiStore()
const router = useRouter()
const auth = useAuthStore()

const showForecast = computed(() => auth.canAccess('published_forecasts'))
const showOpportunities = computed(() => auth.canAccess('opportunities'))

const period = usePeriodFilter()
const loading = ref(true)
const data = ref<DashboardData | null>(null)

async function load() {
  loading.value = true
  try {
    data.value = await analyticsApi.dashboard(periodParams(period.value))
  } catch (e) {
    ui.notify('error', (e as Error).message)
  } finally {
    loading.value = false
  }
}

const revenueChart = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: (data.value?.monthly_revenue ?? []).map((m) => m.month || (m as any).period),
    datasets: [
      {
        label: 'Revenue',
        data: (data.value?.monthly_revenue ?? []).map((m) => m.revenue),
        backgroundColor: 'rgba(79, 70, 229, 0.8)',
        borderRadius: 6,
      },
    ],
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: { callbacks: { label: rupiahTooltipLabel() } },
    },
    scales: {
      x: { ticks: { autoSkip: true, maxRotation: 0 } },
      y: { beginAtZero: true, ticks: { callback: rupiahAxisTick } },
    },
  },
}))

const pipelineChart = computed(() => ({
  type: 'bar' as const,
  data: {
    labels: (data.value?.pipeline_by_stage ?? []).map((s) => s.stage),
    datasets: [
      {
        label: 'Nilai Pipeline',
        data: (data.value?.pipeline_by_stage ?? []).map((s) => s.value),
        backgroundColor: ['#94a3b8', '#3b82f6', '#f59e0b', '#a855f7', '#06b6d4'],
        borderRadius: 6,
      },
    ],
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: { callbacks: { label: rupiahTooltipLabel() } },
    },
    scales: {
      x: { ticks: { autoSkip: true, maxRotation: 0 } },
      y: { beginAtZero: true, ticks: { callback: rupiahAxisTick } },
    },
  },
}))

const dealStatusItems = computed(() => {
  const d = data.value?.deal_status
  if (!d) return []
  return [
    { key: 'won', label: 'Menang (Closed Won)', count: d.won, value: d.won_value, color: '#10b981' },
    { key: 'lost', label: 'Kalah (Closed Lost)', count: d.lost, value: d.lost_value, color: '#ef4444' },
    { key: 'open', label: 'Masih Open', count: d.open, value: d.open_value, color: '#6366f1' },
  ]
})
const dealStatusTotal = computed(() => dealStatusItems.value.reduce((a, i) => a + i.count, 0))

const dealStatusChart = computed(() => ({
  type: 'doughnut' as const,
  data: {
    labels: dealStatusItems.value.map((i) => i.label),
    datasets: [
      {
        // Irisan kecil (mis. deal kalah/open) diberi lebar minimum 4% agar tetap terlihat;
        // angka sebenarnya tetap ditampilkan di tooltip dan legenda.
        data: dealStatusItems.value.map((i) =>
          i.count > 0 ? Math.max(i.count, dealStatusTotal.value * 0.04) : 0,
        ),
        backgroundColor: dealStatusItems.value.map((i) => i.color),
        borderColor: '#ffffff',
        borderWidth: 2,
      },
    ],
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '62%',
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: (ctx: any) => {
            const item = dealStatusItems.value[ctx.dataIndex]
            const pct = dealStatusTotal.value ? (item.count / dealStatusTotal.value) * 100 : 0
            return `${item.count} deal (${pct.toFixed(1).replace('.', ',')}%) · ${formatRupiahCompact(item.value)}`
          },
        },
      },
    },
  },
}))

function openOpportunity(id: number) {
  router.push({ name: 'opportunity-detail', params: { id } })
}

onMounted(load)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-lg font-semibold text-slate-900">Halo, {{ auth.user?.name?.split(' ')[0] }}!</h2>
        <p class="text-sm text-slate-500">
          {{ auth.isSales ? 'Ringkasan performa penjualan Anda.' : 'Ringkasan performa penjualan semua team sales.' }}
        </p>
      </div>
      <div class="flex items-center gap-2">
        <label class="text-sm font-medium text-slate-700">Periode:</label>
        <PeriodFilter v-model="period" @change="load" />
      </div>
    </div>

    <div class="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 lg:grid-cols-4">
      <KpiCard title="Total Revenue" :value="formatRupiahCompact(data?.total_revenue)" :exact="formatRupiah(data?.total_revenue)" :loading="loading" :icon="Banknote" color="emerald" />
      <KpiCard title="Total Pipeline" :value="formatRupiahCompact(data?.total_pipeline)" :exact="formatRupiah(data?.total_pipeline)" :loading="loading" :icon="Layers" color="indigo" />
      <KpiCard title="Won Revenue" :value="formatRupiahCompact(data?.won_revenue)" :exact="formatRupiah(data?.won_revenue)" :loading="loading" :icon="Trophy" color="cyan" />
      <KpiCard title="Win Rate" :value="formatPercent(data?.win_rate)" :loading="loading" :icon="Percent" color="purple" />
    </div>
    <div class="grid grid-cols-1 gap-4" :class="showForecast ? 'min-[420px]:grid-cols-2 lg:grid-cols-3' : ''">
      <KpiCard title="Average Deal Size" :value="formatRupiahCompact(data?.average_deal_size)" :exact="formatRupiah(data?.average_deal_size)" :loading="loading" :icon="Briefcase" color="blue" />
      <KpiCard v-if="showForecast" title="Forecast Revenue" :value="formatRupiahCompact(data?.forecast_revenue)" :exact="formatRupiah(data?.forecast_revenue)" :loading="loading" :icon="TrendingUp" color="amber" />
      <KpiCard v-if="showForecast" title="Target Probability" :value="formatPercent(data?.target_probability)" :loading="loading" :icon="Target" color="indigo" />
    </div>

    <div v-if="data?.sales_target" class="card p-5">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h3 class="text-sm font-semibold text-slate-800">
          {{ auth.isSales ? 'Target dan Realisasi Anda' : 'Target dan Realisasi Tim' }} · {{ periodLabel(period) }}
        </h3>
        <p class="text-sm tabular-nums text-slate-600">
          <span :title="formatRupiah(data.sales_target.realization)">{{ formatRupiahCompact(data.sales_target.realization) }}</span>
          dari
          <span :title="formatRupiah(data.sales_target.target)">{{ formatRupiahCompact(data.sales_target.target) }}</span>
        </p>
      </div>
      <AchievementBar class="mt-3" :value="data.sales_target.achievement" />
    </div>

    <div class="card p-5">
      <h3 class="mb-4 text-sm font-semibold text-slate-800">Revenue {{ isAllPeriod(period) ? '(Semua Periode)' : `Bulanan ${periodLabel(period)}` }}</h3>
      <BaseChart v-if="data?.monthly_revenue?.length" :config="revenueChart" :height="280" />
      <p v-else-if="!loading" class="py-16 text-center text-sm text-slate-500">Belum ada data revenue</p>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
      <div class="card p-5">
        <div class="mb-4 flex items-baseline justify-between gap-2">
          <h3 class="text-sm font-semibold text-slate-800">Status Deal</h3>
          <span class="text-xs text-slate-500">{{ dealStatusTotal }} opportunity · {{ periodLabel(period) }}</span>
        </div>
        <div v-if="dealStatusTotal > 0" class="flex flex-col items-center gap-5 sm:flex-row">
          <div class="relative h-48 w-48 shrink-0">
            <BaseChart :config="dealStatusChart" :height="192" />
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
              <span class="text-xl font-semibold tabular-nums text-slate-900">{{ formatPercent(data?.win_rate) }}</span>
              <span class="text-xs text-slate-500">win rate</span>
            </div>
          </div>
          <ul class="w-full space-y-3">
            <li v-for="item in dealStatusItems" :key="item.key" class="flex items-center justify-between gap-3">
              <div class="flex min-w-0 items-center gap-2">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: item.color }" />
                <span class="truncate text-sm text-slate-700">{{ item.label }}</span>
              </div>
              <div class="shrink-0 text-right">
                <p class="text-sm font-semibold tabular-nums text-slate-900">{{ item.count }} deal</p>
                <p class="text-xs tabular-nums text-slate-500" :title="formatRupiah(item.value)">{{ formatRupiahCompact(item.value) }}</p>
              </div>
            </li>
          </ul>
        </div>
        <p v-else-if="!loading" class="py-16 text-center text-sm text-slate-500">Belum ada data opportunity</p>
      </div>
      <div class="card p-5">
        <h3 class="mb-4 text-sm font-semibold text-slate-800">Pipeline per Stage</h3>
        <BaseChart v-if="data?.pipeline_by_stage?.length" :config="pipelineChart" :height="280" />
        <p v-else-if="!loading" class="py-16 text-center text-sm text-slate-500">Belum ada data pipeline</p>
      </div>
    </div>

    <div class="grid gap-4" :class="showOpportunities ? 'lg:grid-cols-2' : ''">
      <div v-if="showOpportunities" class="card">
        <div class="card-header">
          <h3 class="text-sm font-semibold text-slate-800">Opportunity Terbaru</h3>
          <button class="btn-ghost btn-sm" @click="router.push('/opportunities')">Lihat semua</button>
        </div>
        <div v-if="(data?.recent_opportunities ?? []).length === 0 && !loading" class="py-10 text-center text-sm text-slate-500">
          Belum ada opportunity
        </div>
        <ul v-else class="divide-y divide-slate-100">
          <li v-for="op in (data?.recent_opportunities ?? []).slice(0, 5)" :key="op.id" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
            <button class="min-w-0 flex-1 text-left" @click="openOpportunity(op.id)">
              <p class="truncate text-sm font-medium text-slate-800 hover:text-primary-600">{{ op.title }}</p>
              <p class="text-xs text-slate-500">{{ op.company?.name ?? 'Tanpa company' }}</p>
            </button>
            <div class="flex shrink-0 items-center gap-3">
              <BaseBadge :value="op.stage" size="xs" />
              <span class="text-sm font-semibold tabular-nums text-slate-800" :title="formatRupiah(op.value)">{{ formatRupiahCompact(op.value) }}</span>
            </div>
          </li>
        </ul>
      </div>

      <div class="card">
        <div class="card-header">
          <h3 class="text-sm font-semibold text-slate-800">Top Sales</h3>
        </div>
        <div v-if="(data?.top_sales ?? []).length === 0 && !loading" class="py-10 text-center text-sm text-slate-500">
          Belum ada data sales
        </div>
        <ul v-else class="divide-y divide-slate-100">
          <li v-for="s in (data?.top_sales ?? []).slice(0, 5)" :key="s.user_id" class="flex items-center justify-between gap-3 px-5 py-3">
            <div class="flex min-w-0 items-center gap-3">
              <UserAvatar :user="{ id: s.user_id, name: s.name, role: s.role, gender: s.gender, avatar: s.avatar, avatar_upload: s.avatar_upload }" size="sm" />
              <div class="min-w-0">
                <p class="truncate text-sm font-medium text-slate-800">{{ s.name }}</p>
                <p class="text-xs text-slate-500">{{ s.win_count ?? 0 }} won · {{ formatPercent(s.win_rate) }} win rate</p>
              </div>
            </div>
            <span class="shrink-0 text-sm font-semibold tabular-nums text-slate-800" :title="formatRupiah(s.revenue)">{{ formatRupiahCompact(s.revenue) }}</span>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
