import {
    ArrowLeft,
    CalendarClock,
    ClipboardList,
    FileText,
    FlaskConical,
    Printer,
    RefreshCw,
    Save,
    Trash2,
} from 'lucide-react'
import type { ReactNode } from 'react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '~/components/ui/card'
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
import type { KeteranganPasienState, KontrolState } from '../types'
import { SkdpOfflineTable } from './tables/table'

type BuatSkdpOfflineKeteranganState = {
    diagnosa: string
    terapi: string
    alasanMasihDirawat: string
    tglSuratRujukan: string
}

const DEFAULT_PASIEN: KeteranganPasienState = {
    namaNoRm: 'CHOIRUL KURNIAWAN, TN/ 245074',
    noKartuBpjs: '',
    statusPasien: '',
    noSep: '',
}

const DEFAULT_KONTROL: KontrolState = {
    poliklinik: 'KLINIK PENYAKIT DALAM',
    namaDokter: 'dr. ANDRI RAIS, SP.PD',
    tanggal: '2026-12-10',
    jam: '08:45:00',
}

const DEFAULT_KETERANGAN: BuatSkdpOfflineKeteranganState = {
    diagnosa: 'Hipertensi esensial, Diabetes melitus tipe 2 tanpa komplikasi',
    terapi: 'AMLODIPINE 5MG TAB Jumlah: 30, 1x1 pagi\nMETFORMIN HCL 500MG TAB Jumlah: 60, 2x1',
    alasanMasihDirawat: '1. Kontrol rutin tekanan darah & gula darah\n2.\n3.',
    tglSuratRujukan: '2026-12-10',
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
        label: 'Cetak Surat Rehab',
        icon: Printer,
        iconClass: 'text-emerald-700',
    },
    {
        label: 'Pengantar Cek Lab',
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

function FormBuatSkdpOffline({ onBack }: { onBack: () => void }) {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="flex flex-col gap-3 text-xs p-px">
                {/* HEADER BAR */}
                <Card className=" p-3 shadow-none">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 space-y-0 p-0">
                        <div className="space-y-0.5">
                            <CardTitle className="text-sm font-medium text-foreground">Buat SKDP Offline</CardTitle>
                            <CardDescription className="text-[11px]">
                                Lengkapi data kontrol internal tanpa pengiriman BPJS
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
                    {/* Kolom Kiri: Form Kontrol & Keterangan */}
                    <Card className="gap-3  p-3 shadow-none lg:col-span-6">
                        <CardHeader className="flex flex-row items-center gap-1.5 space-y-0 p-0">
                            <CalendarClock className="size-4 shrink-0 text-emerald-700" />
                            <CardTitle className="text-sm font-medium">Kontrol</CardTitle>
                        </CardHeader>

                        <Separator />

                        <CardContent className="space-y-2.5 p-0">
                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skdp-off-poliklinik" className="text-xs font-medium">
                                        Poliklinik
                                    </Label>
                                    <Select defaultValue={DEFAULT_KONTROL.poliklinik}>
                                        <SelectTrigger id="skdp-off-poliklinik" className="h-8 w-full text-xs">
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
                                    <Label htmlFor="skdp-off-dokter" className="text-xs font-medium">
                                        Nama Dokter
                                    </Label>
                                    <Select defaultValue={DEFAULT_KONTROL.namaDokter}>
                                        <SelectTrigger id="skdp-off-dokter" className="h-8 w-full text-xs">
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
                                <Label htmlFor="skdp-off-tanggal" className="text-xs font-medium">
                                    Tanggal &amp; Jam Kontrol
                                </Label>
                                <div className="flex flex-wrap items-center gap-2">
                                    <DatePicker
                                        id="skdp-off-tanggal"
                                        value={DEFAULT_KONTROL.tanggal}
                                        className="w-36"
                                    />
                                    <Input
                                        id="skdp-off-jam"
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
                                <span>Keterangan</span>
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="skdp-off-diagnosa" className="text-xs font-medium">
                                    Diagnosa
                                </Label>
                                <Textarea
                                    id="skdp-off-diagnosa"
                                    defaultValue={DEFAULT_KETERANGAN.diagnosa}
                                    rows={2}
                                    className="min-h-14 resize-y text-xs leading-relaxed"
                                />
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="skdp-off-terapi" className="text-xs font-medium">
                                    Terapi
                                </Label>
                                <Textarea
                                    id="skdp-off-terapi"
                                    defaultValue={DEFAULT_KETERANGAN.terapi}
                                    rows={3}
                                    className="min-h-20 resize-y font-mono text-xs"
                                />
                            </div>

                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skdp-off-alasan" className="text-xs font-medium">
                                        Alasan Masih Dirawat
                                    </Label>
                                    <Textarea
                                        id="skdp-off-alasan"
                                        defaultValue={DEFAULT_KETERANGAN.alasanMasihDirawat}
                                        rows={3}
                                        className="min-h-20 resize-y text-xs leading-relaxed"
                                    />
                                </div>

                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="skdp-off-tgl-rujukan" className="text-xs font-medium">
                                        Tgl Surat Rujukan
                                    </Label>
                                    <DatePicker
                                        id="skdp-off-tgl-rujukan"
                                        value={DEFAULT_KETERANGAN.tglSuratRujukan}
                                        className="w-full"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Kolom Kanan: Pratinjau & Aksi */}
                    <div className="flex flex-col justify-between gap-3 lg:col-span-6">
                        <Card className="flex-1 gap-3  p-3 shadow-none">
                            <CardHeader className="flex flex-row items-start justify-between gap-2 space-y-0 p-0">
                                <div className="flex items-start gap-2">
                                    <FileText className="mt-0.5 size-4 shrink-0 text-emerald-700" />
                                    <div className="space-y-0.5">
                                        <CardTitle className="text-sm font-medium">Pratinjau SKDP Offline</CardTitle>
                                        <CardDescription className="text-[11px]">
                                            {DEFAULT_KONTROL.poliklinik} · {formatTanggal(DEFAULT_KONTROL.tanggal)}{' '}
                                            {DEFAULT_KONTROL.jam}
                                        </CardDescription>
                                    </div>
                                </div>
                                <CardAction>
                                    <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                        {DEFAULT_PASIEN.namaNoRm}
                                    </Badge>
                                </CardAction>
                            </CardHeader>

                            <Separator />

                            <CardContent className="space-y-3 p-0 leading-relaxed">
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="Poliklinik">{DEFAULT_KONTROL.poliklinik}</Info>
                                    <Info label="Dokter">{DEFAULT_KONTROL.namaDokter}</Info>
                                    <Info label="Jadwal">
                                        {formatTanggal(DEFAULT_KONTROL.tanggal)} · {DEFAULT_KONTROL.jam}
                                    </Info>
                                    <Info label="Tgl Rujukan">{formatTanggal(DEFAULT_KETERANGAN.tglSuratRujukan)}</Info>
                                </div>

                                <Separator />

                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">Diagnosa</p>
                                    <p className="mt-0.5 whitespace-pre-line text-foreground">
                                        {DEFAULT_KETERANGAN.diagnosa}
                                    </p>
                                </div>

                                <Separator />

                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">Terapi</p>
                                    <p className="mt-0.5 font-mono text-[11px] whitespace-pre-line text-foreground">
                                        {DEFAULT_KETERANGAN.terapi}
                                    </p>
                                </div>

                                <Separator />

                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">
                                        Alasan Masih Dirawat
                                    </p>
                                    <p className="mt-0.5 whitespace-pre-line text-foreground">
                                        {DEFAULT_KETERANGAN.alasanMasihDirawat}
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
                                    className={cn('h-14 flex-col gap-1  text-xs font-medium')}
                                >
                                    <Icon className={cn('size-4', iconClass)} />
                                    <span className="text-center leading-tight">{label}</span>
                                </Button>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </ScrollArea>
    )
}

export default function SkdpOffline() {
    const { searchParams, setSearchParams } = useReduceQueryParams()
    const isNewSkdp = searchParams.get('new_skdp_offline') === 'true'

    const handleBack = () => {
        setSearchParams((old) => {
            const next = Object.fromEntries(old)
            delete next['new_skdp_offline']
            return next
        })
    }

    if (isNewSkdp) {
        return <FormBuatSkdpOffline onBack={handleBack} />
    }

    return <SkdpOfflineTable />
}
