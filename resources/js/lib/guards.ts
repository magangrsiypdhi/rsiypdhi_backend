import { api } from './axios'
import type { DashboardRsMenu, UserAuth } from './types'

export async function requireUserAuth() {
    const response = await api.get('/api/auth/current_user')
    return response.data as UserAuth
}

type RequireUserGroupIds = {
    isExist: boolean
}

export function requireUserGroupIds(userAuth: UserAuth, roles: string[]): RequireUserGroupIds {
    const isExist = userAuth.groups.some((group) => roles.includes(group.id))
    return { isExist }
}

export async function requireDashboardListMenu() {
    const data = await api.get('/api/dashboard/layout/menu_items?formatter=tree')
    return data.data as DashboardRsMenu[]
}
