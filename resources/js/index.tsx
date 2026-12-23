import {
    AlertCircleIcon,
    ArrowLeftRight,
    Calendar,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    FileCheck2,
    LogInIcon,
    PanelLeft,
    Search,
    ShieldCheck,
    Stethoscope,
    Users,
    X,
} from 'lucide-react'
import { useMemo, useState } from 'react'
import { Link } from '~/lib/router'
import { Separator } from '~/components/ui/separator'
import { cn } from '~/lib/utils'
import SideRays from './components/SideRays'
import { Badge } from './components/ui/badge'
import { Button } from './components/ui/button'

type FilterTab = 'belum' | 'sudah' | 'mutasi' | 'semua'

type MockPatientRow = {
    queue: string
    antrian: number
    rm: string
    rmHighlight?: boolean
    name: string
    age: string
    badges: Array<{ label: string; tone: 'amber' | 'teal' }>
    address: string
    payer: 'Umum' | 'BPJS'
    status: 'Menunggu' | 'Selesai'
    isMutasi?: boolean
    note?: string
    alertNote?: boolean
}

const SUMMARY_CARDS = [
    { label: 'Dokter Pemeriksa', value: 'dr. Ahmad Fauzi Sp.PD', icon: Stethoscope },
    { label: 'Poliklinik', value: 'Poliklinik Penyakit Dalam', icon: Users },
    { label: 'Tanggal Kunjungan', value: '26 Nov 2026', icon: Calendar },
    { label: 'Masa Berlaku STR', value: '10 Des 2026', icon: ShieldCheck },
    { label: 'Masa Berlaku SIP', value: '10 Des 2026', icon: FileCheck2 },
] as const

const MOCK_PATIENTS: MockPatientRow[] = [
    {
        queue: '1A',
        antrian: 1,
        rm: '135157',
        rmHighlight: true,
        name: 'Caesari Hidayatun Nurrohmah, ...',
        age: '',
        badges: [
            { label: 'PRIORITAS', tone: 'amber' },
            { label: 'BELUM TRIASE', tone: 'teal' },
        ],
        address: 'Tegalsari 20, Pakembinangun, P...',
        payer: 'Umum',
        status: 'Menunggu',
        note: 'Catatan Dokter: Alergi : PRO ...',
        alertNote: true,
    },
    {
        queue: '2A',
        antrian: 2,
        rm: '135158',
        name: 'Ahmad Fauzan Pratama',
        age: '(35 Th)',
        badges: [],
        address: 'Condongcatur, Depok, Sleman',
        payer: 'BPJS',
        status: 'Menunggu',
        isMutasi: true,
        note: 'Catatan Dokter: Riwayat hiperte...',
    },
    {
        queue: '3B',
        antrian: 3,
        rm: '135160',
        rmHighlight: true,
        name: 'Muhammad Rizky Ramadhan',
        age: '(42...',
        badges: [{ label: 'PRIORITAS', tone: 'amber' }],
        address: 'Kaliurang KM 12, Pakem, Sleman',
        payer: 'BPJS',
        status: 'Menunggu',
        note: 'Catatan Dokter: Diabetes melitu...',
    },
    {
        queue: '4A',
        antrian: 4,
        rm: '135161',
        name: 'Dewi Anggraini',
        age: '(31 Th)',
        badges: [{ label: 'BELUM TRIASE', tone: 'teal' }],
        address: 'Seturan, Caturtunggal, Depok, Sl...',
        payer: 'Umum',
        status: 'Selesai',
    },
    {
        queue: '5A',
        antrian: 5,
        rm: '135162',
        rmHighlight: true,
        name: 'Budi Santoso',
        age: '(56 Th)',
        badges: [{ label: 'PRIORITAS', tone: 'amber' }],
        address: 'Ngaglik, Sleman',
        payer: 'BPJS',
        status: 'Menunggu',
        isMutasi: true,
        note: 'Catatan Dokter: Keluhan nyeri s...',
    },
    {
        queue: '6B',
        antrian: 6,
        rm: '135164',
        name: 'Agus Setiawan',
        age: '(47 Th)',
        badges: [],
        address: 'Gamping, Sleman',
        payer: 'BPJS',
        status: 'Menunggu',
        note: 'Catatan Dokter: Batuk dan dema...',
    },
    {
        queue: '7A',
        antrian: 7,
        rm: '135165',
        name: 'Rina Marlina',
        age: '(26 Th)',
        badges: [{ label: 'BELUM TRIASE', tone: 'teal' }],
        address: 'Sinduadi, Mlati, Sleman',
        payer: 'Umum',
        status: 'Selesai',
    },
    {
        queue: '8B',
        antrian: 8,
        rm: '135166',
        rmHighlight: true,
        name: 'Hendra Wijaya',
        age: '(39 Th)',
        badges: [{ label: 'PRIORITAS', tone: 'amber' }],
        address: 'Berbah, Sleman',
        payer: 'BPJS',
        status: 'Menunggu',
        note: 'Catatan Dokter: Alergi obat ...',
        alertNote: true,
    },
    {
        queue: '9A',
        antrian: 9,
        rm: '135168',
        name: 'Eko Saputra',
        age: '(51 Th)',
        badges: [{ label: 'BELUM TRIASE', tone: 'teal' }],
        address: 'Kalasan, Sleman',
        payer: 'BPJS',
        status: 'Menunggu',
        note: 'Catatan Dokter: Riwayat asma',
    },
    {
        queue: '10A',
        antrian: 10,
        rm: '135169',
        name: 'Putri Wulandari',
        age: '(29 Th)',
        badges: [],
        address: 'Moyudan, Sleman',
        payer: 'Umum',
        status: 'Selesai',
    },
]

