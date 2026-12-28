import { router, usePage } from "@inertiajs/react";
import { ClipboardCheck, Download, Plus, Trash2, X } from "lucide-react";
import { useEffect, useState } from "react";
import { Button } from "~/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "~/components/ui/card";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import { Tabs, TabsList, TabsTrigger } from "~/components/ui/tabs";
import { Textarea } from "~/components/ui/textarea";
import { toast } from "~/components/ui/toast";
import type {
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
    const trimmed = (raw ?? "").trim();
    if (!trimmed) return [];

    return trimmed
        .split(";")
        .map((part) => part.trim())
        .filter(Boolean)
        .map((part, idx) => {
            const [alergiInfo = "", pemicu = "", ...rest] = part
                .split(" - ")
                .map((s) => s.trim());

            return {
                id: `db-alergi-${idx + 1}`,
                alergiInfo,
                pemicu,
                keterangan: rest.join(" - "),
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
    }>();
    const data = props.pengkajianKeperawatan;
    const [isFetching, setIsFetching] = useState(false);
    const [pengkajian, setPengkajian] =
        useState<PengkajianKeperawatanState>(INITIAL_PENGKAJIAN);

    useEffect(() => {
        registerGetter?.(() => pengkajian);
    }, [pengkajian, registerGetter]);

    const refetch = () => {
        router.reload({
            only: ["pengkajianKeperawatan"],
            onStart: () => setIsFetching(true),
            onFinish: () => setIsFetching(false),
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

        if (!drId.trim()) {
            toast.add({
                type: "error",
                description:
                    "Parameter dr_id belum tersedia untuk menarik subjektif terakhir.",
            });

            return;
        }

        router.reload({
            data: {
                latest_dr_id: drId,
                exclude_medis_id: medisId,
            },
            only: ["latestSubjektif"],
            onStart: () => setIsFetching(true),
            onFinish: () => setIsFetching(false),
            onSuccess: (page) => {
                const latest = (
                    page.props as {
                        latestSubjektif?: PengkajianKeperawatanLatestResponse | null;
                    }
                ).latestSubjektif;
                if (!latest) return;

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
                    alergiInfo: prev.alergiNama.trim(),
                    pemicu: prev.alergiPemicu.trim(),
                    keterangan: prev.alergiKet.trim(),
                },
            ],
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
            <CardHeader className="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5">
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
                        disabled={isFetching || !drId.trim()}
                        onClick={() => void handleTarikSubjektifTerakhir()}
                        className="h-7 shrink-0 border-primary px-2.5 text-xs font-medium text-primary"
                    >
                        {isFetching ? "Memuat..." : "Subjektif terakhir"}
                    </Button>
                </div>
            </CardHeader>

            <CardContent className="divide-y p-0">
                {/* Baris 1: Keluhan utama & Riwayat penyakit sekarang */}
                <div className="grid grid-cols-1 divide-y md:grid-cols-2 md:divide-x md:divide-y-0">
                    <div className="space-y-2 p-3.5">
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
                            className="min-h-20 resize-y text-xs shadow-none"
                        />
                    </div>

                    <div className="space-y-2 p-3.5">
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
                            className="min-h-20 resize-y text-xs shadow-none"
                        />
                    </div>
                </div>

                {/* Baris 2: Riwayat Penyakit Dahulu & Riwayat Penyakit Keluarga */}
                <div className="grid grid-cols-1 divide-y md:grid-cols-2 md:divide-x md:divide-y-0">
                    <div className="space-y-2.5 p-3.5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-foreground">
                                Riwayat Penyakit Dahulu
                            </span>
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => void refetch()}
                                    className="inline-flex items-center gap-1 text-xs font-medium text-warning hover:underline"
                                >
                                    <Download className="size-3.5" />
                                    Tarik data
                                </button>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            isAddingRpd: true,
                                        }))
                                    }
                                    className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                >
                                    <Plus className="size-3.5" />
                                    Tambah
                                </button>
                            </div>
                        </div>

                        {pengkajian.isAddingRpd && (
                            <div className="grid grid-cols-1 gap-2 rounded-md border p-2.5 sm:grid-cols-[1fr_1fr_auto_auto]">
                                <Input
                                    aria-label="Nama penyakit dahulu"
                                    value={pengkajian.rpdPenyakit}
                                    onChange={(e) =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            rpdPenyakit: e.target.value,
                                        }))
                                    }
                                    placeholder="Nama penyakit"
                                    className="h-8 text-xs"
                                />
                                <Input
                                    aria-label="Keterangan penyakit dahulu"
                                    value={pengkajian.rpdKeterangan}
                                    onChange={(e) =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            rpdKeterangan: e.target.value,
                                        }))
                                    }
                                    placeholder="Keterangan"
                                    className="h-8 text-xs"
                                />
                                <div className="flex items-center gap-1.5">
                                    <Button
                                        type="button"
                                        size="xs"
                                        onClick={handleSimpanRpd}
                                        className="h-8 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                    >
                                        Simpan
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon-xs"
                                        onClick={() =>
                                            setPengkajian((prev) => ({
                                                ...prev,
                                                isAddingRpd: false,
                                            }))
                                        }
                                        aria-label="Tutup form RPD"
                                        className="size-8 shrink-0"
                                    >
                                        <X className="size-3.5" />
                                    </Button>
                                </div>
                            </div>
                        )}

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-[11px] font-medium text-muted-foreground">
                                        <th className="w-1/2 py-1.5 pr-3 font-medium">
                                            Penyakit
                                        </th>
                                        <th className="w-1/2 py-1.5 pl-3 font-medium">
                                            Keterangan
                                        </th>
                                        {pengkajian.rpdList.length > 0 && (
                                            <th className="w-8" />
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {pengkajian.rpdList.length > 0 ? (
                                        pengkajian.rpdList.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="border-b last:border-b-0"
                                            >
                                                <td className="py-1.5 pr-3 font-medium">
                                                    {item.penyakit}
                                                </td>
                                                <td className="py-1.5 pl-3 text-muted-foreground">
                                                    {item.keterangan}
                                                </td>
                                                <td className="py-1.5 text-right">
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
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td
                                                colSpan={3}
                                                className="py-5 text-center text-xs text-muted-foreground"
                                            >
                                                Belum ada riwayat penyakit
                                                dahulu
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div className="space-y-2.5 p-3.5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-foreground">
                                Riwayat Penyakit Keluarga
                            </span>
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => void refetch()}
                                    className="inline-flex items-center gap-1 text-xs font-medium text-warning hover:underline"
                                >
                                    <Download className="size-3.5" />
                                    Tarik data
                                </button>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            isAddingRpk: true,
                                        }))
                                    }
                                    className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                >
                                    <Plus className="size-3.5" />
                                    Tambah
                                </button>
                            </div>
                        </div>

                        {pengkajian.isAddingRpk && (
                            <div className="grid grid-cols-1 gap-2 rounded-md border p-2.5 sm:grid-cols-[1fr_1fr_auto_auto]">
                                <Input
                                    aria-label="Nama penyakit keluarga"
                                    value={pengkajian.rpkPenyakit}
                                    onChange={(e) =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            rpkPenyakit: e.target.value,
                                        }))
                                    }
                                    placeholder="Nama penyakit"
                                    className="h-8 text-xs"
                                />
                                <Input
                                    aria-label="Keterangan penyakit keluarga"
                                    value={pengkajian.rpkKeterangan}
                                    onChange={(e) =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            rpkKeterangan: e.target.value,
                                        }))
                                    }
                                    placeholder="Keterangan"
                                    className="h-8 text-xs"
                                />
                                <div className="flex items-center gap-1.5">
                                    <Button
                                        type="button"
                                        size="xs"
                                        onClick={handleSimpanRpk}
                                        className="h-8 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                    >
                                        Simpan
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon-xs"
                                        onClick={() =>
                                            setPengkajian((prev) => ({
                                                ...prev,
                                                isAddingRpk: false,
                                            }))
                                        }
                                        aria-label="Tutup form RPK"
                                        className="size-8 shrink-0"
                                    >
                                        <X className="size-3.5" />
                                    </Button>
                                </div>
                            </div>
                        )}

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-[11px] font-medium text-muted-foreground">
                                        <th className="w-1/2 py-1.5 pr-3 font-medium">
                                            Penyakit
                                        </th>
                                        <th className="w-1/2 py-1.5 pl-3 font-medium">
                                            Keterangan
                                        </th>
                                        {pengkajian.rpkList.length > 0 && (
                                            <th className="w-8" />
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {pengkajian.rpkList.length > 0 ? (
                                        pengkajian.rpkList.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="border-b last:border-b-0"
                                            >
                                                <td className="py-1.5 pr-3 font-medium">
                                                    {item.penyakit}
                                                </td>
                                                <td className="py-1.5 pl-3 text-muted-foreground">
                                                    {item.keterangan}
                                                </td>
                                                <td className="py-1.5 text-right">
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
                                                        aria-label="Hapus riwayat keluarga"
                                                    >
                                                        <Trash2 className="size-3.5 text-destructive" />
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td
                                                colSpan={3}
                                                className="py-5 text-center text-xs text-muted-foreground"
                                            >
                                                Belum ada riwayat penyakit
                                                keluarga
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {/* Baris 3: Riwayat Alergi Obat & Makanan & Informasi lain */}
                <div className="grid grid-cols-1 divide-y md:grid-cols-2 md:divide-x md:divide-y-0">
                    <div className="space-y-2.5 p-3.5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-foreground">
                                Riwayat Alergi Obat &amp; Makanan
                            </span>
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => void refetch()}
                                    className="inline-flex items-center gap-1 text-xs font-medium text-warning hover:underline"
                                >
                                    <Download className="size-3.5" />
                                    Tarik data
                                </button>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            isAddingAlergi: true,
                                        }))
                                    }
                                    className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                >
                                    <Plus className="size-3.5" />
                                    Tambah
                                </button>
                            </div>
                        </div>

                        {pengkajian.isAddingAlergi && (
                            <div className="grid grid-cols-1 gap-2 rounded-md border p-2.5 sm:grid-cols-[1fr_1fr_1fr_auto_auto]">
                                <Input
                                    aria-label="Nama alergi"
                                    value={pengkajian.alergiNama}
                                    onChange={(e) =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            alergiNama: e.target.value,
                                        }))
                                    }
                                    placeholder="Alergi / info"
                                    className="h-8 text-xs"
                                />
                                <Input
                                    aria-label="Pemicu alergi"
                                    value={pengkajian.alergiPemicu}
                                    onChange={(e) =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            alergiPemicu: e.target.value,
                                        }))
                                    }
                                    placeholder="Pemicu / reaksi"
                                    className="h-8 text-xs"
                                />
                                <Input
                                    aria-label="Keterangan alergi"
                                    value={pengkajian.alergiKet}
                                    onChange={(e) =>
                                        setPengkajian((prev) => ({
                                            ...prev,
                                            alergiKet: e.target.value,
                                        }))
                                    }
                                    placeholder="Keterangan"
                                    className="h-8 text-xs"
                                />
                                <div className="flex items-center gap-1.5">
                                    <Button
                                        type="button"
                                        size="xs"
                                        onClick={handleSimpanAlergi}
                                        className="h-8 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                    >
                                        Simpan
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon-xs"
                                        onClick={() =>
                                            setPengkajian((prev) => ({
                                                ...prev,
                                                isAddingAlergi: false,
                                            }))
                                        }
                                        aria-label="Tutup form alergi"
                                        className="size-8 shrink-0"
                                    >
                                        <X className="size-3.5" />
                                    </Button>
                                </div>
                            </div>
                        )}

                        <div className="overflow-hidden rounded-md border border-primary/25">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-primary/10">
                                    <tr className="border-b border-primary/25 text-[11px] font-semibold text-primary">
                                        <th className="w-1/3 px-3 py-2 font-semibold">
                                            Alergi / Info
                                        </th>
                                        <th className="w-1/3 px-3 py-2 font-semibold">
                                            Reaksi Alergi
                                        </th>
                                        <th className="w-1/3 px-3 py-2 font-semibold">
                                            Keterangan
                                        </th>
                                        {pengkajian.alergiList.length > 0 && (
                                            <th className="w-8" />
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {pengkajian.alergiList.length > 0 ? (
                                        pengkajian.alergiList.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="border-b border-primary/25 last:border-b-0"
                                            >
                                                <td className="px-3 py-2 font-medium">
                                                    {item.alergiInfo}
                                                </td>
                                                <td className="px-3 py-2 text-muted-foreground">
                                                    {item.pemicu || "-"}
                                                </td>
                                                <td className="px-3 py-2 text-muted-foreground">
                                                    {item.keterangan || "-"}
                                                </td>
                                                <td className="py-1.5 text-right">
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
                                                        aria-label={`Hapus alergi ${item.alergiInfo}`}
                                                    >
                                                        <Trash2 className="size-3.5 text-destructive" />
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="px-3 py-6 text-center text-xs text-muted-foreground"
                                            >
                                                Belum ada catatan alergi atau
                                                informasi lain
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div className="flex flex-col space-y-2 p-3.5">
                        <Label
                            htmlFor="informasi-lain"
                            className="text-xs font-semibold text-foreground"
                        >
                            Informasi lain
                        </Label>
                        <Textarea
                            id="informasi-lain"
                            name="informasi_lain"
                            value={pengkajian.informasiLain}
                            onChange={(e) =>
                                setPengkajian((prev) => ({
                                    ...prev,
                                    informasiLain: e.target.value,
                                }))
                            }
                            placeholder="Informasi tambahan"
                            className="min-h-28 flex-1 resize-y text-xs shadow-none"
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
                                (item) => (
                                    <label
                                        key={item}
                                        className="cursor-pointer"
                                    >
                                        <input
                                            type="radio"
                                            name="alat_bantu"
                                            value={item}
                                            checked={
                                                pengkajian.alatBantu === item
                                            }
                                            onChange={() =>
                                                setPengkajian((prev) => ({
                                                    ...prev,
                                                    alatBantu: item,
                                                }))
                                            }
                                            className="peer sr-only"
                                        />
                                        <span className="inline-block rounded-md border border-border bg-background px-3 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted/50 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-primary-foreground">
                                            {item}
                                        </span>
                                    </label>
                                ),
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-start justify-between gap-2 p-3.5">
                        <div className="min-w-0 flex-1 space-y-2">
                            <span className="block text-xs font-semibold text-foreground">
                                Cacat tubuh dan status fungsional (ADL)
                            </span>
                            <div className="flex flex-wrap items-center gap-1.5">
                                {(["Tidak", "Ada"] as const).map((status) => (
                                    <label
                                        key={status}
                                        className="cursor-pointer"
                                    >
                                        <input
                                            type="radio"
                                            name="status_adl"
                                            value={status}
                                            checked={
                                                pengkajian.cacatAdl === status
                                            }
                                            onChange={() =>
                                                setPengkajian((prev) => ({
                                                    ...prev,
                                                    cacatAdl: status,
                                                }))
                                            }
                                            className="peer sr-only"
                                        />
                                        <span className="inline-block rounded-md border border-border bg-background px-2.5 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted/50 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-primary-foreground">
                                            {status}
                                        </span>
                                    </label>
                                ))}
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
                            className="h-7 shrink-0 border-primary px-3 text-xs font-medium text-primary hover:bg-primary/10"
                        >
                            Isi ADL
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}