import { router } from "@inertiajs/react";
import { Plus, Receipt, Trash2 } from "lucide-react";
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
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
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
import { toast } from "~/components/ui/toast";
import { useEntryPemeriksaan } from "../../context/entry-pemeriksaan-context";

const MODE_TINDAKAN_OPTIONS = [
    { value: "Reguler", label: "Reguler" },
    { value: "Cito", label: "Cito / Khusus" },
] as const;

export default function TindakanBilling() {
    const { state, pasienId, trxId } = useEntryPemeriksaan();

    const [kodeTindakan, setKodeTindakan] = useState("");
    const [namaTindakan, setNamaTindakan] = useState("");
    const [mode, setMode] = useState<"Reguler" | "Cito">("Reguler");
    const [keterangan, setKeterangan] = useState("");
    const [isSaving, setIsSaving] = useState(false);

    const handleTambah = () => {
        if (!kodeTindakan.trim()) {
            toast.add({
                type: "error",
                description: "Kode tindakan wajib diisi.",
            });
            return;
        }

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/tindakan`,
            {
                trx_id: trxId,
                kode_tindakan: kodeTindakan.trim(),
                mode,
                keterangan: keterangan.trim(),
                perawatan: state.jenisLayanan === "RAWAT INAP" ? "RI" : "RJ",
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["tindakan", "flash"],
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onSuccess: () => {
                    setKodeTindakan("");
                    setNamaTindakan("");
                    setKeterangan("");
                    toast.add({
                        type: "success",
                        description: "Berhasil menambahkan tindakan.",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menambahkan tindakan.",
                    });
                },
            },
        );
    };

    const handleHapus = (kode: string) => {
        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/tindakan/delete`,
            {
                trx_id: trxId,
                kode_tindakan: kode,
                perawatan: state.jenisLayanan === "RAWAT INAP" ? "RI" : "RJ",
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["tindakan", "flash"],
                onSuccess: () => {
                    toast.add({
                        type: "success",
                        description: "Tindakan berhasil dihapus.",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menghapus tindakan.",
                    });
                },
            },
        );
    };

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: TINDAKAN POLIKLINIK & BILLING - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <Receipt className="size-4 shrink-0 text-primary" />
                        <span>Tindakan Poliklinik &amp; Billing</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            {state.tindakanList.length} Tindakan
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="tnd-kode"
                                className="text-xs font-medium"
                            >
                                Kode
                            </Label>
                            <Input
                                id="tnd-kode"
                                value={kodeTindakan}
                                onChange={(e) =>
                                    setKodeTindakan(e.target.value)
                                }
                                placeholder="B10001"
                                className="h-8 font-mono text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-4">
                            <Label
                                htmlFor="tnd-nama"
                                className="text-xs font-medium"
                            >
                                Nama Tindakan Poliklinik
                            </Label>
                            <Input
                                id="tnd-nama"
                                value={namaTindakan}
                                onChange={(e) =>
                                    setNamaTindakan(e.target.value)
                                }
                                placeholder="Cari tindakan (misal: Konsultasi Dokter, Nebulizer)..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="tnd-mode"
                                className="text-xs font-medium"
                            >
                                Mode
                            </Label>
                            <Select
                                value={mode}
                                onValueChange={(val) =>
                                    setMode(
                                        (val as "Reguler" | "Cito") ??
                                            "Reguler",
                                    )
                                }
                            >
                                <SelectTrigger
                                    id="tnd-mode"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {MODE_TINDAKAN_OPTIONS.map((item) => (
                                        <SelectItem
                                            key={item.value}
                                            value={item.value}
                                            className="text-xs"
                                        >
                                            {item.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="tnd-note"
                                className="text-xs font-medium"
                            >
                                Catatan / Note
                            </Label>
                            <Input
                                id="tnd-note"
                                value={keterangan}
                                onChange={(e) => setKeterangan(e.target.value)}
                                placeholder="Opsional..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isSaving}
                                onClick={handleTambah}
                                className="h-8 w-full gap-1 bg-primary text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus className="size-3.5" />
                                <span>
                                    {isSaving ? "Menyimpan..." : "Tindakan"}
                                </span>
                            </Button>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">
                                        Kode
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Nama Tindakan
                                    </TableHead>
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">
                                        Mode
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Keterangan
                                    </TableHead>
                                    {state.tindakanList.length > 0 && (
                                        <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">
                                            Aksi
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {state.tindakanList.length > 0 ? (
                                    state.tindakanList.map((tnd) => (
                                        <TableRow key={tnd.id}>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">
                                                {tnd.kodeTindakan}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">
                                                {tnd.namaTindakan}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5">
                                                <Badge
                                                    variant="outline"
                                                    className={
                                                        tnd.mode === "Cito"
                                                            ? "border-destructive/25 font-mono text-2xs text-destructive"
                                                            : "font-mono text-2xs text-primary"
                                                    }
                                                >
                                                    {tnd.mode}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs text-muted-foreground">
                                                {tnd.keterangan || "-"}
                                            </TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    onClick={() =>
                                                        handleHapus(
                                                            tnd.kodeTindakan,
                                                        )
                                                    }
                                                    aria-label={`Hapus tindakan ${tnd.namaTindakan}`}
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
                                            Belum ada tindakan medis yang
                                            dicatat.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
