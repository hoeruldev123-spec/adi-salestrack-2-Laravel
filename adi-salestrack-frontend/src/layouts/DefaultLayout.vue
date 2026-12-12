<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import {
  LayoutDashboard,
  Users,
  Shield,
  Building2,
  Factory,
  Package,
  Target,
  Activity as ActivityIcon,
  Receipt,
  BarChart3,
  TrendingUp,
  LineChart,
  LogOut,
  Menu,
  X,
  ChevronDown,
  Tags,
  ClipboardList,
  BadgeDollarSign,
  BookOpen,
  Lightbulb,
  ChevronRight,
  Home,
} from 'lucide-vue-next'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const route = useRoute()
const mobileOpen = ref(false)

const masterOpen = ref(false)

// Dashboard ("/") hanya aktif jika path persis "/", karena semua halaman
// adalah child dari route "/" dan isActive bawaan RouterLink ikut menyala.
// Menu lain aktif juga untuk sub-halaman (mis. /opportunities/5/edit).
function isMenuActive(to: string): boolean {
  if (to === '/') return route.path === '/'
  return route.path === to || route.path.startsWith(`${to}/`)
}

type MenuChild = { label: string; to: string; icon: unknown; roles?: string[] }
type MenuItem = { label: string; key: string; to?: string; icon: unknown; children?: MenuChild[] }

const allMenus: MenuItem[] = [
  { label: 'Dashboard', key: 'dashboard', to: '/', icon: LayoutDashboard },
  { label: 'Katalog Produk', key: 'catalog', to: '/catalog', icon: BookOpen },
  {
    label: 'Master Data',
    key: 'master',
    icon: Users,
    children: [
      { label: 'Users', to: '/users', icon: Users, roles: ['ADMIN', 'SALES_MANAGER'] },
      { label: 'Roles', to: '/roles', icon: Shield, roles: ['ADMIN'] },
      { label: 'Companies', to: '/companies', icon: Building2, roles: ['ADMIN', 'SALES_MANAGER', 'SALES'] },
      { label: 'Principals', to: '/principals', icon: Factory, roles: ['ADMIN', 'SALES_MANAGER'] },
      { label: 'Products', to: '/products', icon: Package, roles: ['ADMIN', 'SALES_MANAGER'] },
      { label: 'Kategori Produk', to: '/product-categories', icon: Tags, roles: ['ADMIN', 'SALES_MANAGER'] },
      { label: 'Spesifikasi Produk', to: '/product-specifications', icon: ClipboardList, roles: ['ADMIN', 'SALES_MANAGER'] },
      { label: 'Price List', to: '/price-lists', icon: BadgeDollarSign, roles: ['ADMIN', 'SALES_MANAGER'] },
    ],
  },
  { label: 'Opportunity', key: 'opportunities', to: '/opportunities', icon: Target },
  { label: 'Activity', key: 'activities', to: '/activities', icon: ActivityIcon },
  { label: 'Transaction', key: 'transactions', to: '/transactions', icon: Receipt },
  { label: 'Analytics', key: 'analytics', to: '/analytics', icon: BarChart3 },
  {
    label: 'Forecast',
    key: 'forecast',
    to: '/forecasts',
    icon: TrendingUp,
  },
  {
    label: 'Hasil Simulasi Monte Carlo',
    key: 'simulation_results',
    to: '/simulation-results',
    icon: LineChart,
  },
  {
    label: 'Rekomendasi',
    key: 'recommendations',
    to: '/recommendations',
    icon: Lightbulb,
  },
]

const menus = computed(() =>
  allMenus
    .filter((m) => auth.canAccess(m.key))
    .map((m) => (m.children ? { ...m, children: m.children.filter((c) => auth.hasRole(c.roles)) } : m))
    .filter((m) => !m.children || m.children.length > 0),
)

// ---------- Breadcrumbs ----------
// Dibangun dari path aktif dengan logika yang sama seperti isMenuActive:
// Dashboard > [grup menu] > menu (link) > [halaman induk detail] > halaman aktif.
interface Crumb {
  label: string
  to?: string
}

// Halaman turunan dari halaman detail (punya :id) -> route detail induknya.
const detailParent: Record<string, { name: string; label: string }> = {
  'opportunity-edit': { name: 'opportunity-detail', label: 'Detail Opportunity' },
  'scenario-new': { name: 'forecast-detail', label: 'Detail Forecast' },
  'forecast-evaluation': { name: 'forecast-detail', label: 'Detail Forecast' },
}

const breadcrumbs = computed<Crumb[]>(() => {
  const crumbs: Crumb[] = [{ label: 'Dashboard', to: '/' }]
  const currentTitle = (route.meta.title as string | undefined) ?? ''
  if (route.path === '/') return crumbs

  let section: { label: string; to: string; group?: string } | null = null
  for (const m of allMenus) {
    if (m.children) {
      const child = m.children.find((c) => isMenuActive(c.to))
      if (child) section = { label: child.label, to: child.to, group: m.label }
    } else if (m.to && m.to !== '/' && isMenuActive(m.to)) {
      section = { label: m.label, to: m.to }
    }
    if (section) break
  }

  if (!section) {
    if (currentTitle) crumbs.push({ label: currentTitle })
    return crumbs
  }

  if (section.group) crumbs.push({ label: section.group })

  if (route.path === section.to) {
    crumbs.push({ label: currentTitle || section.label })
    return crumbs
  }

  crumbs.push({ label: section.label, to: section.to })

  const parent = detailParent[String(route.name ?? '')]
  const id = route.params.id
  if (parent && id) {
    crumbs.push({
      label: `${parent.label} #${id}`,
      to: router.resolve({ name: parent.name, params: { id } }).fullPath,
    })
  }

  if (currentTitle) {
    crumbs.push({ label: id && !parent ? `${currentTitle} #${id}` : currentTitle })
  }
  return crumbs
})

