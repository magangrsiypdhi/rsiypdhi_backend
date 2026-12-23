import { createColumnHelper } from '@tanstack/react-table'
import { cn } from '~/lib/utils'
import { type DataTableFeatures } from './table-features'

export type SkdpOnlineItem = {
    id: string
    noSurat: string
    jenisPelayanan: string
    jenisKontrol: string
    tglRencanaKontrol: string
    tglTerbit: string
    sepAsal: string
    tglSep: string
    dokter: string
    statusTerbit: 'Terbit' | 'Selesai'
}

const columnHelper = createColumnHelper<DataTableFeatures, SkdpOnlineItem>()

export const columns = columnHelper.columns([
    columnHelper.accessor('noSurat', {
        header: 'No Surat',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('jenisPelayanan', {
        header: 'Jenis Pelayanan',
        cell: (info) => <span className="text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('jenisKontrol', {
        header: 'Jenis Kontrol',
        cell: (info) => <span className="text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('tglRencanaKontrol', {
        header: 'Tgl Rencana Kontrol',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('tglTerbit', {
        header: 'Tgl Terbit',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('sepAsal', {
        header: 'SEP Asal',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('tglSep', {
        header: 'Tgl SEP',
        cell: (info) => <span className="font-mono text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('dokter', {
        header: 'Dokter',
        cell: (info) => <span className="text-xs whitespace-nowrap text-foreground">{info.getValue()}</span>,
    }),

    columnHelper.accessor('statusTerbit', {
        header: 'Status Terbit',
        cell: (info) => {
            const status = info.getValue()
            const isTerbit = status === 'Terbit'

            return (
                <span
                    className={cn(
                        'inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium whitespace-nowrap',
                        isTerbit
                            ? 'border-emerald-200 bg-emerald-50/70 text-emerald-700'
                            : 'border-sky-200 bg-sky-50/70 text-sky-700',
                    )}
                >
                    {status}
                </span>
            )
        },
    }),
])
