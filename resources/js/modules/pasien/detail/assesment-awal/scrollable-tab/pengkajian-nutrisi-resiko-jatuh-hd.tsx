import { Plus, Save, ShieldAlert, Stethoscope, Trash2 } from 'lucide-react'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { DialogClose, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '~/components/ui/dialog'
import { Input } from '~/components/ui/input'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '~/components/ui/table'
import { Tabs, TabsList, TabsTrigger } from '~/components/ui/tabs'
import { cn } from '~/lib/utils'

export type PenurunanBbOpsi = '0.5-5' | '5-10' | '10-15' | '>15'
export type AlatBantuOpsi = 'normal' | 'penopang' | 'furnitur'
export type CaraBerjalanOpsi = 'normal' | 'lemah' | 'terganggu'
export type StatusMentalOpsi = 'sesuai' | 'lupa'

export type IntervensiHdItem = {
    id: string
    uraian: string
}

export type PengkajianNutrisiResikoJatuhHdProps = {
    open?: boolean
    onOpenChange?: (open: boolean) => void
}

const PENURUNAN_BB_OPTIONS: Array<{ value: PenurunanBbOpsi; label: string; score: number }> = [
    { value: '0.5-5', label: '0,5-5 kg', score: 1 },
    { value: '5-10', label: '> 5 - 10 kg', score: 2 },
    { value: '10-15', label: '10 - 15 kg', score: 3 },
    { value: '>15', label: '> 15 kg', score: 4 },
]

const ALAT_BANTU_OPTIONS: Array<{ value: AlatBantuOpsi; label: string; score: number }> = [
    { value: 'normal', label: 'Normal', score: 0 },
    { value: 'penopang', label: 'Penopang, tongkat', score: 15 },
    { value: 'furnitur', label: 'Furnitur', score: 30 },
]

const CARA_BERJALAN_OPTIONS: Array<{ value: CaraBerjalanOpsi; label: string; score: number }> = [
    { value: 'normal', label: 'Normal/bedrest/imobilitas', score: 0 },
    { value: 'lemah', label: 'Lemah', score: 10 },
    { value: 'terganggu', label: 'Terganggu', score: 20 },
]

const STATUS_MENTAL_OPTIONS: Array<{ value: StatusMentalOpsi; label: string; score: number }> = [
    { value: 'sesuai', label: 'Orientasi Sesuai Kemampuan', score: 0 },
    { value: 'lupa', label: 'Lupa keterbatasan', score: 15 },
]

const DEFAULT_INTERVENSI: IntervensiHdItem[] = [
    { id: 'int-1', uraian: 'Mengangkat balutan dan plester perekat' },
    { id: 'int-2', uraian: 'Memonitor karakteristik luka, termasuk drainase, warna ukuran dan bau.' },
    { id: 'int-3', uraian: 'Membersihkan dengan normal saline yang tepat' },
    { id: 'int-4', uraian: 'Memberikan rawatan insisi pada luka, yang diperlukan' },
]

function YaTidakTabs({ defaultValue = 'Tidak' }: { defaultValue?: 'Ya' | 'Tidak' }) {
    return (
        <Tabs defaultValue={defaultValue} className="shrink-0">
            <TabsList className="h-6">
                <TabsTrigger value="Ya" className="h-5 px-2 text-xs">
                    Ya
                </TabsTrigger>
                <TabsTrigger value="Tidak" className="h-5 px-2 text-xs">
                    Tidak
                </TabsTrigger>
            </TabsList>
        </Tabs>
    )
}

export function PengkajianNutrisiResikoJatuhHdModal() {
    return (
        <DialogContent className="flex h-[94dvh] max-h-[94dvh] flex-col gap-2 overflow-hidden p-3 text-xs sm:max-w-6xl">
            <DialogHeader className="flex shrink-0 flex-row items-center justify-between gap-2 space-y-0 pr-7">
                <DialogTitle className="text-sm font-semibold">
                    Asesmen HD · Pengkajian Nutrisi &amp; Risiko Jatuh
                </DialogTitle>
                <Badge
                    variant="outline"
                    className="shrink-0 rounded-md border-primary/25 bg-primary/10 px-2 py-0 text-[11px] font-medium text-primary"
                >
                    Hemodialisis
                </Badge>
            </DialogHeader>

            {/* MAIN 2-COLUMN GRID */}
            <div className="grid min-h-0 flex-1 grid-cols-1 divide-y overflow-hidden rounded-lg border bg-background lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                {/* KOLOM KIRI: NUTRISI + INTERVENSI */}
                <div className="grid min-h-0 grid-rows-[auto_1fr] divide-y">
                    {/* BAGIAN 1: PENGKAJIAN NUTRISI */}
                    <section className="grid gap-1.5 p-2.5">
                        <div className="flex items-center justify-between gap-2 border-b pb-1.5">
                            <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                <Stethoscope className="size-3.5 shrink-0 text-primary" />
                                <span>Pengkajian Nutrisi</span>
                            </div>
                            <Badge
                                variant="outline"
                                className="rounded-md border-warning/25 bg-warning/10 px-1.5 py-0 font-mono text-[11px] font-medium text-warning"
                            >
                                Skor: 4
                            </Badge>
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-2 py-0.5">
                            <span className="leading-tight font-medium text-foreground">
                                a. Adakah perubahan berat badan signifikan dalam 3 bulan terakhir
                            </span>
                            <YaTidakTabs defaultValue="Ya" />
                        </div>

                        <div className="grid gap-1 py-0.5">
                            <span className="font-medium text-foreground">b. Jumlah penurunan berat badan</span>
                            <div className="grid grid-cols-4 gap-1">
                                {PENURUNAN_BB_OPTIONS.map((opsi) => {
                                    const active = opsi.value === '10-15'
                                    return (
                                        <Button
                                            key={opsi.value}
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className={cn(
                                                'h-6 justify-center px-1.5 text-[11px] font-medium',
                                                active &&
                                                    'border-primary bg-primary font-semibold text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground',
                                            )}
                                        >
                                            {opsi.label}
                                        </Button>
                                    )
                                })}
                            </div>
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-2 py-0.5">
                            <span className="leading-tight font-medium text-foreground">
                                c. Intake makanan kurang karena tidak ada nafsu makan
                            </span>
                            <YaTidakTabs defaultValue="Ya" />
                        </div>

                        <div className="mt-0.5 flex items-center justify-between gap-2 rounded-md border bg-muted/30 px-2 py-1">
                            <div className="flex flex-wrap items-center gap-x-1.5">
                                <span className="font-semibold text-foreground">Skor nutrisi : 4</span>
                                <span className="text-[11px] text-muted-foreground">
                                    (Perlu konsultasi dengan ahli gizi)
                                </span>
                            </div>
                            <Badge
                                variant="outline"
                                className="shrink-0 rounded-md border-warning/25 bg-warning/10 px-1.5 py-0 text-[11px] font-medium text-warning"
                            >
                                Konsul Gizi
                            </Badge>
                        </div>
                    </section>

                    {/* BAGIAN 2: INTERVENSI KEPERAWATAN */}
                    <section className="grid min-h-0 grid-rows-[auto_auto_1fr] gap-1.5 p-2.5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="font-semibold text-foreground">Isi Intervensi Keperawatan</span>
                            <span className="font-mono text-[11px] text-muted-foreground">
                                {DEFAULT_INTERVENSI.length} item
                            </span>
                        </div>

                        <div className="grid grid-cols-[1fr_auto] gap-1.5">
                            <Input placeholder="Ketik intervensi keperawatan..." className="h-7 text-xs" />
                            <Button
                                type="button"
                                size="xs"
                                className="h-7 gap-1 bg-primary px-2.5 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus className="size-3.5" />
                                Tambah
                            </Button>
                        </div>

                        <div className="min-h-0 overflow-y-auto rounded-md border">
                            <Table>
                                <TableHeader className="sticky top-0 z-10 bg-muted/40">
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead className="h-6 px-2 text-[11px] font-semibold text-foreground">
                                            Intervensi
                                        </TableHead>
                                        <TableHead className="h-6 w-7 px-1" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {DEFAULT_INTERVENSI.map((item) => (
                                        <TableRow key={item.id}>
                                            <TableCell className="px-2 py-1 text-xs leading-snug whitespace-normal">
                                                {item.uraian}
                                            </TableCell>
                                            <TableCell className="px-1 py-1">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    aria-label="Hapus intervensi"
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

                {/* KOLOM KANAN: RESIKO JATUH ASESMEN HD */}
                <section className="grid min-h-0 grid-rows-[auto_1fr_auto] gap-1.5 p-2.5">
                    <div className="flex items-center justify-between gap-2 border-b pb-1.5">
                        <div className="flex items-center gap-1.5 font-semibold text-foreground">
                            <ShieldAlert className="size-3.5 shrink-0 text-primary" />
                            <span>Resiko Jatuh Asesmen HD</span>
                        </div>
                        <Badge
                            variant="outline"
                            className="rounded-md border-primary/25 bg-primary/10 px-1.5 py-0 font-mono text-[11px] font-medium text-primary"
                        >
                            Hasil : 0 · Risiko Rendah
                        </Badge>
                    </div>

                    <div className="grid min-h-0 content-start gap-1.5 overflow-y-auto pr-0.5">
                        <div className="grid grid-cols-[1fr_auto] items-center gap-2 border-b border-dashed pb-1">
                            <span className="leading-tight font-medium text-foreground">
                                a. Riwayat jatuh yang baru atau dalam bulan terakhir
                            </span>
                            <YaTidakTabs />
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-2 border-b border-dashed pb-1">
                            <span className="leading-tight font-medium text-foreground">
                                b. Diagnosis medis sekunder &gt; 2
                            </span>
                            <YaTidakTabs />
                        </div>

                        <div className="grid gap-1 border-b border-dashed pb-1.5">
                            <span className="font-medium text-foreground">c. Alat bantu jalan</span>
                            <div className="grid grid-cols-3 gap-1">
                                {ALAT_BANTU_OPTIONS.map((opsi) => {
                                    const active = opsi.value === 'normal'
                                    return (
                                        <Button
                                            key={opsi.value}
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className={cn(
                                                'h-6 justify-start px-2 text-left text-[11px] font-medium',
                                                active &&
                                                    'border-primary bg-primary font-semibold text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground',
                                            )}
                                        >
                                            <span className="truncate">{opsi.label}</span>
                                        </Button>
                                    )
                                })}
                            </div>
                        </div>

                        <div className="grid grid-cols-[1fr_auto] items-center gap-2 border-b border-dashed pb-1">
                            <span className="leading-tight font-medium text-foreground">
                                d. Memakai terapi heparin lock/iv
                            </span>
                            <YaTidakTabs />
                        </div>

                        <div className="grid gap-1 border-b border-dashed pb-1.5">
                            <span className="font-medium text-foreground">e. Cara berjalan/berpindah</span>
                            <div className="grid grid-cols-3 gap-1">
                                {CARA_BERJALAN_OPTIONS.map((opsi) => {
                                    const active = opsi.value === 'normal'
                                    return (
                                        <Button
                                            key={opsi.value}
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className={cn(
                                                'h-6 justify-start px-2 text-left text-[11px] font-medium',
                                                active &&
                                                    'border-primary bg-primary font-semibold text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground',
                                            )}
                                        >
                                            <span className="truncate">{opsi.label}</span>
                                        </Button>
                                    )
                                })}
                            </div>
                        </div>

                        <div className="grid gap-1">
                            <span className="font-medium text-foreground">f. Status mental</span>
                            <div className="grid grid-cols-2 gap-1">
                                {STATUS_MENTAL_OPTIONS.map((opsi) => {
                                    const active = opsi.value === 'sesuai'
                                    return (
                                        <Button
                                            key={opsi.value}
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className={cn(
                                                'h-6 justify-start px-2 text-left text-[11px] font-medium',
                                                active &&
                                                    'border-primary bg-primary font-semibold text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground',
                                            )}
                                        >
                                            <span className="truncate">{opsi.label}</span>
                                        </Button>
                                    )
                                })}
                            </div>
                        </div>
                    </div>

                    <div className="flex items-center justify-between gap-2 rounded-md border bg-muted/30 px-2 py-1">
                        <div className="flex flex-wrap items-center gap-x-1.5">
                            <span className="font-semibold text-foreground">Hasil : 0</span>
                            <span className="text-[11px] text-muted-foreground">
                                (Kategori penilaian risiko jatuh pasien HD)
                            </span>
                        </div>
                        <Badge
                            variant="outline"
                            className="shrink-0 rounded-md border-primary/25 bg-primary/10 px-1.5 py-0 text-[11px] font-medium text-primary"
                        >
                            Risiko Rendah
                        </Badge>
                    </div>
                </section>
            </div>

            <DialogFooter className="shrink-0">
                <DialogClose>
                    <Button type="button" variant="outline" size="xs" className="h-7 px-3 text-xs font-medium">
                        Tutup
                    </Button>
                </DialogClose>
                <Button
                    type="button"
                    size="xs"
                    className="h-7 gap-1.5 bg-primary px-3 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                >
                    <Save className="size-3.5" />
                    Simpan Pengkajian HD
                </Button>
            </DialogFooter>
        </DialogContent>
    )
}
