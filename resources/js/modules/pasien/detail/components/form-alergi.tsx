import { ArrowDownToLine, Hand, Plus, Save, Trash2, X } from 'lucide-react'
import { useState } from 'react'
import { Button } from '~/components/ui/button'
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '~/components/ui/dialog'
import { Input } from '~/components/ui/input'
import { Label } from '~/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '~/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '~/components/ui/table'
import { Textarea } from '~/components/ui/textarea'

type JenisAlergi = 'Obat' | 'Makanan' | 'Lingkungan' | 'Lainnya'

type AlergiItem = {
    info: string
    reaksi: string
    keterangan: string
}

function parseAlergi(value: string): AlergiItem[] {
    return value
        .split('\n')
        .map((line) => line.trim().replace(/(?:\s*\|\s*)+$/, ''))
        .filter(Boolean)
        .map((line) => {
            const [info, reaksi = '', ...keterangan] = line.split(' | ')
            return { info, reaksi, keterangan: keterangan.join(' | ') }
        })
}

function serializeAlergi(items: AlergiItem[]): string {
    return items
        .map(({ info, reaksi, keterangan }) => {
            const columns = [info.trim(), reaksi.trim(), keterangan.trim()]
            while (columns.length > 1 && !columns[columns.length - 1]) columns.pop()
            return columns.join(' | ')
        })
        .join('\n')
}

interface FormAlergiProps {
    value: string
    onChange: (value: string) => void
}

