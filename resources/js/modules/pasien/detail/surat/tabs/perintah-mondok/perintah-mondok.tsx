import { ArrowLeft, ClipboardList, FileText, Printer, RefreshCw, Save, Stethoscope, Trash2, X } from 'lucide-react'
import type { ReactNode } from 'react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '~/components/ui/card'
import DatePicker from '~/components/ui/date-picker'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { ScrollArea } from '~/components/ui/scroll-area'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '~/components/ui/select'
import { Separator } from '~/components/ui/separator'
import { Textarea } from '~/components/ui/textarea'
import { useReduceQueryParams } from '~/lib/use-reduce-query-params'
import { cn, formatTanggal } from '~/lib/utils'
import { SuratPerintahMondokTable } from './tables/table'

const ASAL_RUJUKAN_OPTIONS = [
    'IGD RSUD Sleman',
    'Rawat Jalan Poliklinik',
    'Rujukan FKTP / Puskesmas',
    'Rujukan Antar RS',
]

type SpmFormState = {
    tanggalRujukan: string
    rujukan: string
    ruang: string
    kondisiPasien: string
    indikasiMondok: string
    kronologis: string
    diagnosa: string
}

const DEFAULT_SPM_FORM: SpmFormState = {
    tanggalRujukan: '2026-12-09',
    rujukan: '',
    ruang: 'dr. ANDRI RAIS, SP.PD',
    kondisiPasien: 'lemas, E2V1M4',
    indikasiMondok: 'gangguan pernapasan',
    kronologis: '-',
    diagnosa: 'Pneumonia ()',
}

const TOP_ACTION_BUTTONS = [
    {
        label: 'Cetak Surat',
        icon: Printer,
        iconClass: 'text-primary',
    },
    {
        label: 'Hapus Surat',
        icon: Trash2,
        iconClass: 'text-destructive',
        className: 'border-destructive/25 font-semibold text-destructive hover:bg-destructive/10 hover:text-destructive',
    },
    {
        label: 'Refresh',
        icon: RefreshCw,
        iconClass: 'text-muted-foreground',
        className: 'col-span-2',
    },
] as const

function Info({ label, className, children }: { label: string; className?: string; children: ReactNode }) {
    return (
        <div>
            <span className="text-[11px] text-muted-foreground">{label}: </span>
            <span className={cn('font-medium text-foreground', className)}>{children}</span>
        </div>
    )
}

