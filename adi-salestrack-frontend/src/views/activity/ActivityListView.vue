<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { activitiesApi, type Activity, type ActivitySummary } from '@/api/activities'
import { usersApi, type User } from '@/api/users'
import { usePagination } from '@/composables/usePagination'
import { useFormat } from '@/composables/useFormat'
import { useUiStore } from '@/stores/ui'
import { useAuthStore } from '@/stores/auth'
import { getApiErrorMessage } from '@/utils/form'
import { ACTIVITY_STATUSES, ACTIVITY_TYPES, badgeColor } from '@/constants'
import BaseBadge from '@/components/common/BaseBadge.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import Pagination from '@/components/common/Pagination.vue'
import SearchInput from '@/components/common/SearchInput.vue'
import {
  AlertTriangle,
  Calendar,
  CheckCircle2,
  Clock,
  ListChecks,
  Mail,
  Phone,
  Repeat,
  StickyNote,
  ExternalLink,
} from 'lucide-vue-next'

const router = useRouter()
const ui = useUiStore()
const auth = useAuthStore()
const { formatDate } = useFormat()

const canViewAll = computed(() => auth.isAdmin || auth.isSalesManager || auth.isManagement)

type Period = '' | 'today' | 'upcoming' | 'overdue'
const periodTabs: { key: Period; label: string }[] = [
  { key: '', label: 'Semua' },
  { key: 'today', label: 'Hari Ini' },
  { key: 'upcoming', label: 'Akan Datang' },
  { key: 'overdue', label: 'Terlambat' },
]

const filters = ref<Record<string, unknown>>({
  period: '' as Period,
  type: undefined,
  status: undefined,
  user_id: undefined,
})

const summary = ref<ActivitySummary | null>(null)
const users = ref<User[]>([])

const page = usePagination(async (params) => {
  const clean = Object.fromEntries(Object.entries(filters.value).filter(([, v]) => v !== undefined && v !== ''))
  const res = await activitiesApi.listAll({ ...clean, ...params })
  summary.value = res.summary
  return res
})

const activityIcons: Record<string, typeof Phone> = {
  CALL: Phone,
  MEETING: Calendar,
  EMAIL: Mail,
  FOLLOW_UP: Repeat,
  NOTE: StickyNote,
  TASK: ListChecks,
}

const typeLabels: Record<string, string> = {
  CALL: 'Telepon',
  MEETING: 'Meeting',
  EMAIL: 'Email',
  FOLLOW_UP: 'Follow Up',
  NOTE: 'Catatan',
  TASK: 'Tugas',
}

function dayKey(value?: string | null): string {
  if (!value) return 'none'
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return 'none'
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

function dayLabel(key: string): string {
  if (key === 'none') return 'Tanpa jadwal'
  const today = dayKey(new Date().toISOString())
  const tomorrow = dayKey(new Date(Date.now() + 86400000).toISOString())
  const yesterday = dayKey(new Date(Date.now() - 86400000).toISOString())
  if (key === today) return 'Hari ini'
  if (key === tomorrow) return 'Besok'
  if (key === yesterday) return 'Kemarin'
  return new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }).format(
    new Date(`${key}T00:00:00`),
  )
}

/** Activity dikelompokkan per tanggal agar tampil sebagai timeline. */
const groups = computed(() => {
  const map = new Map<string, Activity[]>()
  for (const a of page.items as Activity[]) {
    const k = dayKey(a.scheduled_at)
    if (!map.has(k)) map.set(k, [])
    map.get(k)!.push(a)
  }
  return Array.from(map.entries()).map(([key, items]) => ({ key, label: dayLabel(key), items }))
})

function isOverdue(a: Activity): boolean {
  if (a.status !== 'OPEN' || !a.scheduled_at) return false
  return dayKey(a.scheduled_at) < dayKey(new Date().toISOString())
}

function canChange(a: Activity): boolean {
  return auth.isAdmin || auth.isSalesManager || a.user?.id === auth.user?.id
}

async function markDone(a: Activity) {
  try {
    await activitiesApi.setStatus(a.id, 'DONE')
    ui.notify('success', 'Activity ditandai selesai')
    page.load()
  } catch (e) {
    ui.notify('error', getApiErrorMessage(e))
  }
}

watch(
  filters,
  () => {
    if (page.currentPage !== 1) page.currentPage = 1
    else page.load()
  },
  { deep: true },
)

onMounted(async () => {
  page.perPage = 20
  page.load()
  if (canViewAll.value) {
    users.value = await usersApi.list({ per_page: 100 }).then((r) => r.data).catch(() => [])
  }
})
</script>

