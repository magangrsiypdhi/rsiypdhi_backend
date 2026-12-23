import { CalendarClock, ClipboardList, FileText, FlaskConical, Printer, RefreshCw, Save, Trash2 } from 'lucide-react'
import type { ReactNode } from 'react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '~/components/ui/card'
import { Checkbox } from '~/components/ui/checkbox'
import DatePicker from '~/components/ui/date-picker'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { ScrollArea } from '~/components/ui/scroll-area'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '~/components/ui/select'
import { Separator } from '~/components/ui/separator'
import { Textarea } from '~/components/ui/textarea'
import { cn, formatTanggal } from '~/lib/utils'
import { dokterOptions, poliklinikOptions } from '../consts'
import type { KeteranganPasienState, KontrolState } from '../types'

type RujukInternalKeteranganState = {
    emergency: boolean
    diagnosa: string
    terapiDanTindakan: string
    kondisiKhususPasien: string
    rekRencanaTindakLanjut: string
    alasan: string
    tglSuratRujukan: string
}

const DEFAULT_KETERANGAN_PASIEN: KeteranganPasienState = {
    namaNoRm: 'NURCHOLISAH CHOIRIL BARIAH, NY/ 284948',
    noKartuBpjs: '0000557345182',
    statusPasien: '',
    noSep: '0179R0081226V003711',
}

const DEFAULT_KONTROL: KontrolState = {
    poliklinik: 'KLINIK PENYAKIT DALAM',
    namaDokter: 'dr. ANDRI RAIS, SP.PD',
    tanggal: '2026-07-12',
    jam: '09:21:03',
}

