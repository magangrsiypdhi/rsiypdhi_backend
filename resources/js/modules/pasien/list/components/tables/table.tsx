import { router } from '@inertiajs/react'
import { AlertCircleIcon, ChevronLeft, ChevronRight, Search, X } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { useNavigate } from '~/lib/router'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Input } from '~/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '~/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '~/components/ui/table'
import { Tabs, TabsList, TabsTrigger } from '~/components/ui/tabs'
import type { FilterTabId, Pasien, PasienMedis } from './types'
import { COLUMNS, FILTER_TABS, parseCatatanKlinis, PER_PAGE_OPTIONS, TONE, toTitleCase } from './utils'

type TablePaginationProps = {
    page: number
    perPage: number
    lastPage?: number
    total?: number
    canNext: boolean
    onPageChange: (page: number) => void
    onPerPageChange: (perPage: number) => void
}

function TablePagination({ page, perPage, lastPage, total, canNext, onPageChange, onPerPageChange }: TablePaginationProps) {
    const [draft, setDraft] = useState(String(page))

    useEffect(() => {
        setDraft(String(page))
    }, [page])

    function jumpToPage() {
        const requested = Number(draft)
        if (!requested) {
            setDraft(String(page))
            return
        }

        const target = lastPage ? Math.min(requested, lastPage) : requested
        setDraft(String(target))
        if (target !== page) onPageChange(target)
    }

    const options = PER_PAGE_OPTIONS.includes(perPage) ? PER_PAGE_OPTIONS : [...PER_PAGE_OPTIONS, perPage].sort((a, b) => a - b)

    return (
        <div className="flex shrink-0 flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground">
            {/* BARIS PER HALAMAN */}
            <div className="flex items-center gap-2">
                <span id="per-page-label">Per halaman</span>
                <Select value={String(perPage)} onValueChange={(value) => onPerPageChange(Number(value))}>
                    <SelectTrigger size="sm" className="w-20" aria-labelledby="per-page-label">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {options.map((option) => (
                            <SelectItem key={option} value={String(option)}>
                                {option}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {total !== undefined && <span className="tabular-nums">dari {total} pasien</span>}
            </div>

            {/* BUTTON PREV NEXT */}
            <nav aria-label="Paginasi" className="flex items-center gap-2">
                <Button type="button" variant="outline" size="sm" disabled={page <= 1} onClick={() => onPageChange(page - 1)}>
                    <ChevronLeft />
                    Sebelumnya
                </Button>

                <label className="flex items-center gap-2 tabular-nums">
                    Halaman
                    <Input
                        type="text"
                        inputMode="numeric"
                        value={draft}
                        onChange={(e) => setDraft(e.target.value.replace(/\D/g, ''))}
                        onFocus={(e) => e.target.select()}
                        onBlur={jumpToPage}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') jumpToPage()
                            if (e.key === 'Escape') setDraft(String(page))
                        }}
                        className="w-14 text-center text-foreground"
                    />
                    {lastPage !== undefined && <span>dari {lastPage}</span>}
                </label>

                <Button type="button" variant="outline" size="sm" disabled={!canNext} onClick={() => onPageChange(page + 1)}>
                    Selanjutnya
                    <ChevronRight />
                </Button>
            </nav>
        </div>
    )
}

type DataTableProps = {
    filters: {
        dokter_id: string
        poli_id: string
        tanggal: string
        status_periksa: string
        search: string
        page: number
        per_page: number
    }
    patients: {
        data: Pasien[]
        meta?: {
            page?: number
            per_page?: number
            total?: number
            last_page?: number
        }
    }
}

export function DataTable({ filters, patients }: DataTableProps) {
    const navigate = useNavigate()

    const validTabs: FilterTabId[] = ['belum', 'sudah', 'mutasi_ranap', 'semua']
    const statusPeriksa: FilterTabId = validTabs.includes(filters.status_periksa as FilterTabId)
        ? (filters.status_periksa as FilterTabId)
        : 'semua'

    const page = Math.max(1, Number(filters.page || 1))
    const perPage = Math.max(1, Number(filters.per_page || 10))

    const [searchInput, setSearchInput] = useState(filters.search ?? '')
    const [isFetching, setIsFetching] = useState(false)
    const isInitialRender = useRef(true)

    function visitWithFilters(updates: Partial<DataTableProps['filters']>) {
        const nextFilters = {
            dokter_id: updates.dokter_id ?? filters.dokter_id,
            poli_id: updates.poli_id ?? filters.poli_id,
            tanggal: updates.tanggal ?? filters.tanggal,
            status_periksa: updates.status_periksa ?? statusPeriksa,
            search: updates.search ?? searchInput.trim(),
            page: updates.page ?? page,
            per_page: updates.per_page ?? perPage,
        }

        const query: Record<string, string | number> = {
            dokter_id: nextFilters.dokter_id,
            poli_id: nextFilters.poli_id,
            tanggal: nextFilters.tanggal,
            status_periksa: nextFilters.status_periksa,
            page: nextFilters.page,
            per_page: nextFilters.per_page,
        }

        if (nextFilters.search) {
            query.search = nextFilters.search
        }

        router.get('/dashboard/rawat_jalan/pasien/list', query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['patients', 'filters'],
            onStart: () => setIsFetching(true),
            onFinish: () => setIsFetching(false),
        })
    }

    useEffect(() => {
        if (isInitialRender.current) {
            isInitialRender.current = false
            return
        }

        const timer = setTimeout(() => {
            const nextSearch = searchInput.trim()
            if (nextSearch !== (filters.search ?? '')) {
                visitWithFilters({ search: nextSearch, page: 1 })
            }
        }, 350)

        return () => clearTimeout(timer)
    }, [searchInput])

    function updateQueryParams(updates: { status_periksa?: FilterTabId; page?: number; per_page?: number }) {
        visitWithFilters(updates)
    }

    const rows: PasienMedis[] = (patients?.data ?? []).map((item: any) => {
        const penjaminRaw = String(item.tipe_pasien ?? 'Umum')

        return {
            medis_id: String(item.medis_id ?? ''),
            pasien_id: String(item.pasien_id ?? ''),
            antri: String(item.no_antri ?? '-'),
            antrian: Number(item.antrian ?? 0),
            noRm: String(item.no_rm ?? '-'),
            nama: toTitleCase(item.name),
            umur: String(item.umur ?? '-'),
            isPrioritas: Number(item.prioritas ?? 0) === 1,
            belumTriase: Number(item.belum_triase ?? 0) === 1,
            alamat: toTitleCase(item.address),
            penjamin: penjaminRaw.toUpperCase() === 'BPJS' ? 'BPJS' : toTitleCase(penjaminRaw),
            statusAntri: Number(item.status_antri ?? 0),
            kategoriTab: statusPeriksa,
            catatanKlinis: parseCatatanKlinis(item.catatan),
        }
    })

    const meta = patients?.meta ?? { page, per_page: perPage, total: rows.length, last_page: 1 }
    const canNext = meta.last_page ? page < meta.last_page : rows.length === perPage
    const activeSearch = filters.search ?? ''

    return (
        <div className="flex min-h-0 flex-1 flex-col gap-2.5">
            <div className="flex shrink-0 flex-wrap items-center justify-between gap-2">
                <Tabs value={statusPeriksa} onValueChange={(val) => updateQueryParams({ status_periksa: val as FilterTabId, page: 1 })}>
                    <TabsList>
                        {FILTER_TABS.map((tab) => (
                            <TabsTrigger key={tab.id} value={tab.id}>
                                <tab.icon className="size-4" />
                                {tab.label}
                            </TabsTrigger>
                        ))}
                    </TabsList>
                </Tabs>

                <div className="relative w-full sm:w-72">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={searchInput}
                        onChange={(e) => setSearchInput(e.target.value)}
                        placeholder="Cari no. RM atau nama pasien"
                        aria-label="Cari pasien"
                        className="h-8 pr-8 pl-8 text-xs"
                    />
                    {searchInput && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-xs"
                            onClick={() => setSearchInput('')}
                            aria-label="Hapus pencarian"
                            className="absolute top-1/2 right-1 -translate-y-1/2"
                        >
                            <X className="size-3.5 text-muted-foreground" />
                        </Button>
                    )}
                </div>
            </div>

            <div className="relative min-h-0 flex-1 overflow-auto rounded-lg border **:data-[slot=table-container]:overflow-visible">
                {isFetching && (
                    <div
                        role="progressbar"
                        aria-label="Memperbarui data pasien"
                        className="sticky top-0 z-20 -mb-0.5 h-0.5 w-full overflow-hidden bg-primary/15"
                    >
                        <div className="h-full w-1/3 animate-[loading-slide_1.1s_ease-in-out_infinite] bg-primary" />
                    </div>
                )}

                <Table>
                    <TableHeader className="sticky top-0 z-10 bg-muted">
                        <TableRow>
                            {COLUMNS.map((column) => (
                                <TableHead key={column.label} className="px-3">
                                    {column.label}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>

                    <TableBody>
                        {rows.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={COLUMNS.length} className="h-24 text-center text-sm text-muted-foreground">
                                    {activeSearch ? `Tidak ada pasien yang cocok dengan “${activeSearch}”.` : 'Tidak ada data pasien.'}
                                </TableCell>
                            </TableRow>
                        ) : (
                            rows.map((pasien, index) => {
                                const isSelesai = pasien.statusAntri === 2 || statusPeriksa === 'sudah'
                                const catatan = pasien.catatanKlinis

                                return (
                                    <TableRow
                                        key={`${pasien.pasien_id}-${index}`}
                                        onDoubleClick={() =>
                                            navigate(
                                                pasien.medis_id
                                                    ? `/dashboard/rawat_jalan/pasien/${pasien.pasien_id}/rekam_medis?medis_id=${encodeURIComponent(pasien.medis_id)}`
                                                    : `/dashboard/rawat_jalan/pasien/${pasien.pasien_id}/rekam_medis`,
                                            )
                                        }
                                        className="cursor-pointer select-none"
                                    >
                                        <TableCell className="px-3 font-semibold tabular-nums">{pasien.antri}</TableCell>
                                        <TableCell className="px-3 text-xs tabular-nums">{pasien.noRm}</TableCell>
                                        <TableCell className="px-3">
                                            <div className="flex max-w-60 items-baseline gap-1.5">
                                                <span className="truncate font-medium">{pasien.nama}</span>
                                                {pasien.umur !== '-' && <span className="shrink-0 text-xs text-muted-foreground">{pasien.umur}</span>}
                                            </div>

                                            {(pasien.isPrioritas || pasien.belumTriase) && (
                                                <div className="mt-1 flex gap-1.5">
                                                    {pasien.isPrioritas && (
                                                        <Badge variant="outline" className={TONE.amber}>
                                                            Prioritas
                                                        </Badge>
                                                    )}
                                                    {pasien.belumTriase && (
                                                        <Badge variant="outline" className={TONE.teal}>
                                                            Belum triase
                                                        </Badge>
                                                    )}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell className="max-w-56 truncate px-3 text-xs text-muted-foreground" title={pasien.alamat}>
                                            {pasien.alamat}
                                        </TableCell>
                                        <TableCell className="px-3">
                                            <Badge variant="outline" className={pasien.penjamin === 'BPJS' ? TONE.emerald : TONE.neutral}>
                                                {pasien.penjamin}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="px-3">
                                            <Badge variant="outline" className={`tabular-nums ${isSelesai ? TONE.teal : TONE.amber}`}>
                                                {pasien.antrian}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="px-3">
                                            {catatan && (
                                                <div
                                                    title={catatan.teks}
                                                    className={`flex max-w-56 items-center gap-1.5 text-xs ${
                                                        catatan.isAlergi ? 'font-medium text-destructive' : 'text-muted-foreground'
                                                    }`}
                                                >
                                                    {catatan.isAlergi && <AlertCircleIcon className="size-3.5 shrink-0" />}
                                                    <span className="truncate">{catatan.teks}</span>
                                                </div>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                )
                            })
                        )}
                    </TableBody>
                </Table>
            </div>

            <TablePagination
                page={page}
                perPage={perPage}
                lastPage={patients?.meta?.last_page}
                total={patients?.meta?.total}
                canNext={canNext}
                onPageChange={(next) => updateQueryParams({ page: next })}
                onPerPageChange={(size) => updateQueryParams({ per_page: size, page: 1 })}
            />
        </div>
    )
}
