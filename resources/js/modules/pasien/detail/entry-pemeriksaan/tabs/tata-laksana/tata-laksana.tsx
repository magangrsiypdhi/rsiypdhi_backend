import { Activity, ClipboardList, HeartHandshake } from "lucide-react";
import { Badge } from "~/components/ui/badge";
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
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
import { Textarea } from "~/components/ui/textarea";
import { useEntryPemeriksaan } from "../../context/entry-pemeriksaan-context";

const INTERVENSI_SPIRITUAL_OPTIONS = [
    "Tidak Ada",
    "Bimbingan Doa",
    "Konseling Rohani",
    "Lainnya",
] as const;

const KET_PULANG_OPTIONS = [
    { value: "Pulang", label: "Pulang / Sembuh" },
    { value: "Kontrol Ulang", label: "Kontrol Ulang" },
    { value: "Rawat Inap", label: "Rawat Inap" },
    { value: "Dirujuk Ke", label: "Dirujuk Ke" },
    { value: "Konsul Ke", label: "Konsul Ke" },
] as const;

const EDUKASI_KEPADA_OPTIONS = [
    { value: "pasien", label: "Pasien Langsung" },
    { value: "keluarga", label: "Keluarga / Wali" },
    { value: "tidak", label: "Tidak Dapat Diedukasi" },
] as const;