const DEFAULT_KETERANGAN: RujukInternalKeteranganState = {
    emergency: false,
    diagnosa: 'DMT2 uncontrolled (), HT sekunder (), OA genu S ()',
    terapiDanTindakan: 'R/PIOGLITAZONE 30MG TABLET, Jumlah: 31\n   1x1,\n_______________________________',
    kondisiKhususPasien: 'Tidak Ada Tindakan',
    rekRencanaTindakLanjut: '',
    alasan: '',
    tglSuratRujukan: '2026-07-12',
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

export default function RujukInternal() {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="grid grid-cols-1 gap-3 text-xs lg:grid-cols-12 p-px">
                {/* KOLOM KIRI: CARD FORMULIR (1 LAPISAN) */}
                <Card className="gap-3  p-3 shadow-none lg:col-span-6">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                        <CardTitle className="flex items-center gap-2 text-sm font-medium">
                            <CalendarClock className="size-4 shrink-0 text-emerald-700" />
                            <span>Jadwal Kontrol</span>
                        </CardTitle>
                        <CardAction>
                            <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                Rujuk Internal
                            </Badge>
                        </CardAction>
                    </CardHeader>

                    <Separator />

                    <CardContent className="space-y-2.5 p-0">
                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="rujuk-kontrol-poliklinik" className="text-xs font-medium">
                                    Poliklinik
                                </Label>
                                <Select defaultValue={DEFAULT_KONTROL.poliklinik}>
                                    <SelectTrigger id="rujuk-kontrol-poliklinik" className="h-8 w-full text-xs">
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
                                <Label htmlFor="rujuk-kontrol-dokter" className="text-xs font-medium">
                                    Nama Dokter
                                </Label>
                                <Select defaultValue={DEFAULT_KONTROL.namaDokter}>
                                    <SelectTrigger id="rujuk-kontrol-dokter" className="h-8 w-full text-xs">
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
                            <Label htmlFor="rujuk-kontrol-tanggal" className="text-xs font-medium">
                                Tanggal &amp; Jam Kontrol
                            </Label>
                            <div className="flex flex-wrap items-center gap-2">
                                <DatePicker
                                    id="rujuk-kontrol-tanggal"
                                    value={DEFAULT_KONTROL.tanggal}
                                    className="w-36"
                                />
                                <Input
                                    id="rujuk-kontrol-jam"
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

                        <div className="flex items-center justify-between gap-2">
                            <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                <ClipboardList className="size-3.5 shrink-0 text-emerald-700" />
                                <span>Keterangan Rujukan</span>
                            </div>

                            <div className="flex items-center gap-1.5">
                                <Checkbox
                                    id="rujuk-ket-emergency"
                                    defaultChecked={DEFAULT_KETERANGAN.emergency}
                                    className="size-3.5"
                                />
                                <Label htmlFor="rujuk-ket-emergency" className="cursor-pointer text-xs font-medium">
                                    Emergency
                                </Label>
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="rujuk-ket-diagnosa" className="text-xs font-medium">
                                Diagnosa
                            </Label>
                            <Textarea
                                id="rujuk-ket-diagnosa"
                                defaultValue={DEFAULT_KETERANGAN.diagnosa}
                                rows={2}
                                className="min-h-14 resize-y text-xs leading-relaxed"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="rujuk-ket-terapi-tindakan" className="text-xs font-medium">
                                Terapi dan Tindakan
                            </Label>
                            <Textarea
                                id="rujuk-ket-terapi-tindakan"
                                defaultValue={DEFAULT_KETERANGAN.terapiDanTindakan}
                                rows={3}
                                className="min-h-20 resize-y font-mono text-xs"
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="rujuk-ket-kondisi-khusus" className="text-xs font-medium">
                                    Kondisi Khusus Pasien
                                </Label>
                                <Textarea
                                    id="rujuk-ket-kondisi-khusus"
                                    defaultValue={DEFAULT_KETERANGAN.kondisiKhususPasien}
                                    rows={2}
                                    className="min-h-14 resize-y text-xs"
                                />
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="rujuk-tgl-surat-rujukan" className="text-xs font-medium">
                                    Tgl Surat Rujukan
                                </Label>
                                <DatePicker
                                    id="rujuk-tgl-surat-rujukan"
                                    value={DEFAULT_KETERANGAN.tglSuratRujukan}
                                    className="w-full"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="rujuk-ket-rencana-tindak-lanjut" className="text-xs font-medium">
                                    Rek. Rencana Tindak Lanjut
                                </Label>
                                <Textarea
                                    id="rujuk-ket-rencana-tindak-lanjut"
                                    defaultValue={DEFAULT_KETERANGAN.rekRencanaTindakLanjut}
                                    placeholder="Tuliskan rencana tindak lanjut..."
                                    rows={2}
                                    className="min-h-14 resize-y text-xs"
                                />
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="rujuk-ket-alasan" className="text-xs font-medium">
                                    Alasan
                                </Label>
                                <Textarea
                                    id="rujuk-ket-alasan"
                                    defaultValue={DEFAULT_KETERANGAN.alasan}
                                    placeholder="Tuliskan alasan rujukan..."
                                    rows={2}
                                    className="min-h-14 resize-y text-xs"
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* KOLOM KANAN: CARD PRATINJAU (1 LAPISAN) & TOMBOL AKSI */}
                <div className="flex flex-col justify-between gap-3 lg:col-span-6">
                    <Card className="flex-1 gap-3  p-3 shadow-none">
                        <CardHeader className="flex flex-row items-start justify-between gap-2 space-y-0 p-0">
                            <div className="flex items-start gap-2">
                                <FileText className="mt-0.5 size-4 shrink-0 text-emerald-700" />
                                <div className="space-y-0.5">
                                    <CardTitle className="text-sm font-medium">Pratinjau Data Rujukan FKTP</CardTitle>
                                    <CardDescription className="text-[11px]">
                                        {DEFAULT_KONTROL.poliklinik} · {formatTanggal(DEFAULT_KONTROL.tanggal)}{' '}
                                        {DEFAULT_KONTROL.jam}
                                    </CardDescription>
                                </div>
                            </div>
                            <CardAction className="flex items-center gap-1.5">
                                {DEFAULT_KETERANGAN.emergency && (
                                    <Badge variant="outline" className="border-red-200 text-[11px] text-red-700">
                                        Emergency
                                    </Badge>
                                )}
                                <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                    {DEFAULT_KETERANGAN_PASIEN.namaNoRm}
                                </Badge>
                            </CardAction>
                        </CardHeader>

                        <Separator />

                        <CardContent className="space-y-3 p-0 leading-relaxed">
                            {/* Section Kontrol & Rujukan */}
                            <div className="space-y-1.5">
                                <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                    <CalendarClock className="size-3.5 shrink-0 text-emerald-700" />
                                    <span>Kontrol &amp; Rujukan</span>
                                </div>
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="Poliklinik">{DEFAULT_KONTROL.poliklinik}</Info>
                                    <Info label="Dokter">{DEFAULT_KONTROL.namaDokter}</Info>
                                    <Info label="Jadwal">
                                        {formatTanggal(DEFAULT_KONTROL.tanggal)} · {DEFAULT_KONTROL.jam}
                                    </Info>
                                    <Info label="Tgl Rujukan">{formatTanggal(DEFAULT_KETERANGAN.tglSuratRujukan)}</Info>
                                    <Info label="No. BPJS" className="font-mono">
                                        {DEFAULT_KETERANGAN_PASIEN.noKartuBpjs || '-'}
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

                            {/* Section Terapi dan Tindakan */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Terapi dan Tindakan</p>
                                <p className="mt-0.5 whitespace-pre-line font-mono text-[11px] leading-relaxed text-foreground">
                                    {DEFAULT_KETERANGAN.terapiDanTindakan || 'Belum diisi'}
                                </p>
                            </div>

                            <Separator />

                            {/* Section Kondisi Khusus & Rencana Tindak Lanjut */}
                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">
                                        Kondisi Khusus Pasien
                                    </p>
                                    <p className="mt-0.5 whitespace-pre-line text-foreground">
                                        {DEFAULT_KETERANGAN.kondisiKhususPasien || '-'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-muted-foreground">
                                        Rek. Rencana Tindak Lanjut
                                    </p>
                                    <p className="mt-0.5 whitespace-pre-line text-muted-foreground">
                                        {DEFAULT_KETERANGAN.rekRencanaTindakLanjut || '-'}
                                    </p>
                                </div>
                            </div>

                            <Separator />

                            {/* Section Alasan */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Alasan</p>
                                <p className="mt-0.5 whitespace-pre-line text-muted-foreground">
                                    {DEFAULT_KETERANGAN.alasan || 'Tidak ada alasan tambahan'}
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
        </ScrollArea>
    )
}
