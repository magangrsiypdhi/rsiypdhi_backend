import { router } from "@inertiajs/react";
import {
    Copy,
    FileSpreadsheet,
    FileText,
    Layers,
    Pill,
    Plus,
    Trash2,
} from "lucide-react";
import { useState } from "react";
import { Badge } from "~/components/ui/badge";
import { Button } from "~/components/ui/button";
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
import DatePicker from "~/components/ui/date-picker";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from "~/components/ui/popover";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "~/components/ui/select";
import { Separator } from "~/components/ui/separator";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "~/components/ui/table";
import { Textarea } from "~/components/ui/textarea";
import { toast } from "~/components/ui/toast";
import { useEntryPemeriksaan } from "../../context/entry-pemeriksaan-context";

const ATURAN_PAKAI_OPTIONS = [
    "1x1",
    "2x1",
    "3x1",
    "1x2",
    "2x2",
    "3x2",
] as const;

export default function ResepObat() {
    const { state, pasienId, trxId, updateField } = useEntryPemeriksaan();

    const [kodeObat, setKodeObat] = useState("");
    const [namaObat, setNamaObat] = useState("");
    const [jumlah, setJumlah] = useState("10");
    const [aturanPakai, setAturanPakai] = useState("3x1");
    const [catatan, setCatatan] = useState("Sesudah makan");
    const [isSaving, setIsSaving] = useState(false);

    const previewResepText = state.resepList
        .map((item) =>
            item.isRacikan
                ? `R_ ${item.namaObat} (${item.detailRacikan || "Racikan"}), Jumlah: ${item.jumlah}\n   ${item.aturanPakai} ${item.catatan ? `(${item.catatan})` : ""}`
                : `R/ ${item.namaObat}, Jumlah: ${item.jumlah}\n   ${item.aturanPakai} ${item.catatan ? `(${item.catatan})` : ""}`,
        )
        .join("\n-----------------------------------\n");

    const handleTambahObat = () => {
        if (!namaObat.trim()) {
            toast.add({
                type: "error",
                description: "Nama obat wajib diisi.",
            });
            return;
        }

        const resolvedKode =
            kodeObat.trim() ||
            `OBT-${namaObat.trim().slice(0, 6).toUpperCase()}`;

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/resep`,
            {
                trx_id: trxId,
                kode_obat: resolvedKode,
                nama_obat: namaObat.trim(),
                jumlah: jumlah.trim(),
                aturan_pakai: aturanPakai,
                catatan: catatan.trim(),
                poli_id: state.poliId,
                nama_poli: state.namaPoli,
                perawatan: state.jenisLayanan === "RAWAT INAP" ? "RI" : "RJ",
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["resep", "flash"],
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onSuccess: () => {
                    setKodeObat("");
                    setNamaObat("");
                    setJumlah("10");
                    setCatatan("Sesudah makan");
                    toast.add({
                        type: "success",
                        description: "Berhasil menambahkan obat ke resep.",
                    });
                },
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    toast.add({
                        type: "error",
                        description:
                            typeof first === "string"
                                ? first
                                : "Gagal menambahkan obat.",
                    });
                },
            },
        );
    };

    const handleHapusObat = (id: string) => {
        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/resep/delete`,
            {
                trx_id: trxId,
                id: Number(id),
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["resep", "flash"],
                onSuccess: () => {
                    toast.add({
                        type: "success",
                        description: "Item resep berhasil dihapus.",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menghapus item resep.",
                    });
                },
            },
        );
    };

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: INPUT & DAFTAR RESEP OBAT - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <Pill className="size-4 shrink-0 text-primary" />
                        <span>E-Resep &amp; Terapi Obat</span>
                    </CardTitle>
                    <CardAction className="flex flex-wrap items-center gap-2">
                        <div className="flex items-center gap-1.5">
                            <Checkbox
                                id="resep-iter"
                                checked={state.isIter}
                                onCheckedChange={(checked) =>
                                    updateField("isIter", Boolean(checked))
                                }
                                className="size-3.5"
                            />
                            <Label
                                htmlFor="resep-iter"
                                className="cursor-pointer text-xs font-medium"
                            >
                                Resep Iter
                            </Label>
                            <DatePicker
                                id="resep-tgl-iter"
                                value={state.tglIter || "2026-12-10"}
                                onChange={(val) =>
                                    updateField(
                                        "tglIter",
                                        typeof val === "string" ? val : "",
                                    )
                                }
                                className="w-32"
                            />
                        </div>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            {state.resepList.length} Item
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3">
                    {/* Toolbar Aksi Resep */}
                    <div className="flex flex-wrap items-center gap-1.5">
                        <Popover>
                            <PopoverTrigger
                                render={
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="xs"
                                        className="h-7 gap-1.5 px-2.5 text-xs font-medium text-primary"
                                    />
                                }
                            >
                                <Layers className="size-3.5" />
                                <span>+ Obat Racikan</span>
                            </PopoverTrigger>
                            <PopoverContent
                                align="start"
                                className="w-80 space-y-2.5 p-3"
                            >
                                <p className="text-xs font-semibold text-foreground">
                                    Tambah Obat Racikan
                                </p>
                                <div className="flex flex-col gap-1">
                                    <Label className="text-2xs font-medium">
                                        Nama Racikan / Pulveres
                                    </Label>
                                    <Input
                                        placeholder="Contoh: Racikan Batuk Pilek"
                                        className="h-8 text-xs"
                                    />
                                </div>
                                <div className="grid grid-cols-2 gap-2">
                                    <div className="flex flex-col gap-1">
                                        <Label className="text-2xs font-medium">
                                            Jumlah
                                        </Label>
                                        <Input
                                            defaultValue="10"
                                            className="h-8 font-mono text-xs"
                                        />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label className="text-2xs font-medium">
                                            Aturan Pakai
                                        </Label>
                                        <Select defaultValue="3x1">
                                            <SelectTrigger className="h-8 w-full text-xs">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {ATURAN_PAKAI_OPTIONS.map(
                                                    (aturan) => (
                                                        <SelectItem
                                                            key={aturan}
                                                            value={aturan}
                                                            className="text-xs"
                                                        >
                                                            {aturan}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label className="text-2xs font-medium">
                                        Komposisi Obat Racikan &amp; Dosis
                                    </Label>
                                    <Textarea
                                        rows={2}
                                        placeholder="Contoh: Paracetamol 250mg, CTM 2mg, Ambroxol 15mg mf pulv dtd No. X"
                                        className="min-h-14 resize-y text-xs"
                                    />
                                </div>
                                <div className="flex justify-end">
                                    <Button
                                        type="button"
                                        size="xs"
                                        className="h-7 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                    >
                                        Simpan Racikan
                                    </Button>
                                </div>
                            </PopoverContent>
                        </Popover>

                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            className="h-7 gap-1.5 px-2.5 text-xs"
                        >
                            <Copy className="size-3.5 text-muted-foreground" />
                            <span>Copy Resep Riwayat</span>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            className="h-7 gap-1.5 px-2.5 text-xs"
                        >
                            <FileSpreadsheet className="size-3.5 text-muted-foreground" />
                            <span>Template Resep</span>
                        </Button>
                    </div>

                    {/* Form Input Obat Reguler */}
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-4">
                            <Label
                                htmlFor="resep-nama-obat"
                                className="text-xs font-medium"
                            >
                                Nama Obat
                            </Label>
                            <Input
                                id="resep-nama-obat"
                                value={namaObat}
                                onChange={(e) => setNamaObat(e.target.value)}
                                placeholder="Ketik nama obat..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="resep-jumlah"
                                className="text-xs font-medium"
                            >
                                Jumlah
                            </Label>
                            <Input
                                id="resep-jumlah"
                                placeholder="10"
                                value={jumlah}
                                onChange={(e) => setJumlah(e.target.value)}
                                className="h-8 font-mono text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="resep-aturan"
                                className="text-xs font-medium"
                            >
                                Aturan Pakai
                            </Label>
                            <Select
                                value={aturanPakai}
                                onValueChange={(val) =>
                                    setAturanPakai(val ?? "3x1")
                                }
                            >
                                <SelectTrigger
                                    id="resep-aturan"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {ATURAN_PAKAI_OPTIONS.map((aturan) => (
                                        <SelectItem
                                            key={aturan}
                                            value={aturan}
                                            className="text-xs"
                                        >
                                            {aturan}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="resep-catatan"
                                className="text-xs font-medium"
                            >
                                Catatan / Signa
                            </Label>
                            <Input
                                id="resep-catatan"
                                placeholder="Sesudah makan"
                                value={catatan}
                                onChange={(e) => setCatatan(e.target.value)}
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isSaving}
                                onClick={handleTambahObat}
                                className="h-8 w-full gap-1 bg-primary text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus className="size-3.5" />
                                <span>{isSaving ? "Menyimpan..." : "Obat"}</span>
                            </Button>
                        </div>
                    </div>

                    {/* Tabel Antrian Resep */}
                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Nama Item
                                    </TableHead>
                                    <TableHead className="h-8 w-16 px-2.5 text-xs font-semibold">
                                        Jml
                                    </TableHead>
                                    <TableHead className="h-8 w-20 px-2.5 text-xs font-semibold">
                                        Aturan
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Catatan
                                    </TableHead>
                                    {state.resepList.length > 0 && (
                                        <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">
                                            Aksi
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {state.resepList.length > 0 ? (
                                    state.resepList.map((item) => (
                                        <TableRow
                                            key={item.id}
                                            className={
                                                item.isRacikan
                                                    ? "bg-primary/10 hover:bg-primary/10"
                                                    : undefined
                                            }
                                        >
                                            <TableCell className="px-2.5 py-1.5">
                                                <div className="flex items-center gap-1.5 font-medium">
                                                    <span>{item.namaObat}</span>
                                                    {item.isRacikan && (
                                                        <Badge
                                                            variant="outline"
                                                            className="font-mono text-2xs text-primary"
                                                        >
                                                            Racikan
                                                        </Badge>
                                                    )}
                                                </div>
                                                {item.isRacikan &&
                                                    item.detailRacikan && (
                                                        <div className="mt-0.5 text-2xs text-primary">
                                                            {item.detailRacikan}
                                                        </div>
                                                    )}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">
                                                {item.jumlah}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">
                                                {item.aturanPakai}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs text-muted-foreground">
                                                {item.catatan || "-"}
                                            </TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    onClick={() =>
                                                        handleHapusObat(item.id)
                                                    }
                                                    aria-label={`Hapus obat ${item.namaObat}`}
                                                    className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell
                                            colSpan={4}
                                            className="h-16 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada obat dalam antrian resep.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* CARD 2: PREVIEW LEMBAR RESEP - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <FileText className="size-4 shrink-0 text-primary" />
                        <span>Preview Lembar Resep</span>
                    </CardTitle>
                    <CardAction>
                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            className="h-7 px-2.5 text-xs font-medium"
                        >
                            Simpan Template
                        </Button>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent>
                    <Textarea
                        readOnly
                        value={previewResepText || "R/ ..."}
                        rows={5}
                        className="min-h-32 resize-y font-mono text-2xs leading-relaxed"
                    />
                </CardContent>
            </Card>
        </div>
    );
}
