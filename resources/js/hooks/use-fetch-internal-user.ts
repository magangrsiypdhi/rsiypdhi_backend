import { useQuery } from '@tanstack/react-query'
import { api } from '~/lib/axios'
import type { DashboardRsMenu, UserAuth } from '~/lib/types'

export function useFetchInternalUser() {
    const {
        data: userData,
        isLoading: isUserDataLoading,
        isError: isUserDataErr,
        error: userErr,
    } = useQuery({
        queryKey: ['internal-user'],
        queryFn: async () => {
            const response = await api.get('/api/auth/current_user')
            return response.data as UserAuth
        },
    })

    const {
        data: menuData,
        isLoading: isMenuDataLoading,
        isError: isMenuDataErr,
        error: menuErr,
    } = useQuery({
        queryKey: ['dashboard-layout-sidebar'],
        queryFn: async () => {
            const response = await api.get('/api/dashboard/layout/menu_items?formatter=tree')
            return response.data as DashboardRsMenu[]
        },
    })

    return {
        internalUser: { userData, isUserDataLoading, isUserDataErr, userErr },
        dashboardLayoutSidebar: { menuData, isMenuDataLoading, isMenuDataErr, menuErr },
    }
}
