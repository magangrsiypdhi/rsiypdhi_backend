import '@inertiajs/core'
import type { DashboardRsMenu, UserAuth } from '../lib/types'

/**
 * Shared Inertia props provided by `HandleInertiaRequests::share()`.
 *
 * Augmenting Inertia's config here makes `usePage()` aware of shared props
 * everywhere without repeating the same local prop types on every page.
 */
declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            auth?: {
                user?: UserAuth | null
            }
            menuItems?: DashboardRsMenu[]
            flash?: {
                success?: string | null
                error?: string | null
            }
            hcaptcha?: {
                siteKey?: string
                skipLoginCaptcha?: boolean
            }
        }
    }
}
