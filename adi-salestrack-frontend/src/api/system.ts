import { apiGet, apiList, apiPut } from './http'

export interface UserActivityLog {
  id: number
  user?: { id: number; name: string; role?: string } | null
  action: string
  module: string
  description: string
  ip_address: string | null
  created_at: string
}

export const activityLogsApi = {
  list: (params?: Record<string, unknown>) => apiList<UserActivityLog>('/activity-logs', { params }),
  modules: () => apiGet<string[]>('/activity-logs/modules'),
}

export interface SystemSettings {
  company_name: string
  company_address: string
  session_hours: number
  remember_days: number
  import_max_rows: number
}

export const settingsApi = {
  get: () => apiGet<SystemSettings>('/settings'),
  update: (payload: SystemSettings) => apiPut<SystemSettings>('/settings', payload),
}
