import { AlertTriangle, BedDouble, ClipboardList, FileText, Stethoscope } from 'lucide-react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '~/components/ui/dialog'
import { Separator } from '~/components/ui/separator'

export default function RenderDialogDocument() {
    return (
        <div className="flex justify-end py-3" onClick={(e) => e.stopPropagation()}>
            <Dialog>
                <DialogTrigger
                    render={
                        <Button
                            className="border border-black/5 bg-white py-3.5 hover:bg-white"
                            variant="outline"
                            size="sm"
                            onClick={(e) => {
                                e.stopPropagation()
                            }}
                        />
                    }
                >
                    <FileText className="size-3.5 shrink-0" />
                    <span>Lihat Dokumen</span>
                </DialogTrigger>

                <DialogContent
                    onClick={(e) => e.stopPropagation()}
                    className="flex max-h-[88dvh] flex-col gap-2.5 overflow-hidden p-3.5 text-xs sm:max-w-5xl"
                >
                    {/* HEADER */}
                    <DialogHeader className="shrink-0 space-y-0.5 border-b pb-2.5 pr-7 text-left">
                        <div className="flex flex-wrap items-center gap-1.5">
                            <Badge className="rounded-md bg-emerald-700 px-2 py-0 text-[11px] font-medium text-white hover:bg-emerald-700">
                                Rawat Inap
                            </Badge>
                            <Badge variant="outline" className="rounded-md px-2 py-0 font-mono text-[11px] font-medium text-emerald-700">
                                RI-20260718-0005
                            </Badge>
                            <Badge variant="outline" className="rounded-md border-emerald-200 px-2 py-0 text-[11px] font-medium text-emerald-700">
                                Membaik
                            </Badge>
                        </div>
                        <DialogTitle className="pt-0.5 text-sm font-semibold tracking-tight text-foreground">Resume Medis Rawat Inap</DialogTitle>
                        <DialogDescription className="text-[11px] text-muted-foreground">
                            Bangsal Cempaka 3B • DPJP: dr. Hendra Wijaya, Sp.PD
                        </DialogDescription>
                    </DialogHeader>

                    {/* BODY */}
                    <div className="min-h-0 flex-1 space-y-2.5 overflow-y-auto pr-1 leading-snug">
                        {/* 1. INFORMASI RAWAT & RUANG */}
                        <div className="rounded-lg border bg-muted/30 p-2.5">
                            <div className="mb-1.5 flex items-center gap-1.5">
                                <BedDouble className="size-3.5 shrink-0 text-emerald-700" />
                                <span className="font-semibold text-foreground">Informasi Rawat &amp; Ruang</span>
                            </div>
                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                <div>
                                    <span className="text-[11px] text-muted-foreground">Masuk: </span>
                                    <span className="font-mono font-medium text-foreground tabular-nums">2026-07-18 14:30</span>
                                </div>
                                <div>
                                    <span className="text-[11px] text-muted-foreground">Keluar: </span>
                                    <span className="font-mono font-medium text-foreground tabular-nums">2026-07-21 10:00</span>
                                </div>
                                <div>
                                    <span className="text-[11px] text-muted-foreground">Ruang: </span>
                                    <span className="font-medium text-foreground">Bangsal Cempaka 3B No. 04</span>
                                </div>
                            </div>
                        </div>

                        {/* 2. RINGKASAN PERJALANAN PENYAKIT & PEMERIKSAAN FISIK */}
                        <div className="space-y-2 rounded-lg border bg-muted/30 p-2.5">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-1.5">
                                    <FileText className="size-3.5 shrink-0 text-emerald-700" />
                                    <span className="font-semibold text-foreground">Ringkasan Perjalanan Penyakit &amp; Pemeriksaan Fisik</span>
                                </div>
                                <Badge variant="outline" className="rounded-md px-1.5 py-0 font-mono text-[10px] font-medium text-emerald-700">
                                    Klinis
                                </Badge>
                            </div>

                            <div className="grid grid-cols-1 gap-2.5 lg:grid-cols-[1.4fr_1fr]">
                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">Perjalanan Penyakit</p>
                                    <p className="mt-0.5 text-foreground">
                                        Pasien masuk dengan keluhan nyeri ulu hati hebat, mual, dan tidak dapat masuk asupan oral sejak 3 hari lalu.
                                        Kondisi membaik setelah terapi cairan, PPI intravena, dan edukasi diet lambung.
                                    </p>
                                </div>

                                <div className="border-t pt-2 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-2.5">
                                    <p className="text-[11px] font-semibold text-muted-foreground">Pemeriksaan Fisik</p>
                                    <p className="mt-0.5 text-foreground">
                                        TD: 128/82 mmHg · Nadi: 84 x/mnt · Suhu: 36.7 °C · RR: 18 x/mnt · SpO2: 99% · Nyeri tekan epigastrium (+).
                                    </p>
                                </div>
                            </div>
                        </div>

                        {/* 3. DIAGNOSA MASUK & DIAGNOSA AKHIR */}
                        <div className="space-y-2 rounded-lg border bg-muted/30 p-2.5">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-1.5">
                                    <Stethoscope className="size-3.5 shrink-0 text-emerald-700" />
                                    <span className="font-semibold text-foreground">Diagnosa Masuk &amp; Diagnosa Akhir</span>
                                </div>
                                <Badge variant="outline" className="rounded-md px-1.5 py-0 font-mono text-[10px] font-medium text-emerald-700">
                                    ICD-10
                                </Badge>
                            </div>

                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">Diagnosa Masuk</p>
                                    <p className="mt-0.5 font-medium text-foreground">K29.1 Other acute gastritis</p>
                                </div>

                                <div className="border-t pt-2 sm:border-t-0 sm:border-l sm:pt-0 sm:pl-2.5">
                                    <p className="text-[11px] font-semibold text-muted-foreground">Diagnosa Akhir</p>
                                    <ul className="mt-0.5 list-disc space-y-0.5 pl-4 text-foreground">
                                        <li>K30 Functional dyspepsia (Primary)</li>
                                        <li>K21.9 Gastro-esophageal reflux disease without esophagitis (Secondary)</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {/* 4. HASIL PENUNJANG, TINDAKAN & TERAPI PULANG */}
                        <div className="space-y-2 rounded-lg border bg-muted/30 p-2.5">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-1.5">
                                    <ClipboardList className="size-3.5 shrink-0 text-emerald-700" />
                                    <span className="font-semibold text-foreground">Hasil Penunjang, Tindakan &amp; Terapi Pulang</span>
                                </div>
                                <Badge variant="outline" className="rounded-md px-1.5 py-0 font-mono text-[10px] font-medium text-emerald-700">
                                    Tatalaksana
                                </Badge>
                            </div>

                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Hasil Penunjang (Lab / Radiologi)</p>
                                <ul className="mt-0.5 list-disc space-y-0.5 pl-4 text-foreground">
                                    <li>Darah Lengkap: Hb 13.8 g/dL, Leukosit 7.400/uL, Trombosit 265.000/uL</li>
                                    <li>EKG 12 Lead: Sinus rhythm, HR 82 bpm, normal axis</li>
                                </ul>
                            </div>

                            <Separator />

                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">Tindakan &amp; Prosedur</p>
                                    <ul className="mt-0.5 list-disc space-y-0.5 pl-4 text-foreground">
                                        <li>Pemeriksaan Dokter Spesialis Penyakit Dalam (TND-001)</li>
                                        <li>Pemeriksaan EKG 12 Lead (TND-014)</li>
                                        <li>[89.52] Electrocardiogram</li>
                                    </ul>
                                </div>

                                <div className="border-t pt-2 sm:border-t-0 sm:border-l sm:pt-0 sm:pl-2.5">
                                    <p className="text-[11px] font-semibold text-muted-foreground">Terapi / Obat Pulang</p>
                                    <ul className="mt-0.5 list-disc space-y-0.5 pl-4 font-mono text-[11px] text-foreground">
                                        <li>R/ Omeprazole 20 mg Caps No. XX — S 2 dd 1 caps</li>
                                        <li>R/ Sucralfate Suspensi 100 mL Fls No. I — S 3 dd 1 Cth</li>
                                        <li>R/ Domperidone 10 mg Tab No. XV — S 3 dd 1 tab</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {/* 5. INSTRUKSI PULANG & CATATAN PENTING */}
                        <div className="space-y-1 rounded-lg border border-amber-200 bg-amber-50/50 p-2.5">
                            <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-1.5">
                                    <AlertTriangle className="size-3.5 shrink-0 text-amber-700" />
                                    <span className="font-semibold text-amber-950">Instruksi Pulang &amp; Catatan Penting</span>
                                </div>
                                <Badge
                                    variant="outline"
                                    className="rounded-md border-amber-300 px-1.5 py-0 font-mono text-[10px] font-medium text-amber-800"
                                >
                                    Perhatian
                                </Badge>
                            </div>
                            <p className="text-amber-950">
                                Alergi Amoxicillin (ruam kulit &amp; gatal). Hindari obat golongan NSAID tanpa proteksi lambung, makan porsi kecil
                                tapi sering, dan kontrol poli sesuai jadwal.
                            </p>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    )
}
