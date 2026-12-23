import { Separator } from '@base-ui/react'
import { useQuery } from '@tanstack/react-query'
import { Loader2 } from 'lucide-react'
import type { ReactNode } from 'react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { Skeleton } from '~/components/ui/skeleton'
import { api } from '~/lib/axios'
import { cn } from '~/lib/utils'
import type {
    DetailRiwayatKunjungan,
    PemeriksaanResult,
    PemeriksaanRsPeriksa,
    PenunjangMedisLabRadiologi,
    ResepAntriItem,
    ResepNoteItem,
    ResepResult,
} from './types'

type RenderRiwayatPasienDetailProps = {
    drId: string
    pasienId: string
    trxId: string
    rawat: string
}

const isRsPeriksa = (p: PemeriksaanResult): p is PemeriksaanRsPeriksa => !!p && 'PEMERIKSAAN' in p
const isResepNotes = (r: ResepResult): r is ResepNoteItem[] => Array.isArray(r)
const isResepAntri = (r: ResepResult): r is ResepAntriItem => !!r && !Array.isArray(r) && 'RESEP' in r
const formatLabel = (key: string) =>
    key
        .replace(/_/g, ' ')
        .toLowerCase()
        .replace(/^\w/, (c) => c.toUpperCase())

const formatValue = (value: unknown) => (typeof value === 'object' ? JSON.stringify(value) : String(value))
const hasValue = (value: unknown) => value !== null && value !== undefined && value !== ''

function Empty({ text = 'Tidak ada data' }: { text?: string }) {
    return <p className="text-muted-foreground italic">{text}</p>
}

type SectionProps = {
    title: string
    count?: number
    tone?: 'default' | 'danger'
    className?: string
    children: ReactNode
}

function Section({ title, count, tone = 'default', className, children }: SectionProps) {
    const danger = tone === 'danger'

    return (
        <Card className={cn('gap-2 rounded-md p-3 leading-relaxed shadow-none', danger ? 'border-red-200' : 'bg-background', className)}>
            <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                <CardTitle className={cn('text-sm', danger && 'text-red-700')}>{title}</CardTitle>
                {count !== undefined && (
                    <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                        {count}
                    </Badge>
                )}
            </CardHeader>
            <Separator className={cn(danger && 'bg-red-200/70')} />
            <CardContent className="space-y-1.5 p-0 text-foreground">{children}</CardContent>
        </Card>
    )
}

function RecordList({ items }: { items: Record<string, unknown>[] }) {
    if (items.length === 0) return <Empty />

    return (
        <>
            {items.map((item, index) => {
                const entries = Object.entries(item).filter(([, v]) => hasValue(v))

                return (
                    <div key={index} className="space-y-0.5">
                        {index > 0 && <Separator className="my-2" />}
                        {entries.map(([key, value]) => (
                            <p key={key}>
                                <span className="font-medium text-muted-foreground">{formatLabel(key)}:</span> {formatValue(value)}
                            </p>
                        ))}
                    </div>
                )
            })}
        </>
    )
}

function LoadingSkeleton() {
    return (
        <div className="grid grid-cols-1 gap-2 lg:grid-cols-2" aria-busy="true" aria-label="Memuat detail kunjungan">
            <div className="flex items-center gap-1.5 text-muted-foreground">
                <Loader2 className="size-4 animate-spin" />
                Mengambil data...
            </div>

            {Array.from({ length: 6 }).map((_, i) => (
                <Card
                    key={i}
                    className={cn(
                        'gap-2 rounded-md p-3 shadow-none animate-pulse animate-duration-[1200ms] animate-ease-in',
                        i === 0 && 'lg:col-span-2',
                    )}
                >
                    <Skeleton className="h-4 w-28" />
                    <Separator />
                    <div className="space-y-2">
                        <Skeleton className="h-3 w-full" />
                        <Skeleton className="h-3 w-5/6" />
                        <Skeleton className="h-3 w-2/3" />
                    </div>
                </Card>
            ))}
        </div>
    )
}

