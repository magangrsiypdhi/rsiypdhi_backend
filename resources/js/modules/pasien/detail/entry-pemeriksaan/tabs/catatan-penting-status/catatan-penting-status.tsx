import { FileWarning, ShieldAlert } from "lucide-react";
import { Badge } from "~/components/ui/badge";
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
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
import { HARDCODED_PEMERIKSAAN_STATE } from "../persistance/mock-data";

const SIFAT_PENYAKIT_OPTIONS = [
    { value: "akut", label: "Akut" },
    { value: "kronis", label: "Kronis" },
] as const;

const TINGKAT_PENULARAN_OPTIONS = [
    { value: "tidak-menular", label: "Tidak Menular" },
    { value: "menular", label: "Menular" },
    { value: "mudah-menular", label: "Mudah Menular" },
] as const;

const RUANG_ISOLASI_OPTIONS = [
    { value: "tidak", label: "Tidak Perlu Isolasi" },
    { value: "ya", label: "Ya, Perlu Ruang Isolasi" },
] as const;

const KEWASPADAAN_TRANSMISI_OPTIONS = [
    "Kontak",
    "Droplet",
    "Airborne",
] as const;

export default function CatatanPentingStatus() {
    const state = HARDCODED_PEMERIKSAAN_STATE;

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: CATATAN PENTING PASIEN - 1 LAPISAN */}
            <Card className="gap-3 p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <FileWarning className="size-4 shrink-0 text-primary" />
                        <span>Catatan Penting Pasien</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            Lintas Kunjungan
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="flex flex-col gap-1">
                        <Label
                            htmlFor="cp-catatan-penting"
                            className="text-xs font-medium"
                        >
                            Catatan Khusus Klinis
                        </Label>
                        <Textarea
                            id="cp-catatan-penting"
                            rows={3}
                            placeholder="Catatan khusus kondisi kronis, peringatan interaksi obat, atau perhatian klinis..."
                            defaultValue={state.catatanPenting}
                            className="min-h-20 resize-y text-xs leading-relaxed"
                        />
                    </div>
                </CardContent>
            </Card>

            {/* CARD 2: STATUS PENYAKIT & KEWASPADAAN TRANSMISI - 1 LAPISAN */}
            <Card className="gap-3 p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <ShieldAlert className="size-4 shrink-0 text-primary" />
                        <span>Status Penyakit &amp; Kewaspadaan Transmisi</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            PPI &amp; PRMRJ
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-3">
                        <div className="flex flex-col gap-1">
                            <Label
                                htmlFor="cp-sifat-penyakit"
                                className="text-xs font-medium"
                            >
                                Sifat Penyakit
                            </Label>
                            <Select defaultValue={state.sifatPenyakit}>
                                <SelectTrigger
                                    id="cp-sifat-penyakit"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {SIFAT_PENYAKIT_OPTIONS.map((item) => (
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

                        <div className="flex flex-col gap-1">
                            <Label
                                htmlFor="cp-tingkat-penularan"
                                className="text-xs font-medium"
                            >
                                Tingkat Penularan
                            </Label>
                            <Select defaultValue={state.tingkatPenularan}>
                                <SelectTrigger
                                    id="cp-tingkat-penularan"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {TINGKAT_PENULARAN_OPTIONS.map((item) => (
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

                        <div className="flex flex-col gap-1">
                            <Label
                                htmlFor="cp-ruang-isolasi"
                                className="text-xs font-medium"
                            >
                                Kebutuhan Ruang Isolasi
                            </Label>
                            <Select defaultValue={state.ruangIsolasi}>
                                <SelectTrigger
                                    id="cp-ruang-isolasi"
                                    className="h-8 w-full text-xs"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {RUANG_ISOLASI_OPTIONS.map((item) => (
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
                    </div>

                    <Separator />

                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <span className="text-xs font-medium text-foreground">
                                Jenis Kewaspadaan Transmisi
                            </span>
                            <div className="flex flex-wrap items-center gap-4">
                                {KEWASPADAAN_TRANSMISI_OPTIONS.map((item) => {
                                    const checkboxId = `cp-kewaspadaan-${item.toLowerCase()}`;
                                    return (
                                        <div
                                            key={item}
                                            className="flex items-center gap-1.5"
                                        >
                                            <Checkbox
                                                id={checkboxId}
                                                defaultChecked={state.kewaspadaan.includes(
                                                    item,
                                                )}
                                                className="size-3.5"
                                            />
                                            <Label
                                                htmlFor={checkboxId}
                                                className="cursor-pointer text-xs font-normal"
                                            >
                                                {item}
                                            </Label>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <span className="text-xs font-medium text-foreground">
                                Ringkasan Rekam Medis
                            </span>
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="cp-prmrj"
                                    defaultChecked={state.isPrmrj}
                                    className="size-3.5"
                                />
                                <Label
                                    htmlFor="cp-prmrj"
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    Tandai Profil Ringkas Medis Rawat Jalan
                                    (PRMRJ)
                                </Label>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
