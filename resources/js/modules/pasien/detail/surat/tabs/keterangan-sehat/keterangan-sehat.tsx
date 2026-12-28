import { CheckCircle2, FileText, Printer, Save, Trash2, User, X } from 'lucide-react'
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

export type JenisKelaminSurat = 'Laki-laki' | 'Perempuan'
export type KesimpulanSehat = 'SEHAT' | 'TIDAK SEHAT'

export type SuratKeteranganSehatData = {
    namaPasien: string
    noRm: string
    usia: string
    jenisKelamin: JenisKelaminSurat
    pekerjaan: string
    alamat: string
    tglPeriksa: string
    poliklinik: string
    keperluan: string
    hasil: string
    kesimpulan: KesimpulanSehat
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

const DEFAULT_SURAT_DATA: SuratKeteranganSehatData = {
    namaPasien: 'SAYUTI BINTI SYAKIRIN, NY',
    noRm: '165123',
    usia: '80 Thn, 9 Bln, 28 Hr',
    jenisKelamin: 'Perempuan',
    pekerjaan: 'Belum/ Tidak Bekerja',
    alamat: 'SOROGENEN II 1/1 PURWOMARTANI\nKALASAN SLEMAN',
    tglPeriksa: '2026-07-12',
    poliklinik: 'KLINIK PENYAKIT DALAM',
    keperluan: '',
    hasil: 'Tensi : 110/56 mmHg, Suhu : 36 C, Nadi : 89 x/menit, Resp : 21 x/menit, BB : - kg, TB : - cm',
    kesimpulan: 'SEHAT',
}

const ACTION_BUTTONS = [
    {
        label: 'Simpan',
        icon: Save,
        iconClass: 'text-primary',
    },
    {
        label: 'Cetak Surat',
        icon: Printer,
        iconClass: 'text-primary',
    },
    {
        label: 'Hapus',
        icon: Trash2,
        iconClass: 'text-muted-foreground',
    },
    {
        label: 'Selesai',
        icon: X,
        iconClass: 'text-destructive',
        className: 'border-destructive/25 font-semibold text-destructive hover:bg-destructive/10 hover:text-destructive',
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

export default function KeteranganSehat() {
    const isSehat = DEFAULT_SURAT_DATA.kesimpulan === 'SEHAT'

    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="grid grid-cols-1 gap-3 text-xs lg:grid-cols-12 p-px">
                {/* KOLOM KIRI: CARD FORMULIR (1 LAPISAN) */}
                <Card className="gap-3 p-3 shadow-none lg:col-span-6">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                        <CardTitle className="flex items-center gap-2 text-sm font-medium">
                            <FileText className="size-4 shrink-0 text-primary" />
                            <span>Formulir Surat Keterangan Sehat</span>
                        </CardTitle>
                        <CardAction>
                            <Badge variant="outline" className="font-mono text-[11px] text-primary">
                                Rawat Jalan
                            </Badge>
                        </CardAction>
                    </CardHeader>

                    <Separator />

                    <CardContent className="space-y-2.5 p-0">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="sks-nama" className="text-xs font-medium">
                                Nama Pasien
                            </Label>
                            <Input
                                id="sks-nama"
                                defaultValue={DEFAULT_SURAT_DATA.namaPasien}
                                className="h-8 text-xs font-medium uppercase"
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="sks-norm" className="text-xs font-medium">
                                    No RM.
                                </Label>
                                <Input
                                    id="sks-norm"
                                    defaultValue={DEFAULT_SURAT_DATA.noRm}
                                    className="h-8 font-mono text-xs"
                                />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="sks-usia" className="text-xs font-medium">
                                    Usia
                                </Label>
                                <Input id="sks-usia" defaultValue={DEFAULT_SURAT_DATA.usia} className="h-8 text-xs" />
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <span className="text-xs font-medium">Jenis Kelamin</span>
                            <Tabs defaultValue={DEFAULT_SURAT_DATA.jenisKelamin} className="shrink-0">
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
                            <Label htmlFor="sks-pekerjaan" className="text-xs font-medium">
                                Pekerjaan
                            </Label>
                            <Select defaultValue={DEFAULT_SURAT_DATA.pekerjaan}>
                                <SelectTrigger id="sks-pekerjaan" className="h-8 w-full text-xs">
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

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="sks-alamat" className="text-xs font-medium">
                                Alamat
                            </Label>
                            <Textarea
                                id="sks-alamat"
                                defaultValue={DEFAULT_SURAT_DATA.alamat}
                                rows={2}
                                className="min-h-14 resize-y text-xs uppercase"
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="sks-tgl" className="text-xs font-medium">
                                    Tgl Periksa
                                </Label>
                                <DatePicker id="sks-tgl" value={DEFAULT_SURAT_DATA.tglPeriksa} className="w-full" />
                            </div>

                            <div className="flex flex-col gap-1">
                                <Label htmlFor="sks-poli" className="text-xs font-medium">
                                    Poliklinik
                                </Label>
                                <Input
                                    id="sks-poli"
                                    defaultValue={DEFAULT_SURAT_DATA.poliklinik}
                                    className="h-8 text-xs uppercase"
                                />
                            </div>
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="sks-keperluan" className="text-xs font-medium">
                                Keperluan
                            </Label>
                            <Textarea
                                id="sks-keperluan"
                                defaultValue={DEFAULT_SURAT_DATA.keperluan}
                                placeholder="Tuliskan keperluan surat keterangan sehat..."
                                rows={2}
                                className="min-h-14 resize-y text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="sks-hasil" className="text-xs font-medium">
                                Hasil
                            </Label>
                            <Textarea
                                id="sks-hasil"
                                defaultValue={DEFAULT_SURAT_DATA.hasil}
                                rows={4}
                                className="min-h-24 resize-y text-xs leading-relaxed"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <span className="text-xs font-medium">Kesimpulan</span>
                            <Tabs defaultValue={DEFAULT_SURAT_DATA.kesimpulan} className="shrink-0">
                                <TabsList>
                                    {(['SEHAT', 'TIDAK SEHAT'] as const).map((status) => (
                                        <TabsTrigger key={status} value={status}>
                                            <span className="text-xs font-semibold tracking-tight">{status}</span>
                                        </TabsTrigger>
                                    ))}
                                </TabsList>
                            </Tabs>
                        </div>
                    </CardContent>
                </Card>

                {/* KOLOM KANAN: CARD PRATINJAU (1 LAPISAN) & TOMBOL AKSI */}
                <div className="flex flex-col justify-between gap-3 lg:col-span-6">
                    <Card className="flex-1 gap-3 p-3 shadow-none">
                        <CardHeader className="flex flex-row items-start justify-between gap-2 space-y-0 p-0">
                            <div className="flex items-start gap-2">
                                <FileText className="mt-0.5 size-4 shrink-0 text-primary" />
                                <div className="space-y-0.5">
                                    <CardTitle className="text-sm font-medium">
                                        Pratinjau Surat Keterangan Sehat
                                    </CardTitle>
                                    <CardDescription className="text-[11px]">
                                        {DEFAULT_SURAT_DATA.poliklinik} · Tgl{' '}
                                        {formatTanggal(DEFAULT_SURAT_DATA.tglPeriksa)}
                                    </CardDescription>
                                </div>
                            </div>
                            <CardAction>
                                <Badge variant="outline" className="font-mono text-[11px] text-primary">
                                    RM: {DEFAULT_SURAT_DATA.noRm}
                                </Badge>
                            </CardAction>
                        </CardHeader>

                        <Separator />

                        <CardContent className="space-y-3 p-0 leading-relaxed">
                            {/* Section Identitas Pasien */}
                            <div className="space-y-1.5">
                                <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                    <User className="size-3.5 shrink-0 text-primary" />
                                    <span>Identitas Pasien</span>
                                </div>
                                <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <Info label="Nama Pasien">{DEFAULT_SURAT_DATA.namaPasien}</Info>
                                    <Info label="Usia / JK">
                                        {DEFAULT_SURAT_DATA.usia} · {DEFAULT_SURAT_DATA.jenisKelamin}
                                    </Info>
                                    <Info label="Pekerjaan">{DEFAULT_SURAT_DATA.pekerjaan}</Info>
                                    <Info label="Periksa">{formatTanggal(DEFAULT_SURAT_DATA.tglPeriksa)}</Info>
                                </div>
                                <Info label="Alamat" className="whitespace-pre-line">
                                    {DEFAULT_SURAT_DATA.alamat}
                                </Info>
                            </div>

                            <Separator />

                            {/* Section Keperluan */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Keperluan</p>
                                <p className="mt-0.5 whitespace-pre-line text-muted-foreground">
                                    {DEFAULT_SURAT_DATA.keperluan || 'Belum diisi'}
                                </p>
                            </div>

                            <Separator />

                            {/* Section Hasil Pemeriksaan */}
                            <div>
                                <p className="text-[11px] font-semibold text-muted-foreground">Hasil Pemeriksaan</p>
                                <p className="mt-0.5 whitespace-pre-line leading-relaxed text-foreground">
                                    {DEFAULT_SURAT_DATA.hasil}
                                </p>
                            </div>

                            <Separator />

                            {/* Section Kesimpulan */}
                            <div className="flex items-center justify-between pt-0.5">
                                <span className="text-[11px] font-semibold text-muted-foreground">Kesimpulan</span>
                                <Badge
                                    variant="outline"
                                    className={cn(
                                        'gap-1 px-2 py-0.5 text-[11px] font-semibold',
                                        isSehat
                                            ? 'border-primary/30 bg-primary/10 text-primary'
                                            : 'border-destructive/30 bg-destructive/10 text-destructive',
                                    )}
                                >
                                    <CheckCircle2 className="size-3" />
                                    {DEFAULT_SURAT_DATA.kesimpulan}
                                </Badge>
                            </div>
                        </CardContent>
                    </Card>

                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        {ACTION_BUTTONS.map(({ label, icon: Icon, iconClass }) => (
                            <Button
                                key={label}
                                type="button"
                                variant="outline"
                                className={cn('h-14 flex-col gap-1 text-xs font-medium')}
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