const PAGE_SIZE = 6

function DashboardPreviewFrame() {
    const [sidebarOpen, setSidebarOpen] = useState(true)
    const [activeFilter, setActiveFilter] = useState<FilterTab>('semua')
    const [searchQuery, setSearchQuery] = useState('')
    const [page, setPage] = useState(1)
    const [selectedRm, setSelectedRm] = useState<string | null>(null)

    const filteredPatients = useMemo(() => {
        const q = searchQuery.trim().toLowerCase()
        return MOCK_PATIENTS.filter((row) => {
            if (activeFilter === 'belum' && row.status !== 'Menunggu') return false
            if (activeFilter === 'sudah' && row.status !== 'Selesai') return false
            if (activeFilter === 'mutasi' && !row.isMutasi) return false

            if (!q) return true
            return (
                row.queue.toLowerCase().includes(q) ||
                String(row.antrian).includes(q) ||
                row.rm.toLowerCase().includes(q) ||
                row.name.toLowerCase().includes(q) ||
                row.address.toLowerCase().includes(q) ||
                (row.note?.toLowerCase().includes(q) ?? false)
            )
        })
    }, [activeFilter, searchQuery])

    const totalPages = Math.max(1, Math.ceil(filteredPatients.length / PAGE_SIZE))
    const currentPage = Math.min(page, totalPages)
    const paginatedPatients = filteredPatients.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE)

    const filterItems: Array<{ id: FilterTab; label: string; icon: typeof Clock; count: number }> = [
        {
            id: 'belum',
            label: 'Belum Diperiksa',
            icon: Clock,
            count: MOCK_PATIENTS.filter((p) => p.status === 'Menunggu').length,
        },
        {
            id: 'sudah',
            label: 'Sudah Diperiksa',
            icon: CheckCircle2,
            count: MOCK_PATIENTS.filter((p) => p.status === 'Selesai').length,
        },
        {
            id: 'mutasi',
            label: 'Pasien Mutasi Ranap',
            icon: ArrowLeftRight,
            count: MOCK_PATIENTS.filter((p) => p.isMutasi).length,
        },
        {
            id: 'semua',
            label: 'Semua',
            icon: Users,
            count: MOCK_PATIENTS.length,
        },
    ]

    function handleFilterChange(tab: FilterTab) {
        setActiveFilter(tab)
        setPage(1)
    }

    return (
        <section className="relative z-10 mx-auto w-full max-w-6xl px-4 md:px-8">
            <div className="rounded-t-2xl border border-b-0 border-teal-900/10 bg-white/80 p-1 shadow-[0_-12px_40px_-15px_rgba(15,118,110,0.18)] backdrop-blur-md sm:p-1.5">
                {/* Inner Dashboard Shell (Light) */}
                <div className="flex h-[360px] w-full overflow-hidden rounded-t-xl border border-neutral-200/90 bg-neutral-100/70 text-left sm:h-[440px]">
                    {/* Mini Sidebar */}
                    <aside
                        className={cn(
                            'hidden shrink-0 flex-col justify-between border-r border-neutral-200/80 bg-neutral-50/95 transition-[width,padding,opacity] duration-200 sm:flex',
                            sidebarOpen ? 'w-48 p-3 opacity-100' : 'w-0 overflow-hidden border-r-0 p-0 opacity-0',
                        )}
                    >
                        <div className="space-y-4">
                            <div className="flex items-center gap-2.5 px-1 py-0.5">
                                <img
                                    src="/rsiy-pdhi-logo-1.png"
                                    alt="RSIY PDHI"
                                    className="size-7 shrink-0 object-contain"
                                />
                                <div className="leading-tight">
                                    <p className="text-[11px] font-bold text-neutral-900">RSIY PDHI</p>
                                    <p className="text-[10px] font-medium text-neutral-500">SIMRS</p>
                                </div>
                            </div>

                            <div className="space-y-1">
                                <p className="px-2 text-[10px] font-medium text-neutral-500">Menu Utama</p>
                                <button
                                    type="button"
                                    onClick={() => handleFilterChange('semua')}
                                    className="flex w-full cursor-pointer items-center gap-2 rounded-md bg-teal-50 px-2 py-1.5 text-[11px] font-medium text-teal-800 transition-colors hover:bg-teal-100/70"
                                >
                                    <Users className="size-3.5 text-teal-700" />
                                    <span>Pasien</span>
                                </button>
                            </div>
                        </div>

                        <div className="flex items-center justify-between rounded-lg px-1.5 py-1.5 text-[11px] text-neutral-700">
                            <span className="flex items-center gap-2">
                                <span className="flex size-5 items-center justify-center rounded-full bg-neutral-200 text-[10px] font-semibold text-neutral-700">
                                    P
                                </span>
                                <span className="font-medium">Pengguna</span>
                            </span>
                            <span className="text-[10px] text-neutral-400">⇅</span>
                        </div>
                    </aside>

                    {/* Mini SidebarInset */}
                    <div className="flex min-w-0 flex-1 flex-col bg-white">
                        {/* Topbar / Breadcrumb */}
                        <div className="flex h-9 shrink-0 items-center justify-between border-b border-neutral-200/80 px-3 text-[11px]">
                            <div className="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    onClick={() => setSidebarOpen((prev) => !prev)}
                                    title="Toggle sidebar"
                                    aria-label="Toggle sidebar preview"
                                    className="hidden cursor-pointer rounded p-1 text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-900 sm:inline-flex"
                                >
                                    <PanelLeft className="size-3.5" />
                                </button>
                                <Separator orientation="vertical" className="mx-1 hidden h-3.5 sm:block" />
                                <span className="text-neutral-500">Dashboard</span>
                                <ChevronRight className="size-3 text-neutral-400" />
                                <span className="text-neutral-500">Pasien</span>
                                <ChevronRight className="size-3 text-neutral-400" />
                                <span className="font-semibold text-neutral-900">List</span>
                                {selectedRm && (
                                    <>
                                        <ChevronRight className="size-3 text-neutral-400" />
                                        <span className="rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-medium text-teal-700">
                                            RM {selectedRm}
                                        </span>
                                    </>
                                )}
                            </div>

                            <span className="hidden text-[10px] text-neutral-400 md:inline">
                                Klik filter atau baris pasien untuk simulasi
                            </span>
                        </div>

                        {/* Main Content Mock */}
                        <div className="flex min-h-0 flex-1 flex-col gap-2.5 overflow-hidden p-3">
                            {/* Summary Info Cards */}
                            <div className="grid shrink-0 grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                                {SUMMARY_CARDS.map(({ label, value, icon: Icon }) => (
                                    <div
                                        key={label}
                                        className="rounded-lg border border-neutral-200/85 bg-white px-2.5 py-2 transition-colors hover:border-teal-600/30"
                                    >
                                        <div className="flex items-center gap-1.5 text-[10px] text-neutral-500">
                                            <Icon className="size-3 shrink-0 text-neutral-600" />
                                            <span className="truncate">{label}</span>
                                        </div>
                                        <p className="mt-1 truncate text-[11px] font-semibold text-neutral-900">
                                            {value}
                                        </p>
                                    </div>
                                ))}
                            </div>

                            {/* Filter Pills */}
                            <div className="flex shrink-0 flex-wrap items-center gap-1.5 text-[10px]">
                                {filterItems.map(({ id, label, icon: Icon, count }) => {
                                    const active = activeFilter === id
                                    return (
                                        <button
                                            key={id}
                                            type="button"
                                            onClick={() => handleFilterChange(id)}
                                            aria-pressed={active}
                                            className={cn(
                                                'inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-2.5 py-1 transition-colors',
                                                active
                                                    ? 'border-neutral-300 bg-neutral-100/90 font-medium text-neutral-900 shadow-2xs'
                                                    : 'border-neutral-200/80 bg-white text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900',
                                            )}
                                        >
                                            <Icon className="size-3" />
                                            <span>{label}</span>
                                            <span
                                                className={cn(
                                                    'rounded-full px-1.5 py-0.2 font-mono text-[9px]',
                                                    active
                                                        ? 'bg-teal-600/10 text-teal-800'
                                                        : 'bg-neutral-100 text-neutral-500',
                                                )}
                                            >
                                                {count}
                                            </span>
                                        </button>
                                    )
                                })}
                            </div>

                            {/* Search + Pagination Bar */}
                            <div className="flex shrink-0 items-center justify-between gap-2">
                                <div className="relative flex h-7 w-full max-w-xs items-center rounded-md border border-neutral-200/90 bg-white px-2.5 text-[10px] focus-within:border-teal-600/60">
                                    <Search className="mr-1.5 size-3 shrink-0 text-neutral-400" />
                                    <input
                                        type="text"
                                        value={searchQuery}
                                        onChange={(e) => {
                                            setSearchQuery(e.target.value)
                                            setPage(1)
                                        }}
                                        placeholder="Cari antri, no. RM, nama, alamat, catatan..."
                                        aria-label="Cari pasien pada preview"
                                        className="w-full bg-transparent text-neutral-800 placeholder:text-neutral-400 focus:outline-none"
                                    />
                                    {searchQuery && (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setSearchQuery('')
                                                setPage(1)
                                            }}
                                            aria-label="Hapus pencarian"
                                            className="ml-1 cursor-pointer text-neutral-400 hover:text-neutral-700"
                                        >
                                            <X className="size-3" />
                                        </button>
                                    )}
                                </div>

                                <div className="flex shrink-0 items-center gap-1.5 text-[10px]">
                                    <span className="hidden font-mono text-[9.5px] text-neutral-400 sm:inline">
                                        Hal {currentPage}/{totalPages}
                                    </span>
                                    <button
                                        type="button"
                                        disabled={currentPage <= 1}
                                        onClick={() => setPage((p) => Math.max(1, p - 1))}
                                        className="inline-flex cursor-pointer items-center gap-0.5 rounded-md border border-neutral-200/80 bg-white px-2 py-1 text-neutral-700 transition-colors hover:bg-neutral-50 disabled:cursor-not-allowed disabled:text-neutral-300"
                                    >
                                        <ChevronLeft className="size-3" />
                                        Sebelumnya
                                    </button>
                                    <button
                                        type="button"
                                        disabled={currentPage >= totalPages}
                                        onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                                        className="inline-flex cursor-pointer items-center gap-0.5 rounded-md border border-neutral-200/90 bg-white px-2 py-1 font-medium text-neutral-800 transition-colors hover:bg-neutral-50 disabled:cursor-not-allowed disabled:text-neutral-300"
                                    >
                                        Selanjutnya
                                        <ChevronRight className="size-3" />
                                    </button>
                                </div>
                            </div>

                            {/* Patient Queue Table (Tanpa Kolom Status) */}
                            <div className="min-h-0 flex-1 overflow-hidden rounded-lg border border-neutral-200/85 bg-white">
                                <div className="grid grid-cols-[44px_64px_minmax(150px,1.5fr)_minmax(110px,1.1fr)_68px_62px_minmax(130px,1.2fr)] items-center border-b border-neutral-200/80 bg-neutral-50/90 px-2.5 py-1.5 text-[10px] font-semibold text-neutral-700">
                                    <span>Antri</span>
                                    <span>No. RM</span>
                                    <span>Nama Pasien</span>
                                    <span>Alamat</span>
                                    <span>Penjamin</span>
                                    <span>Antrian</span>
                                    <span>Catatan Klinis</span>
                                </div>

                                {paginatedPatients.length === 0 ? (
                                    <div className="flex h-36 items-center justify-center text-[11px] text-neutral-400">
                                        Tidak ada data pasien yang sesuai filter.
                                    </div>
                                ) : (
                                    <div className="divide-y divide-neutral-200/65 text-[10px]">
                                        {paginatedPatients.map((row) => {
                                            const isSelected = selectedRm === row.rm
                                            const isSelesai = row.status === 'Selesai'
                                            return (
                                                <button
                                                    key={row.rm}
                                                    type="button"
                                                    onClick={() =>
                                                        setSelectedRm((prev) => (prev === row.rm ? null : row.rm))
                                                    }
                                                    className={cn(
                                                        'grid w-full cursor-pointer grid-cols-[44px_64px_minmax(150px,1.5fr)_minmax(110px,1.1fr)_68px_62px_minmax(130px,1.2fr)] items-center gap-1 px-2.5 py-1.5 text-left transition-colors',
                                                        isSelected ? 'bg-teal-50/80' : 'hover:bg-neutral-50',
                                                    )}
                                                >
                                                    {/* Antri */}
                                                    <span className="text-[10px] font-semibold text-neutral-700">
                                                        {row.queue}
                                                    </span>

                                                    {/* No. RM */}
                                                    <span>
                                                        {row.rmHighlight ? (
                                                            <span className="inline-flex items-center rounded-md border border-amber-200/80 bg-amber-100/90 px-1.5 py-0.5 text-[9.5px] font-bold text-amber-900">
                                                                {row.rm}
                                                            </span>
                                                        ) : (
                                                            <span className="px-0.5 text-[9.5px] font-medium text-teal-700">
                                                                {row.rm}
                                                            </span>
                                                        )}
                                                    </span>

                                                    {/* Nama Pasien */}
                                                    <div className="min-w-0 pr-1">
                                                        <p className="truncate font-medium text-neutral-800">
                                                            {row.name}{' '}
                                                            {row.age && (
                                                                <span className="font-normal text-neutral-500">
                                                                    {row.age}
                                                                </span>
                                                            )}
                                                        </p>
                                                        {row.badges.length > 0 && (
                                                            <div className="mt-0.5 flex flex-wrap gap-1">
                                                                {row.badges.map((badge) => (
                                                                    <span
                                                                        key={badge.label}
                                                                        className={
                                                                            badge.tone === 'amber'
                                                                                ? 'rounded border border-amber-200/80 bg-amber-100 px-1 py-0.2 text-[8px] font-bold tracking-wide text-amber-800 uppercase leading-none'
                                                                                : 'rounded border border-teal-200/80 bg-teal-50 px-1 py-0.2 text-[8px] font-medium tracking-wide text-teal-700 uppercase leading-none'
                                                                        }
                                                                    >
                                                                        {badge.label}
                                                                    </span>
                                                                ))}
                                                            </div>
                                                        )}
                                                    </div>

                                                    {/* Alamat */}
                                                    <span className="truncate text-neutral-600">{row.address}</span>

                                                    {/* Penjamin */}
                                                    <span>
                                                        <span
                                                            className={
                                                                row.payer === 'BPJS'
                                                                    ? 'inline-flex items-center rounded-full border border-emerald-200/80 bg-emerald-50 px-2 py-0.5 text-[8.5px] font-medium text-emerald-700'
                                                                    : 'inline-flex items-center rounded-full border border-slate-200/80 bg-slate-100 px-2 py-0.5 text-[8.5px] font-medium text-slate-600'
                                                            }
                                                        >
                                                            {row.payer}
                                                        </span>
                                                    </span>

                                                    {/* Antrian */}
                                                    <span>
                                                        <span
                                                            className={
                                                                isSelesai
                                                                    ? 'inline-flex items-center gap-1 rounded-full border border-teal-200/80 bg-teal-50 px-2 py-0.5 text-[8.5px] font-medium text-teal-700'
                                                                    : 'inline-flex items-center gap-1 rounded-full border border-amber-200/80 bg-amber-50 px-2 py-0.5 text-[8.5px] font-medium text-amber-700'
                                                            }
                                                        >
                                                            <span
                                                                className={cn(
                                                                    'size-1 rounded-full',
                                                                    isSelesai ? 'bg-teal-500' : 'bg-amber-500',
                                                                )}
                                                            />
                                                            {row.antrian}
                                                        </span>
                                                    </span>

                                                    {/* Catatan Klinis */}
                                                    <span
                                                        className={
                                                            row.alertNote
                                                                ? 'inline-flex items-center gap-1 truncate font-medium text-red-600'
                                                                : 'truncate text-neutral-600'
                                                        }
                                                    >
                                                        {row.alertNote && (
                                                            <AlertCircleIcon className="size-3 shrink-0 text-red-500" />
                                                        )}
                                                        <span className="truncate">{row.note ?? ''}</span>
                                                    </span>
                                                </button>
                                            )
                                        })}
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    )
}

