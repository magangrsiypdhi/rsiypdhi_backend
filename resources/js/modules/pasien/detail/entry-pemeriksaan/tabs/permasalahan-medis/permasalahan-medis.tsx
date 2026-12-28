import { router, usePage } from "@inertiajs/react";
import { ClipboardCheck, Plus, Target, Trash2 } from "lucide-react";
import { useState } from "react";
import { useParams, useSearchParams } from "~/lib/router";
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
import type { GetPermasalahanMedisResponse } from "./types";

export default function PermasalahanMedis() {
    const { pasien_id } = useParams();
    const [s] = useSearchParams();
    const { props } = usePage<{
        pasien_id?: string;
        trx_id?: string;
        masalahMedis?: GetPermasalahanMedisResponse;
    }>();

    const pasienId = props.pasien_id ?? pasien_id ?? "";
    const trxId = s.get("trx_id") ?? props.trx_id ?? "";

    const [namaMasalah, setNamaMasalah] = useState("");
    const [sasaran, setSasaran] = useState("");
    const [isAdding, setIsAdding] = useState(false);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    const handleTambah = () => {
        if (!namaMasalah.trim()) {
            toast.add({
                type: "error",
                description: "Nama permasalahan medis wajib diisi",
            });

            return;
        }

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/permasalahan_medis?trx_id=${encodeURIComponent(trxId)}`,
            {
                nama_masalah: namaMasalah.trim(),
                sasaran: sasaran.trim(),
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["masalahMedis", "flash"],
                onStart: () => setIsAdding(true),
                onFinish: () => setIsAdding(false),
                onSuccess: () => {
                    setNamaMasalah("");
                    setSasaran("");
                    toast.add({
                        type: "success",
                        description: "Berhasil menambahkan permasalahan medis",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menambahkan permasalahan medis",
                    });
                },
            },
        );
    };

    const handleHapus = (id: number) => {
        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/permasalahan_medis/delete`,
            {
                trx_id: trxId,
                id,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["masalahMedis", "flash"],
                onStart: () => setDeletingId(id),
                onFinish: () => setDeletingId(null),
                onSuccess: () => {
                    toast.add({
                        type: "success",
                        description: "Berhasil menghapus permasalahan medis",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menghapus permasalahan medis",
                    });
                },
            },
        );
    };

    const items = props.masalahMedis?.items ?? [];
    const tolakUkur = props.masalahMedis?.summary?.tolak_ukur ?? "";

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: DAFTAR PERMASALAHAN MEDIS & SASARAN - 1 LAPISAN */}
            <Card className="gap-3 p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <ClipboardCheck className="size-4 shrink-0 text-primary" />
                        <span>Permasalahan Medis &amp; Sasaran</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            {items.length} Masalah
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-5">
                            <Label
                                htmlFor="pm-nama-masalah"
                                className="text-xs font-medium"
                            >
                                Nama Permasalahan Medis
                            </Label>
                            <Input
                                id="pm-nama-masalah"
                                value={namaMasalah}
                                onChange={(e) => setNamaMasalah(e.target.value)}
                                placeholder="Contoh: Nyeri akut epigastrium..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-5">
                            <Label
                                htmlFor="pm-sasaran-terapi"
                                className="text-xs font-medium"
                            >
                                Sasaran Terapi (Opsional)
                            </Label>
                            <Input
                                id="pm-sasaran-terapi"
                                value={sasaran}
                                onChange={(e) => setSasaran(e.target.value)}
                                placeholder="Otomatis terisi jika dikosongkan..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isAdding}
                                onClick={() => void handleTambah()}
                                className="h-8 w-full gap-1 bg-primary text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus className="size-3.5" />
                                <span>
                                    {isAdding ? "Menambah..." : "Tambah"}
                                </span>
                            </Button>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Permasalahan Medis
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Sasaran
                                    </TableHead>
                                    {items.length > 0 && (
                                        <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">
                                            Aksi
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {items.length > 0 ? (
                                    items.map((item) => (
                                        <TableRow key={item.id}>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">
                                                {item.nama_masalah}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs text-muted-foreground">
                                                {item.sasaran}
                                            </TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    disabled={
                                                        deletingId === item.id
                                                    }
                                                    onClick={() =>
                                                        void handleHapus(
                                                            item.id,
                                                        )
                                                    }
                                                    aria-label={`Hapus permasalahan ${item.nama_masalah}`}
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
                                            colSpan={2}
                                            className="h-16 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada permasalahan medis
                                            ditambahkan.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* CARD 2: TOLAK UKUR / SASARAN KESELURUHAN - 1 LAPISAN */}
            <Card className="gap-3 p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <Target className="size-4 shrink-0 text-primary" />
                        <span>Tolak Ukur / Sasaran Keseluruhan</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            Target Klinis
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="flex flex-col gap-1">
                        <Label
                            htmlFor="pm-tolak-ukur"
                            className="text-xs font-medium"
                        >
                            Catatan Tolak Ukur
                        </Label>
                        <Textarea
                            id="pm-tolak-ukur"
                            rows={3}
                            value={tolakUkur}
                            readOnly
                            placeholder="Ringkasan target perbaikan klinis pasien..."
                            className="min-h-20 resize-y text-xs leading-relaxed"
                        />
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
