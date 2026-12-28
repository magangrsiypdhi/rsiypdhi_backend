import {
    Check,
    ChevronRight,
    Copy,
    ExternalLink,
    FolderTree,
    Route as RouteIcon,
    Search,
    ShieldCheck,
    UserRound,
    X,
} from 'lucide-react'
import { type ReactNode, useEffect, useMemo, useState } from 'react'
import { useLocation, useNavigate } from '~/lib/router'
import { ScrollArea } from '~/components/ui/scroll-area'
import { useFetchInternalUser } from '~/hooks/use-fetch-internal-user'
import { cn } from '~/lib/utils'

// File logo ditaruh di folder public/
const LOGO_SRC = '/rsiy-pdhi-logo-1.png'

// Satu kelas transisi yang dipakai bersama oleh backdrop, pill, dan panel
const FADE_TRANSITION = 'transition-[opacity,transform,visibility] duration-200 ease-out motion-reduce:transition-none'

export type DashboardRsMenu = {
    group_id: string | null
    group_name: string | null
    menu_id: string
    parent_menu: string | null
    menu_name: string
    menu_form: string | null
    menu_url: string | null
    menu_no: string | null
    menu_image: string | null
    menu_level: string | number | null
    menu_active_status: string | null
    menu_setting_user: string | null
    menu_dir: string | null
    menu_modidate: string | null
    menu_modiby: string | null
    children: DashboardRsMenu[]
}

type Section = 'menus' | 'routes' | 'groups' | 'profile'

type AppRouteItem = {
    path: string
    label: string
    group: 'Public & Auth' | 'Dashboard' | 'Pasien' | 'Detail Pasien (:pasien_id)'
    file: string
}

const APP_ROUTES: AppRouteItem[] = [
    { path: '/', label: 'Landing / Index', group: 'Public & Auth', file: 'index.tsx' },
    { path: '/login', label: 'Login', group: 'Public & Auth', file: 'modules/auth/pages/login-page.tsx' },
    {
        path: '/ganti_password',
        label: 'Ganti Password',
        group: 'Public & Auth',
        file: 'modules/auth/pages/ganti-password-page.tsx',
    },
    { path: '/dashboard', label: 'Dashboard Home', group: 'Dashboard', file: 'modules/dashboard/pages/index-page.tsx' },
    {
        path: '/dashboard/rawat_jalan/pasien',
        label: 'Pasien Index',
        group: 'Pasien',
        file: 'modules/pasien/list/pages/index-page.tsx',
    },
    {
        path: '/dashboard/rawat_jalan/pasien/list',
        label: 'List Pasien',
        group: 'Pasien',
        file: 'modules/pasien/list/pages/list-pasien-page.tsx',
    },
    {
        path: '/dashboard/rawat_jalan/pasien/:pasien_id',
        label: 'Detail Pasien',
        group: 'Detail Pasien (:pasien_id)',
        file: 'modules/pasien/detail/pages/detail-pasien-page.tsx',
    },
    {
        path: '/dashboard/rawat_jalan/pasien/:pasien_id/rekam_medis',
        label: 'Rekam Medis',
        group: 'Detail Pasien (:pasien_id)',
        file: 'modules/pasien/detail/rekam-medis/pages/rekam-medis-page.tsx',
    },
    {
        path: '/dashboard/rawat_jalan/pasien/:pasien_id/assesment_awal',
        label: 'Assesment Awal',
        group: 'Detail Pasien (:pasien_id)',
        file: 'modules/pasien/detail/assesment-awal/pages/assesment-awal-page.tsx',
    },
    {
        path: '/dashboard/rawat_jalan/pasien/:pasien_id/surat',
        label: 'Surat',
        group: 'Detail Pasien (:pasien_id)',
        file: 'modules/pasien/detail/surat/pages/surat-page.tsx',
    },
    {
        path: '/dashboard/rawat_jalan/pasien/:pasien_id/entry_pemeriksaan',
        label: 'Entry Pemeriksaan',
        group: 'Detail Pasien (:pasien_id)',
        file: 'modules/pasien/detail/entry-pemeriksaan/pages/entry-pemeriksaan-page.tsx',
    },
]

