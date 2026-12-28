import { FileText, Plus, Save, Trash2, User } from 'lucide-react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Checkbox } from '~/components/ui/checkbox'
import { DialogClose, DialogContent } from '~/components/ui/dialog'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '~/components/ui/select'
import { Table, TableBody, TableCell, TableRow } from '~/components/ui/table'
import { cn } from '~/lib/utils'

export type JenisHdOpsi = 'Inisiasi' | 'Akut' | 'Rutin'
export type DialisatOpsi = 'Asetat' | 'Bikarbonat'
export type AksesVaskularOpsi = 'AV SHUNT' | 'SUBCLAVIA' | 'HD CATH' | 'JUGULARIS' | 'FEMORAL'

export type ListItemHd = {
    id: string
    uraian: string
}

const DEFAULT_INSTRUKSI: ListItemHd[] = [
    { id: 'ins-1', uraian: 'OBSERVASI K/V DAN VITAL SIGN' },
    { id: 'ins-2', uraian: 'MONITOR TANDA-TANDA INFEKSI' },
    { id: 'ins-3', uraian: 'BATASI INTAKE CAIRAN' },
    { id: 'ins-4', uraian: 'EDUKASI PENCAPAIAN BB KERING' },
    { id: 'ins-5', uraian: 'EDUKASI PERAWARAN AKSES VASKULER' },
    { id: 'ins-1', uraian: 'OBSERVASI K/V DAN VITAL SIGN' },
    { id: 'ins-2', uraian: 'MONITOR TANDA-TANDA INFEKSI' },
    { id: 'ins-3', uraian: 'BATASI INTAKE CAIRAN' },
    { id: 'ins-4', uraian: 'EDUKASI PENCAPAIAN BB KERING' },
    { id: 'ins-5', uraian: 'EDUKASI PERAWARAN AKSES VASKULER' },
]

const DEFAULT_SASARAN: ListItemHd[] = [
    { id: 'sas-1', uraian: 'TEKANAN DARAH DALAM BATAS NORMAL' },
    { id: 'sas-2', uraian: 'EDEMA BERKURANG' },
    { id: 'sas-3', uraian: 'TIDAK ADA TANDA-TANDA INFEKSI' },
    { id: 'sas-1', uraian: 'TEKANAN DARAH DALAM BATAS NORMAL' },
    { id: 'sas-2', uraian: 'EDEMA BERKURANG' },
    { id: 'sas-3', uraian: 'TIDAK ADA TANDA-TANDA INFEKSI' },
    { id: 'sas-1', uraian: 'TEKANAN DARAH DALAM BATAS NORMAL' },
    { id: 'sas-2', uraian: 'EDEMA BERKURANG' },
    { id: 'sas-3', uraian: 'TIDAK ADA TANDA-TANDA INFEKSI' },
    { id: 'sas-1', uraian: 'TEKANAN DARAH DALAM BATAS NORMAL' },
    { id: 'sas-2', uraian: 'EDEMA BERKURANG' },
    { id: 'sas-3', uraian: 'TIDAK ADA TANDA-TANDA INFEKSI' },
]

const AKSES_OPTIONS: AksesVaskularOpsi[] = ['AV SHUNT', 'SUBCLAVIA', 'HD CATH', 'JUGULARIS', 'FEMORAL']

type ExclusiveCheckboxGroupProps<T extends string> = {
    name: string
    options: readonly T[]
    defaultValue: T
    className?: string
}

function ExclusiveCheckboxGroup<T extends string>({
    name,
    options,
    defaultValue,
    className,
}: ExclusiveCheckboxGroupProps<T>) {
    return (
        <div className={cn('flex w-auto shrink-0 items-center gap-2', className)}>
            {options.map((option, index) => {
                const id = `${name}-${index}`
                return (
                    <div key={option} className="flex items-center gap-1">
                        <Checkbox id={id} defaultChecked={defaultValue === option} />
                        <Label htmlFor={id} className="cursor-pointer text-[11px]">
                            {option}
                        </Label>
                    </div>
                )
            })}
        </div>
    )
}

