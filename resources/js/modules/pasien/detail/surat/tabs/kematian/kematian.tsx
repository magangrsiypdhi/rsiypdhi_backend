import { ArrowLeft, ClipboardList, FileHeart, FileText, Printer, RefreshCw, Save, Trash2, X } from 'lucide-react'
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
import { dokterOptions, poliklinikOptions } from '../consts'
import { SuratKematianTable } from './tables/table'

type SuratKematianFormState = {
    noSurat: string
    mulaiRawat: string
    unitRawat: string
    dokter: string
    tanggalMeninggal: string
    jamMeninggal: string
    penyebabKematian: string
    keterangan: string
}

const DEFAULT_SKM_FORM: SuratKematianFormState = {
    noSurat: 'SKM-2026/12/000017',
    mulaiRawat: '2026-12-09',
    unitRawat: 'KLINIK PENYAKIT DALAM',
    dokter: 'dr. ANDRI RAIS, SP.PD',
    tanggalMeninggal: '2026-12-09',
    jamMeninggal: '09:13',
    penyebabKematian: '',
    keterangan: '',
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

function FormBuatSuratKematian({ onBack }: { onBack: () => void }) {
    const unitItems = poliklinikOptions.includes(DEFAULT_SKM_FORM.unitRawat)
        ? poliklinikOptions
        : [DEFAULT_SKM_FORM.unitRawat, ...poliklinikOptions]

    const dokterItems = dokterOptions.includes(DEFAULT_SKM_FORM.dokter)
        ? dokterOptions
        : [DEFAULT_SKM_FORM.dokter, ...dokterOptions]

    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="flex flex-col gap-3 text-xs p-px">
                {/* HEADER BAR */}
                <Card className=" p-3 shadow-none">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 space-y-0 p-0">
                        <div className="space-y-0.5">
                            <CardTitle className="text-sm font-medium text-foreground">Buat Surat Kematian</CardTitle>
                            <CardDescription className="text-[11px]">
                                Lengkapi data perawatan, dokter pemeriksa, dan waktu meninggal pasien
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
                    {/* Kolom Kiri: Form Perawatan, Waktu Meninggal & Penyebab */}
                    <Card className="gap-3  p-3 shadow-none lg:col-span-6">
                        <CardHeader className="flex flex-row items-center gap-1.5 space-y-0 p-0">
                            <FileHeart className="size-4 shrink-0 text-primary" />
                            <CardTitle className="text-sm font-medium">Data Perawatan &amp; Waktu Meninggal</CardTitle>
                        </CardHeader>

                        <Separator />

                        <CardContent className="space-y-2.5 p-0">
                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skm-no-surat" className="text-xs font-medium">
                                        No. Surat
                                    </Label>
                                    <Input
                                        id="skm-no-surat"
                                        type="text"
                                        defaultValue={DEFAULT_SKM_FORM.noSurat}
                                        className="h-8 font-mono text-xs"
                                    />
                                </div>

                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skm-mulai-rawat" className="text-xs font-medium">
                                        Mulai Rawat
                                    </Label>
                                    <DatePicker
                                        id="skm-mulai-rawat"
                                        value={DEFAULT_SKM_FORM.mulaiRawat}
                                        className="w-full"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skm-unit-rawat" className="text-xs font-medium">
                                        Unit Rawat
                                    </Label>
                                    <Select defaultValue={DEFAULT_SKM_FORM.unitRawat}>
                                        <SelectTrigger id="skm-unit-rawat" className="h-8 w-full text-xs">
                                            <SelectValue placeholder="Pilih unit rawat" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {unitItems.map((unit) => (
                                                <SelectItem key={unit} value={unit} className="text-xs">
                                                    {unit}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skm-dokter" className="text-xs font-medium">
                                        Dokter
                                    </Label>
                                    <Select defaultValue={DEFAULT_SKM_FORM.dokter}>
                                        <SelectTrigger id="skm-dokter" className="h-8 w-full text-xs">
                                            <SelectValue placeholder="Pilih dokter pemeriksa" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {dokterItems.map((dokter) => (
                                                <SelectItem key={dokter} value={dokter} className="text-xs">
                                                    {dokter}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skm-tgl-meninggal" className="text-xs font-medium">
                                        Tanggal Meninggal
                                    </Label>
                                    <DatePicker
                                        id="skm-tgl-meninggal"
                                        value={DEFAULT_SKM_FORM.tanggalMeninggal}
                                        className="w-full"
                                    />
                                </div>

                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skm-jam-meninggal" className="text-xs font-medium">
                                        Jam
                                    </Label>
                                    <Input
                                        id="skm-jam-meninggal"
                                        type="text"
                                        defaultValue={DEFAULT_SKM_FORM.jamMeninggal}
                                        className="h-8 font-mono text-xs"
                                    />
                                </div>
                            </div>

                            <Separator />

                            <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                <ClipboardList className="size-3.5 shrink-0 text-primary" />
                                <span>Penyebab &amp; Keterangan</span>
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="skm-penyebab" className="text-xs font-medium">
                                    Penyebab Kematian
                                </Label>
                                <Textarea
                                    id="skm-penyebab"
                                    defaultValue={DEFAULT_SKM_FORM.penyebabKematian}
                                    placeholder="Tuliskan penyebab kematian pasien..."
                                    rows={3}
                                    className="min-h-16 resize-y text-xs leading-relaxed"
                                />
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="skm-keterangan" className="text-xs font-medium">
                                    Keterangan
                                </Label>
                                <Textarea
                                    id="skm-keterangan"
                                    defaultValue={DEFAULT_SKM_FORM.keterangan}
                                    placeholder="Tuliskan catatan atau keterangan tambahan..."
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
                                        <CardTitle className="text-sm font-medium">Ringkasan Surat Kematian</CardTitle>
                                        <CardDescription className="text-[11px]">
                                            {DEFAULT_SKM_FORM.unitRawat} ·{' '}
                                            {formatTanggal(DEFAULT_SKM_FORM.tanggalMeninggal)}{' '}
                                            {DEFAULT_SKM_FORM.jamMeninggal}
                                        </CardDescription>
                                    </div>
                                </div>
                                <CardAction>
                                    <Badge variant="outline" className="font-mono text-[11px] text-primary">
                                        {DEFAULT_SKM_FORM.noSurat}
                                    </Badge>
                                </CardAction>
                            </CardHeader>

                            <Separator />

                            <CardContent className="space-y-2.5 p-0 leading-relaxed">
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="No. Surat" className="font-mono">
                                        {DEFAULT_SKM_FORM.noSurat}
                                    </Info>
                                    <Info label="Mulai Rawat">{formatTanggal(DEFAULT_SKM_FORM.mulaiRawat)}</Info>
                                    <Info label="Unit Rawat">{DEFAULT_SKM_FORM.unitRawat}</Info>
                                    <Info label="Dokter">{DEFAULT_SKM_FORM.dokter}</Info>
                                </div>

                                <Separator />

                                <Info label="Waktu Meninggal" className="font-mono">
                                    {formatTanggal(DEFAULT_SKM_FORM.tanggalMeninggal)} · {DEFAULT_SKM_FORM.jamMeninggal}
                                </Info>

                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">Penyebab Kematian</p>
                                    <p className="mt-0.5 whitespace-pre-line text-muted-foreground">
                                        {DEFAULT_SKM_FORM.penyebabKematian || 'Belum diisi'}
                                    </p>
                                </div>

                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">Keterangan</p>
                                    <p className="mt-0.5 whitespace-pre-line text-muted-foreground">
                                        {DEFAULT_SKM_FORM.keterangan || 'Belum diisi'}
                                    </p>
                                </div>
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

export default function SuratKematian() {
    const { searchParams, setSearchParams } = useReduceQueryParams()
    const isNewSkm = searchParams.get('new_skm') === 'true'

    const handleBack = () => {
        setSearchParams((old) => {
            const next = Object.fromEntries(old)
            delete next['new_skm']
            return next
        })
    }

    if (isNewSkm) {
        return <FormBuatSuratKematian onBack={handleBack} />
    }

    return <SuratKematianTable />
}
