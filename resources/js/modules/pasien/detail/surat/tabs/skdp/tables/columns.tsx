import { createColumnHelper } from '@tanstack/react-table'
import { Check, Printer, Trash2 } from 'lucide-react'
import { Button } from '~/components/ui/button'
import { type DataTableFeatures } from './table-features'

export type SkdpItem = {
    id: string
    tanggalKontrol: string
    jamKontrol: string
    noSurat: string
    kodeSk: string
    klinik: string
    dokter: string
    terapi: string
    anjuran: string
    diagnosa: string
    statusBpjs: 'Terkirim BPJS' | 'Menunggu' | 'Gagal'
    noSep: string
    tanggalSep: string
}

const columnHelper = createColumnHelper<DataTableFeatures, SkdpItem>()

export function createSkdpColumns({
    onCetak,
    onHapus,
}: {
    onCetak?: (item: SkdpItem) => void
    onHapus?: (item: SkdpItem) => void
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
                const { kodeSk } = info.row.original
                return (
                    <div className="flex flex-col items-start gap-1 whitespace-nowrap">
                        <span className="font-mono text-xs font-semibold text-foreground">{info.getValue()}</span>
                        <span className="inline-flex items-center rounded-md border border-primary/25 bg-primary/10 px-1.5 py-0.5 text-[10px] leading-none font-semibold text-primary">
                            {kodeSk}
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
                <p className="max-w-52 min-w-0 text-xs leading-relaxed whitespace-pre-line break-words text-foreground">
                    {info.getValue()}
                </p>
            ),
        }),

        columnHelper.display({
            id: 'statusAksi',
            header: 'Status',
            cell: (info) => {
                const item = info.row.original
                const isTerkirim = item.statusBpjs === 'Terkirim BPJS'

                return (
                    <div className="flex items-start gap-1.5 whitespace-nowrap">
                        <div className="flex flex-col items-center gap-1.5">
                            <span
                                className={
                                    isTerkirim
                                        ? 'inline-flex items-center gap-1 rounded-md border border-primary/25 bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary'
                                        : 'inline-flex items-center gap-1 rounded-md border border-warning/25 bg-warning/10 px-2 py-0.5 text-[11px] font-medium text-warning'
                                }
                            >
                                {isTerkirim && <Check className="size-3 shrink-0" />}
                                <span>{item.statusBpjs}</span>
                            </span>

                            <div className="w-36 rounded-md border border-primary/25 bg-primary/10 px-2 py-1 text-center font-mono text-[10px] leading-tight text-primary">
                                <p className="font-medium break-all">{item.noSep}</p>
                                <p className="mt-0.5 text-primary/80">{item.tanggalSep}</p>
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Button
                                type="button"
                                size="icon-xs"
                                onClick={() => onCetak?.(item)}
                                aria-label={`Cetak SKDP ${item.noSurat}`}
                                className="size-6 bg-info text-info-foreground hover:bg-info/90"
                            >
                                <Printer className="size-3.5" />
                            </Button>
                            <Button
                                type="button"
                                size="icon-xs"
                                onClick={() => onHapus?.(item)}
                                aria-label={`Hapus SKDP ${item.noSurat}`}
                                className="size-6 bg-destructive text-destructive-foreground hover:bg-destructive/90"
                            >
                                <Trash2 className="size-3.5" />
                            </Button>
                        </div>
                    </div>
                )
            },
        }),
    ])
}
