import { Activity, Baby, HeartPulse, Stethoscope, UserCheck } from "lucide-react";
import { Button } from "~/components/ui/button";
import { Card, CardContent } from "~/components/ui/card";
import { Label } from "~/components/ui/label";
import { Separator } from "~/components/ui/separator";
import { Textarea } from "~/components/ui/textarea";
import { cn } from "~/lib/utils";
import type { AsesmenLanjutanState, RisikoJatuhState } from "./types";

type AsesmenLanjutanSectionProps = {
    asesmenLanjutan: AsesmenLanjutanState;
    onAsesmenLanjutanChange: (
        updater: (prev: AsesmenLanjutanState) => AsesmenLanjutanState,
    ) => void;
    risikoJatuh: RisikoJatuhState;
    onRisikoJatuhChange: (
        updater: (prev: RisikoJatuhState) => RisikoJatuhState,
    ) => void;
    isSubAsesmenEnabled: boolean;
};

const SUB_ASESMEN_OPTIONS = [
    ["Kebidanan", Stethoscope],
    ["Neonatus", Baby],
    ["Geriatri", UserCheck],
    ["UGD", Activity],
    ["Primary Survey", HeartPulse],
] as const;

export function AsesmenLanjutanSection({
    asesmenLanjutan,
    onAsesmenLanjutanChange,
    risikoJatuh,
    onRisikoJatuhChange,
    isSubAsesmenEnabled,
}: AsesmenLanjutanSectionProps) {
    return (
        <Card className="gap-0 py-0 shadow-none">
            <CardContent className="space-y-3 p-3">
                <div className="space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <span className="block text-xs font-medium text-foreground">
                            Formulir sub-asesmen spesialis
                        </span>
                        {!isSubAsesmenEnabled && (
                            <span className="text-[11px] text-muted-foreground">
                                Simpan asesmen terlebih dahulu untuk mengaktifkan
                            </span>
                        )}
                    </div>
                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-5">
                        {SUB_ASESMEN_OPTIONS.map(([label, Icon]) => {
                            const active =
                                asesmenLanjutan.subAsesmenAktif === label;

                            return (
                                <Button
                                    key={label}
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    disabled={!isSubAsesmenEnabled}
                                    onClick={() =>
                                        onAsesmenLanjutanChange((prev) => ({
                                            ...prev,
                                            subAsesmenAktif:
                                                prev.subAsesmenAktif === label
                                                    ? null
                                                    : label,
                                        }))
                                    }
                                    className={cn(
                                        "h-8 justify-center gap-1.5 text-xs font-medium",
                                        active
                                            ? "border-primary bg-primary/10 text-primary"
                                            : "text-foreground",
                                    )}
                                >
                                    <Icon
                                        className={cn(
                                            "size-3.5 shrink-0",
                                            active
                                                ? "text-primary"
                                                : "text-muted-foreground",
                                        )}
                                    />
                                    {label}
                                </Button>
                            );
                        })}
                    </div>
                </div>

                <div className="space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <Label
                            htmlFor="langkah-pencegahan"
                            className="text-xs font-medium"
                        >
                            Langkah pencegahan risiko jatuh
                        </Label>
                        <span className="text-[11px] text-muted-foreground">
                            Terisi otomatis saat risiko dipilih
                        </span>
                    </div>
                    <Textarea
                        id="langkah-pencegahan"
                        value={risikoJatuh.langkahPencegahan}
                        onChange={(e) =>
                            onRisikoJatuhChange((prev) => ({
                                ...prev,
                                langkahPencegahan: e.target.value,
                            }))
                        }
                        placeholder="Terisi saat risiko jatuh dipilih, atau tulis langkah pencegahan"
                        className="min-h-20 text-xs"
                    />
                </div>

                <Separator />

                <div className="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <p className="text-[11px] text-muted-foreground">
                        Pastikan keluhan utama, riwayat penyakit sekarang, dan
                        skrining risiko telah terisi sebelum menyimpan.
                    </p>
                </div>
            </CardContent>
        </Card>
    );
}