export default function TataLaksana() {
    const { state, updateField } = useEntryPemeriksaan();
    const isPoliRehab = ["PO10", "PO17", "PO23", "PO19"].includes(state.poliId);

    const rencanaTataLaksanaFields = [
        {
            id: "tl-preventif",
            key: "preventif" as const,
            label: "Preventif",
            placeholder: "Edukasi pencegahan...",
            value: state.preventif,
        },
        {
            id: "tl-promotif",
            key: "promotif" as const,
            label: "Promotif",
            placeholder: "Peningkatan kesehatan & gaya hidup...",
            value: state.promotif,
        },
        {
            id: "tl-rehabilitatif",
            key: "rehabilitatif" as const,
            label: "Rehabilitatif",
            placeholder: "Pemulihan fungsi...",
            value: state.rehabilitatif,
        },
        {
            id: "tl-kuratif-tambahan",
            key: "kuratifTambahan" as const,
            label: "Kuratif Tambahan (Non-Resep)",
            placeholder: "Terapi non-farmakologis tambahan...",
            value: state.kuratifTambahan,
        },
    ];

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: PROGRAM REHABILITASI MEDIK (KFR) - OPSIONAL POLI REHAB */}
            {isPoliRehab && (
                <Card size="sm">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                        <CardTitle className="flex items-center gap-2">
                            <Activity className="size-4 shrink-0 text-primary" />
                            <span>Program Rehabilitasi Medik (KFR)</span>
                        </CardTitle>
                        <CardAction className="flex flex-wrap items-center gap-3">
                            <div className="flex items-center gap-1.5">
                                <Checkbox
                                    id="tl-terapi-ft"
                                    checked={state.terapiFT}
                                    onCheckedChange={(checked) =>
                                        updateField(
                                            "terapiFT",
                                            Boolean(checked),
                                        )
                                    }
                                    className="size-3.5"
                                />
                                <Label
                                    htmlFor="tl-terapi-ft"
                                    className="cursor-pointer text-xs font-medium"
                                >
                                    Fisioterapi (FT)
                                </Label>
                            </div>
                            <div className="flex items-center gap-1.5">
                                <Checkbox
                                    id="tl-terapi-ot"
                                    checked={state.terapiOT}
                                    onCheckedChange={(checked) =>
                                        updateField(
                                            "terapiOT",
                                            Boolean(checked),
                                        )
                                    }
                                    className="size-3.5"
                                />
                                <Label
                                    htmlFor="tl-terapi-ot"
                                    className="cursor-pointer text-xs font-medium"
                                >
                                    Okupasi (OT)
                                </Label>
                            </div>
                            <div className="flex items-center gap-1.5">
                                <Checkbox
                                    id="tl-terapi-tw"
                                    checked={state.terapiTW}
                                    onCheckedChange={(checked) =>
                                        updateField(
                                            "terapiTW",
                                            Boolean(checked),
                                        )
                                    }
                                    className="size-3.5"
                                />
                                <Label
                                    htmlFor="tl-terapi-tw"
                                    className="cursor-pointer text-xs font-medium"
                                >
                                    Terapi Wicara (TW)
                                </Label>
                            </div>
                        </CardAction>
                    </CardHeader>

                    <Separator />

                    <CardContent>
                        <div className="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                            <div className="flex flex-col gap-1">
                                <Label
                                    htmlFor="tl-rehab-anjuran"
                                    className="text-xs font-medium"
                                >
                                    Anjuran Program
                                </Label>
                                <Input
                                    id="tl-rehab-anjuran"
                                    value={state.rehabAnjuran}
                                    onChange={(e) =>
                                        updateField(
                                            "rehabAnjuran",
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label
                                    htmlFor="tl-rehab-frekuensi"
                                    className="text-xs font-medium"
                                >
                                    Frekuensi Tindakan / Siklus
                                </Label>
                                <Input
                                    id="tl-rehab-frekuensi"
                                    placeholder="Contoh: 2x seminggu selama 4 minggu"
                                    value={state.rehabFrekuensi}
                                    onChange={(e) =>
                                        updateField(
                                            "rehabFrekuensi",
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label
                                    htmlFor="tl-rehab-tindakan"
                                    className="text-xs font-medium"
                                >
                                    Tindakan Rehab
                                </Label>
                                <Input
                                    id="tl-rehab-tindakan"
                                    value={state.rehabTindakan}
                                    onChange={(e) =>
                                        updateField(
                                            "rehabTindakan",
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label
                                    htmlFor="tl-rehab-evaluasi"
                                    className="text-xs font-medium"
                                >
                                    Evaluasi
                                </Label>
                                <Input
                                    id="tl-rehab-evaluasi"
                                    value={state.rehabEvaluasi}
                                    onChange={(e) =>
                                        updateField(
                                            "rehabEvaluasi",
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            )}

            {/* CARD 2: RENCANA TATA LAKSANA & PENUNJANG - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <ClipboardList className="size-4 shrink-0 text-primary" />
                        <span>Rencana Tata Laksana &amp; Penunjang</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            SOAP · P
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent>
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                        {rencanaTataLaksanaFields.map(
                            ({ id, key, label, placeholder, value }) => (
                                <div key={id} className="flex flex-col gap-1">
                                    <Label
                                        htmlFor={id}
                                        className="text-xs font-medium"
                                    >
                                        {label}
                                    </Label>
                                    <Textarea
                                        id={id}
                                        rows={2}
                                        placeholder={placeholder}
                                        value={value}
                                        onChange={(e) =>
                                            updateField(key, e.target.value)
                                        }
                                        className="min-h-14 resize-y text-xs leading-relaxed"
                                    />
                                </div>
                            ),
                        )}

                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="tl-rencana-penunjang"
                                className="text-xs font-medium"
                            >
                                Rencana Pemeriksaan Penunjang
                            </Label>
                            <Input
                                id="tl-rencana-penunjang"
                                placeholder="Catatan rencana lab / radiologi / kontrol..."
                                value={state.rencanaPenunjang}
                                onChange={(e) =>
                                    updateField(
                                        "rencanaPenunjang",
                                        e.target.value,
                                    )
                                }
                                className="h-8 text-xs"
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>

            {/* CARD 3: EDUKASI, SPIRITUAL & TINDAK LANJUT PULANG - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <HeartHandshake className="size-4 shrink-0 text-primary" />
                        <span>Edukasi, Spiritual &amp; Tindak Lanjut</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            Tindak Lanjut
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent>
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                        <div className="flex flex-col gap-1">
                            <Label
                                htmlFor="tl-intervensi-spiritual"
                                className="text-xs font-medium"
                            >
                                Intervensi Spiritual
                            </Label>
                            <Select
                                value={state.intervensiSpiritual}
                                onValueChange={(val) =>
                                    updateField(
                                        "intervensiSpiritual",
                                        val ?? "",
                                    )
                                }
                            >
                                <SelectTrigger
                                    id="tl-intervensi-spiritual"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue placeholder="Pilih intervensi spiritual" />
                                </SelectTrigger>
                                <SelectContent>
                                    {INTERVENSI_SPIRITUAL_OPTIONS.map(
                                        (item) => (
                                            <SelectItem
                                                key={item}
                                                value={item}
                                                className="text-xs"
                                            >
                                                {item}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectContent>
                            </Select>
                            {state.intervensiSpiritual === "Lainnya" && (
                                <Input
                                    placeholder="Detail intervensi spiritual..."
                                    value={state.ketIntSpiritual}
                                    onChange={(e) =>
                                        updateField(
                                            "ketIntSpiritual",
                                            e.target.value,
                                        )
                                    }
                                    className="mt-1 h-8 text-xs"
                                />
                            )}
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label
                                htmlFor="tl-ket-pulang"
                                className="text-xs font-medium"
                            >
                                Keterangan Pulang / Tindak Lanjut
                            </Label>
                            <Select
                                value={state.ketPulang}
                                onValueChange={(val) =>
                                    updateField("ketPulang", val ?? "")
                                }
                            >
                                <SelectTrigger
                                    id="tl-ket-pulang"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue placeholder="Pilih tindak lanjut" />
                                </SelectTrigger>
                                <SelectContent>
                                    {KET_PULANG_OPTIONS.map((item) => (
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
                            {(state.ketPulang === "Dirujuk Ke" ||
                                state.ketPulang === "Konsul Ke") && (
                                <Input
                                    placeholder="Tujuan rujukan / poli konsul..."
                                    value={state.ketPulangDetail}
                                    onChange={(e) =>
                                        updateField(
                                            "ketPulangDetail",
                                            e.target.value,
                                        )
                                    }
                                    className="mt-1 h-8 text-xs"
                                />
                            )}
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label
                                htmlFor="tl-edukasi-kepada"
                                className="text-xs font-medium"
                            >
                                Edukasi Diberikan Kepada
                            </Label>
                            <Select
                                value={state.edukasiKepada}
                                onValueChange={(val) =>
                                    updateField(
                                        "edukasiKepada",
                                        (val as
                                            | "pasien"
                                            | "keluarga"
                                            | "tidak") ?? "pasien",
                                    )
                                }
                            >
                                <SelectTrigger
                                    id="tl-edukasi-kepada"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {EDUKASI_KEPADA_OPTIONS.map((item) => (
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

                        {state.edukasiKepada === "keluarga" && (
                            <div className="grid grid-cols-2 gap-2">
                                <div className="flex flex-col gap-1">
                                    <Label
                                        htmlFor="tl-nama-keluarga"
                                        className="text-xs font-medium"
                                    >
                                        Nama Keluarga
                                    </Label>
                                    <Input
                                        id="tl-nama-keluarga"
                                        value={state.namaKeluarga}
                                        onChange={(e) =>
                                            updateField(
                                                "namaKeluarga",
                                                e.target.value,
                                            )
                                        }
                                        className="h-8 text-xs"
                                    />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label
                                        htmlFor="tl-hubungan-keluarga"
                                        className="text-xs font-medium"
                                    >
                                        Hubungan
                                    </Label>
                                    <Input
                                        id="tl-hubungan-keluarga"
                                        placeholder="Istri / Anak / Orang Tua"
                                        value={state.hubunganKeluarga}
                                        onChange={(e) =>
                                            updateField(
                                                "hubunganKeluarga",
                                                e.target.value,
                                            )
                                        }
                                        className="h-8 text-xs"
                                    />
                                </div>
                            </div>
                        )}

                        {state.edukasiKepada === "tidak" && (
                            <div className="flex flex-col gap-1">
                                <Label
                                    htmlFor="tl-alasan-edukasi"
                                    className="text-xs font-medium"
                                >
                                    Alasan Tidak Dapat Diedukasi
                                </Label>
                                <Input
                                    id="tl-alasan-edukasi"
                                    value={state.alasanEdukasi}
                                    onChange={(e) =>
                                        updateField(
                                            "alasanEdukasi",
                                            e.target.value,
                                        )
                                    }
                                    className="h-8 text-xs"
                                />
                            </div>
                        )}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