function FormBuatSuratPerintahMondok({ onBack }: { onBack: () => void }) {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="flex flex-col gap-3 text-xs p-px">
                {/* HEADER BAR */}
                <Card className=" p-3 shadow-none">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 space-y-0 p-0">
                        <div className="space-y-0.5">
                            <CardTitle className="text-sm font-medium text-foreground">
                                Buat Surat Perintah Mondok
                            </CardTitle>
                            <CardDescription className="text-[11px]">
                                Lengkapi data rujukan, ruang perawatan, kondisi pasien, dan diagnosa
                            </CardDescription>
                        </div>
                        <CardAction>
                            <Button
                                type="button"
                                variant="outline"
                                size="xs"
                                onClick={onBack}
                                className="h-8 gap-1.5 px-3"
                            >
                                <ArrowLeft className="size-3.5" />
                                <span>Kembali ke Daftar</span>
                            </Button>
                        </CardAction>
                    </CardHeader>
                </Card>

                {/* KONTEN UTAMA 2 KOLOM (1 LAPISAN CARD PER KOLOM) */}
                <div className="grid grid-cols-1 gap-3 lg:grid-cols-12">
                    {/* Kolom Kiri: Form Rujukan, Ruang & Diagnosa */}
                    <Card className="gap-3  p-3 shadow-none lg:col-span-6">
                        <CardHeader className="flex flex-row items-center gap-1.5 space-y-0 p-0">
                            <Stethoscope className="size-4 shrink-0 text-primary" />
                            <CardTitle className="text-sm font-medium">Rujukan &amp; Ruang Rawat</CardTitle>
                        </CardHeader>

                        <Separator />

                        <CardContent className="space-y-2.5 p-0">
                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="spm-tgl-rujukan" className="text-xs font-medium">
                                        Tanggal Rujukan
                                    </Label>
                                    <DatePicker
                                        id="spm-tgl-rujukan"
                                        value={DEFAULT_SPM_FORM.tanggalRujukan}
                                        className="w-full"
                                    />
                                </div>

                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="spm-rujukan" className="text-xs font-medium">
                                        Rujukan
                                    </Label>
                                    <Select defaultValue={DEFAULT_SPM_FORM.rujukan || undefined}>
                                        <SelectTrigger id="spm-rujukan" className="h-8 w-full text-xs">
                                            <SelectValue placeholder="Pilih asal rujukan (opsional)" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {ASAL_RUJUKAN_OPTIONS.map((item) => (
                                                <SelectItem key={item} value={item} className="text-xs">
                                                    {item}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="spm-ruang" className="text-xs font-medium">
                                    Ruang
                                </Label>
                                <Input
                                    id="spm-ruang"
                                    type="text"
                                    defaultValue={DEFAULT_SPM_FORM.ruang}
                                    className="h-8 text-xs font-medium"
                                />
                            </div>

                            <Separator />

                            <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                <ClipboardList className="size-3.5 shrink-0 text-primary" />
                                <span>Kondisi &amp; Diagnosa</span>
                            </div>

                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="spm-kondisi" className="text-xs font-medium">
                                        Kondisi Pasien
                                    </Label>
                                    <Input
                                        id="spm-kondisi"
                                        type="text"
                                        defaultValue={DEFAULT_SPM_FORM.kondisiPasien}
                                        className="h-8 text-xs"
                                    />
                                </div>

                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="spm-indikasi" className="text-xs font-medium">
                                        Indikasi Mondok
                                    </Label>
                                    <Input
                                        id="spm-indikasi"
                                        type="text"
                                        defaultValue={DEFAULT_SPM_FORM.indikasiMondok}
                                        className="h-8 text-xs"
                                    />
                                </div>
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="spm-kronologis" className="text-xs font-medium">
                                    Kronologis
                                </Label>
                                <Textarea
                                    id="spm-kronologis"
                                    defaultValue={DEFAULT_SPM_FORM.kronologis}
                                    rows={3}
                                    className="min-h-16 resize-y text-xs leading-relaxed"
                                />
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="spm-diagnosa" className="text-xs font-medium">
                                    Diagnosa
                                </Label>
                                <Textarea
                                    id="spm-diagnosa"
                                    defaultValue={DEFAULT_SPM_FORM.diagnosa}
                                    rows={3}
                                    className="min-h-16 resize-y text-xs leading-relaxed"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    {/* Kolom Kanan: Ringkasan & Aksi */}
                    <div className="flex flex-col justify-between gap-3 lg:col-span-6">
                        <Card className="flex-1 gap-3  p-3 shadow-none">
                            <CardHeader className="flex flex-row items-start justify-between gap-2 space-y-0 p-0">
                                <div className="flex items-start gap-2">
                                    <FileText className="mt-0.5 size-4 shrink-0 text-primary" />
                                    <div className="space-y-0.5">
                                        <CardTitle className="text-sm font-medium">
                                            Ringkasan Surat Perintah Mondok
                                        </CardTitle>
                                        <CardDescription className="text-[11px]">
                                            Tgl Rujukan {formatTanggal(DEFAULT_SPM_FORM.tanggalRujukan)}
                                        </CardDescription>
                                    </div>
                                </div>
                                <CardAction>
                                    <Badge variant="outline" className="font-mono text-[11px] text-primary">
                                        SPM
                                    </Badge>
                                </CardAction>
                            </CardHeader>

                            <Separator />

                            <CardContent className="space-y-2.5 p-0 leading-relaxed">
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="Tanggal Rujukan">
                                        {formatTanggal(DEFAULT_SPM_FORM.tanggalRujukan)}
                                    </Info>
                                    <Info label="Rujukan">
                                        {DEFAULT_SPM_FORM.rujukan || 'Opsional / Belum dipilih'}
                                    </Info>
                                </div>
                                <Info label="Ruang">{DEFAULT_SPM_FORM.ruang}</Info>

                                <Separator />

                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="Kondisi Pasien">{DEFAULT_SPM_FORM.kondisiPasien}</Info>
                                    <Info label="Indikasi Mondok">{DEFAULT_SPM_FORM.indikasiMondok}</Info>
                                </div>
                                <Info label="Kronologis" className="whitespace-pre-line">
                                    {DEFAULT_SPM_FORM.kronologis}
                                </Info>
                                <Info label="Diagnosa" className="whitespace-pre-line">
                                    {DEFAULT_SPM_FORM.diagnosa}
                                </Info>
                            </CardContent>

                            <Separator className="mt-auto" />

                            <CardFooter className="flex items-center justify-end gap-2 p-0">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    onClick={onBack}
                                    className="h-8 gap-1 px-3 text-xs font-medium"
                                >
                                    <X className="size-3.5 text-muted-foreground" />
                                    <span>Selesai</span>
                                </Button>
                                <Button
                                    type="button"
                                    size="xs"
                                    className="h-8 gap-1.5 px-4 text-xs font-medium text-primary-foreground"
                                >
                                    <Save className="size-3.5" />
                                    <span>Simpan</span>
                                </Button>
                            </CardFooter>
                        </Card>

                        <div className="grid grid-cols-2 gap-2">
                            {TOP_ACTION_BUTTONS.map(({ label, icon: Icon, iconClass }) => (
                                <Button
                                    key={label}
                                    type="button"
                                    variant="outline"
                                    className={cn('h-14 flex-col gap-1  text-xs font-medium')}
                                >
                                    <Icon className={cn('size-4', iconClass)} />
                                    <span>{label}</span>
                                </Button>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </ScrollArea>
    )
}

export default function SuratPerintahMondok() {
    const { searchParams, setSearchParams } = useReduceQueryParams()
    const isNewSpm = searchParams.get('new_spm') === 'true'

    const handleBack = () => {
        setSearchParams((old) => {
            const next = Object.fromEntries(old)
            delete next['new_spm']
            return next
        })
    }

    if (isNewSpm) {
        return <FormBuatSuratPerintahMondok onBack={handleBack} />
    }

    return <SuratPerintahMondokTable />
}
