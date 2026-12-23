import { createColumnHelper } from '@tanstack/react-table'
import { type DataTableFeatures } from './table-features'

export type RujukanFktpItem = {
    id: string
    no: number
    tanggalKunjungan: string
    poliRujukan: string
    kodePoli: string
    keluhan: string
    providerPerujuk: string
    kodeProvider: string
    nomorKunjungan: string
    kodeDiagnosa: string
    namaDiagnosa: string
}

const columnHelper = createColumnHelper<DataTableFeatures, RujukanFktpItem>()

export const columns = columnHelper.columns([
    columnHelper.accessor('no', {
        header: 'No',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('tanggalKunjungan', {
        header: 'Tanggal Kunjungan',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('poliRujukan', {
        header: 'Poli Rujukan',
        cell: (info) => (
            <div className="flex flex-col gap-0.5 whitespace-nowrap">
                <span className="text-xs font-medium text-foreground uppercase">{info.getValue()}</span>
                <span className="font-mono text-[11px] text-muted-foreground uppercase">
                    {info.row.original.kodePoli}
                </span>
            </div>
        ),
    }),

    columnHelper.accessor('keluhan', {
        header: 'Keluhan',
        cell: (info) => (
            <p className="max-w-44 text-xs leading-relaxed whitespace-pre-line text-foreground">{info.getValue()}</p>
        ),
    }),

    columnHelper.accessor('providerPerujuk', {
        header: 'Provider Perujuk',
        cell: (info) => (
            <div className="flex flex-col gap-0.5">
                <span className="text-xs font-medium text-foreground">{info.getValue()}</span>
                <span className="font-mono text-[11px] text-muted-foreground">{info.row.original.kodeProvider}</span>
            </div>
        ),
    }),

    columnHelper.accessor('nomorKunjungan', {
        header: 'Nomor Kunjungan',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('kodeDiagnosa', {
        header: 'Diagnosa',
        cell: (info) => (
            <div className="flex flex-col gap-0.5">
                <span className="font-mono text-xs font-medium text-foreground">{info.getValue()}</span>
                <span className="text-xs text-foreground">{info.row.original.namaDiagnosa}</span>
            </div>
        ),
    }),
])
