<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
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
  ChevronsLeft,
  Home,
  PanelLeftClose,
  PanelLeftOpen,
  UserPen,
  ChevronsUpDown,
  CircleHelp,
  Keyboard,
  LifeBuoy,
  BadgeCheck,
  Flag,
  FileUp,
  Megaphone,
  Printer,
  History,
  Settings,
} from 'lucide-vue-next'
import UserAvatar from '@/components/common/UserAvatar.vue'
import { PAGE_HELP, SHORTCUTS } from '@/utils/pageHelp'
import { ROLE_LABELS } from '@/constants'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const route = useRoute()
const mobileOpen = ref(false)

// Menu akun di bagian profil sidebar (drop-up). Di-teleport ke body agar
// tidak terpotong overflow sidebar, dan tetap rapi saat sidebar diciutkan.
const accountOpen = ref(false)
const accountBtn = ref<HTMLElement | null>(null)
const accountMenuEl = ref<HTMLElement | null>(null)
const accountPos = ref<{ left: number; bottom: number; width: number }>({ left: 0, bottom: 0, width: 232 })

function placeAccountMenu() {
  const btn = accountBtn.value
  if (!btn) return
  const r = btn.getBoundingClientRect()
  if (rail.value) {
    accountPos.value = { left: r.right + 14, bottom: Math.max(8, window.innerHeight - r.bottom), width: 240 }
  } else {
    const aside = btn.closest('aside')?.getBoundingClientRect()
    const left = (aside?.left ?? 0) + 12
    const width = (aside?.width ?? 256) - 24
    accountPos.value = { left, bottom: window.innerHeight - r.top + 10, width }
  }
}

function toggleAccount() {
  hideTip()
  if (accountOpen.value) {
    accountOpen.value = false
    return
  }
  placeAccountMenu()
  accountOpen.value = true
}

// Panel bantuan (ikon ? di kanan atas).
const helpOpen = ref(false)
const helpEl = ref<HTMLElement | null>(null)
const pageHelp = computed(() => PAGE_HELP[String(route.name ?? '')] ?? null)
const adminEmail = (import.meta.env.VITE_ADMIN_EMAIL as string | undefined)?.trim() || 'admin@salestrack.app'

function onDocPointer(e: PointerEvent) {
  const t = e.target as Node
  if (accountOpen.value && !accountMenuEl.value?.contains(t) && !accountBtn.value?.contains(t)) {
    accountOpen.value = false
  }
  if (helpOpen.value && !helpEl.value?.contains(t)) helpOpen.value = false
}
function onKeyEsc(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    accountOpen.value = false
    helpOpen.value = false
  }
}
function onViewportChange() {
  if (accountOpen.value) placeAccountMenu()
}
onMounted(() => {
  document.addEventListener('pointerdown', onDocPointer)
  document.addEventListener('keydown', onKeyEsc)
  window.addEventListener('resize', onViewportChange)
})
onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onDocPointer)
  document.removeEventListener('keydown', onKeyEsc)
  window.removeEventListener('resize', onViewportChange)
})
watch(
  () => route.fullPath,
  () => {
    accountOpen.value = false
    helpOpen.value = false
  },
)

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
      { label: 'Users', to: '/users', icon: Users },
      { label: 'Roles', to: '/roles', icon: Shield },
      { label: 'Companies', to: '/companies', icon: Building2 },
      { label: 'Principals', to: '/principals', icon: Factory },
      { label: 'Products', to: '/products', icon: Package },
      { label: 'Kategori Produk', to: '/product-categories', icon: Tags },
      { label: 'Spesifikasi Produk', to: '/product-specifications', icon: ClipboardList },
      { label: 'Price List', to: '/price-lists', icon: BadgeDollarSign },
    ],
  },
  { label: 'Opportunity', key: 'opportunities', to: '/opportunities', icon: Target },
  { label: 'Activity', key: 'activities', to: '/activities', icon: ActivityIcon },
  { label: 'Transaction', key: 'transactions', to: '/transactions', icon: Receipt },
  { label: 'Validasi Transaksi', key: 'transaction_validation', to: '/transaction-validation', icon: BadgeCheck },
  { label: 'Target Penjualan', key: 'sales_targets', to: '/sales-targets', icon: Flag },
  { label: 'Impor Data Historis', key: 'sales_imports', to: '/sales-imports', icon: FileUp },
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
  { label: 'Hasil Prediksi', key: 'published_forecasts', to: '/published-forecasts', icon: Megaphone },
  { label: 'Laporan', key: 'reports', to: '/reports', icon: Printer },
  { label: 'Riwayat Aktivitas', key: 'activity_logs', to: '/activity-logs', icon: History },
  { label: 'Konfigurasi Sistem', key: 'settings', to: '/settings', icon: Settings },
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