<template>
  <div class="space-y-4">
    <!-- Ringkasan -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div class="card p-4">
        <p class="text-xs text-slate-500">Total Activity</p>
        <p class="mt-1 text-2xl font-bold text-slate-900">{{ summary?.total ?? '-' }}</p>
      </div>
      <div class="card p-4">
        <p class="flex items-center gap-1 text-xs text-slate-500"><Clock class="h-3.5 w-3.5" /> Masih Open</p>
        <p class="mt-1 text-2xl font-bold text-blue-600">{{ summary?.open ?? '-' }}</p>
      </div>
      <button
        type="button"
        class="card p-4 text-left transition hover:ring-2 hover:ring-red-200"
        @click="filters.period = 'overdue'"
      >
        <p class="flex items-center gap-1 text-xs text-slate-500"><AlertTriangle class="h-3.5 w-3.5" /> Terlambat</p>
        <p class="mt-1 text-2xl font-bold text-red-600">{{ summary?.overdue ?? '-' }}</p>
      </button>
      <div class="card p-4">
        <p class="flex items-center gap-1 text-xs text-slate-500"><CheckCircle2 class="h-3.5 w-3.5" /> Selesai</p>
        <p class="mt-1 text-2xl font-bold text-emerald-600">{{ summary?.done ?? '-' }}</p>
      </div>
    </div>

    <!-- Filter -->
    <div class="flex flex-wrap items-end gap-3">
      <SearchInput v-model="page.search" class="w-full max-w-xs" placeholder="Cari subjek/opportunity..." @search="page.load()" />
      <div>
        <label class="label">Tipe</label>
        <select v-model="filters.type" class="input !w-36">
          <option :value="undefined">Semua Tipe</option>
          <option v-for="t in ACTIVITY_TYPES" :key="t" :value="t">{{ typeLabels[t] ?? t }}</option>
        </select>
      </div>
      <div>
        <label class="label">Status</label>
        <select v-model="filters.status" class="input !w-36">
          <option :value="undefined">Semua Status</option>
          <option v-for="s in ACTIVITY_STATUSES" :key="s" :value="s">{{ s }}</option>
        </select>
      </div>
      <div v-if="canViewAll">
        <label class="label">Sales</label>
        <select v-model="filters.user_id" class="input !w-44">
          <option :value="undefined">Semua Sales</option>
          <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
        </select>
      </div>
      <div class="ml-auto flex rounded-lg border border-slate-200 bg-white p-0.5">
        <button
          v-for="t in periodTabs"
          :key="t.key"
          type="button"
          class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors"
          :class="filters.period === t.key ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
          @click="filters.period = t.key"
        >
          {{ t.label }}
        </button>
      </div>
    </div>

    <!-- Timeline -->
    <div class="card overflow-hidden">
      <div v-if="page.loading" class="space-y-3 p-5">
        <div v-for="i in 4" :key="i" class="h-14 animate-pulse rounded-lg bg-slate-100"></div>
      </div>
      <EmptyState
        v-else-if="groups.length === 0"
        title="Belum ada activity"
        subtitle="Activity (telepon, meeting, email, follow up) dicatat dari halaman detail opportunity"
      >
        <template #icon><Clock class="h-6 w-6" /></template>
      </EmptyState>
      <div v-else>
        <section v-for="g in groups" :key="g.key">
          <h4 class="sticky top-0 border-b border-slate-100 bg-slate-50 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
            {{ g.label }}
          </h4>
          <ul class="divide-y divide-slate-100">
            <li v-for="a in g.items" :key="a.id" class="flex items-start gap-3 px-5 py-3">
              <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="badgeColor(a.type)">
                <component :is="activityIcons[a.type] ?? Clock" class="h-4 w-4" />
              </div>
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                  <p class="text-sm font-medium text-slate-800">{{ a.subject || typeLabels[a.type] || a.type }}</p>
                  <span
                    v-if="isOverdue(a)"
                    class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-medium text-red-700"
                  >Terlambat</span>
                </div>
                <p v-if="a.description" class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ a.description }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                  <BaseBadge :value="a.type" size="xs" />
                  <BaseBadge :value="a.status" size="xs" />
                  <span class="text-[11px] text-slate-400">
                    {{ a.scheduled_at ? formatDate(a.scheduled_at, true) : 'Tanpa jadwal' }} · {{ a.user?.name ?? '-' }}
                  </span>
                </div>
                <button
                  v-if="a.opportunity"
                  type="button"
                  class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-primary-600 hover:underline"
                  @click="router.push(`/opportunities/${a.opportunity.id}`)"
                >
                  <ExternalLink class="h-3 w-3" />
                  {{ a.opportunity.title || `Opportunity #${a.opportunity.id}` }}
                  <span v-if="a.opportunity.company" class="font-normal text-slate-400">· {{ a.opportunity.company.name }}</span>
                </button>
              </div>
              <button
                v-if="a.status === 'OPEN' && canChange(a)"
                type="button"
                class="btn-secondary btn-sm shrink-0"
                @click="markDone(a)"
              >
                <CheckCircle2 class="h-3.5 w-3.5" /> Selesai
              </button>
            </li>
          </ul>
        </section>
      </div>
      <Pagination
        :current-page="page.currentPage"
        :last-page="page.lastPage"
        :total="page.total"
        :pages="page.pages"
        @change="page.go"
      />
    </div>
  </div>
</template>
