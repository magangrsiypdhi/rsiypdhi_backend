import { router } from "@inertiajs/react";
import {
    ClipboardCheck,
    Plus,
    Trash2,
} from "lucide-react";
import { useState } from "react";
import { Button } from "~/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "~/components/ui/card";
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "~/components/ui/dialog";
import { Field, FieldGroup } from "~/components/ui/field";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "~/components/ui/select";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "~/components/ui/table";
import { Tabs, TabsList, TabsTrigger } from "~/components/ui/tabs";
import { Textarea } from "~/components/ui/textarea";
import { toast } from "~/components/ui/toast";
import { generateLocalId } from "./mappers";
import type {
    AlergiJenis,
    PengkajianKeperawatanLatestResponse,
    PengkajianKeperawatanState,
} from "./types";

type PengkajianKeperawatanSectionProps = {
    pasienId: string;
    medisId: string;
    drId?: string;
    pengkajian: PengkajianKeperawatanState;
    onChange: (
        updater: (
            prev: PengkajianKeperawatanState,
        ) => PengkajianKeperawatanState,
    ) => void;
};

const METODE_TAB_VALUES = {
    Autoanamnesis: "Auto Anamnesa",
    Alloanamnesis: "Allo Anamnesa",
} as const;

export function PengkajianKeperawatanSection({
    pasienId,
    medisId,
    drId = "",
    pengkajian,
    onChange,
}: PengkajianKeperawatanSectionProps) {
    const [isPullingLatest, setIsPullingLatest] = useState(false);

    const [isAddingRpd, setIsAddingRpd] = useState(false);
    const [rpdPenyakit, setRpdPenyakit] = useState("");
    const [rpdKeterangan, setRpdKeterangan] = useState("");

    const [isAddingRpk, setIsAddingRpk] = useState(false);
    const [rpkPenyakit, setRpkPenyakit] = useState("");
    const [rpkKeterangan, setRpkKeterangan] = useState("");

    const [isAddingAlergi, setIsAddingAlergi] = useState(false);
    const [alergiJenis, setAlergiJenis] = useState<AlergiJenis>("Obat");
    const [alergiReaksiDraft, setAlergiReaksiDraft] = useState("");
    const [alergiReaksi, setAlergiReaksi] = useState("");
    const [alergiKeterangan, setAlergiKeterangan] = useState("");

    function fetchLatestSubjektif() {
        if (!pasienId || !medisId) return;

        if (!drId) {
            toast.add({
                type: "error",
                description:
                    "Parameter dr_id belum tersedia untuk menarik subjektif terakhir.",
            });
            return;
        }

        router.reload({
            data: {
                dr_id: drId,
                exclude_medis_id: medisId,
            },
            only: ["latestSubjektif"],
            onStart: () => setIsPullingLatest(true),
            onFinish: () => setIsPullingLatest(false),
            onSuccess: (page) => {
                const latest = (
                    page.props as {
                        latestSubjektif?: PengkajianKeperawatanLatestResponse | null;
                    }
                ).latestSubjektif;

                if (!latest?.medis_id) {
                    toast.add({
                        type: "warning",
                        description:
                            "Riwayat subjektif terakhir tidak ditemukan.",
                    });
                    return;
                }

                onChange((prev) => ({
                    ...prev,
                    keluhanUtama: latest.keluhan_utama || prev.keluhanUtama,
                    riwayatSekarang: latest.rps || prev.riwayatSekarang,
                    riwayatDahulu: latest.rpd_list?.length
                        ? latest.rpd_list
                        : prev.riwayatDahulu,
                    riwayatKeluarga: latest.rpk_list?.length
                        ? latest.rpk_list
                        : prev.riwayatKeluarga,
                    informasiLain: latest.informasi_lain || prev.informasiLain,
                }));

                toast.add({
                    type: "success",
                    description: "Subjektif terakhir berhasil ditarik.",
                });
            },
            onError: () => {
                toast.add({
                    type: "error",
                    description: "Gagal menarik subjektif terakhir.",
                });
            },
        });
    }

    function addRiwayatDahulu() {
        if (!rpdPenyakit.trim()) return;

        onChange((prev) => ({
            ...prev,
            riwayatDahulu: [
                ...prev.riwayatDahulu,
                {
                    id: generateLocalId(),
                    penyakit: rpdPenyakit.trim(),
                    keterangan: rpdKeterangan.trim() || "-",
                },
            ],
        }));
        setRpdPenyakit("");
        setRpdKeterangan("");
        setIsAddingRpd(false);
    }

    function addRiwayatKeluarga() {
        if (!rpkPenyakit.trim()) return;

        onChange((prev) => ({
            ...prev,
            riwayatKeluarga: [
                ...prev.riwayatKeluarga,
                {
                    id: generateLocalId(),
                    penyakit: rpkPenyakit.trim(),
                    keterangan: rpkKeterangan.trim() || "-",
                },
            ],
        }));
        setRpkPenyakit("");
        setRpkKeterangan("");
        setIsAddingRpk(false);
    }

    function addAlergi() {
        if (!alergiReaksiDraft.trim()) return;

        onChange((prev) => ({
            ...prev,
            alergi: [
                ...prev.alergi,
                {
                    id: generateLocalId(),
                    jenisAlergi: alergiJenis,
                    pemicu: alergiReaksiDraft.trim(),
                    reaksi: alergiReaksi.trim(),
                    keterangan: alergiKeterangan.trim(),
                },
            ],
        }));
        setAlergiJenis("Obat");
        setAlergiReaksiDraft("");
        setAlergiReaksi("");
        setAlergiKeterangan("");
        setIsAddingAlergi(false);
    }

    const metodeTabValue =
        Object.entries(METODE_TAB_VALUES).find(
            ([, value]) => value === pengkajian.metodeAnamnesa,
        )?.[0] ?? "Autoanamnesis";

    return (
        <Card size="sm" className="gap-0 py-0">
            <CardHeader className="flex flex-wrap items-center justify-between gap-2 border-b py-2.5">
                <div className="flex items-center gap-2">
                    <ClipboardCheck className="size-4 shrink-0 text-muted-foreground" />
                    <CardTitle>
                        Pengkajian Keperawatan &amp; Riwayat Alergi
                    </CardTitle>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <span className="text-xs text-muted-foreground">
                        Metode anamnesis
                    </span>
                    <Tabs
                        value={metodeTabValue}
                        onValueChange={(v) =>
                            onChange((prev) => ({
                                ...prev,
                                metodeAnamnesa:
                                    METODE_TAB_VALUES[
                                        v as keyof typeof METODE_TAB_VALUES
                                    ],
                            }))
                        }
                        className="shrink-0"
                    >
                        <TabsList>
                            {(["Autoanamnesis", "Alloanamnesis"] as const).map(
                                (metode) => (
                                    <TabsTrigger key={metode} value={metode}>
                                        <span className="text-xs tracking-tight">
                                            {metode}
                                        </span>
                                    </TabsTrigger>
                                ),
                            )}
                        </TabsList>
                    </Tabs>
                    {pengkajian.metodeAnamnesa === "Allo Anamnesa" && (
                        <Input
                            aria-label="Sumber anamnesa"
                            value={pengkajian.sumberAnamnesa}
                            onChange={(e) =>
                                onChange((prev) => ({
                                    ...prev,
                                    sumberAnamnesa: e.target.value,
                                }))
                            }
                            placeholder="Sumber anamnesa"
                            className="h-7 w-36 text-xs"
                        />
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        size="xs"
                        disabled={isPullingLatest || !drId}
                        onClick={fetchLatestSubjektif}
                        className="h-7 shrink-0 border-primary px-2.5 text-xs font-medium text-primary"
                    >
                        {isPullingLatest ? "Menarik..." : "Subjektif terakhir"}
                    </Button>
                </div>
            </CardHeader>

            <CardContent className="space-y-4 p-3.5">
                {/* Baris 1: Keluhan utama & Riwayat penyakit sekarang */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div className="space-y-2.5">
                        <Label
                            htmlFor="keluhan-utama"
                            className="text-xs font-semibold text-foreground"
                        >
                            Keluhan utama{" "}
                            <span className="text-destructive">*</span>
                        </Label>
                        <Textarea
                            id="keluhan-utama"
                            name="keluhan_utama"
                            value={pengkajian.keluhanUtama}
                            onChange={(e) =>
                                onChange((prev) => ({
                                    ...prev,
                                    keluhanUtama: e.target.value,
                                }))
                            }
                            placeholder="Keluhan utama pasien"
                            className="min-h-20 resize-y text-xs leading-relaxed"
                        />
                    </div>

                    <div className="space-y-2.5">
                        <Label
                            htmlFor="riwayat-penyakit-sekarang"
                            className="text-xs font-semibold text-foreground"
                        >
                            Riwayat penyakit sekarang{" "}
                            <span className="text-destructive">*</span>
                        </Label>
                        <Textarea
                            id="riwayat-penyakit-sekarang"
                            name="riwayat_penyakit_sekarang"
                            value={pengkajian.riwayatSekarang}
                            onChange={(e) =>
                                onChange((prev) => ({
                                    ...prev,
                                    riwayatSekarang: e.target.value,
                                }))
                            }
                            placeholder="Kronologi keluhan saat ini"
                            className="min-h-20 resize-y text-xs leading-relaxed"
                        />
                    </div>
                </div>

                {/* Baris 2: Riwayat Penyakit Dahulu & Riwayat Penyakit Keluarga */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {/* RIWAYAT PENYAKIT DAHULU */}
                    <section className="space-y-2.5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-foreground">
                                Riwayat Penyakit Dahulu
                            </span>

                            <Dialog
                                open={isAddingRpd}
                                onOpenChange={(open) => {
                                    setIsAddingRpd(open);
                                    if (!open) {
                                        setRpdPenyakit("");
                                        setRpdKeterangan("");
                                    }
                                }}
                            >
                                <DialogTrigger
                                    render={
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className="h-7 gap-1 px-2.5 text-xs font-medium text-primary"
                                        />
                                    }
                                >
                                    <Plus className="size-3.5" />
                                    <span>Tambah</span>
                                </DialogTrigger>

                                <DialogContent className="sm:max-w-sm">
                                    <DialogHeader>
                                        <DialogTitle>
                                            Tambah Riwayat Penyakit Dahulu
                                        </DialogTitle>
                                        <DialogDescription>
                                            Pencatatan riwayat penyakit yang
                                            pernah diderita pasien
                                        </DialogDescription>
                                    </DialogHeader>

                                    <FieldGroup>
                                        <Field>
                                            <Label htmlFor="rpd-penyakit">
                                                Nama Penyakit *
                                            </Label>
                                            <Input
                                                id="rpd-penyakit"
                                                value={rpdPenyakit}
                                                onChange={(e) =>
                                                    setRpdPenyakit(
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Masukkan nama penyakit..."
                                            />
                                        </Field>

                                        <Field>
                                            <Label htmlFor="rpd-keterangan">
                                                Keterangan
                                            </Label>
                                            <Textarea
                                                id="rpd-keterangan"
                                                rows={3}
                                                value={rpdKeterangan}
                                                onChange={(e) =>
                                                    setRpdKeterangan(
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Keterangan tambahan..."
                                            />
                                        </Field>
                                    </FieldGroup>

                                    <DialogFooter>
                                        <DialogClose
                                            render={
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                >
                                                    Batal
                                                </Button>
                                            }
                                        />
                                        <Button
                                            type="button"
                                            disabled={!rpdPenyakit.trim()}
                                            onClick={addRiwayatDahulu}
                                        >
                                            Simpan Riwayat
                                        </Button>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>
                        </div>

                        <div className="overflow-hidden rounded-md border">
                            <Table>
                                <TableHeader className="bg-muted/40">
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead className="h-9 px-3 text-xs font-semibold">
                                            Penyakit
                                        </TableHead>
                                        <TableHead className="h-9 px-3 text-xs font-semibold">
                                            Keterangan
                                        </TableHead>
                                        {pengkajian.riwayatDahulu.length > 0 && (
                                            <TableHead className="h-9 w-10 px-2" />
                                        )}
                                    </TableRow>
                                </TableHeader>

                                <TableBody>
                                    {pengkajian.riwayatDahulu.length === 0 ? (
                                        <TableRow className="hover:bg-transparent">
                                            <TableCell
                                                colSpan={2}
                                                className="h-16 px-3 text-center text-xs text-muted-foreground"
                                            >
                                                Belum ada riwayat penyakit
                                                dahulu
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        pengkajian.riwayatDahulu.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="px-3 py-2 text-xs font-medium">
                                                    {item.penyakit}
                                                </TableCell>
                                                <TableCell className="px-3 py-2 text-xs text-muted-foreground">
                                                    {item.keterangan || "-"}
                                                </TableCell>
                                                <TableCell className="px-2 py-2 text-right">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-xs"
                                                        onClick={() =>
                                                            onChange(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    riwayatDahulu:
                                                                        prev.riwayatDahulu.filter(
                                                                            (
                                                                                r,
                                                                            ) =>
                                                                                r.id !==
                                                                                item.id,
                                                                        ),
                                                                }),
                                                            )
                                                        }
                                                        aria-label={`Hapus riwayat ${item.penyakit}`}
                                                    >
                                                        <Trash2 className="size-3.5 text-destructive" />
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                    </section>

                    {/* RIWAYAT PENYAKIT KELUARGA */}
                    <section className="space-y-2.5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-foreground">
                                Riwayat Penyakit Keluarga
                            </span>

                            <Dialog
                                open={isAddingRpk}
                                onOpenChange={(open) => {
                                    setIsAddingRpk(open);
                                    if (!open) {
                                        setRpkPenyakit("");
                                        setRpkKeterangan("");
                                    }
                                }}
                            >
                                <DialogTrigger
                                    render={
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className="h-7 gap-1 px-2.5 text-xs font-medium text-primary"
                                        />
                                    }
                                >
                                    <Plus className="size-3.5" />
                                    <span>Tambah</span>
                                </DialogTrigger>

                                <DialogContent className="sm:max-w-sm">
                                    <DialogHeader>
                                        <DialogTitle>
                                            Tambah Riwayat Penyakit Keluarga
                                        </DialogTitle>
                                        <DialogDescription>
                                            Pencatatan riwayat penyakit di dalam
                                            keluarga pasien
                                        </DialogDescription>
                                    </DialogHeader>

                                    <FieldGroup>
                                        <Field>
                                            <Label htmlFor="rpk-penyakit">
                                                Nama Penyakit *
                                            </Label>
                                            <Input
                                                id="rpk-penyakit"
                                                value={rpkPenyakit}
                                                onChange={(e) =>
                                                    setRpkPenyakit(
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Masukkan nama penyakit..."
                                            />
                                        </Field>

                                        <Field>
                                            <Label htmlFor="rpk-keterangan">
                                                Keterangan
                                            </Label>
                                            <Textarea
                                                id="rpk-keterangan"
                                                rows={3}
                                                value={rpkKeterangan}
                                                onChange={(e) =>
                                                    setRpkKeterangan(
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Mis. Ayah / Ibu kandung, keterangan tambahan..."
                                            />
                                        </Field>
                                    </FieldGroup>

                                    <DialogFooter>
                                        <DialogClose
                                            render={
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                >
                                                    Batal
                                                </Button>
                                            }
                                        />
                                        <Button
                                            type="button"
                                            disabled={!rpkPenyakit.trim()}
                                            onClick={addRiwayatKeluarga}
                                        >
                                            Simpan Riwayat
                                        </Button>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>
                        </div>

                        <div className="overflow-hidden rounded-md border">
                            <Table>
                                <TableHeader className="bg-muted/40">
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead className="h-9 px-3 text-xs font-semibold">
                                            Penyakit
                                        </TableHead>
                                        <TableHead className="h-9 px-3 text-xs font-semibold">
                                            Keterangan
                                        </TableHead>
                                        {pengkajian.riwayatKeluarga.length > 0 && (
                                            <TableHead className="h-9 w-10 px-2" />
                                        )}
                                    </TableRow>
                                </TableHeader>

                                <TableBody>
                                    {pengkajian.riwayatKeluarga.length === 0 ? (
                                        <TableRow className="hover:bg-transparent">
                                            <TableCell
                                                colSpan={2}
                                                className="h-16 px-3 text-center text-xs text-muted-foreground"
                                            >
                                                Belum ada riwayat penyakit
                                                keluarga
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        pengkajian.riwayatKeluarga.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="px-3 py-2 text-xs font-medium">
                                                    {item.penyakit}
                                                </TableCell>
                                                <TableCell className="px-3 py-2 text-xs text-muted-foreground">
                                                    {item.keterangan || "-"}
                                                </TableCell>
                                                <TableCell className="px-2 py-2 text-right">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-xs"
                                                        onClick={() =>
                                                            onChange(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    riwayatKeluarga:
                                                                        prev.riwayatKeluarga.filter(
                                                                            (
                                                                                r,
                                                                            ) =>
                                                                                r.id !==
                                                                                item.id,
                                                                        ),
                                                                }),
                                                            )
                                                        }
                                                        aria-label={`Hapus riwayat keluarga ${item.penyakit}`}
                                                    >
                                                        <Trash2 className="size-3.5 text-destructive" />
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                    </section>
                </div>

                {/* Baris 3: Riwayat Alergi Obat & Makanan & Informasi lain */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {/* RIWAYAT ALERGI */}
                    <section className="space-y-2.5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-foreground">
                                Riwayat Alergi Obat &amp; Makanan
                            </span>

                            <Dialog
                                open={isAddingAlergi}
                                onOpenChange={(open) => {
                                    setIsAddingAlergi(open);
                                    if (!open) {
                                        setAlergiJenis("Obat");
                                        setAlergiReaksiDraft("");
                                        setAlergiReaksi("");
                                        setAlergiKeterangan("");
                                    }
                                }}
                            >
                                <DialogTrigger
                                    render={
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="xs"
                                            className="h-7 gap-1 px-2.5 text-xs font-medium text-primary"
                                        />
                                    }
                                >
                                    <Plus className="size-3.5" />
                                    <span>Tambah</span>
                                </DialogTrigger>

                                <DialogContent className="sm:max-w-sm">
                                    <DialogHeader>
                                        <DialogTitle>
                                            Tambah Alergi Pasien
                                        </DialogTitle>
                                        <DialogDescription>
                                            Pencatatan riwayat pemicu &amp;
                                            alergi obat/non-obat
                                        </DialogDescription>
                                    </DialogHeader>

                                    <FieldGroup>
                                        <Field>
                                            <Label htmlFor="alergi-jenis">
                                                Jenis Alergi *
                                            </Label>

                                            <Select
                                                value={alergiJenis}
                                                onValueChange={(value) => {
                                                    if (
                                                        value === "Obat" ||
                                                        value === "Makanan" ||
                                                        value === "Lainnya"
                                                    ) {
                                                        setAlergiJenis(value);
                                                    }
                                                }}
                                            >
                                                <SelectTrigger id="alergi-jenis">
                                                    <SelectValue placeholder="Pilih jenis alergi" />
                                                </SelectTrigger>

                                                <SelectContent>
                                                    <SelectItem value="Obat">
                                                        Obat
                                                    </SelectItem>
                                                    <SelectItem value="Makanan">
                                                        Makanan
                                                    </SelectItem>
                                                    <SelectItem value="Lainnya">
                                                        Lainnya
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </Field>

                                        <Field>
                                            <Label htmlFor="alergi-pemicu">
                                                {alergiJenis === "Obat"
                                                    ? "Pilih Obat / Vaksin"
                                                    : `Nama Pemicu (${alergiJenis})`}
                                            </Label>

                                            <Input
                                                id="alergi-pemicu"
                                                value={alergiReaksiDraft}
                                                onChange={(e) =>
                                                    setAlergiReaksiDraft(
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Masukkan nama pemicu alergi..."
                                            />
                                        </Field>

                                        <Field>
                                            <Label htmlFor="alergi-reaksi">
                                                Reaksi Alergi / Catatan Efek
                                                Klinis *
                                            </Label>

                                            <Textarea
                                                id="alergi-reaksi"
                                                rows={3}
                                                value={alergiReaksi}
                                                onChange={(e) =>
                                                    setAlergiReaksi(
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Mis. Timbul ruam kemerahan dan gatal"
                                            />
                                        </Field>

                                        <Field>
                                            <Label htmlFor="alergi-keterangan">
                                                Keterangan Tambahan
                                            </Label>

                                            <Textarea
                                                id="alergi-keterangan"
                                                rows={3}
                                                value={alergiKeterangan}
                                                onChange={(e) =>
                                                    setAlergiKeterangan(e.target.value)
                                                }
                                                placeholder="Keterangan tambahan..."
                                            />
                                        </Field>
                                    </FieldGroup>

                                    <DialogFooter>
                                        <DialogClose
                                            render={
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                >
                                                    Batal
                                                </Button>
                                            }
                                        />
                                        <Button
                                            type="button"
                                            disabled={!alergiReaksiDraft.trim()}
                                            onClick={addAlergi}
                                        >
                                            Simpan Alergi
                                        </Button>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>
                        </div>

                        <div className="overflow-hidden rounded-md border">
                            <Table>
                                <TableHeader className="bg-muted/40">
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead className="h-9 px-3 text-xs font-semibold">
                                            Alergi
                                        </TableHead>
                                        <TableHead className="h-9 px-3 text-xs font-semibold">
                                            Pemicu
                                        </TableHead>
                                        <TableHead className="h-9 px-3 text-xs font-semibold">
                                            Keterangan
                                        </TableHead>
                                        {pengkajian.alergi.length > 0 && (
                                            <TableHead className="h-9 w-10 px-2" />
                                        )}
                                    </TableRow>
                                </TableHeader>

                                <TableBody>
                                    {pengkajian.alergi.length === 0 ? (
                                        <TableRow className="hover:bg-transparent">
                                            <TableCell
                                                colSpan={4}
                                                className="h-16 px-3 text-center text-xs text-muted-foreground"
                                            >
                                                Tidak ada riwayat alergi obat
                                                &amp; makanan
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        pengkajian.alergi.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="px-3 py-2 text-xs font-medium">
                                                    {item.jenisAlergi || "-"}
                                                </TableCell>
                                                <TableCell className="px-3 py-2 text-xs">
                                                    {item.pemicu || "-"}
                                                </TableCell>
                                                <TableCell className="px-3 py-2 text-xs">
                                                    {item.reaksi || "-"}:{" "}
                                                    <span className="opacity-60">
                                                        {item.keterangan}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="px-2 py-2 text-right">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-xs"
                                                        onClick={() =>
                                                            onChange(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    alergi:
                                                                        prev.alergi.filter(
                                                                            (
                                                                                r,
                                                                            ) =>
                                                                                r.id !==
                                                                                item.id,
                                                                        ),
                                                                }),
                                                            )
                                                        }
                                                        aria-label={`Hapus alergi ${item.jenisAlergi}`}
                                                    >
                                                        <Trash2 className="size-3.5 text-destructive" />
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                    </section>

                    <div className="space-y-2.5">
                        <Label
                            htmlFor="informasi-lain"
                            className="text-xs font-semibold text-foreground"
                        >
                            Informasi Lain
                        </Label>

                        <Textarea
                            id="informasi-lain"
                            name="informasi_lain"
                            rows={3}
                            value={pengkajian.informasiLain}
                            onChange={(e) =>
                                onChange((prev) => ({
                                    ...prev,
                                    informasiLain: e.target.value,
                                }))
                            }
                            placeholder="Tuliskan informasi lain..."
                            className="min-h-20 resize-y text-xs leading-relaxed"
                        />
                    </div>
                </div>

                {/* Baris 4: Alat bantu & Cacat tubuh dan status fungsional (ADL) */}
                <div className="grid grid-cols-1 divide-y md:grid-cols-2 md:divide-x md:divide-y-0">
                    <div className="space-y-2">
                        <span className="block text-xs font-semibold text-foreground">
                            Alat bantu
                        </span>
                        <div className="flex flex-wrap items-center gap-1.5">
                            {(["Tidak", "Tongkat", "Kursi Roda"] as const).map(
                                (item) => {
                                    const isActive =
                                        pengkajian.alatBantu === item;
                                    return (
                                        <button
                                            key={item}
                                            type="button"
                                            onClick={() =>
                                                onChange((prev) => ({
                                                    ...prev,
                                                    alatBantu: item,
                                                }))
                                            }
                                            className={`cursor-pointer rounded-md border px-3 py-1 text-xs font-medium transition-colors ${
                                                isActive
                                                    ? "border-emerald-700 bg-emerald-700 text-white"
                                                    : "border-border bg-background text-foreground hover:bg-muted/50"
                                            }`}
                                        >
                                            {item}
                                        </button>
                                    );
                                },
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-start justify-between gap-2 p-3.5">
                        <div className="min-w-0 flex-1 space-y-2">
                            <span className="block text-xs font-semibold text-foreground">
                                Cacat tubuh dan status fungsional (ADL)
                            </span>
                            <div className="flex flex-wrap items-center gap-1.5">
                                {(["Tidak", "Ada"] as const).map((status) => {
                                    const isActive =
                                        pengkajian.cacatAdl === status;
                                    return (
                                        <button
                                            key={status}
                                            type="button"
                                            onClick={() =>
                                                onChange((prev) => ({
                                                    ...prev,
                                                    cacatAdl: status,
                                                }))
                                            }
                                            className={`cursor-pointer rounded-md border px-2.5 py-1 text-xs font-medium transition-colors ${
                                                isActive
                                                    ? "border-emerald-700 bg-emerald-700 text-white"
                                                    : "border-border bg-background text-foreground hover:bg-muted/50"
                                            }`}
                                        >
                                            {status}
                                        </button>
                                    );
                                })}
                                {pengkajian.cacatAdl === "Ada" && (
                                    <Input
                                        aria-label="Keterangan kondisi atau ADL"
                                        value={pengkajian.cacatAdlKeterangan}
                                        onChange={(e) =>
                                            onChange((prev) => ({
                                                ...prev,
                                                cacatAdlKeterangan:
                                                    e.target.value,
                                            }))
                                        }
                                        placeholder="Keterangan kondisi atau ADL"
                                        className="h-7 min-w-44 flex-1 text-xs"
                                    />
                                )}
                            </div>
                        </div>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="h-7 shrink-0 border-emerald-600 px-3 text-xs font-medium text-emerald-700 hover:bg-emerald-50"
                        >
                            Isi ADL
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}
