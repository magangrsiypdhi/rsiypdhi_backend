import { useQuery } from '@tanstack/react-query'
import { useTable } from '@tanstack/react-table'
import { ChevronLeft, ChevronRight, Plus, Search, X } from 'lucide-react'
import { useMemo, useState } from 'react'
import { Button } from '~/components/ui/button'
import { Input } from '~/components/ui/input'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '~/components/ui/table'
import { Tabs, TabsList, TabsTrigger } from '~/components/ui/tabs'
import { useReduceQueryParams } from '~/lib/use-reduce-query-params'
import { createSkdpOfflineColumns, type SkdpOfflineItem } from './columns'
import { fetchSkdpOfflineData } from './fetch-data'
import { features } from './table-features'

export function SkdpOfflineTable() {
    const { setSearchParams } = useReduceQueryParams()
    const [globalFilter, setGlobalFilter] = useState('')
    const [pagination, setPagination] = useState({ pageIndex: 0, pageSize: 10 })

    const { data: skdpOfflineData = [] } = useQuery({
        queryKey: ['list-skdp-offline'],
        queryFn: async () => fetchSkdpOfflineData(),
    })

    const columns = useMemo(
        () =>
            createSkdpOfflineColumns({
                onCetak: () => window.print(),
                onHapus: () => {},
            }),
        [],
    )

    const table = useTable({
        features,
        data: skdpOfflineData,
        columns,
        state: { pagination, globalFilter },
        onPaginationChange: setPagination,
        onGlobalFilterChange: setGlobalFilter,
        globalFilterFn: (row, _columnId, filterValue) => {
            const q = String(filterValue ?? '')
                .trim()
                .toLowerCase()
            if (!q) return true
            const item = row.original as unknown as SkdpOfflineItem
            return [item.noSurat, item.klinik, item.dokter, item.diagnosa, item.terapi, item.anjuran].some((v) =>
                v?.toLowerCase().includes(q),
            )
        },
    })

    const handleBuatSkdp = () => {
        setSearchParams((old) => ({
            ...Object.fromEntries(old),
            new_skdp_offline: 'true',
        }))
    }

    return (
        <div className="flex min-h-0 flex-1 flex-col gap-2.5">
            <div className="flex shrink-0 flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 className="text-sm font-semibold text-foreground">SKDP Offline</h2>
                    <p className="text-xs text-muted-foreground">Daftar surat kontrol internal tanpa pengiriman BPJS</p>
                </div>

                <Button
                    type="button"
                    size="xs"
                    onClick={handleBuatSkdp}
                    className="h-8 gap-1.5 px-3 text-xs font-medium text-primary-foreground"
                >
                    <Plus className="size-3.5" />
                    <span>Buat SKDP</span>
                </Button>
            </div>

            <div className="flex w-full shrink-0 flex-wrap items-center justify-between gap-2">
                <div className="relative w-full max-w-sm">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={globalFilter ?? ''}
                        onChange={(e) => setGlobalFilter(e.target.value)}
                        placeholder="Cari no. surat, klinik, dokter, diagnosa, terapi..."
                        className="h-8 bg-muted/50 pr-7 pl-8 text-xs"
                    />
                    {globalFilter && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-xs"
                            onClick={() => setGlobalFilter('')}
                            aria-label="Hapus pencarian"
                            className="absolute top-1/2 right-1 -translate-y-1/2"
                        >
                            <X className="h-3.5 w-3.5 text-muted-foreground" />
                        </Button>
                    )}
                </div>

                <Tabs defaultValue="selanjutnya">
                    <TabsList className="select-none">
                        <TabsTrigger
                            disabled={!table.getCanPreviousPage()}
                            onClick={() => table.previousPage()}
                            value="sebelumnya"
                        >
                            <div className="flex items-center">
                                <ChevronLeft className="size-4" />
                                Sebelumnya
                            </div>
                        </TabsTrigger>
                        <TabsTrigger
                            disabled={!table.getCanNextPage()}
                            onClick={() => table.nextPage()}
                            value="selanjutnya"
                        >
                            <div className="flex items-center">
                                Selanjutnya
                                <ChevronRight className="size-4" />
                            </div>
                        </TabsTrigger>
                    </TabsList>
                </Tabs>
            </div>

            <div className="min-h-0 flex-1 overflow-auto rounded-lg border **:data-[slot=table-container]:overflow-visible">
                <Table>
                    <TableHeader className="sticky top-0 z-10 bg-muted">
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow key={headerGroup.id}>
                                {headerGroup.headers.map((header) => (
                                    <TableHead className="px-4 text-sm tracking-tight" key={header.id}>
                                        {header.isPlaceholder ? null : <table.FlexRender header={header} />}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>

                    <TableBody>
                        {table.getRowModel().rows?.length ? (
                            table.getRowModel().rows.map((row) => (
                                <TableRow key={row.id}>
                                    {row.getVisibleCells().map((cell) => (
                                        <TableCell className="px-3 py-2.5 align-top" key={cell.id}>
                                            <table.FlexRender cell={cell} />
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : (
                            <TableRow>
                                <TableCell colSpan={columns.length} className="h-24 px-2.5 text-center">
                                    Tidak ada data SKDP Offline.
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
        </div>
    )
}