export function FormAlergi({ value, onChange }: FormAlergiProps) {
    const [isAddingAlergi, setIsAddingAlergi] = useState(false)
    const [alergiDraft, setAlergiDraft] = useState<{
        jenis: JenisAlergi
        pemicu: string
        reaksi: string
        keterangan: string
    }>({ jenis: 'Obat', pemicu: '', reaksi: '', keterangan: '' })

    const items = parseAlergi(value)

    const resetDraft = () => {
        setAlergiDraft({ jenis: 'Obat', pemicu: '', reaksi: '', keterangan: '' })
    }

    const handleSimpanAlergi = () => {
        const pemicu = alergiDraft.pemicu.trim()
        const reaksi = alergiDraft.reaksi.trim()
        if (!pemicu || !reaksi) return

        onChange(
            serializeAlergi([
                ...items,
                {
                    info: `${alergiDraft.jenis}: ${pemicu}`,
                    reaksi,
                    keterangan: alergiDraft.keterangan.trim(),
                },
            ]),
        )
        resetDraft()
        setIsAddingAlergi(false)
    }

    const handleHapusAlergi = (indexToRemove: number) => {
        onChange(serializeAlergi(items.filter((_, index) => index !== indexToRemove)))
    }

    return (
        <div className="space-y-2">
            <div className="flex items-center justify-between gap-2">
                <span className="text-sm font-semibold text-foreground">Riwayat Alergi Obat & Makanan</span>
                <div className="flex items-center gap-3">
                    <button
                        type="button"
                        disabled
                        title="Sumber data alergi belum tersedia"
                        className="inline-flex items-center gap-1 text-xs font-medium text-warning disabled:cursor-not-allowed disabled:opacity-100"
                    >
                        <ArrowDownToLine className="size-3.5" />
                        Tarik data
                    </button>
                    <button
                        type="button"
                        onClick={() => {
                            resetDraft()
                            setIsAddingAlergi(true)
                        }}
                        className="inline-flex cursor-pointer items-center gap-1 text-xs font-medium text-primary hover:underline"
                    >
                        <Plus className="size-3.5" />
                        Tambah
                    </button>
                </div>
            </div>

            <Dialog
                open={isAddingAlergi}
                onOpenChange={(open) => {
                    setIsAddingAlergi(open)
                    if (!open) resetDraft()
                }}
            >
                <DialogContent
                    showCloseButton={false}
                    className="gap-0 overflow-hidden rounded-lg bg-background p-0 sm:max-w-md"
                >
                    <DialogHeader className="relative flex-row items-center gap-3 bg-primary px-4 py-3 text-primary-foreground">
                        <div className="flex size-9 items-center justify-center rounded-full bg-primary-foreground/10">
                            <Hand className="size-4 text-primary-foreground" />
                        </div>
                        <div className="space-y-1">
                            <DialogTitle className="text-sm font-semibold text-primary-foreground">Tambah Alergi Pasien</DialogTitle>
                            <DialogDescription className="text-xs text-primary-foreground/80">
                                Pencatatan riwayat pemicu & alergi obat/non-obat
                            </DialogDescription>
                        </div>
                        <DialogClose
                            aria-label="Tutup dialog"
                            className="absolute right-3 top-3 rounded-md text-primary-foreground/70 transition-colors hover:text-primary-foreground"
                        >
                            <X className="size-4" />
                        </DialogClose>
                    </DialogHeader>

                    <div className="space-y-3 p-4">
                        <section className="space-y-3 rounded-lg border bg-card p-3 shadow-sm">
                            <div className="space-y-1.5">
                                <Label className="text-xs font-semibold">
                                    Jenis Alergi <span className="text-destructive">*</span>
                                </Label>
                                <Select
                                    value={alergiDraft.jenis}
                                    onValueChange={(val) => {
                                        if (
                                            val === 'Obat' ||
                                            val === 'Makanan' ||
                                            val === 'Lingkungan' ||
                                            val === 'Lainnya'
                                        ) {
                                            setAlergiDraft((draft) => ({
                                                ...draft,
                                                jenis: val,
                                                pemicu: '',
                                            }))
                                        }
                                    }}
                                >
                                    <SelectTrigger className="h-8 w-full bg-background text-xs">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="Obat">Obat</SelectItem>
                                        <SelectItem value="Makanan">Makanan</SelectItem>
                                        <SelectItem value="Lingkungan">Lingkungan</SelectItem>
                                        <SelectItem value="Lainnya">Lainnya</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label className="text-xs font-semibold text-info">
                                    {alergiDraft.jenis === 'Obat'
                                        ? 'Pilih Obat / Vaksin'
                                        : alergiDraft.jenis === 'Makanan'
                                          ? 'Pilih Makanan'
                                          : alergiDraft.jenis === 'Lingkungan'
                                            ? 'Pilih Pemicu Lingkungan'
                                            : 'Nama Pemicu Alergi'}
                                </Label>
                                <Input
                                    value={alergiDraft.pemicu}
                                    onChange={(e) =>
                                        setAlergiDraft((draft) => ({
                                            ...draft,
                                            pemicu: e.target.value,
                                        }))
                                    }
                                    placeholder={
                                        alergiDraft.jenis === 'Obat'
                                            ? 'Pilih Obat / Injeksi / Vaksin...'
                                            : alergiDraft.jenis === 'Makanan'
                                              ? 'Tuliskan nama makanan...'
                                              : alergiDraft.jenis === 'Lingkungan'
                                                ? 'Tuliskan pemicu lingkungan...'
                                                : 'Tuliskan pemicu lainnya...'
                                    }
                                    className="h-8 bg-background text-xs"
                                />
                                <p className="text-[10px] text-muted-foreground">Masukkan nama pemicu alergi.</p>
                            </div>
                        </section>

                        <section className="space-y-1.5 rounded-lg border bg-card p-3 shadow-sm">
                            <Label className="text-xs font-semibold">
                                Reaksi Alergi / Catatan Efek Klinis <span className="text-destructive">*</span>
                            </Label>
                            <Textarea
                                rows={3}
                                value={alergiDraft.reaksi}
                                onChange={(e) =>
                                    setAlergiDraft((draft) => ({
                                        ...draft,
                                        reaksi: e.target.value,
                                    }))
                                }
                                placeholder="Mis. Timbul ruam kemerahan dan gatal"
                                className="min-h-16 resize-y bg-background text-xs"
                            />
                        </section>

                        <section className="space-y-1.5 rounded-lg border bg-card p-3 shadow-sm">
                            <Label className="text-xs font-semibold">Keterangan Tambahan</Label>
                            <Textarea
                                rows={3}
                                value={alergiDraft.keterangan}
                                onChange={(e) =>
                                    setAlergiDraft((draft) => ({
                                        ...draft,
                                        keterangan: e.target.value,
                                    }))
                                }
                                placeholder="Keterangan tambahan..."
                                className="min-h-16 resize-y bg-background text-xs"
                            />
                        </section>
                    </div>

                    <DialogFooter className="border-t bg-card px-4 py-3 sm:flex-row">
                        <Button type="button" variant="outline" onClick={() => setIsAddingAlergi(false)}>
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={!alergiDraft.pemicu.trim() || !alergiDraft.reaksi.trim()}
                            onClick={handleSimpanAlergi}
                            className="bg-primary text-primary-foreground hover:bg-primary/90"
                        >
                            <Save className="size-3.5" />
                            Simpan Alergi
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <div className="overflow-hidden rounded-lg border border-primary/25 bg-background">
                <Table>
                    <TableHeader className="bg-primary/10">
                        <TableRow className="hover:bg-transparent">
                            <TableHead className="h-9 px-3 text-sm font-semibold text-primary">
                                Alergi / Info
                            </TableHead>
                            <TableHead className="h-9 px-3 text-sm font-semibold text-primary">
                                Reaksi Alergi
                            </TableHead>
                            <TableHead className="h-9 px-3 text-sm font-semibold text-primary">
                                Keterangan
                            </TableHead>
                            {items.length > 0 && <TableHead className="h-9 w-8 px-1" />}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {items.length > 0 ? (
                            items.map((item, index) => (
                                <TableRow key={`alergi-${index}`}>
                                    <TableCell className="px-3 py-2 text-sm font-medium">{item.info}</TableCell>
                                    <TableCell className="px-3 py-2 text-sm">{item.reaksi || '-'}</TableCell>
                                    <TableCell className="px-3 py-2 text-sm text-muted-foreground">
                                        {item.keterangan || '-'}
                                    </TableCell>
                                    <TableCell className="px-1 py-2">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-xs"
                                            onClick={() => handleHapusAlergi(index)}
                                            aria-label={`Hapus alergi ${item.info}`}
                                        >
                                            <Trash2 className="size-3.5 text-muted-foreground" />
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))
                        ) : (
                            <TableRow className="hover:bg-transparent">
                                <TableCell colSpan={3} className="h-17.5 text-center text-sm text-muted-foreground">
                                    Belum ada catatan alergi atau informasi lain
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
        </div>
    )
}
