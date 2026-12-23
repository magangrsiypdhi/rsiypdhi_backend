import { createColumnHelper } from '@tanstack/react-table'
import { type DataTableFeatures } from './table-features'

export type RiwayatSepItem = {
    id: string
    tglSep: string
    noSep: string
    rawat: string
    poli: string
    ppk: string
    diagnosa: string
}

const columnHelper = createColumnHelper<DataTableFeatures, RiwayatSepItem>()

export const columns = columnHelper.columns([
    columnHelper.accessor('tglSep', {
        header: 'TGL SEP',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('noSep', {
        header: 'NO SEP',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('rawat', {
        header: 'RAWAT',
        cell: (info) => <span className="text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('poli', {
        header: 'POLI',
        cell: (info) => <span className="text-xs whitespace-nowrap text-foreground uppercase">{info.getValue()}</span>,
    }),

    columnHelper.accessor('ppk', {
        header: 'PPK',
        cell: (info) => (
            <span className="text-xs font-semibold whitespace-nowrap text-foreground uppercase">{info.getValue()}</span>
        ),
    }),

    columnHelper.accessor('diagnosa', {
        header: 'DIAGNOSA',
        cell: (info) => <p className="text-xs leading-relaxed text-foreground">{info.getValue()}</p>,
    }),
])
