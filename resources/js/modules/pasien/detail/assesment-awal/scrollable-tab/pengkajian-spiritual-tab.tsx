import { ChevronUp, HeartHandshake } from "lucide-react";
import { Button } from "~/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import { Tabs, TabsList, TabsTrigger } from "~/components/ui/tabs";
import type { SpiritualState } from "./types";

type PengkajianSpiritualSectionProps = {
    spiritual: SpiritualState;
    onChange: (updater: (prev: SpiritualState) => SpiritualState) => void;
};

const TAMBAHAN_OPTIONS = [
    ["kondisiEmosionalBerat", "Kondisi Emosional dan Psikis berat"],
    ["hambatanThoharoh", "Hambatan thoharoh"],
    ["hambatanIbadah", "Hambatan Ibadah"],
    ["kebutuhanKonseling", "Kebutuhan konseling spiritual"],
    ["faseTerminal", "Fase terminal dalam waktu lama"],
    ["kondisiSekaratulMaut", "Kondisi sekaratul maut"],
] as const;

const POSISI_SHOLAT_OPTIONS = ["Berdiri", "Duduk", "Berbaring"] as const;
const DIAGNOSIS_OPTIONS = [
    "Bisa Melakukan Ibadah Standar",
    "Perlu Bimbingan",
    "Lainnya",
] as const;

export function PengkajianSpiritualSection({
    spiritual,
    onChange,
}: PengkajianSpiritualSectionProps) {
    return (
        <Card size="sm" className="gap-0 py-0">
            <CardHeader className="flex flex-row items-center justify-between gap-2 border-b py-2.5">
                <div className="flex flex-wrap items-center gap-2">
                    <HeartHandshake className="size-4 shrink-0 text-muted-foreground" />
                    <CardTitle>
                        Pengkajian spiritual
                    </CardTitle>
                    <span className="text-2xs text-muted-foreground">
                        {`Sholat: ${spiritual.posisiSholat} · ${spiritual.thoharohBerwudhu ? "Berwudhu" : "Tayamum"}`}
                    </span>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-xs"
                    aria-label="Toggle Pengkajian Spiritual"
                >
                    <ChevronUp className="size-4 text-muted-foreground" />
                </Button>
            </CardHeader>

            <CardContent className="grid grid-cols-1 divide-y p-0 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                {/* Kolom Kiri: Kemampuan Ibadah & Diagnosis Spiritual */}
                <div className="space-y-3 p-3">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-medium text-foreground">
                            Kemampuan ibadah
                        </span>
                        <span className="text-2xs text-muted-foreground">
                            Asesmen kebutuhan spiritual
                        </span>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="spr-baligh"
                                checked={spiritual.baligh}
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        baligh: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="spr-baligh"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Baligh
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="spr-halangan"
                                checked={spiritual.halanganIbadah}
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        halanganIbadah: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="spr-halangan"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Halangan Ibadah
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="spr-wudhu"
                                checked={spiritual.thoharohBerwudhu}
                                onCheckedChange={(checked) =>
                                    onChange((prev) => ({
                                        ...prev,
                                        thoharohBerwudhu: checked === true,
                                    }))
                                }
                                className="cursor-pointer"
                            />
                            <Label
                                htmlFor="spr-wudhu"
                                className="cursor-pointer text-xs font-normal"
                            >
                                Thoharoh dengan Berwudhu (Tidak dicentang =
                                Tayamum)
                            </Label>
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <span className="block text-xs font-medium">
                            Posisi sholat
                        </span>
                        <Tabs
                            value={spiritual.posisiSholat}
                            onValueChange={(v) =>
                                onChange((prev) => ({
                                    ...prev,
                                    posisiSholat:
                                        v as SpiritualState["posisiSholat"],
                                }))
                            }
                            className="shrink-0"
                        >
                            <TabsList>
                                {POSISI_SHOLAT_OPTIONS.map((posisi) => (
                                    <TabsTrigger key={posisi} value={posisi}>
                                        <span className="text-xs tracking-tight">
                                            {posisi}
                                        </span>
                                    </TabsTrigger>
                                ))}
                            </TabsList>
                        </Tabs>
                    </div>

                    <div className="space-y-2">
                        <span className="block text-xs font-medium">
                            Diagnosis spiritual
                        </span>
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            {DIAGNOSIS_OPTIONS.map((diagnosis) => (
                                <div
                                    key={diagnosis}
                                    className={`flex items-center gap-2 ${
                                        diagnosis === "Lainnya" &&
                                        spiritual.diagnosisSpiritual ===
                                            "Lainnya"
                                            ? "sm:col-span-2"
                                            : ""
                                    }`}
                                >
                                    <Checkbox
                                        id={`diagnosis-spiritual-${diagnosis.toLowerCase().replaceAll(" ", "-")}`}
                                        checked={
                                            spiritual.diagnosisSpiritual ===
                                            diagnosis
                                        }
                                        onCheckedChange={(checked) =>
                                            checked === true &&
                                            onChange((prev) => ({
                                                ...prev,
                                                diagnosisSpiritual: diagnosis,
                                            }))
                                        }
                                        className="cursor-pointer"
                                    />
                                    <Label
                                        htmlFor={`diagnosis-spiritual-${diagnosis.toLowerCase().replaceAll(" ", "-")}`}
                                        className="cursor-pointer text-xs font-normal"
                                    >
                                        {diagnosis}
                                    </Label>
                                    {diagnosis === "Lainnya" &&
                                        spiritual.diagnosisSpiritual ===
                                            "Lainnya" && (
                                            <Input
                                                value={
                                                    spiritual.diagnosisSpiritualLainnya
                                                }
                                                onChange={(e) =>
                                                    onChange((prev) => ({
                                                        ...prev,
                                                        diagnosisSpiritualLainnya:
                                                            e.target.value,
                                                    }))
                                                }
                                                aria-label="Diagnosis spiritual lainnya"
                                                placeholder="Sebutkan diagnosis spiritual lainnya"
                                                className="h-8 min-w-0 flex-1 text-xs"
                                            />
                                        )}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Kolom Kanan: Asesmen Tambahan */}
                <div className="space-y-3 p-3">
                    <span className="block text-xs font-medium text-foreground">
                        Asesmen tambahan
                    </span>

                    <div className="space-y-2 pt-0.5">
                        {TAMBAHAN_OPTIONS.map(([key, label]) => (
                            <div key={key} className="flex items-center gap-2">
                                <Checkbox
                                    id={`spr-tambahan-${key}`}
                                    checked={spiritual[key]}
                                    onCheckedChange={(checked) =>
                                        onChange((prev) => ({
                                            ...prev,
                                            [key]: checked === true,
                                        }))
                                    }
                                    className="cursor-pointer"
                                />
                                <Label
                                    htmlFor={`spr-tambahan-${key}`}
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    {label}
                                </Label>
                            </div>
                        ))}
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}
