import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

export function usePermissions() {
  const auth = useAuthStore()

  const isAdmin = computed(() => auth.isAdmin)
  const isSales = computed(() => auth.isSales)
  const isSalesManager = computed(() => auth.isSalesManager)

  // Master data dan pengguna hanya dikelola Admin.
  const canManageMaster = isAdmin
  // Opportunity, aktivitas, dan transaksi dicatat Sales; Manager Sales hanya melihat.
  const canManageOpportunity = isSales
  const canManageActivity = isSales
  const canManageTransaction = isSales
  const canViewAllSales = computed(() => auth.isAdmin || auth.isSalesManager)
  // Validasi, target, simulasi, dan publikasi prediksi adalah wewenang Manager Sales.
  const canValidateTransaction = isSalesManager
  const canManageForecast = isSalesManager

  return {
    auth,
    isAdmin,
    isSales,
    isSalesManager,
    canManageMaster,
    canManageOpportunity,
    canManageActivity,
    canManageTransaction,
    canViewAllSales,
    canValidateTransaction,
    canManageForecast,
  }
}