function MenuTreeNode({ menu, depth = 0 }: { menu: DashboardRsMenu; depth?: number }) {
    const hasChildren = Boolean(menu.children?.length)
    const [expanded, setExpanded] = useState(depth === 0)
    const status = menu.menu_active_status
    const isActive = status === '1' || status?.toLowerCase() === 'aktif'

    return (
        <div className={cn(depth > 0 && 'ml-3 border-l border-primary/20 pl-2')}>
            <button
                type="button"
                onClick={() => hasChildren && setExpanded((prev) => !prev)}
                aria-expanded={hasChildren ? expanded : undefined}
                className={cn(
                    'flex w-full items-center justify-between gap-2 rounded-md px-1.5 py-1 text-left text-[11px]',
                    hasChildren ? 'cursor-pointer hover:bg-muted/60' : 'cursor-default',
                )}
            >
                <span className="flex min-w-0 items-center gap-1.5">
                    <ChevronRight
                        className={cn(
                            'size-3 shrink-0 text-primary transition-transform',
                            expanded && 'rotate-90',
                            !hasChildren && 'invisible',
                        )}
                    />
                    <span className="truncate font-medium">{menu.menu_name}</span>
                    <span className="shrink-0 font-mono text-[10px] text-muted-foreground">#{menu.menu_id}</span>
                </span>
                <span className="flex shrink-0 items-center gap-1.5">
                    {menu.menu_url && (
                        <span className="max-w-28 truncate font-mono text-[10px] text-muted-foreground">
                            {menu.menu_url}
                        </span>
                    )}
                    {status && (
                        <span
                            className={cn(
                                'rounded-full px-1.5 py-0.5 text-[10px] font-medium',
                                isActive
                                    ? 'bg-primary/15 text-primary dark:text-primary'
                                    : 'bg-muted text-muted-foreground',
                            )}
                        >
                            {status}
                        </span>
                    )}
                </span>
            </button>

            {hasChildren &&
                expanded &&
                menu.children.map((child) => <MenuTreeNode key={child.menu_id} menu={child} depth={depth + 1} />)}
        </div>
    )
}

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="min-w-0 border-b border-border/60 pb-1.5">
            <dt className="text-[10px] text-muted-foreground">{label}</dt>
            <dd className="mt-0.5 wrap-break-word font-mono text-xs font-medium">{children}</dd>
        </div>
    )
}

