import { Activity, AlertTriangle, Maximize2, Pill, Stethoscope } from 'lucide-react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '~/components/ui/card'
import { cn } from '~/lib/utils'
import {
    catatanPentingData,
    diagnosisData,
    eResepData,
    kunjunganData,
    prosedurData,
    sepData,
    tindakanMedisData,
} from './consts'

export default function ResumeMedis() {
    return (
        <div className="grid grid-cols-1 gap-3 lg:grid-cols-[1.45fr_1fr]">
            {/* KOLOM KIRI */}
            <div className="flex min-w-0 flex-col gap-3">
                {/* Card Pemeriksaan & SOAP */}
                <Card className="gap-0 overflow-hidden py-0 shadow-none bg-muted/20">
                    <CardHeader className="flex flex-row items-start justify-between gap-2 px-2 py-2">
                        <div className="flex items-start gap-2.5">
                            <Stethoscope className="mt-1 size-4 shrink-0 text-muted-foreground" />

                            <div className="space-y-0.5">
                                <CardTitle className="text-sm font-semibold">
                                    Pemeriksaan &amp; SOAP ({kunjunganData.noKunjungan})
                                </CardTitle>
                                <CardDescription className="text-xs">
                                    {kunjunganData.tanggal} · {kunjunganData.unit} · {kunjunganData.dokter}
                                </CardDescription>
                            </div>
                        </div>
                        <Button type="button" variant="ghost" size="icon-xs" aria-label="Perbesar SOAP">
                            <Maximize2 className="size-3.5 text-muted-foreground" />
                        </Button>
                    </CardHeader>

                    <CardContent className="p-2">
                        <div className="space-y-3 rounded-lg border bg-muted/50 p-3 text-xs leading-relaxed">
                            <p className="font-semibold uppercase tracking-wide text-muted-foreground">
                                DOKTER: {kunjunganData.dokter}
                            </p>

                            <div className="space-y-1">
                                <p>
                                    <span className="font-medium">S:</span> {kunjunganData.soap.s}
                                </p>
                                <p>
                                    <span className="font-medium">O:</span> {kunjunganData.soap.o}
                                </p>
                                <p>
                                    <span className="font-medium">A:</span> {kunjunganData.soap.a}
                                </p>
                                <p>
                                    <span className="font-medium">P:</span> {kunjunganData.soap.p}
                                </p>
                            </div>

                            <ul className="list-disc space-y-1 pl-4 text-muted-foreground">
                                <li>
                                    Anjuran Rehabilitasi:{' '}
                                    <span className="text-foreground">
                                        {kunjunganData.catatanTambahan.anjuranRehabilitasi}
                                    </span>
                                </li>
                                <li>
                                    Evaluasi:{' '}
                                    <span className="text-foreground">{kunjunganData.catatanTambahan.evaluasi}</span>
                                </li>
                                <li>
                                    Suspek Penyakit Akibat Kerja:{' '}
                                    <span className="text-foreground">{kunjunganData.catatanTambahan.suspekPak}</span>
                                </li>
                                <li>
                                    Frekuensi per Siklus:{' '}
                                    <span className="text-foreground">
                                        {kunjunganData.catatanTambahan.frekuensiSiklus}
                                    </span>
                                </li>
                                <li>
                                    Tindakan Rehabilitasi:{' '}
                                    <span className="text-foreground">
                                        {kunjunganData.catatanTambahan.tindakanRehabilitasi}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </CardContent>
                </Card>

                {/* Card Tindakan Medis */}
                <Card className="gap-0 overflow-hidden py-0 shadow-none bg-muted/20">
                    <CardHeader className="flex flex-row items-center gap-2.5 px-2 py-2">
                        <Activity className="size-4 shrink-0 text-muted-foreground" />
                        <CardTitle className="text-sm font-semibold">Tindakan Medis</CardTitle>
                    </CardHeader>

                    <CardContent className="p-2">
                        <div className="space-y-3 rounded-lg border bg-muted/50 p-3 text-xs leading-relaxed">
                            {tindakanMedisData.map((item, index) => (
                                <div key={item.id} className="space-y-1">
                                    <p className="font-semibold text-foreground">
                                        {index + 1}. {item.nama}
                                    </p>
                                    <ul className="list-disc space-y-0.5 pl-4 text-muted-foreground">
                                        <li>
                                            Petugas : <span className="text-foreground">{item.petugas}</span>
                                        </li>
                                        <li>
                                            Ket : <span className="text-foreground">{item.keterangan}</span>
                                        </li>
                                        <li>
                                            Waktu : <span className="text-foreground">{item.waktu}</span>
                                        </li>
                                    </ul>
                                </div>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                {/* Card e Resep */}
                <Card className="gap-0 overflow-hidden py-0 shadow-none bg-muted/20">
                    <CardHeader className="flex flex-row items-center gap-2.5 px-2 py-2">
                        <Pill className="size-4 shrink-0 text-muted-foreground" />
                        <CardTitle className="text-sm font-semibold">e Resep</CardTitle>
                    </CardHeader>

                    <CardContent className="p-2">
                        <div className="space-y-3 rounded-lg border bg-muted/50 p-3 text-xs leading-relaxed">
                            {eResepData.map((item) => (
                                <div key={item.id} className="space-y-0.5">
                                    <p className="font-medium text-foreground">{item.resep}</p>
                                    <p className="pl-4 text-muted-foreground">{item.signa}</p>
                                </div>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* KOLOM KANAN */}
            <div className="flex min-w-0 flex-col gap-3">
                {/* Card Catatan Penting */}
                <Card className="gap-0 overflow-hidden border-destructive/25 py-0 shadow-none bg-muted/20">
                    <CardHeader className="flex flex-row items-center gap-2.5 px-2 py-2">
                        <AlertTriangle className="size-4 shrink-0 text-destructive" />
                        <CardTitle className="text-sm font-semibold text-destructive">Catatan Penting</CardTitle>
                    </CardHeader>

                    <CardContent className="p-2">
                        <div className="rounded-lg border border-destructive/25 bg-destructive/10 p-3 text-xs leading-relaxed text-destructive">
                            {catatanPentingData}
                        </div>
                    </CardContent>
                </Card>

                {/* Card Diagnosis */}
                <Card className="gap-0 overflow-hidden py-0 shadow-none bg-muted/20">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 px-2 py-2">
                        <CardTitle className="text-sm font-semibold">Diagnosis</CardTitle>
                        <div className="flex items-center gap-1.5">
                            <Badge variant="outline" className="rounded-md text-[11px] font-medium">
                                Dokter
                            </Badge>
                            <Badge variant="secondary" className="rounded-md text-[11px] font-medium">
                                Coding
                            </Badge>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-2 p-2">
                        {diagnosisData.map((diag) => (
                            <div
                                key={`${diag.urutan}-${diag.kode}`}
                                className="flex items-center gap-2.5 rounded-lg border bg-muted/50 p-3 text-xs leading-relaxed"
                            >
                                <Badge
                                    variant="secondary"
                                    className={cn(
                                        'h-5 shrink-0 rounded-md px-1.5 font-mono text-[11px] font-semibold',
                                        diag.urutan === 1
                                            ? 'bg-primary/15 text-primary'
                                            : 'bg-muted text-muted-foreground',
                                    )}
                                >
                                    #{diag.urutan}
                                </Badge>
                                <span className="truncate font-medium text-foreground">
                                    {diag.kode} - {diag.nama} ({diag.tipe})
                                </span>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                {/* Card Prosedur (ICD 9) */}
                <Card className="gap-0 overflow-hidden py-0 shadow-none bg-muted/20">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 px-2 py-2">
                        <CardTitle className="text-sm font-semibold">Prosedur (ICD 9)</CardTitle>
                        <div className="flex items-center gap-1.5">
                            <Badge variant="outline" className="rounded-md text-[11px] font-medium">
                                Dokter
                            </Badge>
                            <Badge variant="secondary" className="rounded-md text-[11px] font-medium">
                                Coding
                            </Badge>
                        </div>
                    </CardHeader>

                    <CardContent className="p-2">
                        <div className="flex items-center justify-between gap-2 rounded-lg border bg-muted/50 p-3 text-xs leading-relaxed">
                            <span className="font-medium text-foreground">{prosedurData.nama}</span>
                            <Badge
                                variant="secondary"
                                className="rounded-md bg-muted font-mono text-[11px] font-semibold text-muted-foreground"
                            >
                                {prosedurData.kode}
                            </Badge>
                        </div>
                    </CardContent>
                </Card>

                {/* Card SEP & Tarif */}
                <Card className="gap-0 overflow-hidden py-0 shadow-none bg-muted/20">
                    <CardHeader className="px-2 py-2">
                        <CardTitle className="font-mono text-xs font-semibold tracking-tight text-foreground">
                            SEP: {sepData.nomor}
                        </CardTitle>
                    </CardHeader>

                    <CardContent className="grid grid-cols-1 gap-2 p-2 sm:grid-cols-2">
                        <div className="rounded-lg border bg-muted/50 p-3">
                            <p className="text-[11px] text-muted-foreground">Tarif Rumah Sakit</p>
                            <p className="mt-0.5 text-sm font-bold text-foreground">{sepData.tarifRs}</p>
                        </div>

                        <div className="rounded-lg border border-destructive/25 bg-destructive/10 p-3">
                            <p className="text-[11px] text-destructive/80">Tarif InaCBG&apos;s</p>
                            <p className="mt-0.5 text-sm font-bold text-destructive">{sepData.tarifInaCbg}</p>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    )
}