watch(
  () => route.fullPath,
  () => {
    mobileOpen.value = false
    if (route.meta.menu === 'master') {
      masterOpen.value = true
    }
  },
  { immediate: true },
)

async function handleLogout() {
  const ok = await ui.askConfirmation({
    title: 'Keluar dari aplikasi?',
    message: 'Apakah Anda yakin ingin keluar? Anda perlu login kembali untuk mengakses ADI SalesTrack.',
    confirmLabel: 'Ya, Keluar',
    danger: true,
    variant: 'logout',
  })
  if (!ok) return
  const name = auth.user?.name
  await auth.logout()
  router.push({ name: 'landing' })
  ui.celebrate('logout', name ? `Terima kasih, ${name}. Anda telah keluar dengan aman.` : 'Anda telah keluar dengan aman.')
}

const displayRole = computed(() => {
  const map: Record<string, string> = {
    ADMIN: 'Administrator',
    SALES: 'Sales',
    SALES_MANAGER: 'Sales Manager',
    MANAGEMENT: 'Management',
  }
  return map[auth.roleName] ?? auth.roleName
})
</script>

<template>
  <div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside
      class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 transition-transform lg:translate-x-0"
      :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
        <div class="flex items-center gap-2">
          <img src="/favicon.svg" alt="ADI SalesTrack" class="h-8 w-8 shrink-0 rounded-lg" />
          <span class="text-base font-semibold text-white">ADI SalesTrack</span>
        </div>
        <button class="text-slate-400 hover:text-white lg:hidden" @click="mobileOpen = false">
          <X class="h-5 w-5" />
        </button>
      </div>

      <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        <template v-for="menu in menus" :key="menu.key">
          <div v-if="menu.children" class="mb-1">
            <button
              class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-slate-800 hover:text-white"
              @click="masterOpen = !masterOpen"
            >
              <span class="flex items-center gap-3">
                <component :is="menu.icon" class="h-4.5 w-4.5" />
                {{ menu.label }}
              </span>
              <ChevronDown class="h-4 w-4 transition-transform" :class="masterOpen ? 'rotate-180' : ''" />
            </button>
            <div v-show="masterOpen" class="mt-1 space-y-1 pl-4">
              <RouterLink
                v-for="child in menu.children"
                :key="child.to"
                v-slot="{ href, navigate }"
                :to="child.to"
                custom
              >
                <a
                  :href="href"
                  class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors"
                  :class="isMenuActive(child.to)
                    ? 'bg-slate-700 font-medium text-white'
                    : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                  @click="navigate"
                >
                  <component :is="child.icon" class="h-4 w-4" />
                  {{ child.label }}
                </a>
              </RouterLink>
            </div>
          </div>
          <RouterLink
            v-else
            v-slot="{ href, navigate }"
            :to="menu.to!"
            custom
          >
            <a
              :href="href"
              class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
              :class="isMenuActive(menu.to!)
                ? 'bg-primary-600 text-white hover:bg-primary-700'
                : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
              @click="navigate"
            >
              <component :is="menu.icon" class="h-4.5 w-4.5" />
              {{ menu.label }}
            </a>
          </RouterLink>
        </template>
      </nav>

      <div class="border-t border-slate-800 p-4">
        <div class="flex items-center gap-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-600 text-sm font-semibold text-white">
            {{ auth.user?.name?.charAt(0) || 'U' }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-white">{{ auth.user?.name }}</p>
            <p class="text-xs text-slate-400">{{ displayRole }}</p>
          </div>
          <button class="text-slate-400 hover:text-white" title="Logout" @click="handleLogout">
            <LogOut class="h-4.5 w-4.5" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Overlay -->
    <div
      v-if="mobileOpen"
      class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
      @click="mobileOpen = false"
    />

    <!-- Main -->
    <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
      <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 lg:px-6">
        <button class="text-slate-600 lg:hidden" @click="mobileOpen = true">
          <Menu class="h-5 w-5" />
        </button>
        <div class="min-w-0 flex-1">
          <h1 class="truncate text-lg font-semibold leading-tight text-slate-900">{{ (route.meta.title as string) ?? '' }}</h1>
          <nav aria-label="Breadcrumb" class="mt-0.5">
            <ol class="flex min-w-0 items-center gap-1 text-xs text-slate-500">
              <li
                v-for="(crumb, i) in breadcrumbs"
                :key="i"
                class="flex min-w-0 items-center gap-1"
                :class="i < breadcrumbs.length - 2 ? 'hidden sm:flex' : ''"
              >
                <ChevronRight v-if="i > 0" class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                <RouterLink
                  v-if="crumb.to && i < breadcrumbs.length - 1"
                  :to="crumb.to"
                  class="flex items-center gap-1 truncate hover:text-primary-600"
                >
                  <Home v-if="i === 0" class="h-3.5 w-3.5 shrink-0" />
                  {{ crumb.label }}
                </RouterLink>
                <span
                  v-else
                  class="flex items-center gap-1 truncate"
                  :class="i === breadcrumbs.length - 1 ? 'font-medium text-primary-600' : ''"
                  :aria-current="i === breadcrumbs.length - 1 ? 'page' : undefined"
                >
                  <Home v-if="i === 0" class="h-3.5 w-3.5 shrink-0" />
                  {{ crumb.label }}
                </span>
              </li>
            </ol>
          </nav>
        </div>
      </header>
      <main class="flex-1 p-4 lg:p-6">
        <RouterView />
      </main>
    </div>
  </div>
</template>
