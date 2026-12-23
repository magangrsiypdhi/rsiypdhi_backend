import { createColumnHelper } from '@tanstack/react-table'
import { type DataTableFeatures } from './table-features'

export type HistorySkdpRsItem = {
    id: string
    tanggal: string
    klinik: string
    dokter: string
    ket: string
    diagnosa: string
}

const columnHelper = createColumnHelper<DataTableFeatures, HistorySkdpRsItem>()

export const columns = columnHelper.columns([
    columnHelper.accessor('tanggal', {
        header: 'TGL',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('klinik', {
        header: 'KLINIK',
        cell: (info) => (
            <span className="text-xs font-medium tracking-wide whitespace-nowrap text-foreground uppercase">
                {info.getValue()}
            </span>
        ),
    }),

    columnHelper.accessor('dokter', {
        header: 'DOKTER',
        cell: (info) => (
            <span className="text-xs font-semibold whitespace-nowrap text-foreground">{info.getValue()}</span>
        ),
    }),

    columnHelper.accessor('ket', {
        header: 'KET',
        cell: (info) => (
            <span className="inline-flex items-center rounded-full border border-border bg-background px-3 py-0.5 text-[11px] font-medium text-foreground">
                {info.getValue()}
            </span>
        ),
    }),

    columnHelper.accessor('diagnosa', {
        header: 'DIAGNOSA',
        cell: (info) => <p className="text-xs leading-relaxed text-foreground">{info.getValue()}</p>,
    }),
])
