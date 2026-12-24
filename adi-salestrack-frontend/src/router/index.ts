import { createRouter, createWebHistory } from 'vue-router'
import { installRouterGuards } from './guards'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/welcome',
      name: 'landing',
      component: () => import('@/views/auth/LandingView.vue'),
      meta: { title: 'Selamat Datang', public: true },
    },
    {
      // Presentasi sidang TA: halaman publik, dibuka manual lewat URL (tidak ditautkan dari /welcome).
      path: '/presentasi',
      name: 'presentasi',
      component: () => import('@/views/presentation/PresentationView.vue'),
      meta: { title: 'Presentasi Sidang', public: true },
    },
    {
      path: '/verify',
      name: 'verify',
      component: () => import('@/views/auth/VerifyView.vue'),
      meta: { title: 'Verifikasi Keamanan', public: true },
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/auth/LoginView.vue'),
      meta: { title: 'Login', public: true },
    },
    {
      path: '/',
      component: () => import('@/layouts/DefaultLayout.vue'),
      children: [
        {
          path: '',
          name: 'dashboard',
          component: () => import('@/views/dashboard/DashboardView.vue'),
          meta: { title: 'Dashboard', roles: ['ADMIN', 'SALES', 'SALES_MANAGER'] },
        },
        {
          path: 'users',
          name: 'users',
          component: () => import('@/views/master/UsersView.vue'),
          meta: { title: 'Users', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'roles',
          name: 'roles',
          component: () => import('@/views/master/RolesView.vue'),
          meta: { title: 'Roles', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'companies',
          name: 'companies',
          component: () => import('@/views/master/CompaniesView.vue'),
          meta: { title: 'Companies', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'principals',
          name: 'principals',
          component: () => import('@/views/master/PrincipalsView.vue'),
          meta: { title: 'Principals', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'products',
          name: 'products',
          component: () => import('@/views/master/ProductsView.vue'),
          meta: { title: 'Products', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'product-categories',
          name: 'product-categories',
          component: () => import('@/views/master/ProductCategoriesView.vue'),
          meta: { title: 'Kategori Produk', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'product-specifications',
          name: 'product-specifications',
          component: () => import('@/views/master/ProductSpecificationsView.vue'),
          meta: { title: 'Spesifikasi Produk', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'price-lists',
          name: 'price-lists',
          component: () => import('@/views/master/PriceListsView.vue'),
          meta: { title: 'Price List', roles: ['ADMIN'], menu: 'master' },
        },
        {
          path: 'catalog',
          name: 'catalog',
          component: () => import('@/views/catalog/ProductCatalogView.vue'),
          meta: { title: 'Katalog Produk', roles: ['ADMIN', 'SALES', 'SALES_MANAGER'], menu: 'catalog' },
        },
        {
          path: 'opportunities',
          name: 'opportunities',
          component: () => import('@/views/opportunity/OpportunityListView.vue'),
          meta: { title: 'Daftar Opportunity', roles: ['SALES', 'SALES_MANAGER'], menu: 'opportunities' },
        },
        {
          path: 'opportunities/new',
          name: 'opportunity-new',
          component: () => import('@/views/opportunity/OpportunityFormView.vue'),
          meta: { title: 'Buat Opportunity', roles: ['SALES'], menu: 'opportunities' },
        },
        {
          path: 'opportunities/:id(\\d+)',
          name: 'opportunity-detail',
          component: () => import('@/views/opportunity/OpportunityDetailView.vue'),
          meta: { title: 'Detail Opportunity', roles: ['SALES', 'SALES_MANAGER'], menu: 'opportunities' },
        },
        {
          path: 'opportunities/:id(\\d+)/edit',
          name: 'opportunity-edit',
          component: () => import('@/views/opportunity/OpportunityFormView.vue'),
          meta: { title: 'Edit Opportunity', roles: ['SALES'], menu: 'opportunities' },
        },
        {
          path: 'profile',
          name: 'profile',
          component: () => import('@/views/profile/ProfileView.vue'),
          meta: { title: 'Profil Saya', roles: ['ADMIN', 'SALES', 'SALES_MANAGER'] },
        },
        {
          path: 'activities',
          name: 'activities',
          component: () => import('@/views/activity/ActivityListView.vue'),
          meta: { title: 'Activity Sales', roles: ['SALES', 'SALES_MANAGER'], menu: 'activities' },
        },
        {
          path: 'transactions',
          name: 'transactions',
          component: () => import('@/views/transaction/TransactionListView.vue'),
          meta: { title: 'Sales Transaction', roles: ['ADMIN', 'SALES', 'SALES_MANAGER'], menu: 'transactions' },
        },
        {
          path: 'transactions/new',
          name: 'transaction-new',
          component: () => import('@/views/transaction/TransactionFormView.vue'),
          meta: { title: 'Buat Transaction', roles: ['SALES'], menu: 'transactions' },
        },
        {
          path: 'transactions/:id(\\d+)/edit',
          name: 'transaction-edit',
          component: () => import('@/views/transaction/TransactionFormView.vue'),
          meta: { title: 'Edit Transaction', roles: ['SALES'], menu: 'transactions' },
        },
        {
          path: 'transaction-validation',
          name: 'transaction-validation',
          component: () => import('@/views/transaction/TransactionValidationView.vue'),
          meta: { title: 'Validasi Transaksi', roles: ['SALES_MANAGER'], menu: 'transaction_validation' },
        },
        {
          path: 'sales-targets',
          name: 'sales-targets',
          component: () => import('@/views/target/SalesTargetView.vue'),
          meta: { title: 'Target Penjualan', roles: ['SALES_MANAGER'], menu: 'sales_targets' },
        },
        {
          path: 'sales-imports',
          name: 'sales-imports',
          component: () => import('@/views/import/SalesImportView.vue'),
          meta: { title: 'Impor Data Historis', roles: ['ADMIN'], menu: 'sales_imports' },
        },
        {
          path: 'reports',
          name: 'reports',
          component: () => import('@/views/report/ReportView.vue'),
          meta: { title: 'Laporan', roles: ['ADMIN', 'SALES', 'SALES_MANAGER'], menu: 'reports' },
        },
        {
          path: 'activity-logs',
          name: 'activity-logs',
          component: () => import('@/views/system/ActivityLogView.vue'),
          meta: { title: 'Riwayat Aktivitas Pengguna', roles: ['ADMIN'], menu: 'activity_logs' },
        },
        {
          path: 'settings',
          name: 'settings',
          component: () => import('@/views/system/SystemSettingView.vue'),
          meta: { title: 'Konfigurasi Sistem', roles: ['ADMIN'], menu: 'settings' },
        },
        {
          path: 'published-forecasts',
          name: 'published-forecasts',
          component: () => import('@/views/forecast/PublishedForecastView.vue'),
          meta: { title: 'Hasil Prediksi', roles: ['SALES', 'SALES_MANAGER'], menu: 'published_forecasts' },
        },
        {
          path: 'analytics',
          name: 'analytics',
          component: () => import('@/views/analytics/AnalyticsView.vue'),
          meta: { title: 'Analytics', roles: ['ADMIN', 'SALES', 'SALES_MANAGER'], menu: 'analytics' },
        },
        {
          path: 'forecasts',
          name: 'forecasts',
          component: () => import('@/views/forecast/ForecastListView.vue'),
          meta: { title: 'Forecast', roles: ['SALES_MANAGER'], menu: 'forecast' },
        },
        {
          path: 'forecasts/new',
          name: 'forecast-new',
          component: () => import('@/views/forecast/ForecastFormView.vue'),
          meta: { title: 'Buat Forecast Run', roles: ['SALES_MANAGER'], menu: 'forecast' },
        },
        {
          path: 'forecasts/:id(\\d+)',
          name: 'forecast-detail',
          component: () => import('@/views/forecast/ForecastDetailView.vue'),
          meta: { title: 'Detail Forecast', roles: ['SALES_MANAGER'], menu: 'forecast' },
        },
        {
          path: 'forecasts/:id(\\d+)/scenarios/new',
          name: 'scenario-new',
          component: () => import('@/views/forecast/ScenarioFormView.vue'),
          meta: { title: 'Buat Scenario', roles: ['SALES_MANAGER'], menu: 'forecast' },
        },
        {
          path: 'forecasts/:id(\\d+)/evaluation',
          name: 'forecast-evaluation',
          component: () => import('@/views/forecast/ForecastEvaluationView.vue'),
          meta: { title: 'Evaluasi Forecast', roles: ['SALES_MANAGER'], menu: 'forecast' },
        },
        {
          path: 'simulation-results',
          name: 'simulation-results',
          component: () => import('@/views/forecast/SimulationResultsView.vue'),
          meta: { title: 'Hasil Simulasi Monte Carlo', roles: ['SALES_MANAGER'], menu: 'simulation_results' },
        },
        {
          path: 'recommendations',
          name: 'recommendations',
          component: () => import('@/views/forecast/RecommendationsView.vue'),
          meta: { title: 'Rekomendasi', roles: ['SALES_MANAGER'], menu: 'recommendations' },
        },
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/error/NotFoundView.vue'),
      meta: { public: true },
    },
  ],
})

installRouterGuards(router)

export default router
