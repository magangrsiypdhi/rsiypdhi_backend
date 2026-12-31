import { Accessibility } from "lucide-react";
import { Badge } from "~/components/ui/badge";
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from "~/components/ui/card";
import { Label } from "~/components/ui/label";
import { RadioGroup, RadioGroupItem } from "~/components/ui/radio-group";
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

const FREKUENSI_PER_SIKLUS_OPTIONS = [
    "1x Seminggu",
    "2x Seminggu",
    "3x Seminggu",
    "Setiap Hari",
] as const;

export default function LayananKfr() {
    const { state, updateField } = useEntryPemeriksaan();

    return (
        <form
            className="space-y-3 p-px text-xs"
            onSubmit={(e) => e.preventDefault()}
        >
            {/* LAYANAN KEDOKTERAN FISIK DAN REHABILITASI */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <Accessibility className="size-4 shrink-0 text-primary" />
                        <span>Layanan Kedokteran Fisik dan Rehabilitasi</span>
                    </CardTitle>

                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            KFR
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3">
                    {/* ANJURAN */}
                    <div className="flex flex-col gap-1">
                        <Label htmlFor="kfr-anjuran">Anjuran</Label>

                        <Textarea
                            id="kfr-anjuran"
                            rows={3}
                            value={state.rehabAnjuran}
                            onChange={(e) =>
                                updateField("rehabAnjuran", e.target.value)
                            }
                            placeholder="Tuliskan anjuran terapi..."
                            className="min-h-18 resize-y text-xs leading-relaxed"
                        />
                    </div>

                    <Separator />

                    {/* SUSPEK PENYAKIT AKIBAT KERJA */}
                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-12">
                        <div className="flex flex-col gap-1.5 lg:col-span-4">
                            <Label>Suspek Penyakit Akibat Kerja</Label>

                            <RadioGroup
                                value={state.rehabSuspekPenyakitKerja.toLowerCase()}
                                onValueChange={(val) =>
                                    updateField(
                                        "rehabSuspekPenyakitKerja",
                                        val === "ya" ? "Ya" : "Tidak",
                                    )
                                }
                                className="flex h-8 items-center gap-4"
                            >
                                <div className="flex items-center gap-1.5">
                                    <RadioGroupItem
                                        value="ya"
                                        id="kfr-suspek-ya"
                                        className="size-3.5"
                                    />
                                    <Label
                                        htmlFor="kfr-suspek-ya"
                                        className="cursor-pointer font-normal"
                                    >
                                        Ya
                                    </Label>
                                </div>

                                <div className="flex items-center gap-1.5">
                                    <RadioGroupItem
                                        value="tidak"
                                        id="kfr-suspek-tidak"
                                        className="size-3.5"
                                    />
                                    <Label
                                        htmlFor="kfr-suspek-tidak"
                                        className="cursor-pointer font-normal"
                                    >
                                        Tidak
                                    </Label>
                                </div>
                            </RadioGroup>
                        </div>

                        <div className="flex flex-col gap-1 lg:col-span-8">
                            <Label htmlFor="kfr-suspek-keterangan">
                                Keterangan Suspek PAK
                            </Label>

                            <Textarea
                                id="kfr-suspek-keterangan"
                                rows={2}
                                placeholder="Tuliskan keterangan jika suspek penyakit akibat kerja..."
                                className="min-h-16 resize-y text-xs leading-relaxed"
                            />
                        </div>
                    </div>

                    <Separator />

                    {/* FREKUENSI PER SIKLUS */}
                    <div className="flex flex-col gap-1">
                        <Label htmlFor="kfr-frekuensi">
                            Frekuensi per Siklus
                        </Label>

                        <Select
                            value={state.rehabFrekuensi}
                            onValueChange={(val) =>
                                updateField("rehabFrekuensi", val ?? "")
                            }
                        >
                            <SelectTrigger
                                id="kfr-frekuensi"
                                className="h-8 w-full text-xs md:w-72"
                            >
                                <SelectValue placeholder="Pilih frekuensi per siklus" />
                            </SelectTrigger>

                            <SelectContent>
                                {FREKUENSI_PER_SIKLUS_OPTIONS.map((opt) => (
                                    <SelectItem
                                        key={opt}
                                        value={opt}
                                        className="text-xs"
                                    >
                                        {opt}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <Separator />

                    {/* TINDAKAN & EVALUASI */}
                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="kfr-tindakan">Tindakan</Label>

                            <Textarea
                                id="kfr-tindakan"
                                rows={3}
                                value={state.rehabTindakan}
                                onChange={(e) =>
                                    updateField("rehabTindakan", e.target.value)
                                }
                                placeholder="Tuliskan tindakan rehabilitasi..."
                                className="min-h-20 resize-y text-xs leading-relaxed"
                            />
                        </div>

                        <div className="flex flex-col gap-1">
                            <Label htmlFor="kfr-evaluasi">Evaluasi</Label>

                            <Textarea
                                id="kfr-evaluasi"
                                rows={3}
                                value={state.rehabEvaluasi}
                                onChange={(e) =>
                                    updateField("rehabEvaluasi", e.target.value)
                                }
                                placeholder="Tuliskan hasil evaluasi..."
                                className="min-h-20 resize-y text-xs leading-relaxed"
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>
        </form>
    );
}
