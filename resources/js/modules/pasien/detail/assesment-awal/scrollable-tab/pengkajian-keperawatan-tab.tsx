import { router, usePage } from "@inertiajs/react";
import {
    ClipboardCheck,
    Download,
    Hand,
    HeartPulse,
    Plus,
    Save,
    Trash2,
    Users,
} from "lucide-react";
import { useEffect, useState } from "react";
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
import { Tabs, TabsList, TabsTrigger } from "~/components/ui/tabs";
import { Textarea } from "~/components/ui/textarea";
import { toast } from "~/components/ui/toast";
import type {
    AlergiJenis,
    PengkajianKeperawatanLatestResponse,
    PengkajianKeperawatanResponse,
    PengkajianKeperawatanState,
} from "./types";

type PengkajianKeperawatanSectionProps = {
    pasienId: string;
    medisId: string;
    drId?: string;
    registerGetter?: (getter: () => PengkajianKeperawatanState) => void;
};

const INITIAL_PENGKAJIAN: PengkajianKeperawatanState = {
    keluhanUtama: "",
    riwayatSekarang: "",
    rpdList: [],
    isAddingRpd: false,
    rpdPenyakit: "",
    rpdKeterangan: "",
    rpkList: [],
    isAddingRpk: false,
    rpkPenyakit: "",
    rpkKeterangan: "",
    alergiList: [],
    isAddingAlergi: false,
    alergiJenis: "Obat",
    alergiNama: "",
    alergiPemicu: "",
    alergiKet: "",
    informasiLain: "",
    metodeAnamnesa: "Auto Anamnesa",
    sumberAnamnesa: "",
    alatBantu: "Tidak",
    cacatAdl: "Tidak",
    cacatAdlKeterangan: "",
};

const METODE_TAB_VALUES = {
    Autoanamnesis: "Auto Anamnesa",
    Alloanamnesis: "Allo Anamnesa",
} as const;

