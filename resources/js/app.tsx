import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react'
import { QueryClientProvider } from '@tanstack/react-query'
import { ReactQueryDevtools } from '@tanstack/react-query-devtools'
import { createRoot } from 'react-dom/client'
import type { ComponentType, ReactNode } from 'react'
import { Toaster } from '~/components/ui/toast'
import { TooltipProvider } from '~/components/ui/tooltip'
import { queryClient } from '~/lib/queryclient'
import DashboardLayout from '~/modules/dashboard/layouts/dashboard-layout'
import AuthLayout from '~/modules/auth/layouts/auth-layout'
import AssesmentAwalLayout from '~/modules/pasien/detail/assesment-awal/layouts/assesment-awal-layout'
import EntryPemeriksaanLayout from '~/modules/pasien/detail/entry-pemeriksaan/layouts/entry-pemeriksaan-layout'
import DetailPasienLayout from '~/modules/pasien/detail/layouts/detail-pasien-layout'
import RekamMedisLayout from '~/modules/pasien/detail/rekam-medis/layouts/rekam-medis-layout'
import SuratLayout from '~/modules/pasien/detail/surat/layouts/surat-layout'

type LayoutComponent = ComponentType<{ children: ReactNode }>

/**
 * Page components resolved by name (see `routes/web.php` -> `Inertia::render`).
 */
const pages: Record<string, () => Promise<{ default: ResolvedComponent }>> = {
    'index': () => import('./index'),
    'auth/login': () => import('./modules/auth/pages/login-page'),
    'auth/ganti-password': () => import('./modules/auth/pages/ganti-password-page'),
    'dashboard/index': () => import('./modules/dashboard/pages/index-page'),
    'pasien/list': () => import('./modules/pasien/list/pages/list-pasien-page'),
    'pasien/rekam-medis': () => import('./modules/pasien/detail/rekam-medis/pages/rekam-medis-page'),
    'pasien/assesment-awal': () => import('./modules/pasien/detail/assesment-awal/pages/assesment-awal-page'),
    'pasien/surat': () => import('./modules/pasien/detail/surat/pages/surat-page'),
    'pasien/entry-pemeriksaan': () => import('./modules/pasien/detail/entry-pemeriksaan/pages/entry-pemeriksaan-page'),
}

/**
 * Layout chain per page, mirroring the nested `layout()` routes from the
 * original React Router `routes.ts` (outermost first).
 */
const pageLayouts: Record<string, LayoutComponent[]> = {
    'auth/login': [AuthLayout],
    'auth/ganti-password': [AuthLayout],
    'dashboard/index': [DashboardLayout],
    'pasien/list': [DashboardLayout],
    'pasien/rekam-medis': [DashboardLayout, DetailPasienLayout, RekamMedisLayout],
    'pasien/assesment-awal': [DashboardLayout, DetailPasienLayout, AssesmentAwalLayout],
    'pasien/surat': [DashboardLayout, DetailPasienLayout, SuratLayout],
    'pasien/entry-pemeriksaan': [DashboardLayout, DetailPasienLayout, EntryPemeriksaanLayout],
}

void createInertiaApp({
    resolve: (name) => {
        const loadPage = pages[name]

        if (!loadPage) {
            return Promise.reject(new Error(`Unknown Inertia page [${name}].`))
        }

        return loadPage().then((page) => page.default)
    },
    layout: (name) => pageLayouts[name],
    setup({ el, App, props }) {
        createRoot(el).render(
            <QueryClientProvider client={queryClient}>
                <TooltipProvider>
                    <App {...props} />
                    <Toaster />
                </TooltipProvider>
                {import.meta.env.DEV ? <ReactQueryDevtools initialIsOpen={false} /> : null}
            </QueryClientProvider>,
        )
    },
})
