import { http } from '@/api/http'
import type { Resource } from '@/shared/types'
import type { DashboardSummary } from './types'

export const dashboardApi = {
  async summary(): Promise<DashboardSummary> {
    const { data } = await http.get<Resource<DashboardSummary>>('/admin/dashboard')
    return data.data
  },
}