function generateId(): string {
    if (
        typeof crypto !== "undefined" &&
        typeof crypto.randomUUID === "function"
    ) {
        return crypto.randomUUID();
    }

    return `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

function parseAlergiText(
    raw?: string | null,
): PengkajianKeperawatanState["alergiList"] {
    const trimmed = (raw ?? "").trim().replace(/^Alergi\s*:\s*/i, "");
    if (!trimmed) return [];

    return trimmed
        .split(";")
        .map((part) => part.trim())
        .filter(Boolean)
        .map((part, idx) => {
            const [firstPart = "", reaksi = "", ...rest] = part
                .split(" - ")
                .map((s) => s.trim());

            const jenisMatch = firstPart.match(
                /^(Obat|Makanan|Lainnya)\s*:\s*(.*)$/i,
            );
            const rawJenis = jenisMatch?.[1];
            const jenis: AlergiJenis | undefined = rawJenis
                ? ((rawJenis.charAt(0).toUpperCase() +
                      rawJenis.slice(1).toLowerCase()) as AlergiJenis)
                : undefined;

            const namaPemicu = jenisMatch ? jenisMatch[2].trim() : firstPart;

            const keteranganTambahan = rest.join(" - ").trim();

            return {
                id: `db-alergi-${idx + 1}`,
                jenisAlergi: jenis ?? "Lainnya",
                pemicu: namaPemicu, // Nama pemicu alergi (mis. "Pemicu Sample")
                reaksi: reaksi, // Reaksi alergi (mis. "Reaksi Sample")
                keterangan: keteranganTambahan, // Keterangan tambahan (mis. "Tambahan Sample")
            };
        });
}

export function PengkajianKeperawatanSection({
    pasienId,
    medisId,
    drId = "",
    registerGetter,
}: PengkajianKeperawatanSectionProps) {
    const { props } = usePage<{
        pengkajianKeperawatan?: PengkajianKeperawatanResponse | null;
        banner?: { visit?: { dr_id?: string } } | null;
    }>();

    const data = props.pengkajianKeperawatan;
    const effectiveDrId = (drId || props.banner?.visit?.dr_id || "").trim();
    const [isFetching, setIsFetching] = useState(false);
    const [isPullingLatest, setIsPullingLatest] = useState(false);
    const [pengkajian, setPengkajian] =
        useState<PengkajianKeperawatanState>(INITIAL_PENGKAJIAN);

console.log({ drId, bannerDrId: props.banner?.visit?.dr_id, effectiveDrId });

    useEffect(() => {
        registerGetter?.(() => pengkajian);
    }, [pengkajian, registerGetter]);

    const refetch = () => {
        router.reload({
            only: ["pengkajianKeperawatan"],
            onStart: () => {
                setIsFetching(true);
                setIsPullingLatest(true);
            },
            onFinish: () => {
                setIsFetching(false);
                setIsPullingLatest(false);
            },
        });
    };

    useEffect(() => {
        if (!data) return;

        setPengkajian((prev) => ({
            ...prev,
            keluhanUtama: data.keluhan_utama ?? "",
            riwayatSekarang: data.rps ?? "",
            rpdList: data.rpd_list ?? [],
            rpkList: data.rpk_list ?? [],
            alergiList: parseAlergiText(data.alergi),
            informasiLain: data.informasi_lain ?? "",
            metodeAnamnesa: data.metode_anamnesa ?? prev.metodeAnamnesa,
            sumberAnamnesa: data.sumber_anamnesa ?? "",
            alatBantu: data.alat_bantu ?? prev.alatBantu,
            cacatAdl: data.cacat_adl ?? prev.cacatAdl,
            cacatAdlKeterangan: data.cacat_adl_keterangan ?? "",
        }));
    }, [data]);
function handleTarikSubjektifTerakhir() {
        if (!pasienId || !medisId) return;

        if (!effectiveDrId) {
            toast.add({
                type: "error",
                description:
                    "Parameter dr_id belum tersedia untuk menarik subjektif terakhir.",
            });

            return;
        }

        router.reload({
            data: {
                dr_id: effectiveDrId,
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

                setPengkajian((prev) => ({
                    ...prev,
                    keluhanUtama: latest.keluhan_utama || prev.keluhanUtama,
                    riwayatSekarang: latest.rps || prev.riwayatSekarang,
                    rpdList: latest.rpd_list?.length
                        ? latest.rpd_list
                        : prev.rpdList,
                    rpkList: latest.rpk_list?.length
                        ? latest.rpk_list
                        : prev.rpkList,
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

    function handleSimpanRpd() {
        if (!pengkajian.rpdPenyakit.trim()) return;

        setPengkajian((prev) => ({
            ...prev,
            rpdList: [
                ...prev.rpdList,
                {
                    id: generateId(),
                    penyakit: prev.rpdPenyakit.trim(),
                    keterangan: prev.rpdKeterangan.trim() || "-",
                },
            ],
            rpdPenyakit: "",
            rpdKeterangan: "",
            isAddingRpd: false,
        }));
    }

    function handleSimpanRpk() {
        if (!pengkajian.rpkPenyakit.trim()) return;

        setPengkajian((prev) => ({
            ...prev,
            rpkList: [
                ...prev.rpkList,
                {
                    id: generateId(),
                    penyakit: prev.rpkPenyakit.trim(),
                    keterangan: prev.rpkKeterangan.trim() || "-",
                },
            ],
            rpkPenyakit: "",
            rpkKeterangan: "",
            isAddingRpk: false,
        }));
    }

    function handleSimpanAlergi() {
        if (!pengkajian.alergiNama.trim()) return;

        setPengkajian((prev) => ({
            ...prev,
            alergiList: [
                ...prev.alergiList,
                {
                    id: generateId(),
                    jenisAlergi: prev.alergiJenis,
                    pemicu: prev.alergiNama.trim(),
                    reaksi: prev.alergiPemicu.trim(),
                    keterangan: prev.alergiKet.trim(),
                },
            ],
            alergiJenis: "Obat",
            alergiNama: "",
            alergiPemicu: "",
            alergiKet: "",
            isAddingAlergi: false,
        }));
    }

    const metodeTabValue =
        Object.entries(METODE_TAB_VALUES).find(
            ([, value]) => value === pengkajian.metodeAnamnesa,
        )?.[0] ?? "Autoanamnesis";

    return (
        <Card className="gap-0 py-0 shadow-none">
            <CardHeader className="flex flex-wrap items-center justify-between gap-2.5 px-3.5 py-2.5">
                <div className="flex items-center gap-2">
                    <ClipboardCheck className="size-4 shrink-0 text-muted-foreground" />
                    <CardTitle className="text-sm font-medium">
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
                            setPengkajian((prev) => ({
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
                                setPengkajian((prev) => ({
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
                        disabled={isFetching || isPullingLatest || !effectiveDrId}
                        onClick={handleTarikSubjektifTerakhir}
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
                                setPengkajian((prev) => ({
                                    ...prev,
                                    keluhanUtama: e.target.value,
                                }))
                            }
                            placeholder={
                                isFetching
                                    ? "Memuat keluhan utama..."
                                    : "Keluhan utama pasien"
                            }
                            className="min-h-20 resize-y text-xs leading-relaxed shadow-none"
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
                                setPengkajian((prev) => ({
                                    ...prev,
                                    riwayatSekarang: e.target.value,
                                }))
                            }
                            placeholder="Kronologi keluhan saat ini"
                            className="min-h-20 resize-y text-xs leading-relaxed shadow-none"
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

                            <div className="flex items-center gap-3">
                                {/* <button
                                    type="button"
                                    onClick={() => void refetch()}
                                    className="inline-flex items-center gap-1 text-xs font-medium text-warning hover:underline"
                                >
                                    <Download className="size-3.5" />
                                    Tarik data
                                </button> */}

                                <Dialog
                                    open={pengkajian.isAddingRpd}
                                    onOpenChange={(open) => {
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            isAddingRpd: open,
                                            ...(!open && {
                                                rpdPenyakit: "",
                                                rpdKeterangan: "",
                                            }),
                                        }));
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

                                    <DialogContent className="max-w-lg gap-0 overflow-hidden p-0 text-xs shadow-none">
                                        <DialogHeader className="flex flex-row items-center gap-3 space-y-0 bg-primary px-4 py-3.5 text-left text-primary-foreground">
                                            <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-foreground/15 text-primary-foreground">
                                                <HeartPulse className="size-4" />
                                            </div>

                                            <div className="space-y-0.5">
                                                <DialogTitle className="text-sm font-semibold text-primary-foreground">
                                                    Tambah Riwayat Penyakit
                                                    Dahulu
                                                </DialogTitle>

                                                <DialogDescription className="text-[11px] text-primary-foreground/80">
                                                    Pencatatan riwayat penyakit
                                                    yang pernah diderita pasien
                                                </DialogDescription>
                                            </div>
                                        </DialogHeader>

                                        <div className="space-y-3 p-4">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpd-penyakit">
                                                    Nama Penyakit *
                                                </Label>

                                                <Input
                                                    id="rpd-penyakit"
                                                    value={
                                                        pengkajian.rpdPenyakit
                                                    }
                                                    onChange={(e) =>
                                                        setPengkajian(
                                                            (prev) => ({
                                                                ...prev,
                                                                rpdPenyakit:
                                                                    e.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    placeholder="Masukkan nama penyakit..."
                                                    className="h-8 text-xs"
                                                />
                                            </div>

                                            <Separator />

                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpd-keterangan">
                                                    Keterangan
                                                </Label>

                                                <Textarea
                                                    id="rpd-keterangan"
                                                    rows={3}
                                                    value={
                                                        pengkajian.rpdKeterangan
                                                    }
                                                    onChange={(e) =>
                                                        setPengkajian(
                                                            (prev) => ({
                                                                ...prev,
                                                                rpdKeterangan:
                                                                    e.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    placeholder="Keterangan tambahan..."
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>
                                        </div>

                                        <DialogFooter className="border-t px-4 py-3 sm:justify-end">
                                            <DialogClose
                                                render={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="xs"
                                                        className="h-8 px-3 text-xs"
                                                    />
                                                }
                                            >
                                                Batal
                                            </DialogClose>

                                            <Button
                                                type="button"
                                                size="xs"
                                                disabled={
                                                    !pengkajian.rpdPenyakit.trim()
                                                }
                                                onClick={handleSimpanRpd}
                                                className="h-8 gap-1.5 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                            >
                                                <Save className="size-3.5" />
                                                Simpan Riwayat
                                            </Button>
                                        </DialogFooter>
                                    </DialogContent>
                                </Dialog>
                            </div>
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
                                        {pengkajian.rpdList.length > 0 && (
                                            <TableHead className="h-9 w-10 px-2" />
                                        )}
                                    </TableRow>
                                </TableHeader>

                                <TableBody>
                                    {pengkajian.rpdList.length === 0 ? (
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
                                        pengkajian.rpdList.map((item) => (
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
                                                            setPengkajian(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    rpdList:
                                                                        prev.rpdList.filter(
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

                            <div className="flex items-center gap-3">
                                {/* <button
                                    type="button"
                                    onClick={() => void refetch()}
                                    className="inline-flex items-center gap-1 text-xs font-medium text-warning hover:underline"
                                >
                                    <Download className="size-3.5" />
                                    Tarik data
                                </button> */}

                                <Dialog
                                    open={pengkajian.isAddingRpk}
                                    onOpenChange={(open) => {
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            isAddingRpk: open,
                                            ...(!open && {
                                                rpkPenyakit: "",
                                                rpkKeterangan: "",
                                            }),
                                        }));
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

                                    <DialogContent className="max-w-lg gap-0 overflow-hidden p-0 text-xs shadow-none">
                                        <DialogHeader className="flex flex-row items-center gap-3 space-y-0 bg-primary px-4 py-3.5 text-left text-primary-foreground">
                                            <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-foreground/15 text-primary-foreground">
                                                <Users className="size-4" />
                                            </div>

                                            <div className="space-y-0.5">
                                                <DialogTitle className="text-sm font-semibold text-primary-foreground">
                                                    Tambah Riwayat Penyakit
                                                    Keluarga
                                                </DialogTitle>

                                                <DialogDescription className="text-[11px] text-primary-foreground/80">
                                                    Pencatatan riwayat penyakit
                                                    di dalam keluarga pasien
                                                </DialogDescription>
                                            </div>
                                        </DialogHeader>

                                        <div className="space-y-3 p-4">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpk-penyakit">
                                                    Nama Penyakit *
                                                </Label>

                                                <Input
                                                    id="rpk-penyakit"
                                                    value={
                                                        pengkajian.rpkPenyakit
                                                    }
                                                    onChange={(e) =>
                                                        setPengkajian(
                                                            (prev) => ({
                                                                ...prev,
                                                                rpkPenyakit:
                                                                    e.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    placeholder="Masukkan nama penyakit..."
                                                    className="h-8 text-xs"
                                                />
                                            </div>

                                            <Separator />

                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpk-keterangan">
                                                    Keterangan
                                                </Label>

                                                <Textarea
                                                    id="rpk-keterangan"
                                                    rows={3}
                                                    value={
                                                        pengkajian.rpkKeterangan
                                                    }
                                                    onChange={(e) =>
                                                        setPengkajian(
                                                            (prev) => ({
                                                                ...prev,
                                                                rpkKeterangan:
                                                                    e.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    placeholder="Mis. Ayah / Ibu kandung, keterangan tambahan..."
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>
                                        </div>

                                        <DialogFooter className="border-t px-4 py-3 sm:justify-end">
                                            <DialogClose
                                                render={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="xs"
                                                        className="h-8 px-3 text-xs"
                                                    />
                                                }
                                            >
                                                Batal
                                            </DialogClose>

                                            <Button
                                                type="button"
                                                size="xs"
                                                disabled={
                                                    !pengkajian.rpkPenyakit.trim()
                                                }
                                                onClick={handleSimpanRpk}
                                                className="h-8 gap-1.5 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                            >
                                                <Save className="size-3.5" />
                                                Simpan Riwayat
                                            </Button>
                                        </DialogFooter>
                                    </DialogContent>
                                </Dialog>
                            </div>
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
                                        {pengkajian.rpkList.length > 0 && (
                                            <TableHead className="h-9 w-10 px-2" />
                                        )}
                                    </TableRow>
                                </TableHeader>

                                <TableBody>
                                    {pengkajian.rpkList.length === 0 ? (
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
                                        pengkajian.rpkList.map((item) => (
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
                                                            setPengkajian(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    rpkList:
                                                                        prev.rpkList.filter(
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

                            <div className="flex items-center gap-3">
                                {/* <button
                                    type="button"
                                    onClick={() => void refetch()}
                                    className="inline-flex items-center gap-1 text-xs font-medium text-warning hover:underline"
                                >
                                    <Download className="size-3.5" />
                                    Tarik data
                                </button> */}

                                <Dialog
                                    open={pengkajian.isAddingAlergi}
                                    onOpenChange={(open) => {
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            isAddingAlergi: open,
                                            ...(!open && {
                                                alergiJenis: "Obat",
                                                alergiNama: "",
                                                alergiPemicu: "",
                                                alergiKet: "",
                                            }),
                                        }));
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

                                    <DialogContent className="max-w-lg gap-0 overflow-hidden p-0 text-xs shadow-none">
                                        <DialogHeader className="flex flex-row items-center gap-3 space-y-0 bg-primary px-4 py-3.5 text-left text-primary-foreground">
                                            <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-foreground/15 text-primary-foreground">
                                                <Hand className="size-4" />
                                            </div>

                                            <div className="space-y-0.5">
                                                <DialogTitle className="text-sm font-semibold text-primary-foreground">
                                                    Tambah Alergi Pasien
                                                </DialogTitle>

                                                <DialogDescription className="text-[11px] text-primary-foreground/80">
                                                    Pencatatan riwayat pemicu
                                                    &amp; alergi obat/non-obat
                                                </DialogDescription>
                                            </div>
                                        </DialogHeader>

                                        <div className="space-y-3 p-4">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-jenis">
                                                    Jenis Alergi *
                                                </Label>

                                                <Select
                                                    value={
                                                        pengkajian.alergiJenis ??
                                                        "Obat"
                                                    }
                                                    onValueChange={(value) => {
                                                        if (
                                                            value === "Obat" ||
                                                            value ===
                                                                "Makanan" ||
                                                            value === "Lainnya"
                                                        ) {
                                                            setPengkajian(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    alergiJenis:
                                                                        value,
                                                                }),
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <SelectTrigger
                                                        id="alergi-jenis"
                                                        className="h-8 w-full text-xs"
                                                    >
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
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-pemicu">
                                                    {(pengkajian.alergiJenis ??
                                                        "Obat") === "Obat"
                                                        ? "Pilih Obat / Vaksin"
                                                        : `Nama Pemicu (${pengkajian.alergiJenis ?? "Obat"})`}
                                                </Label>

                                                <Input
                                                    id="alergi-pemicu"
                                                    value={
                                                        pengkajian.alergiNama
                                                    }
                                                    onChange={(e) =>
                                                        setPengkajian(
                                                            (prev) => ({
                                                                ...prev,
                                                                alergiNama:
                                                                    e.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    placeholder="Masukkan nama pemicu alergi..."
                                                    className="h-8 text-xs"
                                                />
                                            </div>

                                            <Separator />

                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-reaksi">
                                                    Reaksi Alergi / Catatan Efek
                                                    Klinis *
                                                </Label>

                                                <Textarea
                                                    id="alergi-reaksi"
                                                    rows={3}
                                                    value={
                                                        pengkajian.alergiPemicu
                                                    }
                                                    onChange={(e) =>
                                                        setPengkajian(
                                                            (prev) => ({
                                                                ...prev,
                                                                alergiPemicu:
                                                                    e.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    placeholder="Mis. Timbul ruam kemerahan dan gatal"
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-keterangan">
                                                    Keterangan Tambahan
                                                </Label>

                                                <Textarea
                                                    id="alergi-keterangan"
                                                    rows={3}
                                                    value={pengkajian.alergiKet}
                                                    onChange={(e) =>
                                                        setPengkajian(
                                                            (prev) => ({
                                                                ...prev,
                                                                alergiKet:
                                                                    e.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    placeholder="Keterangan tambahan..."
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>
                                        </div>

                                        <DialogFooter className="border-t px-4 py-3 sm:justify-end">
                                            <DialogClose
                                                render={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="xs"
                                                        className="h-8 px-3 text-xs"
                                                    />
                                                }
                                            >
                                                Batal
                                            </DialogClose>

                                            <Button
                                                type="button"
                                                size="xs"
                                                disabled={
                                                    !pengkajian.alergiNama.trim()
                                                }
                                                onClick={handleSimpanAlergi}
                                                className="h-8 gap-1.5 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                            >
                                                <Save className="size-3.5" />
                                                Simpan Alergi
                                            </Button>
                                        </DialogFooter>
                                    </DialogContent>
                                </Dialog>
                            </div>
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
                                        {pengkajian.alergiList.length > 0 && (
                                            <TableHead className="h-9 w-10 px-2" />
                                        )}
                                    </TableRow>
                                </TableHeader>

                                <TableBody>
                                    {pengkajian.alergiList.length === 0 ? (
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
                                        pengkajian.alergiList.map((item) => (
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
                                                            setPengkajian(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    alergiList:
                                                                        prev.alergiList.filter(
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
                                setPengkajian((prev) => ({
                                    ...prev,
                                    informasiLain: e.target.value,
                                }))
                            }
                            placeholder="Tuliskan informasi lain..."
                            className="min-h-20 resize-y text-xs leading-relaxed shadow-none"
                        />
                    </div>
                </div>

                {/* Baris 4: Alat bantu & Cacat tubuh dan status fungsional (ADL) */}
                <div className="grid grid-cols-1 divide-y md:grid-cols-2 md:divide-x md:divide-y-0">
                    <div className="space-y-2 p-3.5">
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
                                                setPengkajian((prev) => ({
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
                                                setPengkajian((prev) => ({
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
                                            setPengkajian((prev) => ({
                                                ...prev,
                                                cacatAdlKeterangan:
                                                    e.target.value,
                                            }))
                                        }
                                        placeholder="Keterangan kondisi atau ADL"
                                        className="h-7 min-w-44 flex-1 text-xs shadow-none"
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