export function PeresepanHdModal() {
    const sectionHeaderClass = 'border-b pb-1 text-xs font-semibold tracking-tight text-foreground'
    const labelClass = 'text-[11px] font-medium text-foreground'
    const inputClass =
        'h-6 rounded-md px-2 text-xs font-medium text-foreground focus-visible:border-primary focus-visible:ring-0 disabled:cursor-not-allowed disabled:opacity-50'
    const inputNumberClass = cn(inputClass, 'text-right font-mono tabular-nums')
    const unitClass = 'text-[11px] text-muted-foreground'

    return (
        <DialogContent className="flex h-[95dvh] max-h-[95dvh] flex-col gap-2 overflow-hidden p-2.5 font-sans text-xs antialiased sm:max-w-[96vw] xl:max-w-7xl">
            {/* HEADER IDENTITAS PASIEN HD */}
            <div className="flex shrink-0 flex-wrap items-center justify-between gap-2 rounded-md border bg-muted/30 px-2.5 py-1.5 pr-8">
                <div className="flex min-w-0 items-center gap-2">
                    <User className="size-3.5 shrink-0 text-primary" />
                    <div className="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span className="text-xs font-semibold text-foreground">SRI MARSANTI, NY</span>
                        <span className="font-mono text-[11px] font-medium text-primary">RM: 185193</span>
                        <span className="text-[11px] text-muted-foreground">61 Tahun</span>
                        <span className="text-[11px] text-muted-foreground tabular-nums">
                            Tgl Lahir: 08 November 1965 · Masuk: 12/07/2026 08:56:21
                        </span>
                        <Badge
                            variant="outline"
                            className="rounded-md border-primary/25 bg-primary/10 px-1.5 py-0 text-[11px] font-medium text-primary"
                        >
                            dr. Andri Rais, Sp.PD
                        </Badge>
                    </div>
                </div>

                <Badge
                    variant="outline"
                    className="shrink-0 rounded-md border-primary/25 bg-primary/10 px-2 py-0 font-mono text-[11px] font-medium text-primary"
                >
                    Mesin 16 · F8HPS
                </Badge>
            </div>

            {/* GRID UTAMA 3 KOLOM */}
            <div className="grid min-h-0 flex-1 grid-cols-1 divide-y overflow-hidden rounded-lg border bg-background lg:grid-cols-3 lg:divide-x lg:divide-y-0">
                {/* KOLOM 1: MESIN, INSTRUKSI MEDIK, DATA HD, TRANSFUSI */}
                <div className="grid min-h-0 content-start divide-y overflow-y-auto">
                    <section className="grid gap-1.5 p-2.5">
                        <h3 className={sectionHeaderClass}>Informasi Mesin &amp; Dialiser</h3>
                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="hd-ke" className={labelClass}>
                                HD Ke
                            </Label>
                            <Input id="hd-ke" defaultValue="694" className={cn(inputClass, 'font-mono')} />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="no-mesin" className={labelClass}>
                                No. Mesin
                            </Label>
                            <Input id="no-mesin" defaultValue="16" className={cn(inputClass, 'font-mono')} />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="tipe-dialiser" className={labelClass}>
                                Tipe Dialiser
                            </Label>
                            <Input id="tipe-dialiser" defaultValue="F8HPS" className={inputClass} />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="lindungan" className={labelClass}>
                                Lindungan
                            </Label>
                            <Input id="lindungan" defaultValue="Infuse NaCl 0,9%" className={inputClass} />
                        </div>
                    </section>

                    <section className="grid gap-1.5 p-2.5">
                        <h3 className={sectionHeaderClass}>Instruksi Medik</h3>
                        <div className="grid grid-cols-[1fr_auto] items-center gap-1.5 py-0.5">
                            <span className={labelClass}>Jenis HD</span>
                            <ExclusiveCheckboxGroup
                                name="jenis-hd"
                                options={['Inisiasi', 'Akut', 'Rutin'] as const}
                                defaultValue="Rutin"
                            />
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-1.5 py-0.5">
                            <span className={labelClass}>Pre OP</span>
                            <ExclusiveCheckboxGroup
                                name="pre-op"
                                options={['Ya', 'Tidak'] as const}
                                defaultValue="Tidak"
                            />
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-1.5 py-0.5">
                            <span className={labelClass}>SLED</span>
                            <ExclusiveCheckboxGroup
                                name="sled"
                                options={['Ya', 'Tidak'] as const}
                                defaultValue="Tidak"
                            />
                        </div>
                    </section>

                    <section className="grid gap-1.5 p-2.5">
                        <h3 className={sectionHeaderClass}>Data HD Pasien</h3>
                        <div className="grid grid-cols-3 gap-2">
                            <div className="grid gap-1">
                                <Label htmlFor="bb-kering" className={labelClass}>
                                    BB Kering
                                </Label>
                                <div className="grid grid-cols-[1fr_auto] items-center gap-1">
                                    <Input
                                        id="bb-kering"
                                        defaultValue="58"
                                        className={cn(inputNumberClass, 'px-1.5')}
                                    />
                                    <span className={unitClass}>Kg</span>
                                </div>
                            </div>

                            <div className="grid gap-1">
                                <Label htmlFor="bb-pre" className={labelClass}>
                                    BB Pre HD
                                </Label>
                                <div className="grid grid-cols-[1fr_auto] items-center gap-1">
                                    <Input id="bb-pre" defaultValue="63.3" className={cn(inputNumberClass, 'px-1.5')} />
                                    <span className={unitClass}>Kg</span>
                                </div>
                            </div>

                            <div className="grid gap-1">
                                <Label htmlFor="bb-post" className={labelClass}>
                                    BB Post HD
                                </Label>
                                <div className="grid grid-cols-[1fr_auto] items-center gap-1">
                                    <Input id="bb-post" placeholder="0.0" className={cn(inputNumberClass, 'px-1.5')} />
                                    <span className={unitClass}>Kg</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section className="grid gap-1.5 p-2.5">
                        <h3 className={sectionHeaderClass}>Transfusi</h3>
                        <div className="grid grid-cols-[1fr_auto] items-center gap-1.5 py-0.5">
                            <span className={labelClass}>Transfusi Darah</span>
                            <ExclusiveCheckboxGroup
                                name="transfusi-darah"
                                options={['Ya', 'Tidak'] as const}
                                defaultValue="Tidak"
                            />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="jenis-darah" className={labelClass}>
                                Jenis Darah
                            </Label>
                            <Input id="jenis-darah" disabled className={inputClass} />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="gol-darah" className={labelClass}>
                                Golongan Darah
                            </Label>
                            <Input
                                id="gol-darah"
                                defaultValue="B"
                                className={cn(inputClass, 'w-14 text-center font-semibold uppercase')}
                            />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="jml-kolf" className={labelClass}>
                                Jumlah KOLF
                            </Label>
                            <Input id="jml-kolf" disabled className={inputNumberClass} />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label htmlFor="jml-cc" className={labelClass}>
                                Jumlah CC
                            </Label>
                            <Input id="jml-cc" disabled className={inputNumberClass} />
                        </div>

                        <div className="grid grid-cols-[95px_1fr] items-center gap-1.5">
                            <Label className={labelClass}>Masalah</Label>
                            <Select disabled>
                                <SelectTrigger className="h-6 rounded-md px-2 text-xs font-medium">
                                    <SelectValue placeholder="Pilih masalah..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="Tidak Ada" className="text-xs">
                                        Tidak Ada
                                    </SelectItem>
                                    <SelectItem value="Reaksi Alergi" className="text-xs">
                                        Reaksi Alergi
                                    </SelectItem>
                                    <SelectItem value="Demam" className="text-xs">
                                        Demam
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </section>
                </div>

                {/* KOLOM 2: HEPARINISASI, INSTRUKSI HD, SASARAN */}
                <div className="grid min-h-0 grid-rows-[auto_1fr_1fr] divide-y">
                    <section className="grid gap-1.5 p-2.5">
                        <h3 className={sectionHeaderClass}>Heparinisasi</h3>
                        <div className="grid grid-cols-[115px_1fr] items-center gap-1.5">
                            <Label className={labelClass}>Tipe Heparin</Label>
                            <Select defaultValue="STANDAR">
                                <SelectTrigger className="h-6 rounded-md px-2 text-xs font-medium">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="STANDAR" className="text-xs">
                                        STANDAR
                                    </SelectItem>
                                    <SelectItem value="MINIMAL" className="text-xs">
                                        MINIMAL
                                    </SelectItem>
                                    <SelectItem value="FREE HEPARIN" className="text-xs">
                                        FREE HEPARIN
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid grid-cols-[115px_1fr] items-center gap-1.5">
                            <Label htmlFor="indikasi-free" className={labelClass}>
                                Indikasi Free Heparin
                            </Label>
                            <Input id="indikasi-free" disabled className={inputClass} />
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-1.5 py-0.5">
                            <span className={labelClass}>Bilas NACL</span>
                            <ExclusiveCheckboxGroup
                                name="bilas-nacl"
                                options={['Ya', 'Tidak'] as const}
                                defaultValue="Tidak"
                            />
                        </div>

                        <div className="grid grid-cols-[115px_1fr] items-center gap-1.5">
                            <Label htmlFor="dosis-sirkulasi" className={labelClass}>
                                Dosis Sirkulasi
                            </Label>
                            <div className="grid grid-cols-[1fr_36px] items-center gap-1.5">
                                <Input id="dosis-sirkulasi" defaultValue="0" className={inputNumberClass} />
                                <span className={unitClass}>ui</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[115px_1fr] items-center gap-1.5">
                            <Label htmlFor="dosis-awal" className={labelClass}>
                                Dosis Awal
                            </Label>
                            <div className="grid grid-cols-[1fr_36px] items-center gap-1.5">
                                <Input id="dosis-awal" defaultValue="2000" className={inputNumberClass} />
                                <span className={unitClass}>ui</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-1.5 py-0.5">
                            <span className={labelClass}>Tipe Maintenance</span>
                            <ExclusiveCheckboxGroup
                                name="tipe-maintenance"
                                options={['Intermiten', 'Continous'] as const}
                                defaultValue="Intermiten"
                            />
                        </div>

                        <div className="grid grid-cols-[115px_1fr] items-center gap-1.5">
                            <Label htmlFor="dosis-maintenance" className={labelClass}>
                                Dosis Maintenance
                            </Label>
                            <div className="grid grid-cols-[1fr_36px] items-center gap-1.5">
                                <Input id="dosis-maintenance" defaultValue="600" className={inputNumberClass} />
                                <span className={unitClass}>ui/jam</span>
                            </div>
                        </div>
                    </section>

                    <section className="grid min-h-0 grid-rows-[auto_auto_1fr] gap-1.5 p-2.5">
                        <div className="flex items-center justify-between gap-1.5">
                            <h3 className="text-xs font-semibold tracking-tight text-foreground">Instruksi HD</h3>
                            <Button
                                type="button"
                                variant="outline"
                                size="xs"
                                className="h-5 rounded-md px-2 text-[11px] font-medium text-primary hover:bg-muted/50"
                            >
                                Template Instruksi
                            </Button>
                        </div>

                        <div className="grid grid-cols-[1fr_auto] gap-1.5">
                            <Input placeholder="Ketik instruksi HD..." className={inputClass} />
                            <Button
                                type="button"
                                size="xs"
                                className="h-6 gap-1 rounded-md bg-primary px-2 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus className="size-3.5" />
                                Tambah
                            </Button>
                        </div>

                        <div className="min-h-0 overflow-y-auto rounded-md border">
                            <Table>
                                <TableBody>
                                    {DEFAULT_INSTRUKSI.map((item) => (
                                        <TableRow key={item.id}>
                                            <TableCell className="px-2 py-1 text-[11px] leading-tight whitespace-normal text-foreground">
                                                {item.uraian}
                                            </TableCell>
                                            <TableCell className="w-7 px-1 py-1 text-right">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    aria-label="Hapus instruksi"
                                                >
                                                    <Trash2 className="size-3 text-muted-foreground hover:text-destructive" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    </section>

                    <section className="grid min-h-0 grid-rows-[auto_auto_1fr] gap-1.5 p-2.5">
                        <div className="flex items-center justify-between gap-1.5">
                            <h3 className="text-xs font-semibold tracking-tight text-foreground">Sasaran</h3>
                            <Button
                                type="button"
                                variant="outline"
                                size="xs"
                                className="h-5 rounded-md px-2 text-[11px] font-medium text-primary hover:bg-muted/50"
                            >
                                Template Sasaran
                            </Button>
                        </div>

                        <div className="grid grid-cols-[1fr_auto] gap-1.5">
                            <Input placeholder="Ketik sasaran terapi..." className={inputClass} />
                            <Button
                                type="button"
                                size="xs"
                                className="h-6 gap-1 rounded-md bg-primary px-2 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus className="size-3.5" />
                                Tambah
                            </Button>
                        </div>

                        <div className="min-h-0 overflow-y-auto rounded-md border">
                            <Table>
                                <TableBody>
                                    {DEFAULT_SASARAN.map((item) => (
                                        <TableRow key={item.id}>
                                            <TableCell className="px-2 py-1 text-[11px] leading-tight whitespace-normal text-foreground">
                                                {item.uraian}
                                            </TableCell>
                                            <TableCell className="w-7 px-1 py-1 text-right">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    aria-label="Hapus sasaran"
                                                >
                                                    <Trash2 className="size-3 text-muted-foreground hover:text-destructive" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    </section>
                </div>

                {/* KOLOM 3: RESEP HD 1, RESEP HD 2 & PANEL AKSI */}
                <div className="grid min-h-0 grid-rows-[auto_1fr_auto] divide-y overflow-y-auto">
                    <section className="grid gap-1.5 p-2.5">
                        <h3 className={sectionHeaderClass}>Resep HD 1</h3>
                        <div className="grid grid-cols-[1fr_auto] items-center gap-1.5 py-0.5">
                            <span className={labelClass}>Dialisat</span>
                            <ExclusiveCheckboxGroup
                                name="dialisat"
                                options={['Asetat', 'Bikarbonat'] as const}
                                defaultValue="Bikarbonat"
                            />
                        </div>

                        <div className="grid grid-cols-[90px_1fr] items-center gap-1.5">
                            <Label htmlFor="conductivity" className={labelClass}>
                                Conductivity
                            </Label>
                            <Input id="conductivity" defaultValue="13.5-14.5" className={inputNumberClass} />
                        </div>

                        <div className="grid grid-cols-[90px_1fr] items-center gap-1.5">
                            <Label htmlFor="temperatur" className={labelClass}>
                                Temperatur
                            </Label>
                            <Input id="temperatur" defaultValue="36.5" className={inputNumberClass} />
                        </div>

                        <div className="grid grid-cols-[90px_1fr] items-center gap-1.5">
                            <Label className={labelClass}>Profiling</Label>
                            <Select defaultValue="0">
                                <SelectTrigger className="h-6 rounded-md px-2 text-xs font-medium">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="0" className="text-xs">
                                        0
                                    </SelectItem>
                                    <SelectItem value="1" className="text-xs">
                                        1
                                    </SelectItem>
                                    <SelectItem value="2" className="text-xs">
                                        2
                                    </SelectItem>
                                    <SelectItem value="3" className="text-xs">
                                        3
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid grid-cols-[90px_1fr] items-center gap-1.5">
                            <Label htmlFor="profiling-na" className={labelClass}>
                                Profiling NA
                            </Label>
                            <div className="grid grid-cols-[1fr_44px] items-center gap-1.5">
                                <Input id="profiling-na" className={inputNumberClass} />
                                <span className={unitClass}>mmol/ltr</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[90px_1fr] items-center gap-1.5">
                            <Label htmlFor="starting-na" className={labelClass}>
                                Starting NA
                            </Label>
                            <div className="grid grid-cols-[1fr_44px] items-center gap-1.5">
                                <Input id="starting-na" className={inputNumberClass} />
                                <span className={unitClass}>mmol/ltr</span>
                            </div>
                        </div>
                    </section>

                    <section className="grid content-start gap-1.5 p-2.5">
                        <h3 className={sectionHeaderClass}>Resep HD 2</h3>
                        <div className="grid grid-cols-[85px_1fr] items-center gap-1.5">
                            <Label htmlFor="lama-hd" className={labelClass}>
                                Lama HD
                            </Label>
                            <div className="grid grid-cols-[1fr_40px] items-center gap-1.5">
                                <Input id="lama-hd" defaultValue="5" className={inputNumberClass} />
                                <span className={unitClass}>jam</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[85px_1fr] items-center gap-1.5">
                            <Label htmlFor="qd" className={labelClass}>
                                Qd
                            </Label>
                            <div className="grid grid-cols-[1fr_40px] items-center gap-1.5">
                                <Input id="qd" defaultValue="500" className={inputNumberClass} />
                                <span className={unitClass}>ml/mnt</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[85px_1fr] items-center gap-1.5">
                            <Label htmlFor="qb" className={labelClass}>
                                Qb
                            </Label>
                            <div className="grid grid-cols-[1fr_40px] items-center gap-1.5">
                                <Input id="qb" defaultValue="200" className={inputNumberClass} />
                                <span className={unitClass}>ml/mnt</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[85px_1fr] items-center gap-1.5">
                            <Label htmlFor="uf-ideal" className={labelClass}>
                                UF Ideal
                            </Label>
                            <div className="grid grid-cols-[1fr_40px] items-center gap-1.5">
                                <Input id="uf-ideal" defaultValue="3000" className={inputNumberClass} />
                                <span className={unitClass}>ml</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[85px_1fr] items-center gap-1.5">
                            <Label htmlFor="uf-goal" className={labelClass}>
                                UF Goal
                            </Label>
                            <div className="grid grid-cols-[auto_1fr_auto] items-center gap-1.5">
                                <ExclusiveCheckboxGroup
                                    name="uf-goal-type"
                                    options={['SU', 'TMP'] as const}
                                    defaultValue="TMP"
                                    className="gap-1.5"
                                />
                                <Input
                                    id="uf-goal"
                                    defaultValue="2000"
                                    className={cn(inputNumberClass, 'min-w-12 px-1.5')}
                                />
                                <span className={unitClass}>cc</span>
                            </div>
                        </div>

                        <div className="grid grid-cols-[85px_1fr] items-center gap-1.5">
                            <Label htmlFor="uf-tercapai" className={labelClass}>
                                UF Tercapai
                            </Label>
                            <Input id="uf-tercapai" defaultValue="2000" className={inputNumberClass} />
                        </div>

                        <div className="grid grid-cols-[85px_1fr] items-center gap-1.5">
                            <Label htmlFor="ktv" className={labelClass}>
                                KT/V
                            </Label>
                            <Input id="ktv" className={inputNumberClass} />
                        </div>

                        <div className="grid gap-1 pt-0.5">
                            <span className={labelClass}>Akses</span>
                            <div className="grid grid-cols-3 gap-1">
                                {AKSES_OPTIONS.map((item) => {
                                    const active = item === 'AV SHUNT'
                                    return (
                                        <Button
                                            key={item}
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className={cn(
                                                'h-6 justify-start rounded-md px-2 text-left text-[11px] font-medium',
                                                active &&
                                                    'border-primary bg-primary font-semibold text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground',
                                            )}
                                        >
                                            <span className="truncate">{item}</span>
                                        </Button>
                                    )
                                })}
                            </div>
                        </div>
                    </section>

                    {/* PANEL AKSI 2 KOLOM */}
                    <div className="grid shrink-0 grid-cols-2 gap-1.5 bg-muted/20 p-2.5">
                        <label
                            htmlFor="kirim-cppt"
                            className="flex h-6 cursor-pointer items-center gap-1.5 rounded-md border bg-background px-2 text-xs font-medium text-foreground hover:bg-muted/50"
                        >
                            <Checkbox
                                id="kirim-cppt"
                                className="cursor-pointer data-[state=checked]:border-primary data-[state=checked]:bg-primary"
                            />
                            <span>Kirim ke CPPT</span>
                        </label>

                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            className="h-6 w-full justify-center gap-1.5 rounded-md px-2 text-xs font-medium text-primary hover:bg-muted/50"
                        >
                            <FileText className="size-3.5" />
                            Cetak Pengantar HD
                        </Button>

                        <DialogClose>
                            <Button
                                type="button"
                                variant="outline"
                                size="xs"
                                className="h-6 w-full justify-center rounded-md px-2 text-xs font-medium"
                            >
                                Tutup
                            </Button>
                        </DialogClose>

                        <Button
                            type="button"
                            size="xs"
                            className="h-6 w-full justify-center gap-1.5 rounded-md bg-primary px-2 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            <Save className="size-3.5" />
                            Simpan Peresepan
                        </Button>
                    </div>
                </div>
            </div>
        </DialogContent>
    )
}