export default function RenderRiwayatPasienDetail(props: RenderRiwayatPasienDetailProps) {
    const {
        data: detail,
        isLoading,
        isFetching,
        isError,
        refetch,
    } = useQuery({
        queryKey: ['detail-riwayat-kunjungan', props.pasienId, props.trxId, props.rawat, props.drId],
        queryFn: async () => {
            const response = await api.get<DetailRiwayatKunjungan>(`/api/rawat_jalan/pasien/${props.pasienId}/rekam_medis/detail_kunjungan`, {
                params: { trx_id: props.trxId, rawat: props.rawat, dr_id: props.drId },
            })
            return response.data
        },
    })

    const { data: penunjangLabRadiologiData, isLoading: isLoadingPenunjang } = useQuery({
        queryKey: ['penunjang-lab-radiologi', props.pasienId, props.trxId, props.rawat, props.drId],
        queryFn: async () => {
            // _HARDCODED trx_id
            const HARDCODED_trx_id = '051000006514201311182042'
            const response = await api.get<PenunjangMedisLabRadiologi>(`/api/rawat_jalan/pasien/${props.pasienId}/rekam_medis/lab_radiologi`, {
                params: { trx_id: HARDCODED_trx_id, rawat: props.rawat },
            })
            return response.data
        },
    })

    if (isLoading || isLoadingPenunjang) return <LoadingSkeleton />

    if (isError || !detail) {
        return (
            <Card className="flex flex-col items-start gap-2 rounded-md border-red-200 p-3 shadow-none">
                <p className="text-red-700 text-sm">Gagal memuat detail kunjungan.</p>
                <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
                    {isFetching && <Loader2 className="mr-2 size-3 animate-spin" />}
                    Coba lagi
                </Button>
            </Card>
        )
    }

    const { pemeriksaan, tindakan, prosedur, diagnosa, resep, catatan_pasien, alergi, penunjang_lain } = detail
    const rsPeriksa = isRsPeriksa(pemeriksaan) ? pemeriksaan : null
    const namaDokterFallback = pemeriksaan && 'DOKTER' in pemeriksaan ? pemeriksaan.DOKTER : null

    const rehabItems = rsPeriksa
        ? [
              { label: 'Anjuran Rehabilitasi', value: rsPeriksa.REHAB_ANJURAN },
              { label: 'Evaluasi', value: rsPeriksa.REHAB_EVALUASI },
              { label: 'Suspek PAK', value: rsPeriksa.REHAB_SUSPEK_PENYAKIT_KERJA },
              { label: 'Frekuensi Siklus', value: rsPeriksa.REHAB_FREKUENSI_TINDAKAN_SIKLUS },
              { label: 'Tindakan Rehabilitasi', value: rsPeriksa.REHAB_TINDAKAN },
          ].filter((i) => hasValue(i.value))
        : []

    const diagnosaGroups = [
        { tipe: 'Dokter', items: diagnosa.dokter },
        { tipe: 'Coding', items: diagnosa.coding },
    ]
    const totalDiagnosa = diagnosa.dokter.length + diagnosa.coding.length

    const prosedurGroups = [
        { tipe: 'Dokter', items: prosedur.dokter },
        { tipe: 'Coding', items: prosedur.coding },
    ]
    const totalProsedur = prosedur.dokter.length + prosedur.coding.length

    return (
        <div className="space-y-2">
            {/* Indikator refetch di background */}
            {isFetching && (
                <div className="flex items-center gap-1.5 text-muted-foreground text-xs">
                    <Loader2 className="size-3 animate-spin" />
                    Memperbarui data...
                </div>
            )}

            <div className="grid grid-cols-1 gap-2 lg:grid-cols-2">
                {/* Pemeriksaan */}
                <Section title="Pemeriksaan" className="lg:col-span-2">
                    {rsPeriksa ? (
                        <>
                            {rsPeriksa.NAME && <p className="font-mono text-[11px] text-muted-foreground">{rsPeriksa.NAME}</p>}
                            {rsPeriksa.PEMERIKSAAN ? <p className="whitespace-pre-line">{rsPeriksa.PEMERIKSAAN}</p> : <Empty />}
                        </>
                    ) : namaDokterFallback ? (
                        <p>
                            <span className="font-medium text-muted-foreground">Dokter:</span> {namaDokterFallback}
                        </p>
                    ) : (
                        <Empty />
                    )}
                </Section>

                {/* Alergi */}
                <Section title="Alergi" tone="danger">
                    {alergi?.ALERGI ? <p>{alergi.ALERGI}</p> : <Empty text="Tidak ada data alergi" />}
                </Section>

                {/* Catatan Pasien */}
                <Section title="Catatan Pasien" count={catatan_pasien.length}>
                    <RecordList items={catatan_pasien} />
                </Section>

                {/* Diagnosa */}
                <Section title="Diagnosa" count={totalDiagnosa}>
                    {totalDiagnosa === 0 ? (
                        <Empty />
                    ) : (
                        diagnosaGroups.map(({ tipe, items }) =>
                            items.map((d, index) => (
                                <div key={`${tipe}-${index}`} className="flex flex-wrap items-baseline justify-between gap-1.5">
                                    <p>
                                        {index + 1}. {d.diagnosa ?? '-'}
                                    </p>
                                    <Badge variant="outline" className="h-5 px-1.5 text-[10px]">
                                        {tipe}
                                    </Badge>
                                </div>
                            )),
                        )
                    )}
                </Section>

                {/* Prosedur */}
                <Section title="Prosedur" count={totalProsedur}>
                    {totalProsedur === 0 ? (
                        <Empty />
                    ) : (
                        prosedurGroups.map(({ tipe, items }) =>
                            items.map((p, index) => (
                                <div key={`${tipe}-${index}`} className="space-y-0.5">
                                    <div className="flex flex-wrap items-baseline justify-between gap-1.5">
                                        <p>
                                            {p.ICD9 && <span className="font-mono font-medium text-emerald-700">[{p.ICD9}]</span>} {p.NAMA ?? '-'}
                                        </p>
                                        <Badge variant="outline" className="h-5 px-1.5 text-[10px]">
                                            {tipe}
                                        </Badge>
                                    </div>
                                    {(p.nmDokter || p.MODIDATE) && (
                                        <p className="font-mono text-[11px] text-muted-foreground">
                                            {[p.nmDokter, p.MODIDATE].filter(Boolean).join(' • ')}
                                        </p>
                                    )}
                                </div>
                            )),
                        )
                    )}
                </Section>

                {/* Tindakan Medis */}
                <Section title="Tindakan Medis" count={tindakan.length}>
                    {tindakan.length === 0 ? (
                        <Empty />
                    ) : (
                        tindakan.map((t, index) => (
                            <div key={`${t.TINDAKAN}-${index}`} className="space-y-0.5">
                                {index > 0 && <Separator className="my-2" />}
                                <p className="font-semibold">{t.TINDAKAN_NAME ?? t.TINDAKAN ?? '-'}</p>
                                {(t.PETUGAS_NAME || t.DATE_TIME) && (
                                    <p className="font-mono text-[11px] text-muted-foreground">
                                        {[t.PETUGAS_NAME, t.DATE_TIME].filter(Boolean).join(' • ')}
                                    </p>
                                )}
                                {t.NOTE && <p className="text-muted-foreground">{t.NOTE}</p>}
                            </div>
                        ))
                    )}
                </Section>

                {/* e-Resep */}
                <Section title="e-Resep" count={isResepNotes(resep) ? resep.length : isResepAntri(resep) ? 1 : 0}>
                    {isResepNotes(resep) ? (
                        resep.length === 0 ? (
                            <Empty />
                        ) : (
                            resep.map((r, index) => (
                                <div key={index} className="space-y-0.5">
                                    {index > 0 && <Separator className="my-2" />}
                                    <p className="whitespace-pre-line">{r.NOTE ?? '-'}</p>
                                </div>
                            ))
                        )
                    ) : isResepAntri(resep) && resep.RESEP ? (
                        <p className="whitespace-pre-line">{resep.RESEP}</p>
                    ) : (
                        <Empty />
                    )}
                </Section>

                {/* Laboratorium */}
                {!isLoadingPenunjang && penunjangLabRadiologiData && (
                    <Section title="Laboratorium" count={penunjangLabRadiologiData?.lab.length}>
                        {isLoadingPenunjang ? (
                            <p className="text-muted-foreground text-xs">Memuat data laboratorium...</p>
                        ) : penunjangLabRadiologiData?.lab.length === 0 ? (
                            <Empty />
                        ) : (
                            penunjangLabRadiologiData?.lab.map((item, index) => (
                                <div key={`${item.lab_code}-${item.seq_no}-${index}`} className="space-y-0.5">
                                    {index > 0 && <Separator className="my-2" />}
                                    <p className="font-semibold">
                                        <span className="text-emerald-700">[{item.lab_code}]</span> {item.name}
                                    </p>
                                    {item.dokter_name && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">Dokter:</span> {item.dokter_name}
                                        </p>
                                    )}
                                    {item.perawat_name && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">Perawat:</span> {item.perawat_name}
                                        </p>
                                    )}
                                    {item.modidate && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">Tanggal:</span> {item.modidate}
                                        </p>
                                    )}
                                    {item.note && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">Catatan:</span> {item.note}
                                        </p>
                                    )}
                                </div>
                            ))
                        )}
                    </Section>
                )}

                {/* Radiologi */}
                {!isLoadingPenunjang && penunjangLabRadiologiData && (
                    <Section title="Radiologi" count={penunjangLabRadiologiData?.radiologi.length}>
                        {isLoadingPenunjang ? (
                            <p className="text-muted-foreground text-xs">Memuat data radiologi...</p>
                        ) : penunjangLabRadiologiData?.radiologi.length === 0 ? (
                            <Empty />
                        ) : (
                            penunjangLabRadiologiData?.radiologi.map((item, index) => {
                                const kode = item.radio_id ?? item.lab_code
                                return (
                                    <div key={`${kode ?? 'rad'}-${item.seq_no}-${index}`} className="space-y-0.5">
                                        {index > 0 && <Separator className="my-2" />}
                                        <p className="font-semibold">
                                            {kode && <span className="text-emerald-700">[{kode}]</span>} {item.name}
                                        </p>
                                        {item.dokter_name && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">Dokter:</span> {item.dokter_name}
                                            </p>
                                        )}
                                        {item.perawat_name && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">Perawat:</span> {item.perawat_name}
                                            </p>
                                        )}
                                        {item.modidate && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">Tanggal:</span> {item.modidate}
                                            </p>
                                        )}
                                        {item.note && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">Catatan:</span> {item.note}
                                            </p>
                                        )}
                                    </div>
                                )
                            })
                        )}
                    </Section>
                )}

                {/* Catatan Tambahan (Rehabilitasi) */}
                <Section title="Catatan Tambahan">
                    {rehabItems.length === 0 ? (
                        <Empty />
                    ) : (
                        rehabItems.map((item) => (
                            <p key={item.label}>
                                <span className="font-medium text-muted-foreground">{item.label}:</span> {item.value}
                            </p>
                        ))
                    )}
                </Section>

                {/* Penunjang Lain */}
                <Section title="Penunjang Lain" count={penunjang_lain.length} className="lg:col-span-2">
                    <RecordList items={penunjang_lain} />
                </Section>
            </div>
        </div>
    )
}