export default function CurrentUserDebug() {
    const navigate = useNavigate()
    const { pathname } = useLocation()

    const {
        internalUser: { userData: user },
        dashboardLayoutSidebar: {
            menuData: menus = [],
            isMenuDataLoading: isMenusLoading,
            isMenuDataErr: isMenusError,
        },
    } = useFetchInternalUser()

    const [open, setOpen] = useState(false)
    const [section, setSection] = useState<Section>('routes')
    const [routeQuery, setRouteQuery] = useState('')
    const [sampleRmId, setSampleRmId] = useState('RM-000001')
    const [copiedPath, setCopiedPath] = useState<string | null>(null)

    // Escape menutup panel dari mana saja, tidak hanya saat fokus ada di dalam panel
    useEffect(() => {
        if (!open) return
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setOpen(false)
        }
        window.addEventListener('keydown', onKeyDown)
        return () => window.removeEventListener('keydown', onKeyDown)
    }, [open])

    const filteredRoutes = useMemo(() => {
        const q = routeQuery.trim().toLowerCase()
        if (!q) return APP_ROUTES
        return APP_ROUTES.filter(
            (r) =>
                r.path.toLowerCase().includes(q) ||
                r.label.toLowerCase().includes(q) ||
                r.group.toLowerCase().includes(q) ||
                r.file.toLowerCase().includes(q),
        )
    }, [routeQuery])

    function resolvePath(rawPath: string) {
        const cleanRmId = sampleRmId.trim() || 'RM-000001'
        return rawPath.replace(':pasien_id', encodeURIComponent(cleanRmId))
    }

    function handleCopy(targetPath: string) {
        navigator.clipboard?.writeText(targetPath)
        setCopiedPath(targetPath)
        setTimeout(() => setCopiedPath((prev) => (prev === targetPath ? null : prev)), 1200)
    }

    const tabs = [
        { id: 'routes', label: `Routes (${APP_ROUTES.length})`, icon: RouteIcon },
        { id: 'groups', label: `Grup (${user?.groups?.length ?? 0})`, icon: ShieldCheck },
        { id: 'menus', label: `Menu (${menus.length})`, icon: FolderTree },
        { id: 'profile', label: 'Profil', icon: UserRound },
    ] as const

    function renderContent() {
        if (section === 'routes') {
            return (
                <div className="space-y-2.5">
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground" />
                            <input
                                type="text"
                                value={routeQuery}
                                onChange={(e) => setRouteQuery(e.target.value)}
                                placeholder="Cari path, nama halaman, atau file..."
                                className="h-8 w-full rounded-lg border bg-background pr-2.5 pl-8 text-xs outline-none focus:border-primary"
                            />
                        </div>
                        <div className="flex items-center gap-1.5 rounded-lg border bg-muted/40 px-2">
                            <span className="text-[10px] font-medium text-muted-foreground">:pasien_id</span>
                            <input
                                type="text"
                                value={sampleRmId}
                                onChange={(e) => setSampleRmId(e.target.value)}
                                aria-label="Nilai sample untuk parameter :pasien_id"
                                className="h-7 w-28 bg-transparent font-mono text-[11px] outline-none"
                            />
                        </div>
                    </div>

                    {filteredRoutes.length === 0 ? (
                        <p className="py-6 text-center text-muted-foreground">Tidak ada route yang cocok.</p>
                    ) : (
                        <div className="space-y-1.5">
                            {filteredRoutes.map((item) => {
                                const targetPath = resolvePath(item.path)
                                const isCurrent = pathname === targetPath || pathname === item.path
                                const isCopied = copiedPath === targetPath

                                return (
                                    <div
                                        key={item.path}
                                        className={cn(
                                            'flex items-center justify-between gap-2 rounded-lg border px-2.5 py-2 transition-colors',
                                            isCurrent
                                                ? 'border-primary/40 bg-primary/10'
                                                : 'border-border/70 bg-card/60 hover:bg-muted/40',
                                        )}
                                    >
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <span className="font-mono text-[11px] font-semibold text-foreground">
                                                    {item.path}
                                                </span>
                                                <span className="rounded-md bg-muted px-1.5 py-0.5 text-[10px] text-muted-foreground">
                                                    {item.group}
                                                </span>
                                                {isCurrent && (
                                                    <span className="rounded-full bg-primary/15 px-1.5 py-0.5 text-[10px] font-medium text-primary">
                                                        aktif
                                                    </span>
                                                )}
                                            </div>
                                            <p className="mt-0.5 truncate text-[10px] text-muted-foreground">
                                                {item.label} • <span className="font-mono">{item.file}</span>
                                            </p>
                                        </div>

                                        <div className="flex shrink-0 items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={() => handleCopy(targetPath)}
                                                title="Salin path"
                                                aria-label={`Salin ${targetPath}`}
                                                className="rounded-md border bg-background p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                                            >
                                                {isCopied ? (
                                                    <Check className="size-3.5 text-primary" />
                                                ) : (
                                                    <Copy className="size-3.5" />
                                                )}
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    navigate(targetPath)
                                                    setOpen(false)
                                                }}
                                                title={`Buka ${targetPath}`}
                                                aria-label={`Buka ${targetPath}`}
                                                className="flex items-center gap-1 rounded-md bg-primary px-2 py-1.5 text-[10px] font-medium text-primary-foreground hover:opacity-90"
                                            >
                                                <span>Go</span>
                                                <ExternalLink className="size-3" />
                                            </button>
                                        </div>
                                    </div>
                                )
                            })}
                        </div>
                    )}
                </div>
            )
        }

        if (section === 'menus') {
            if (isMenusLoading) return <p className="text-muted-foreground">Memuat data menu RS...</p>
            if (isMenusError) return <p className="text-destructive">Gagal memuat data menu RS.</p>
            if (!menus.length) return <p className="text-muted-foreground">Data menu RS kosong.</p>
            return menus.map((menu) => <MenuTreeNode key={menu.menu_id} menu={menu} />)
        }

        if (!user) return <p className="text-muted-foreground">Data user belum tersedia.</p>

        if (section === 'profile') {
            return (
                <dl className="grid grid-cols-1 gap-x-5 gap-y-2.5 sm:grid-cols-2">
                    <Field label="ID / User ID">
                        {user.id} / {user.user_id}
                    </Field>
                    <Field label="Nama / Username">
                        {user.user_name} ({user.username})
                    </Field>
                    <Field label="Group ID / User rule">
                        {user.group_id || '-'} / {user.user_rule || '-'}
                    </Field>
                    <Field label="Status login / Lock">
                        {user.login_status} / {user.lock_status}
                    </Field>
                    <Field label="Default poli / Bangsal">
                        {user.default_poli || '-'} / {user.default_bangsal || '-'}
                    </Field>
                    <Field label="Dokter ID / Perawat ID / NIK">
                        {user.dr_id || '-'} / {user.perawat_id || '-'} / {user.nik_karyawan || '-'}
                    </Field>
                    <Field label="Login terakhir">{user.last_login ?? '-'}</Field>
                    <Field label="Ganti password / Tanggal password">
                        {user.change_password} / {user.password_date ?? '-'}
                    </Field>
                </dl>
            )
        }

        if (!user.groups?.length) return <p className="text-muted-foreground">User tidak memiliki grup terdaftar.</p>

        return (
            <div className="flex flex-col gap-2">
                {user.groups.map((group) => (
                    <div key={group.id} className="rounded-lg border border-border/70 bg-muted/30 p-2.5">
                        <div className="flex justify-between gap-2">
                            <span className="font-semibold">{group.name}</span>
                            <span className="font-mono text-[10px] text-muted-foreground">ID: {group.id}</span>
                        </div>
                        <p className="mt-0.5 text-muted-foreground">{group.description || '-'}</p>
                        <p className="mt-1 font-mono text-[10px] text-muted-foreground">
                            Modi: {group.modiby ?? '-'} ({group.modidate ?? '-'})
                        </p>
                    </div>
                ))}
            </div>
        )
    }

    return (
        <>
            {/* Backdrop gelap — sibling dari wrapper karena wrapper punya transform */}
            <div
                aria-hidden="true"
                onClick={() => setOpen(false)}
                className={cn(
                    'fixed inset-0 z-40 bg-black/50 backdrop-blur-[2px]',
                    FADE_TRANSITION,
                    open ? 'visible opacity-100' : 'invisible opacity-0',
                )}
            />

            <div className="fixed bottom-3 left-1/2 z-50 -translate-x-1/2">
                {/* Pill (state tertutup / idle) */}
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    aria-label="Buka current user debug"
                    aria-hidden={open}
                    tabIndex={open ? -1 : 0}
                    className={cn(
                        'flex h-8 cursor-pointer items-center gap-1.5 rounded-full border border-primary/30 bg-background/90 px-2 pr-2.5 text-[11px] shadow-md shadow-primary/10 backdrop-blur-md',
                        'hover:border-primary/60 hover:bg-primary/5',
                        FADE_TRANSITION,
                        open ? 'invisible scale-90 opacity-0' : 'visible scale-100 opacity-100',
                    )}
                >
                    <span className="relative flex size-4.5 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-background">
                        <img src={LOGO_SRC} alt="" className="size-3.5 object-contain" />
                        <span
                            className={cn(
                                'absolute -right-0.5 -bottom-0.5 size-1.5 rounded-full ring-1 ring-background',
                                user ? 'bg-primary' : 'bg-warning',
                            )}
                        />
                    </span>
                    <span className="font-medium tracking-tight text-foreground">Debug</span>
                    <span className="hidden max-w-28 truncate font-mono text-[10px] text-muted-foreground sm:inline">
                        {user?.username ? `@${user.username}` : 'no-user'}
                    </span>
                </button>

                {/* Panel (state terbuka) */}
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Current user debug"
                    aria-hidden={!open}
                    className={cn(
                        'absolute bottom-0 left-1/2 flex h-[min(82svh,640px)] w-[min(95vw,920px)] -translate-x-1/2 origin-bottom flex-col overflow-hidden',
                        'rounded-lg bg-background shadow-2xl shadow-primary/10',
                        FADE_TRANSITION,
                        open
                            ? 'visible translate-y-0 scale-100 opacity-100'
                            : 'invisible translate-y-3 scale-95 opacity-0',
                    )}
                >
                    <header className="flex items-center gap-3 bg-primary px-4 py-3 text-primary-foreground">
                        <img
                            src={LOGO_SRC}
                            alt="Logo RSIY PDHI"
                            className="size-9 shrink-0 rounded-full bg-white object-contain p-1 shadow-xs"
                        />
                        <div className="min-w-0 flex-1">
                            <div className="flex items-center gap-2">
                                <p className="truncate text-sm font-semibold">{user?.user_name ?? 'Tidak ada user'}</p>
                                <span className="hidden truncate rounded-md bg-primary-foreground/15 px-1.5 py-0.5 font-mono text-[10px] text-primary-foreground sm:inline">
                                    {pathname}
                                </span>
                            </div>
                            <p className="truncate text-[11px] text-primary">
                                {user?.username ? `@${user.username}` : 'Current user debug'}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setOpen(false)}
                            aria-label="Tutup panel"
                            className="cursor-pointer rounded-lg p-1.5 transition-colors hover:bg-primary-foreground/15"
                        >
                            <X className="size-4" />
                        </button>
                    </header>

                    <nav className="flex gap-1 overflow-x-auto border-b bg-muted/30 px-3 py-2">
                        {tabs.map(({ id, label, icon: Icon }) => (
                            <button
                                key={id}
                                type="button"
                                onClick={() => setSection(id)}
                                aria-pressed={section === id}
                                className={cn(
                                    'flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-medium transition-colors',
                                    section === id
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                                )}
                            >
                                <Icon className="size-3" />
                                {label}
                            </button>
                        ))}
                    </nav>

                    <ScrollArea className="min-h-0 flex-1">
                        <div className="p-4 text-xs">{renderContent()}</div>
                    </ScrollArea>
                </div>
            </div>
        </>
    )
}