// ---------- Sidebar ciut (rail ikon) ----------
// Hanya berlaku di desktop (lg). Di mobile sidebar tetap drawer penuh.
const isDesktop = ref(typeof window !== 'undefined' && window.matchMedia('(min-width: 1024px)').matches)
const rail = computed(() => ui.sidebarCollapsed && isDesktop.value)
watch(rail, () => (accountOpen.value = false))

const masterMenuActive = computed(() =>
  allMenus.some((m) => m.children?.some((c) => auth.hasRole(c.roles) && isMenuActive(c.to))),
)

// Tooltip label saat rail (di-teleport ke body agar tidak terpotong overflow nav).
const tip = ref<{ label: string; top: number; left: number } | null>(null)
function showTip(e: Event, label: string) {
  if (!rail.value || flyout.value) return
  const r = (e.currentTarget as HTMLElement).getBoundingClientRect()
  tip.value = { label, top: r.top + r.height / 2, left: r.right + 12 }
}
function hideTip() {
  tip.value = null
}

// Flyout submenu Master Data saat rail.
const flyout = ref<{ top: number; left: number } | null>(null)
const flyoutEl = ref<HTMLElement | null>(null)
function onMasterClick(e: Event) {
  if (!rail.value) {
    masterOpen.value = !masterOpen.value
    return
  }
  if (flyout.value) {
    flyout.value = null
    return
  }
  hideTip()
  const r = (e.currentTarget as HTMLElement).getBoundingClientRect()
  const estHeight = 56 + (menus.value.find((m) => m.children)?.children?.length ?? 0) * 38
  const top = Math.max(8, Math.min(r.top - 8, window.innerHeight - estHeight - 8))
  flyout.value = { top, left: r.right + 12 }
}
function closeFlyout() {
  flyout.value = null
}
function onDocPointerDown(e: PointerEvent) {
  if (!flyout.value) return
  const t = e.target as Node
  if (flyoutEl.value?.contains(t)) return
  if (t instanceof Element && t.closest('[data-sb-master]')) return
  closeFlyout()
}

function toggleSidebar() {
  hideTip()
  closeFlyout()
  ui.toggleSidebar()
}

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && flyout.value) {
    closeFlyout()
    return
  }
  // Ctrl/Cmd + B = ciutkan / lebarkan sidebar (desktop)
  if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'b' && isDesktop.value) {
    const el = e.target as HTMLElement | null
    if (el?.isContentEditable) return
    e.preventDefault()
    toggleSidebar()
  }
}

let mql: MediaQueryList | null = null
function onMediaChange(e: MediaQueryListEvent) {
  isDesktop.value = e.matches
  if (e.matches) mobileOpen.value = false
  hideTip()
  closeFlyout()
}

onMounted(() => {
  mql = window.matchMedia('(min-width: 1024px)')
  isDesktop.value = mql.matches
  mql.addEventListener('change', onMediaChange)
  document.addEventListener('pointerdown', onDocPointerDown, true)
  window.addEventListener('keydown', onKeydown)
  window.addEventListener('resize', closeFlyout)
})
onBeforeUnmount(() => {
  mql?.removeEventListener('change', onMediaChange)
  document.removeEventListener('pointerdown', onDocPointerDown, true)
  window.removeEventListener('keydown', onKeydown)
  window.removeEventListener('resize', closeFlyout)
})

watch(rail, () => {
  hideTip()
  closeFlyout()
})

