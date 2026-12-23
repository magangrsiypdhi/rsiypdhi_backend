import { FileText, Printer, Save, Trash2, User, X } from 'lucide-react'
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
import { Tabs, TabsList, TabsTrigger } from '~/components/ui/tabs'
import { Textarea } from '~/components/ui/textarea'
import { cn, formatTanggal } from '~/lib/utils'

export type JenisKelaminSuratSakit = 'Laki-laki' | 'Perempuan'

export type SuratKeteranganSakitData = {
    namaPasien: string
    noRm: string
    usia: string
    jenisKelamin: JenisKelaminSuratSakit
    alamat: string
    pekerjaan: string
    tglPeriksa: string
    diagnosa: string
    poliklinik: string
    tglRawatMulai: string
    tglRawatSelesai: string
    keterangan: string
}

const PEKERJAAN_OPTIONS = [
    'Belum/ Tidak Bekerja',
    'PNS / ASN',
    'Karyawan Swasta',
    'Wiraswasta',
    'Pelajar / Mahasiswa',
    'Ibu Rumah Tangga',
    'Pensiunan',
    'Lainnya',
]

const DEFAULT_DATA: SuratKeteranganSakitData = {
    namaPasien: 'SAYUTI BINTI SYAKIRIN, NY',
    noRm: '165123',
    usia: '80 Thn, 9 Bln, 28 Hr',
    jenisKelamin: 'Perempuan',
    alamat: 'SOROGENEN II 1/1 PURWOMARTANI\nKALASAN SLEMAN',
    pekerjaan: 'Belum/ Tidak Bekerja',
    tglPeriksa: '2026-07-12',
    diagnosa: 'CKD st 3, gastritis kronis',
    poliklinik: 'KLINIK PENYAKIT DALAM',
    tglRawatMulai: '2026-08-12',
    tglRawatSelesai: '2026-08-12',
    keterangan: '',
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
        label: 'Hapus',
        icon: Trash2,
        iconClass: 'text-muted-foreground',
    },
    {
        label: 'Selesai',
        icon: X,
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

export default function KeteranganSakit() {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="grid grid-cols-1 gap-3 text-xs lg:grid-cols-12 p-px">
                {/* KOLOM KIRI: CARD FORMULIR (1 LAPISAN) */}
                <Card className="gap-3 p-3 shadow-none lg:col-span-6">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                        <CardTitle className="flex items-center gap-2 text-sm font-medium">
                            <FileText className="size-4 shrink-0 text-emerald-700" />
                            <span>Formulir Surat Keterangan Sakit</span>
                        </CardTitle>
                        <CardAction>
                            <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                Rawat Jalan
                            </Badge>
                        </CardAction>
                    </CardHeader>

                    <Separator />

                    <CardContent className="space-y-2.5 p-0">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="nama" className="text-xs font-medium">
                                Nama Pasien
                            </Label>
                            <Input
                                id="nama"
                                defaultValue={DEFAULT_DATA.namaPasien}
                                className="h-8 text-xs font-medium uppercase"
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="norm" className="text-xs font-medium">
                                    No RM.
                                </Label>
                                <Input id="norm" defaultValue={DEFAULT_DATA.noRm} className="h-8 font-mono text-xs" />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="usia" className="text-xs font-medium">
                                    Usia
                                </Label>
                                <Input id="usia" defaultValue={DEFAULT_DATA.usia} className="h-8 text-xs" />
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <span className="text-xs font-medium">Jenis Kelamin</span>
                            <Tabs defaultValue={DEFAULT_DATA.jenisKelamin} className="shrink-0">
                                <TabsList>
                                    {(['Laki-laki', 'Perempuan'] as const).map((jk) => (
                                        <TabsTrigger key={jk} value={jk}>
                                            <span className="text-xs tracking-tight">{jk}</span>
                                        </TabsTrigger>
                                    ))}
                                </TabsList>
                            </Tabs>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="alamat" className="text-xs font-medium">
                                Alamat
                            </Label>
                            <Textarea
                                id="alamat"
                                defaultValue={DEFAULT_DATA.alamat}
                                rows={2}
                                className="min-h-14 resize-y text-xs uppercase"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="pekerjaan" className="text-xs font-medium">
                                Pekerjaan
                            </Label>
                            <Select defaultValue={DEFAULT_DATA.pekerjaan}>
                                <SelectTrigger id="pekerjaan" className="h-8 w-full text-xs">
                                    <SelectValue placeholder="Pilih pekerjaan" />
                                </SelectTrigger>
                                <SelectContent>
                                    {PEKERJAAN_OPTIONS.map((job) => (
                                        <SelectItem key={job} value={job} className="text-xs">
                                            {job}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="tgl-periksa" className="text-xs font-medium">
                                    Tgl Periksa
                                </Label>
                                <DatePicker id="tgl-periksa" value={DEFAULT_DATA.tglPeriksa} className="w-full" />
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="poli" className="text-xs font-medium">
                                    Poliklinik
                                </Label>
                                <Input
                                    id="poli"
                                    defaultValue={DEFAULT_DATA.poliklinik}
                                    className="h-8 text-xs uppercase"
                                />
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="diagnosa" className="text-xs font-medium">
                                Diagnosa
                            </Label>
                            <Textarea
                                id="diagnosa"
                                defaultValue={DEFAULT_DATA.diagnosa}
                                placeholder="Tuliskan diagnosa medis..."
                                rows={3}
                                className="min-h-20 resize-y text-xs leading-relaxed"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="rawat-mulai" className="text-xs font-medium">
                                Tgl Rawat
                            </Label>
                            <div className="flex flex-wrap items-center gap-2">
                                <DatePicker id="rawat-mulai" value={DEFAULT_DATA.tglRawatMulai} className="w-36" />
                                <span className="text-xs font-medium text-muted-foreground">s/d</span>
                                <DatePicker value={DEFAULT_DATA.tglRawatSelesai} className="w-36" />
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="keterangan" className="text-xs font-medium">
                                Keterangan
                            </Label>
                            <Textarea
                                id="keterangan"
                                defaultValue={DEFAULT_DATA.keterangan}
                                placeholder="Tuliskan keterangan tambahan..."
                                rows={2}
                                className="min-h-14 resize-y text-xs"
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
                                        Pratinjau Surat Keterangan Sakit
                                    </CardTitle>
                                    <CardDescription className="text-[11px]">
                                        {DEFAULT_DATA.poliklinik} · Tgl {formatTanggal(DEFAULT_DATA.tglPeriksa)}
                                    </CardDescription>
                                </div>
                            </div>
                            <CardAction>
                                <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                    RM: {DEFAULT_DATA.noRm}
                                </Badge>
                            </CardAction>
                        </CardHeader>

                        <Separator />

                        <CardContent className="space-y-3 p-0 leading-relaxed">
                            {/* Section Identitas Pasien (tanpa card tambahan) */}
                            <div className="space-y-1.5">
                                <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                    <User className="size-3.5 shrink-0 text-emerald-700" />
                                    <span>Identitas Pasien</span>
                                </div>
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="Nama Pasien">{DEFAULT_DATA.namaPasien}</Info>
                                    <Info label="Usia / JK">
                                        {DEFAULT_DATA.usia} · {DEFAULT_DATA.jenisKelamin}
                                    </Info>
                                    <Info label="Pekerjaan">{DEFAULT_DATA.pekerjaan}</Info>
                                    <Info label="Periksa">{formatTanggal(DEFAULT_DATA.tglPeriksa)}</Info>
                                </div>
                                <Info label="Alamat" className="whitespace-pre-line">
                                    {DEFAULT_DATA.alamat}
                                </Info>
                            </div>

                            <Separator />

                            {/* Section Diagnosa */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Diagnosa</p>
                                <p className="mt-0.5 whitespace-pre-line leading-relaxed text-foreground">
                                    {DEFAULT_DATA.diagnosa}
                                </p>
                            </div>

                            <Separator />

                            {/* Section Masa Rawat */}
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="text-[11px] font-semibold text-muted-foreground">Masa Rawat</span>
                                <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                    {formatTanggal(DEFAULT_DATA.tglRawatMulai)} s/d{' '}
                                    {formatTanggal(DEFAULT_DATA.tglRawatSelesai)} (1 hari)
                                </Badge>
                            </div>

                            <Separator />

                            {/* Section Keterangan */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Keterangan</p>
                                <p className="mt-0.5 whitespace-pre-line text-muted-foreground">
                                    {DEFAULT_DATA.keterangan || 'Tidak ada keterangan tambahan'}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        {ACTION_BUTTONS.map(({ label, icon: Icon, iconClass }) => (
                            <Button
                                key={label}
                                type="button"
                                variant="outline"
                                className={cn('h-14 flex-col gap-1 bg-background text-xs font-medium')}
                            >
                                <Icon className={cn('size-4', iconClass)} />
                                <span>{label}</span>
                            </Button>
                        ))}
                    </div>
                </div>
            </div>
        </ScrollArea>
    )
}
