import { createColumnHelper } from '@tanstack/react-table'
import { Printer, Trash2 } from 'lucide-react'
import { Button } from '~/components/ui/button'
import { type DataTableFeatures } from './table-features'

export type SkdpOfflineItem = {
    id: string
    tanggalKontrol: string
    jamKontrol: string
    noSurat: string
    kodeOff: string
    klinik: string
    dokter: string
    terapi: string
    anjuran: string
    diagnosa: string
    status: 'Tercatat'
}

const columnHelper = createColumnHelper<DataTableFeatures, SkdpOfflineItem>()

export function createSkdpOfflineColumns({
    onCetak,
    onHapus,
}: {
    onCetak?: (item: SkdpOfflineItem) => void
    onHapus?: (item: SkdpOfflineItem) => void
} = {}) {
    return columnHelper.columns([
        columnHelper.accessor('tanggalKontrol', {
            header: 'Tanggal Kontrol',
            cell: (info) => (
                <div className="flex flex-col gap-0.5 font-mono text-xs whitespace-nowrap">
                    <span className="font-medium text-foreground">{info.getValue()}</span>
                    <span className="text-[11px] text-muted-foreground">{info.row.original.jamKontrol}</span>
                </div>
            ),
        }),

        columnHelper.accessor('noSurat', {
            header: 'Surat',
            cell: (info) => {
                const { kodeOff } = info.row.original
                return (
                    <div className="flex items-center gap-1.5 whitespace-nowrap">
                        <span className="font-mono text-xs font-semibold text-foreground">{info.getValue()}</span>
                        <span className="inline-flex items-center rounded-md border border-primary/25 bg-primary/10 px-1.5 py-0.5 text-[10px] leading-none font-semibold text-primary">
                            {kodeOff}
                        </span>
                    </div>
                )
            },
        }),

        columnHelper.accessor('klinik', {
            header: 'Klinik',
            cell: (info) => (
                <div className="flex w-48 max-w-48 min-w-0 flex-col gap-0.5 whitespace-normal break-words">
                    <span className="text-xs font-semibold tracking-tight text-info uppercase">
                        {info.getValue()}
                    </span>
                    <span className="text-xs text-muted-foreground">{info.row.original.dokter}</span>
                </div>
            ),
        }),

        columnHelper.accessor('terapi', {
            header: 'Terapi & Anjuran',
            cell: (info) => {
                const { anjuran } = info.row.original
                return (
                    <div className="max-w-md min-w-0 space-y-1.5 text-xs leading-relaxed whitespace-normal break-words">
                        <div>
                            <p className="font-semibold text-foreground">Terapi:</p>
                            <p className="whitespace-pre-line text-muted-foreground">{info.getValue() || '-'}</p>
                        </div>
                        {anjuran && (
                            <div>
                                <p className="font-semibold text-foreground">Anjuran:</p>
                                <p className="whitespace-pre-line text-muted-foreground">{anjuran}</p>
                            </div>
                        )}
                    </div>
                )
            },
        }),

        columnHelper.accessor('diagnosa', {
            header: 'DIAGNOSA',
            cell: (info) => (
                <p className="max-w-56 min-w-0 text-xs leading-relaxed whitespace-pre-line break-words text-foreground">
                    {info.getValue()}
                </p>
            ),
        }),

        columnHelper.accessor('status', {
            header: 'Status',
            cell: (info) => (
                <span className="inline-flex items-center rounded-md border border-border bg-background px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-foreground">
                    {info.getValue()}
                </span>
            ),
        }),

        columnHelper.display({
            id: 'aksi',
            header: '',
            cell: (info) => {
                const item = info.row.original
                return (
                    <div className="flex flex-col gap-1 whitespace-nowrap">
                        <Button
                            type="button"
                            size="icon-xs"
                            onClick={() => onCetak?.(item)}
                            aria-label={`Cetak SKDP Offline ${item.noSurat}`}
                            className="size-6 bg-info text-info-foreground hover:bg-info/90"
                        >
                            <Printer className="size-3.5" />
                        </Button>
                        <Button
                            type="button"
                            size="icon-xs"
                            onClick={() => onHapus?.(item)}
                            aria-label={`Hapus SKDP Offline ${item.noSurat}`}
                            className="size-6 bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            <Trash2 className="size-3.5" />
                        </Button>
                    </div>
                )
            },
        }),
    ])
}