function LandingPage() {
    return (
        <main className="relative flex min-h-svh flex-col justify-between overflow-hidden bg-neutral-50 text-neutral-900">
            {/* Background Rays (Light Mode) */}
            <div className="pointer-events-none absolute inset-0 z-0 opacity-45">
                <SideRays
                    rayColor1="#F59E0B"
                    rayColor2="#38BDF8"
                    origin="top-right"
                    speed={2.5}
                    intensity={1.8}
                    spread={2}
                    density={5}
                    followMouse
                    blend={0.6}
                    sharpness={0.5}
                    tilt={0}
                    falloff={1.6}
                    glow={0.8}
                    saturation={1.1}
                    dust={0}
                    mouseInfluence={0.5}
                    intro
                    lightMode={true}
                    opacity={0.85}
                />
            </div>

            {/* Header */}
            <header className="relative z-10 flex items-center justify-between px-6 py-5 md:px-10">
                <div className="flex items-center gap-3">
                    <img src="/rsiy-pdhi-logo-1.png" alt="RSIY PDHI" className="h-9 w-auto object-contain" />
                    <div>
                        <p className="text-sm font-semibold text-neutral-900">RSIY PDHI</p>
                        <p className="text-[11px] text-neutral-500">Rumah Sakit Islam Yogyakarta</p>
                    </div>
                </div>

                <Button
                    size="sm"
                    variant="outline"
                    className="rounded-full border-neutral-200/90 bg-white/85 text-neutral-900 backdrop-blur-xs hover:bg-neutral-100"
                    render={<Link to="/login" />}
                >
                    <LogInIcon className="size-4" />
                    Login
                </Button>
            </header>

            {/* Hero */}
            <section className="relative z-10 mx-auto flex max-w-2xl flex-col items-center px-6 pt-6 pb-8 text-center md:pt-8">
                <Badge variant="outline" className="mb-3">
                    Sistem Informasi Manajemen Rumah Sakit
                </Badge>

                <h1 className="text-2xl font-semibold tracking-tighter text-balance text-emerald-800 sm:text-4xl">
                    SIMRS RSIY PDHI
                </h1>

                <p className="mt-3 max-w-md text-sm leading-relaxed tracking-tighter text-neutral-600">
                    Akses terpadu pelayanan klinis, antrean, dan rekam medis RSIY PDHI dalam satu tampilan kerja.
                </p>

                <div className="mt-5 flex items-center gap-3">
                    <Button render={<Link to="/login" className="px-3 py-4" />}>
                        Masuk ke SIMRS
                        <LogInIcon className="size-4" />
                    </Button>
                </div>
            </section>

            {/* Dashboard Layout Preview Frame */}
            <DashboardPreviewFrame />
        </main>
    )
}

export default LandingPage
