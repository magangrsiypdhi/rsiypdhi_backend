import { createColumnHelper } from '@tanstack/react-table'
import { type DataTableFeatures } from './table-features'

export type SuratPerintahMondokItem = {
    id: string
    noSurat: string
    kodeSurat: string
    tanggalRujukan: string
    rujukan: string
    ruang: string
    kondisiPasien: string
    indikasiMondok: string
    kronologis: string
    diagnosa: string
}

const columnHelper = createColumnHelper<DataTableFeatures, SuratPerintahMondokItem>()

export const columns = columnHelper.columns([
    columnHelper.accessor('noSurat', {
        header: 'Surat',
        cell: (info) => (
            <div className="flex items-center gap-1.5 whitespace-nowrap">
                <span className="font-mono text-xs font-semibold text-foreground">{info.getValue()}</span>
                <span className="inline-flex items-center rounded border border-emerald-200/90 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-emerald-700">
                    {info.row.original.kodeSurat}
                </span>
            </div>
        ),
    }),

    columnHelper.accessor('tanggalRujukan', {
        header: 'Tanggal Rujukan',
        cell: (info) => <span className="text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('rujukan', {
        header: 'Rujukan',
        cell: (info) => <span className="text-xs text-foreground">{info.getValue() || '-'}</span>,
    }),

    columnHelper.accessor('ruang', {
        header: 'Ruang',
        cell: (info) => <span className="text-xs font-semibold text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('kondisiPasien', {
        header: 'Kondisi Pasien',
        cell: (info) => <span className="text-xs text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('indikasiMondok', {
        header: 'Indikasi Mondok',
        cell: (info) => <span className="text-xs text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('kronologis', {
        header: 'Kronologis',
        cell: (info) => (
            <p className="max-w-44 text-xs leading-relaxed whitespace-pre-line text-foreground">
                {info.getValue() || '-'}
            </p>
        ),
    }),

    columnHelper.accessor('diagnosa', {
        header: 'Diagnosa',
        cell: (info) => (
            <p className="max-w-48 text-xs leading-relaxed whitespace-pre-line text-foreground">
                {info.getValue() || '-'}
            </p>
        ),
    }),
])