watch(
  () => route.fullPath,
  () => {
    mobileOpen.value = false
    closeFlyout()
    hideTip()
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

const displayRole = computed(() => ROLE_LABELS[auth.roleName] ?? auth.roleName)
</script>

<template>
  <div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside
      class="sidebar fixed inset-y-0 left-0 z-40 flex flex-col bg-slate-900 lg:translate-x-0"
      :class="[mobileOpen ? 'translate-x-0' : '-translate-x-full', rail ? 'is-rail w-[68px]' : 'w-64']"
    >
      <!-- Tombol ciut di tepi sidebar (desktop) -->
      <button
        type="button"
        class="sb-edge-toggle absolute -right-3 top-[22px] z-10 hidden h-6 w-6 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 shadow-md hover:border-primary-300 hover:text-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 lg:flex"
        :aria-label="rail ? 'Lebarkan sidebar' : 'Ciutkan sidebar'"
        :title="rail ? 'Lebarkan sidebar (Ctrl+B)' : 'Ciutkan sidebar (Ctrl+B)'"
        @click="toggleSidebar"
      >
        <ChevronsLeft class="sb-chevron h-3.5 w-3.5" />
      </button>

      <div class="flex h-16 shrink-0 items-center justify-between overflow-hidden border-b border-slate-800 px-[18px]">
        <div class="flex min-w-0 items-center gap-2">
          <img src="/favicon.svg" alt="ADI SalesTrack" class="sb-logo h-8 w-8 shrink-0 rounded-lg" />
          <span class="sb-label text-base font-semibold text-white">ADI SalesTrack</span>
        </div>
        <button class="text-slate-400 hover:text-white lg:hidden" @click="mobileOpen = false">
          <X class="h-5 w-5" />
        </button>
      </div>

      <nav class="flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 py-4" @scroll.passive="hideTip(); closeFlyout()">
        <template v-for="menu in menus" :key="menu.key">
          <div v-if="menu.children" class="mb-1">
            <button
              type="button"
              data-sb-master
              class="sb-item group relative flex w-full items-center justify-between rounded-lg px-[13px] py-2 text-sm font-medium transition-colors"
              :class="rail && (masterMenuActive || flyout)
                ? 'bg-slate-700 text-white'
                : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
              :aria-expanded="rail ? !!flyout : masterOpen"
              :aria-label="menu.label"
              @click="onMasterClick"
              @mouseenter="showTip($event, menu.label)"
              @mouseleave="hideTip"
              @focus="showTip($event, menu.label)"
              @blur="hideTip"
            >
              <span class="flex min-w-0 items-center gap-3">
                <component :is="menu.icon" class="sb-icon h-4.5 w-4.5 shrink-0" />
                <span class="sb-label">{{ menu.label }}</span>
              </span>
              <span class="sb-label flex shrink-0">
                <ChevronDown class="h-4 w-4 transition-transform duration-300" :class="masterOpen ? 'rotate-180' : ''" />
              </span>
              <span
                v-if="rail && masterMenuActive"
                class="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-primary-400"
              />
            </button>
            <!-- Submenu: tinggi dianimasikan dengan grid-rows 0fr -> 1fr -->
            <div class="sb-collapse grid" :class="masterOpen && !rail ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
              <div class="min-h-0 overflow-hidden">
                <div class="mt-1 space-y-1 pl-4" :class="masterOpen && !rail ? 'sb-sub-open' : ''">
                  <RouterLink
                    v-for="(child, ci) in menu.children"
                    :key="child.to"
                    v-slot="{ href, navigate }"
                    :to="child.to"
                    custom
                  >
                    <a
                      :href="href"
                      class="sb-sub flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2 text-sm transition-colors"
                      :style="{ '--i': ci }"
                      :tabindex="masterOpen && !rail ? 0 : -1"
                      :class="isMenuActive(child.to)
                        ? 'bg-slate-700 font-medium text-white'
                        : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                      @click="navigate"
                    >
                      <component :is="child.icon" class="h-4 w-4 shrink-0" />
                      {{ child.label }}
                    </a>
                  </RouterLink>
                </div>
              </div>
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
              class="sb-item group flex items-center gap-3 rounded-lg px-[13px] py-2 text-sm font-medium transition-colors"
              :class="isMenuActive(menu.to!)
                ? 'bg-primary-600 text-white shadow-lg shadow-primary-900/40 hover:bg-primary-700'
                : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
              :aria-label="rail ? menu.label : undefined"
              @click="navigate"
              @mouseenter="showTip($event, menu.label)"
              @mouseleave="hideTip"
              @focus="showTip($event, menu.label)"
              @blur="hideTip"
            >
              <component :is="menu.icon" class="sb-icon h-4.5 w-4.5 shrink-0" />
              <span class="sb-label">{{ menu.label }}</span>
            </a>
          </RouterLink>
        </template>
      </nav>

      <div class="shrink-0 overflow-hidden border-t border-slate-800 py-3 transition-[padding] duration-300" :class="rail ? 'px-2.5' : 'px-3'">
        <button
          ref="accountBtn"
          type="button"
          class="sb-account flex w-full items-center gap-3 rounded-xl p-1.5 text-left transition-colors hover:bg-slate-800/80"
          :class="[rail ? 'justify-center' : '', accountOpen ? 'bg-slate-800/80' : '']"
          aria-haspopup="menu"
          :aria-expanded="accountOpen"
          aria-label="Menu akun"
          @click="toggleAccount"
          @mouseenter="showTip($event, `${auth.user?.name ?? ''} · ${displayRole}`)"
          @mouseleave="hideTip"
        >
          <UserAvatar :user="auth.user" size="md" class="ring-2 ring-slate-700" />
          <span v-if="!rail" class="sb-label min-w-0 flex-1">
            <span class="block truncate text-sm font-medium text-white">{{ auth.user?.name }}</span>
            <span class="block truncate text-xs text-slate-400">{{ auth.user?.position || displayRole }}</span>
          </span>
          <ChevronsUpDown
            v-if="!rail"
            class="sb-label h-4 w-4 shrink-0 text-slate-400 transition-transform duration-300"
            :class="accountOpen ? 'rotate-180 text-white' : ''"
          />
        </button>
      </div>
    </aside>

    <!-- Menu akun (drop-up dari profil sidebar) -->
    <Teleport to="body">
      <Transition name="acc">
        <div
          v-if="accountOpen"
          ref="accountMenuEl"
          class="acc-menu fixed z-[70] overflow-hidden rounded-2xl bg-slate-900 p-1.5 shadow-2xl ring-1 ring-slate-700"
          :class="rail ? 'is-side' : ''"
          :style="{ left: `${accountPos.left}px`, bottom: `${accountPos.bottom}px`, width: `${accountPos.width}px` }"
          role="menu"
        >
          <div class="acc-item flex items-center gap-3 rounded-xl px-2.5 py-2.5" style="--i: 0">
            <UserAvatar :user="auth.user" size="lg" class="ring-2 ring-slate-700" />
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-white">{{ auth.user?.name }}</p>
              <p class="truncate text-xs text-slate-400">{{ auth.user?.email }}</p>
              <span class="mt-1 inline-flex rounded-full bg-primary-500/15 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-primary-300">
                {{ displayRole }}
              </span>
            </div>
          </div>
          <div class="my-1 h-px bg-slate-800" />
          <RouterLink
            to="/profile"
            role="menuitem"
            class="acc-item flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors"
            :class="route.name === 'profile' ? 'bg-primary-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
            style="--i: 1"
          >
            <UserPen class="h-4 w-4" /> Edit Profil
          </RouterLink>
          <button
            type="button"
            role="menuitem"
            class="acc-item flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-slate-300 transition-colors hover:bg-slate-800 hover:text-white"
            style="--i: 2"
            @click="accountOpen = false; toggleSidebar()"
          >
            <component :is="ui.sidebarCollapsed ? PanelLeftOpen : PanelLeftClose" class="h-4 w-4" />
            {{ ui.sidebarCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar' }}
            <kbd class="ml-auto hidden rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-400 lg:inline">Ctrl+B</kbd>
          </button>
          <div class="my-1 h-px bg-slate-800" />
          <button
            type="button"
            role="menuitem"
            class="acc-item flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-red-400 transition-colors hover:bg-red-500/10 hover:text-red-300"
            style="--i: 3"
            @click="accountOpen = false; handleLogout()"
          >
            <LogOut class="h-4 w-4" /> Keluar
          </button>
        </div>
      </Transition>
    </Teleport>

    <!-- Tooltip label menu saat sidebar diciutkan -->
    <Teleport to="body">
      <Transition name="sb-tip">
        <div
          v-if="tip && rail"
          class="sb-tooltip pointer-events-none fixed z-[60] whitespace-nowrap rounded-md bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg ring-1 ring-white/10"
          :style="{ top: `${tip.top}px`, left: `${tip.left}px` }"
          role="tooltip"
        >
          {{ tip.label }}
        </div>
      </Transition>
    </Teleport>

    <!-- Flyout submenu Master Data saat sidebar diciutkan -->
    <Teleport to="body">
      <Transition name="sb-fly">
        <div
          v-if="flyout && rail"
          ref="flyoutEl"
          class="fixed z-[60] w-56 rounded-xl bg-slate-900 p-2 shadow-2xl ring-1 ring-slate-700"
          :style="{ top: `${flyout.top}px`, left: `${flyout.left}px` }"
          role="menu"
        >
          <template v-for="menu in menus" :key="menu.key">
            <template v-if="menu.children">
              <p class="px-3 pb-1.5 pt-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ menu.label }}</p>
              <RouterLink
                v-for="(child, ci) in menu.children"
                :key="child.to"
                v-slot="{ href, navigate }"
                :to="child.to"
                custom
              >
                <a
                  :href="href"
                  role="menuitem"
                  class="sb-fly-item flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2 text-sm transition-colors"
                  :style="{ '--i': ci }"
                  :class="isMenuActive(child.to)
                    ? 'bg-primary-600 font-medium text-white'
                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                  @click="navigate"
                >
                  <component :is="child.icon" class="h-4 w-4 shrink-0" />
                  {{ child.label }}
                </a>
              </RouterLink>
            </template>
          </template>
        </div>
      </Transition>
    </Teleport>

    <!-- Overlay -->
    <Transition name="sb-overlay">
      <div
        v-if="mobileOpen"
        class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
        @click="mobileOpen = false"
      />
    </Transition>

    <!-- Main -->
    <div class="sb-main flex min-w-0 flex-1 flex-col" :class="rail ? 'lg:pl-[68px]' : 'lg:pl-64'">
      <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 lg:px-6">
        <button class="text-slate-600 lg:hidden" aria-label="Buka menu" @click="mobileOpen = true">
          <Menu class="h-5 w-5" />
        </button>
        <button
          type="button"
          class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 lg:flex"
          :aria-label="rail ? 'Lebarkan sidebar' : 'Ciutkan sidebar'"
          :title="rail ? 'Lebarkan sidebar (Ctrl+B)' : 'Ciutkan sidebar (Ctrl+B)'"
          @click="toggleSidebar"
        >
          <Transition name="sb-swap" mode="out-in">
            <PanelLeftOpen v-if="rail" class="h-5 w-5" />
            <PanelLeftClose v-else class="h-5 w-5" />
          </Transition>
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
        <div ref="helpEl" class="relative shrink-0">
          <button
            type="button"
            class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
            :class="helpOpen ? 'bg-slate-100 text-slate-900' : ''"
            aria-label="Bantuan halaman ini"
            title="Bantuan"
            :aria-expanded="helpOpen"
            @click="helpOpen = !helpOpen"
          >
            <CircleHelp class="h-5 w-5" />
          </button>
          <Transition name="help">
            <div
              v-if="helpOpen"
              class="absolute right-0 top-full z-40 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200"
              role="dialog"
              aria-label="Bantuan"
            >
              <div class="bg-gradient-to-br from-primary-600 to-primary-700 px-4 py-3 text-white">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-primary-100">Tentang halaman ini</p>
                <p class="mt-0.5 font-semibold">{{ (route.meta.title as string) ?? 'ADI SalesTrack' }}</p>
              </div>
              <div class="space-y-3 px-4 py-3 text-sm">
                <p class="text-slate-600">{{ pageHelp?.summary ?? 'Gunakan menu di sidebar untuk berpindah halaman.' }}</p>
                <ul v-if="pageHelp?.tips.length" class="space-y-1.5">
                  <li v-for="t in pageHelp.tips" :key="t" class="flex gap-2 text-slate-600">
                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary-500" />
                    <span>{{ t }}</span>
                  </li>
                </ul>
                <div class="border-t border-slate-100 pt-3">
                  <p class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-slate-500"><Keyboard class="h-3.5 w-3.5" /> Pintasan</p>
                  <div v-for="k in SHORTCUTS" :key="k.keys" class="flex items-center justify-between text-xs text-slate-600">
                    <span>{{ k.label }}</span>
                    <kbd class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono text-[10px] text-slate-500">{{ k.keys }}</kbd>
                  </div>
                </div>
                <a
                  :href="`mailto:${adminEmail}?subject=${encodeURIComponent('Bantuan ADI SalesTrack: ' + ((route.meta.title as string) ?? ''))}`"
                  class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 ring-1 ring-slate-200 transition-colors hover:bg-primary-50 hover:text-primary-700"
                >
                  <LifeBuoy class="h-4 w-4" /> Butuh bantuan? Hubungi Admin
                </a>
              </div>
            </div>
          </Transition>
        </div>
      </header>
      <main class="flex-1 p-4 lg:p-6">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<style scoped>
/* Kurva yang sama dengan popover BaseSelect: cepat di awal, mendarat halus. */
.sidebar {
  --sb-ease: cubic-bezier(0.22, 1, 0.36, 1);
  transition:
    width 0.34s var(--sb-ease),
    translate 0.3s var(--sb-ease);
}
.sb-main {
  transition: padding-left 0.34s cubic-bezier(0.22, 1, 0.36, 1);
}

/* Label memudar + bergeser saat diciutkan, muncul sedikit terlambat saat dilebarkan. */
.sb-label {
  white-space: nowrap;
  transition:
    opacity 0.22s ease 0.1s,
    translate 0.3s var(--sb-ease) 0.06s;
}
.is-rail .sb-label {
  opacity: 0;
  translate: -8px 0;
  pointer-events: none;
  transition:
    opacity 0.12s ease,
    translate 0.2s ease;
}

/* Logo berputar kecil saat berganti mode. */
.sb-logo {
  transition: rotate 0.5s var(--sb-ease), scale 0.3s var(--sb-ease);
}
.is-rail .sb-logo {
  rotate: -360deg;
  scale: 1.06;
}

.sb-chevron {
  transition: rotate 0.34s var(--sb-ease);
}
.is-rail .sb-chevron {
  rotate: 180deg;
}
.sb-edge-toggle {
  transition:
    scale 0.2s var(--sb-ease),
    color 0.15s,
    border-color 0.15s;
}
.sb-edge-toggle:hover {
  scale: 1.12;
}

/* Ikon sedikit membesar saat di-hover. */
.sb-icon {
  transition: scale 0.2s var(--sb-ease);
}
.sb-item:hover .sb-icon {
  scale: 1.12;
}

/* Submenu Master Data (mode lebar): tinggi + item berurutan. */
.sb-collapse {
  transition: grid-template-rows 0.3s var(--sb-ease);
}
.sb-sub {
  opacity: 0;
  translate: -6px 0;
  transition:
    opacity 0.15s ease,
    translate 0.2s ease,
    background-color 0.15s,
    color 0.15s;
}
.sb-sub-open .sb-sub {
  opacity: 1;
  translate: 0 0;
  transition:
    opacity 0.25s ease calc(var(--i) * 30ms + 40ms),
    translate 0.3s var(--sb-ease) calc(var(--i) * 30ms + 40ms),
    background-color 0.15s,
    color 0.15s;
}

/* Tooltip: meluncur dari kiri, dan "berpindah" halus antar menu. */
.sb-tooltip {
  translate: 0 -50%;
  transition: top 0.16s var(--sb-ease, ease);
}
.sb-tip-enter-active {
  transition:
    opacity 0.15s ease,
    margin-left 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.sb-tip-leave-active {
  transition: opacity 0.08s ease;
}
.sb-tip-enter-from,
.sb-tip-leave-to {
  opacity: 0;
  margin-left: -6px;
}

/* Flyout Master Data. */
.sb-fly-enter-active {
  transition:
    opacity 0.16s ease-out,
    scale 0.22s cubic-bezier(0.22, 1, 0.36, 1),
    translate 0.22s cubic-bezier(0.22, 1, 0.36, 1);
  transform-origin: left top;
}
.sb-fly-leave-active {
  transition:
    opacity 0.1s ease-in,
    scale 0.1s ease-in;
  transform-origin: left top;
}
.sb-fly-enter-from,
.sb-fly-leave-to {
  opacity: 0;
  scale: 0.96;
  translate: -6px 0;
}
.sb-fly-enter-active .sb-fly-item {
  animation: sb-fly-in 0.24s cubic-bezier(0.22, 1, 0.36, 1) both;
  animation-delay: calc(var(--i) * 25ms + 30ms);
}
@keyframes sb-fly-in {
  from {
    opacity: 0;
    translate: -6px 0;
  }
  to {
    opacity: 1;
    translate: 0 0;
  }
}

.sb-overlay-enter-active,
.sb-overlay-leave-active {
  transition: opacity 0.25s ease;
}
.sb-overlay-enter-from,
.sb-overlay-leave-to {
  opacity: 0;
}

.sb-swap-enter-active,
.sb-swap-leave-active {
  transition:
    opacity 0.12s ease,
    rotate 0.2s ease;
}
.sb-swap-enter-from {
  opacity: 0;
  rotate: -90deg;
}
.sb-swap-leave-to {
  opacity: 0;
  rotate: 90deg;
}

@media (prefers-reduced-motion: reduce) {
  .sidebar,
  .sb-main,
  .sb-label,
  .sb-logo,
  .sb-chevron,
  .sb-collapse,
  .sb-sub,
  .sb-tooltip {
    transition-duration: 0.01s !important;
    transition-delay: 0s !important;
  }
  .is-rail .sb-logo {
    rotate: 0deg;
  }
  .sb-fly-enter-active .sb-fly-item {
    animation: none;
  }
}
/* Menu akun: drop-up halus dari profil sidebar. */
.acc-enter-active {
  transition:
    opacity 0.22s ease-out,
    transform 0.34s cubic-bezier(0.22, 1, 0.36, 1);
  transform-origin: bottom left;
}
.acc-leave-active {
  transition:
    opacity 0.14s ease-in,
    transform 0.16s ease-in;
  transform-origin: bottom left;
}
.acc-enter-from,
.acc-leave-to {
  opacity: 0;
  transform: translateY(10px) scale(0.97);
}
.acc-menu.is-side.acc-enter-from,
.acc-menu.is-side.acc-leave-to {
  transform: translateX(-8px) scale(0.97);
}
.acc-enter-active .acc-item {
  animation: acc-item-in 0.32s cubic-bezier(0.22, 1, 0.36, 1) both;
  animation-delay: calc(var(--i, 0) * 35ms + 40ms);
}
@keyframes acc-item-in {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

/* Panel bantuan di header. */
.help-enter-active {
  transition:
    opacity 0.18s ease-out,
    transform 0.26s cubic-bezier(0.22, 1, 0.36, 1);
  transform-origin: top right;
}
.help-leave-active {
  transition:
    opacity 0.12s ease-in,
    transform 0.12s ease-in;
  transform-origin: top right;
}
.help-enter-from,
.help-leave-to {
  opacity: 0;
  transform: translateY(-6px) scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
  .acc-enter-active,
  .acc-leave-active,
  .help-enter-active,
  .help-leave-active {
    transition-duration: 0.01s !important;
  }
  .acc-enter-active .acc-item {
    animation: none;
  }
}
</style>
