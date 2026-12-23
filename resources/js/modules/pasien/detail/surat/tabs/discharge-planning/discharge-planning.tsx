import { CalendarClock, ClipboardList, FileText, FlaskConical, Printer, RefreshCw, Save, Trash2 } from 'lucide-react'
import type { ReactNode } from 'react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '~/components/ui/card'
import DatePicker from '~/components/ui/date-picker'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { Popover, PopoverContent, PopoverTrigger } from '~/components/ui/popover'
import { ScrollArea } from '~/components/ui/scroll-area'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '~/components/ui/select'
import { Separator } from '~/components/ui/separator'
import { Textarea } from '~/components/ui/textarea'
import { cn, formatTanggal } from '~/lib/utils'
import { dokterOptions, poliklinikOptions } from '../consts'
import type { KeteranganPasienState, KontrolState } from '../types'

type DischargePlanningKeteranganState = {
    diagnosa: string
    terapi: string
    plan: string
}

const DIAGNOSA_CANDIDATES = [
    'CKD st 3 (N18.3)',
    'Gastritis kronis (K29.5)',
    'Hipertensi esensial (I10)',
    'Diabetes melitus tipe 2 (E11.9)',
]

const DEFAULT_KETERANGAN_PASIEN: KeteranganPasienState = {
    namaNoRm: 'CHOIRUL KURNIAWAN, TN/ 245074',
    noKartuBpjs: '',
    statusPasien: '',
    noSep: '',
}

const DEFAULT_KONTROL: KontrolState = {
    poliklinik: 'KLINIK PENYAKIT DALAM',
    namaDokter: 'dr. ANDRI RAIS, SP.PD',
    tanggal: '2026-07-12',
    jam: '09:51:44',
}

const DEFAULT_KETERANGAN: DischargePlanningKeteranganState = {
    diagnosa: 'CKD st 3 (), gastritis kronis ()',
    terapi: '',
    plan: '',
}

