import { Brain, ChevronUp } from "lucide-react";
import { Button } from "~/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import { Separator } from "~/components/ui/separator";
import { Tabs, TabsList, TabsTrigger } from "~/components/ui/tabs";
import type { PsikososialState } from "./types";

type AsesmenPsikologisSectionProps = {
    psikososial: PsikososialState;
    onChange: (updater: (prev: PsikososialState) => PsikososialState) => void;
    riwayatPengobatan: boolean;
    onRiwayatPengobatanChange: (checked: boolean) => void;
    obatDipakai: string;
    onObatDipakaiChange: (value: string) => void;
};

const EMOSI_OPTIONS = [
    "Tenang",
    "Cemas",
    "Takut",
    "Marah",
    "Sedih",
    "Kecenderungan Bunuh Diri",
] as const;
const TEMPAT_TINGGAL_OPTIONS = ["Sendiri", "Keluarga", "Lainnya"] as const;
const EKONOMI_OPTIONS = ["Baik", "Cukup", "Kurang"] as const;

export function AsesmenPsikologisSection({
    psikososial,
    onChange,
    riwayatPengobatan,
    onRiwayatPengobatanChange,
    obatDipakai,
    onObatDipakaiChange,
}: AsesmenPsikologisSectionProps) {
    return (
        <Card className="gap-0 py-0 shadow-none">
            <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                <div className="flex flex-wrap items-center gap-2">
                    <Brain className="size-4 shrink-0 text-muted-foreground" />
                    <CardTitle className="text-sm font-medium">
                        Asesmen Psikologis &amp; Status Psikososial Ekonomi
                    </CardTitle>
                    <span className="text-[11px] text-muted-foreground">
                        {`Emosi: ${psikososial.emosi} · Ekonomi: ${psikososial.statusEkonomi}`}
                    </span>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-xs"
                    aria-label="Toggle Asesmen Psikososial"
                >
                    <ChevronUp className="size-4 text-muted-foreground" />
                </Button>
            </CardHeader>

            <CardContent className="grid grid-cols-1 divide-y p-0 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                {/* Kolom Kiri */}
                <div className="space-y-3 p-3">
                    <span className="block text-xs font-medium text-foreground">
                        Asesmen psikologis
                    </span>

                    <div className="space-y-1.5">
                        <span className="block text-xs font-medium">
                            Status emosional saat ini
                        </span>
                        <Tabs
                            value={psikososial.emosi}
                            onValueChange={(v) =>
                                onChange((prev) => ({
                                    ...prev,
                                    emosi: v as PsikososialState["emosi"],
                                }))
                            }
                            className="shrink-0"
                        >
                            <TabsList className="flex-wrap">
                                {EMOSI_OPTIONS.map((emosi) => (
                                    <TabsTrigger key={emosi} value={emosi}>
                                        <span className="text-xs tracking-tight">
                                            {emosi}
                                        </span>
                                    </TabsTrigger>
                                ))}
                            </TabsList>
                        </Tabs>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="psiko-perilaku"
                                checked={psikososial.masalahPerilaku}
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        masalahPerilaku: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="psiko-perilaku"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Masalah perilaku
                            </Label>
                        </div>

                        {psikososial.masalahPerilaku && (
                            <Input
                                aria-label="Keterangan masalah perilaku"
                                value={psikososial.masalahPerilakuKeterangan}
                                onChange={(e) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        masalahPerilakuKeterangan:
                                            e.target.value,
                                    }))
                                }
                                placeholder="Sebutkan masalah perilaku pasien"
                                className="h-8 text-xs"
                            />
                        )}
                    </div>

                    <Separator />

                    <div className="space-y-2.5">
                        <span className="block text-xs font-medium text-foreground">
                            Status psikososial dan ekonomi
                        </span>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="sosial-keluarga-baik"
                                checked={psikososial.hubunganKeluargaBaik}
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        hubunganKeluargaBaik: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="sosial-keluarga-baik"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Hubungan pasien dengan keluarga baik
                            </Label>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Tabs
                                value={psikososial.tempatTinggal}
                                onValueChange={(v) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        tempatTinggal:
                                            v as PsikososialState["tempatTinggal"],
                                    }))
                                }
                                className="shrink-0"
                            >
                                <TabsList>
                                    {TEMPAT_TINGGAL_OPTIONS.map((tempat) => (
                                        <TabsTrigger
                                            key={tempat}
                                            value={tempat}
                                        >
                                            <span className="text-xs tracking-tight">
                                                {tempat}
                                            </span>
                                        </TabsTrigger>
                                    ))}
                                </TabsList>
                            </Tabs>

                            {psikososial.tempatTinggal === "Lainnya" && (
                                <Input
                                    aria-label="Keterangan tempat tinggal lainnya"
                                    value={psikososial.tempatTinggalKeterangan}
                                    onChange={(e) =>
                                        onChange((prev) => ({
                                            ...prev,
                                            tempatTinggalKeterangan:
                                                e.target.value,
                                        }))
                                    }
                                    placeholder="Sebutkan hubungan / tinggal bersama siapa"
                                    className="h-8 min-w-44 flex-1 text-xs"
                                />
                            )}
                        </div>
                    </div>
                </div>

                {/* Kolom Kanan */}
                <div className="space-y-3 p-3">
                    <span className="block text-xs font-medium text-foreground">
                        Dukungan spiritual &amp; kondisi ekonomi
                    </span>

                    <div className="space-y-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="sosial-spiritual"
                                checked={psikososial.bimbinganSpiritual}
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        bimbinganSpiritual: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="sosial-spiritual"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Bimbingan Spiritual: Motivasi Kesembuhan
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="sosial-ibadah"
                                checked={psikososial.bimbinganIbadah}
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        bimbinganIbadah: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="sosial-ibadah"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Bimbingan Ibadah
                            </Label>
                        </div>

                        <div className="space-y-2">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="sosial-budaya"
                                    checked={psikososial.nilaiKebudayaanKhusus}
                                    onCheckedChange={(checked) =>
                                        onChange((prev) => ({
                                            ...prev,
                                            nilaiKebudayaanKhusus:
                                                checked === true,
                                        }))
                                    }
                                    className="cursor-pointer"
                                />
                                <Label
                                    htmlFor="sosial-budaya"
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    Ada Nilai Keyakinan / Kebudayaan Khusus
                                </Label>
                            </div>

                            {psikososial.nilaiKebudayaanKhusus && (
                                <Input
                                    aria-label="Keterangan nilai keyakinan atau kebudayaan khusus"
                                    value={
                                        psikososial.nilaiKebudayaanKhususKeterangan
                                    }
                                    onChange={(e) =>
                                        onChange((prev) => ({
                                            ...prev,
                                            nilaiKebudayaanKhususKeterangan:
                                                e.target.value,
                                        }))
                                    }
                                    placeholder="Sebutkan nilai keyakinan / kebudayaan khusus"
                                    className="h-8 text-xs"
                                />
                            )}
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <span className="block text-xs font-medium">
                            Status ekonomi
                        </span>
                        <div className="flex flex-wrap items-center gap-4">
                            {EKONOMI_OPTIONS.map((ekonomi) => (
                                <div
                                    key={ekonomi}
                                    className="flex items-center gap-2"
                                >
                                    <Checkbox
                                        id={`ekonomi-${ekonomi.toLowerCase()}`}
                                        checked={
                                            psikososial.statusEkonomi ===
                                            ekonomi
                                        }
                                        onCheckedChange={(checked) =>
                                            checked === true &&
                                            onChange((prev) => ({
                                                ...prev,
                                                statusEkonomi: ekonomi,
                                            }))
                                        }
                                        className="cursor-pointer"
                                    />
                                    <Label
                                        htmlFor={`ekonomi-${ekonomi.toLowerCase()}`}
                                        className="cursor-pointer text-xs font-normal"
                                    >
                                        {ekonomi}
                                    </Label>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="space-y-2">
                        <div className="space-y-2">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="jiwa-diri"
                                    checked={psikososial.riwayatGangguanJiwa}
                                    onCheckedChange={(checked) =>
                                        onChange((prev) => ({
                                            ...prev,
                                            riwayatGangguanJiwa:
                                                checked === true,
                                        }))
                                    }
                                    className="cursor-pointer"
                                />
                                <Label
                                    htmlFor="jiwa-diri"
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    Riwayat Gangguan Jiwa
                                </Label>
                            </div>

                            {psikososial.riwayatGangguanJiwa && (
                                <Input
                                    aria-label="Keterangan riwayat gangguan jiwa"
                                    value={
                                        psikososial.riwayatGangguanJiwaKeterangan
                                    }
                                    onChange={(e) =>
                                        onChange((prev) => ({
                                            ...prev,
                                            riwayatGangguanJiwaKeterangan:
                                                e.target.value,
                                        }))
                                    }
                                    placeholder="Keterangan riwayat gangguan jiwa"
                                    className="h-8 text-xs"
                                />
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="jiwa-keluarga"
                                checked={
                                    psikososial.riwayatKeluargaGangguanJiwa
                                }
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        riwayatKeluargaGangguanJiwa:
                                            checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="jiwa-keluarga"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Riwayat Keluarga Gangguan Jiwa
                            </Label>
                        </div>
                    </div>

                    <Separator />

                    <div className="space-y-2">
                        <span className="block text-xs font-medium text-foreground">
                            Riwayat pengobatan
                        </span>
                        <div className="flex flex-wrap items-center gap-2">
                            <Checkbox
                                id="riwayat-pengobatan"
                                checked={riwayatPengobatan}
                                onCheckedChange={(checked) =>
                                    onRiwayatPengobatanChange(checked === true)
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="riwayat-pengobatan"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Pasien sedang menjalani pengobatan
                            </Label>
                            {riwayatPengobatan && (
                                <Input
                                    aria-label="Obat yang dipakai"
                                    value={obatDipakai}
                                    onChange={(e) =>
                                        onObatDipakaiChange(e.target.value)
                                    }
                                    placeholder="Sebutkan obat yang dipakai"
                                    className="h-8 min-w-44 flex-1 text-xs"
                                />
                            )}
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}
