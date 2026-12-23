import { createColumnHelper } from '@tanstack/react-table'
import { Printer, Trash2 } from 'lucide-react'
import { Button } from '~/components/ui/button'
import { type DataTableFeatures } from './table-features'

export type SuratKematianItem = {
    id: string
    noSurat: string
    mulaiRawat: string
    unitRawat: string
    dokter: string
    tanggalMeninggal: string
    jamMeninggal: string
    penyebabKematian: string
    keterangan: string
}

const columnHelper = createColumnHelper<DataTableFeatures, SuratKematianItem>()

export function createSuratKematianColumns({
    onCetak,
    onHapus,
}: {
    onCetak?: (item: SuratKematianItem) => void
    onHapus?: (item: SuratKematianItem) => void
} = {}) {
    return columnHelper.columns([
        columnHelper.accessor('noSurat', {
            header: 'Surat',
            cell: (info) => (
                <span className="inline-flex items-center rounded-md border border-emerald-200/90 bg-emerald-50 px-2.5 py-1 font-mono text-xs font-medium whitespace-nowrap text-emerald-700">
                    {info.getValue()}
                </span>
            ),
        }),

        columnHelper.accessor('mulaiRawat', {
            header: 'Mulai Rawat',
            cell: (info) => <span className="text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
        }),

        columnHelper.accessor('unitRawat', {
            header: 'Unit Rawat',
            cell: (info) => (
                <span className="text-xs font-semibold whitespace-nowrap text-foreground uppercase">
                    {info.getValue()}
                </span>
            ),
        }),

        columnHelper.accessor('dokter', {
            header: 'Dokter',
            cell: (info) => <span className="text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
        }),

        columnHelper.accessor('tanggalMeninggal', {
            header: 'Tanggal Meninggal',
            cell: (info) => (
                <div className="flex items-center gap-1.5 font-mono text-xs whitespace-nowrap text-foreground">
                    <span>{info.getValue()}</span>
                    <span className="text-muted-foreground">/</span>
                    <span>{info.row.original.jamMeninggal}</span>
                </div>
            ),
        }),

        columnHelper.display({
            id: 'aksi',
            header: '',
            cell: (info) => {
                const item = info.row.original
                return (
                    <div className="flex items-center justify-end gap-1.5">
                        <Button
                            type="button"
                            size="icon-xs"
                            onClick={() => onCetak?.(item)}
                            aria-label={`Cetak Surat Kematian ${item.noSurat}`}
                            className="size-6 bg-sky-500 text-white hover:bg-sky-600"
                        >
                            <Printer className="size-3.5" />
                        </Button>
                        <Button
                            type="button"
                            size="icon-xs"
                            onClick={() => onHapus?.(item)}
                            aria-label={`Hapus Surat Kematian ${item.noSurat}`}
                            className="size-6 bg-rose-500 text-white hover:bg-rose-600"
                        >
                            <Trash2 className="size-3.5" />
                        </Button>
                    </div>
                )
            },
        }),
    ])
}