const ACTION_BUTTONS = [
    {
        label: 'Simpan',
        icon: Save,
        iconClass: 'text-emerald-700',
    },
    {
        label: 'Cetak Surat',
        icon: Printer,
        iconClass: 'text-emerald-700',
    },
    {
        label: 'Cetak Kontrol Rehab',
        icon: Printer,
        iconClass: 'text-emerald-700',
    },
    {
        label: 'Cek Lab',
        icon: FlaskConical,
        iconClass: 'text-emerald-700',
    },
    {
        label: 'Refresh',
        icon: RefreshCw,
        iconClass: 'text-muted-foreground',
    },
    {
        label: 'Hapus Pendaftaran',
        icon: Trash2,
        iconClass: 'text-red-600',
        className: 'border-red-200 font-semibold text-red-700 hover:bg-red-50 hover:text-red-800',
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

export default function DischargePlanning() {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="grid grid-cols-1 gap-3 text-xs lg:grid-cols-12 p-px">
                {/* KOLOM KIRI: CARD FORMULIR (1 LAPISAN) */}
                <Card className="gap-3 p-3 shadow-none lg:col-span-6">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                        <CardTitle className="flex items-center gap-2 text-sm font-medium">
                            <CalendarClock className="size-4 shrink-0 text-emerald-700" />
                            <span>Jadwal Kontrol</span>
                        </CardTitle>
                        <CardAction>
                            <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                Discharge Planning
                            </Badge>
                        </CardAction>
                    </CardHeader>

                    <Separator />

                    <CardContent className="space-y-2.5 p-0">
                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="dp-kontrol-poliklinik" className="text-xs font-medium">
                                    Poliklinik
                                </Label>
                                <Select defaultValue={DEFAULT_KONTROL.poliklinik}>
                                    <SelectTrigger id="dp-kontrol-poliklinik" className="h-8 w-full text-xs">
                                        <SelectValue placeholder="Pilih poliklinik" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {poliklinikOptions.map((poli) => (
                                            <SelectItem key={poli} value={poli} className="text-xs">
                                                {poli}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="dp-kontrol-dokter" className="text-xs font-medium">
                                    Nama Dokter
                                </Label>
                                <Select defaultValue={DEFAULT_KONTROL.namaDokter}>
                                    <SelectTrigger id="dp-kontrol-dokter" className="h-8 w-full text-xs">
                                        <SelectValue placeholder="Pilih dokter" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {dokterOptions.map((dokter) => (
                                            <SelectItem key={dokter} value={dokter} className="text-xs">
                                                {dokter}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="dp-kontrol-tanggal" className="text-xs font-medium">
                                Tanggal &amp; Jam Kontrol
                            </Label>
                            <div className="flex flex-wrap items-center gap-2">
                                <DatePicker id="dp-kontrol-tanggal" value={DEFAULT_KONTROL.tanggal} className="w-36" />
                                <Input
                                    id="dp-kontrol-jam"
                                    type="text"
                                    defaultValue={DEFAULT_KONTROL.jam}
                                    className="h-8 w-24 font-mono text-xs"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    className="h-8 px-2.5 text-xs font-medium"
                                >
                                    Lihat Jadwal
                                </Button>
                            </div>
                        </div>

                        <Separator />

                        <div className="flex items-center gap-1.5 font-semibold text-foreground">
                            <ClipboardList className="size-3.5 shrink-0 text-emerald-700" />
                            <span>Keterangan Discharge Planning</span>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="dp-ket-diagnosa" className="text-xs font-medium">
                                Diagnosa
                            </Label>
                            <Textarea
                                id="dp-ket-diagnosa"
                                defaultValue={DEFAULT_KETERANGAN.diagnosa}
                                rows={2}
                                className="min-h-14 resize-y text-xs leading-relaxed"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="dp-ket-terapi" className="text-xs font-medium">
                                Terapi
                            </Label>
                            <Textarea
                                id="dp-ket-terapi"
                                defaultValue={DEFAULT_KETERANGAN.terapi}
                                placeholder="Tuliskan terapi lanjutan..."
                                rows={2}
                                className="min-h-14 resize-y text-xs leading-relaxed"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <div className="flex items-center justify-between gap-2">
                                <Label htmlFor="dp-ket-plan" className="text-xs font-medium">
                                    Plan
                                </Label>
                                <Popover>
                                    <PopoverTrigger
                                        render={
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="xs"
                                                className="h-6 px-2 text-[11px] font-medium"
                                            />
                                        }
                                    >
                                        Pilih Diagnosa
                                    </PopoverTrigger>
                                    <PopoverContent align="end" className="w-64 p-2">
                                        <p className="mb-1.5 text-[11px] font-semibold text-muted-foreground">
                                            Kandidat Diagnosa
                                        </p>
                                        <div className="flex flex-wrap gap-1.5">
                                            {DIAGNOSA_CANDIDATES.map((dx) => (
                                                <Button
                                                    key={dx}
                                                    type="button"
                                                    variant="outline"
                                                    size="xs"
                                                    className="h-6 px-2 text-[11px] font-normal"
                                                >
                                                    + {dx}
                                                </Button>
                                            ))}
                                        </div>
                                    </PopoverContent>
                                </Popover>
                            </div>

                            <Textarea
                                id="dp-ket-plan"
                                defaultValue={DEFAULT_KETERANGAN.plan}
                                placeholder="Tuliskan rencana discharge planning..."
                                rows={3}
                                className="min-h-20 resize-y text-xs leading-relaxed"
                            />
                        </div>
                    </CardContent>
                </Card>

                {/* KOLOM KANAN: CARD PRATINJAU (1 LAPISAN) & TOMBOL AKSI */}
                <div className="flex flex-col justify-between gap-3 lg:col-span-6">
                    <Card className="flex-1 gap-3 p-3 shadow-none">
                        <CardHeader className="flex flex-row items-start justify-between gap-2 space-y-0 p-0">
                            <div className="flex items-start gap-2">
                                <FileText className="mt-0.5 size-4 shrink-0 text-emerald-700" />
                                <div className="space-y-0.5">
                                    <CardTitle className="text-sm font-medium">
                                        Pratinjau Discharge Planning
                                    </CardTitle>
                                    <CardDescription className="text-[11px]">
                                        {DEFAULT_KONTROL.poliklinik} · {formatTanggal(DEFAULT_KONTROL.tanggal)}{' '}
                                        {DEFAULT_KONTROL.jam}
                                    </CardDescription>
                                </div>
                            </div>
                            <CardAction>
                                <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                    {DEFAULT_KETERANGAN_PASIEN.namaNoRm}
                                </Badge>
                            </CardAction>
                        </CardHeader>

                        <Separator />

                        <CardContent className="space-y-3 p-0 leading-relaxed">
                            {/* Section Kontrol & Dokter */}
                            <div className="space-y-1.5">
                                <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                    <CalendarClock className="size-3.5 shrink-0 text-emerald-700" />
                                    <span>Kontrol &amp; Dokter</span>
                                </div>
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="Poliklinik">{DEFAULT_KONTROL.poliklinik}</Info>
                                    <Info label="Dokter">{DEFAULT_KONTROL.namaDokter}</Info>
                                    <Info label="Jadwal">
                                        {formatTanggal(DEFAULT_KONTROL.tanggal)} · {DEFAULT_KONTROL.jam}
                                    </Info>
                                    <Info label="No. SEP" className="font-mono">
                                        {DEFAULT_KETERANGAN_PASIEN.noSep || '-'}
                                    </Info>
                                </div>
                            </div>

                            <Separator />

                            {/* Section Diagnosa */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Diagnosa</p>
                                <p className="mt-0.5 whitespace-pre-line leading-relaxed text-foreground">
                                    {DEFAULT_KETERANGAN.diagnosa || 'Belum diisi'}
                                </p>
                            </div>

                            <Separator />

                            {/* Section Terapi */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Terapi</p>
                                <p className="mt-0.5 whitespace-pre-line leading-relaxed text-muted-foreground">
                                    {DEFAULT_KETERANGAN.terapi || 'Belum diisi'}
                                </p>
                            </div>

                            <Separator />

                            {/* Section Plan */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Plan</p>
                                <p className="mt-0.5 whitespace-pre-line leading-relaxed text-muted-foreground">
                                    {DEFAULT_KETERANGAN.plan || 'Belum diisi'}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        {ACTION_BUTTONS.map(({ label, icon: Icon, iconClass }) => (
                            <Button
                                key={label}
                                type="button"
                                variant="outline"
                                className={cn('h-14 flex-col gap-1 text-xs font-medium')}
                            >
                                <Icon className={cn('size-4', iconClass)} />
                                <span className="text-center leading-tight">{label}</span>
                            </Button>
                        ))}
                    </div>
                </div>
            </div>
        </ScrollArea>
    )
}
