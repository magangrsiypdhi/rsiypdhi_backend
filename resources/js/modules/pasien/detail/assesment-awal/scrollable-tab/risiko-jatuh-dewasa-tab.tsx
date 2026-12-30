import { Activity, ShieldAlert, Stethoscope } from "lucide-react";
import { useMemo, useState } from "react";
import { Badge } from "~/components/ui/badge";
import { Button } from "~/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "~/components/ui/dialog";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import { Separator } from "~/components/ui/separator";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "~/components/ui/tabs";
import { flaccGroups, nipsGroups, wongBakerOptions } from "./consts";
import {
    buildAutoLangkahPencegahan,
    getCalculatedNyeriScore,
    getHumptyDumptyEducation,
    getNutritionAssessment,
    getSkriningGiziScore,
} from "./mappers";
import { PengkajianNutrisiResikoJatuhHdModal } from "./pengkajian-nutrisi-resiko-jatuh-hd";
import { PeresepanHdModal } from "./peresepan-hd";
import type {
    NyeriEdukasiState,
    PoliId,
    RisikoJatuhState,
    SkriningGiziState,
    Umur,
} from "./types";

type RisikoJatuhDewasaSectionProps = {
    umur: Umur;
    poliId: PoliId;
    risikoJatuh: RisikoJatuhState;
    onRisikoJatuhChange: (
        updater: (prev: RisikoJatuhState) => RisikoJatuhState,
    ) => void;
    skriningGizi: SkriningGiziState;
    onSkriningGiziChange: (
        updater: (prev: SkriningGiziState) => SkriningGiziState,
    ) => void;
    nyeriEdukasi: NyeriEdukasiState;
    onNyeriEdukasiChange: (
        updater: (prev: NyeriEdukasiState) => NyeriEdukasiState,
    ) => void;
    resikoTinggi: boolean;
    onToggleResikoTinggi: (checked: boolean) => void;
    isSavingResikoTinggi: boolean;
    canSimpanResikoTinggi: boolean;
};

type NyeriDanEdukasiFieldsProps = {
    nyeriEdukasi: NyeriEdukasiState;
    onChange: (
        updater: (prev: NyeriEdukasiState) => NyeriEdukasiState,
    ) => void;
};

function NyeriDanEdukasiFields({
    nyeriEdukasi,
    onChange,
}: NyeriDanEdukasiFieldsProps) {
    const [modalNyeriOpen, setModalNyeriOpen] = useState(false);

    const computedNyeri = useMemo(
        () => getCalculatedNyeriScore(nyeriEdukasi),
        [nyeriEdukasi],
    );

    function handleKeluhanChange(value: string) {
        const nextValue = value === "Ada Nyeri" ? "Ada Nyeri" : "Tidak Nyeri";
        onChange((prev) => ({
            ...prev,
            keluhanNyeri: nextValue,
            skorNyeri: nextValue === "Ada Nyeri" ? computedNyeri.score : 0,
        }));
        setModalNyeriOpen(nextValue === "Ada Nyeri");
    }

    function handleTerapkanSkor() {
        onChange((prev) => {
            const nextComputed = getCalculatedNyeriScore(prev);
            return {
                ...prev,
                skorNyeri: nextComputed.score,
                keluhanNyeri:
                    nextComputed.score > 0 ? "Ada Nyeri" : "Tidak Nyeri",
            };
        });
        setModalNyeriOpen(false);
    }

    return (
        <div className="space-y-3">
            <Separator />

            {/* Keluhan Nyeri */}
            <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-2">
                    <span className="text-xs font-medium text-foreground">
                        Keluhan nyeri
                    </span>
                    <Badge
                        variant="outline"
                        className="rounded-md px-2 py-0.5 text-[11px] font-medium text-primary"
                    >
                        Skor {nyeriEdukasi.skorNyeri}
                    </Badge>
                </div>

                <Dialog open={modalNyeriOpen} onOpenChange={setModalNyeriOpen}>
                    <Tabs
                        value={nyeriEdukasi.keluhanNyeri}
                        onValueChange={handleKeluhanChange}
                        className="shrink-0"
                    >
                        <TabsList>
                            <TabsTrigger value="Tidak Nyeri">
                                <span className="text-xs tracking-tight">
                                    Tidak Nyeri
                                </span>
                            </TabsTrigger>
                            <TabsTrigger value="Ada Nyeri">
                                <span className="text-xs tracking-tight">
                                    Ada Nyeri
                                </span>
                            </TabsTrigger>
                        </TabsList>
                    </Tabs>

                    {/* MODAL METODE SKALA NYERI (NUMERIC, WONG-BAKER, FLACC, NIPS) */}
                    <DialogContent className="sm:max-w-4xl">
                        <DialogHeader>
                            <DialogTitle>Metode Skala Nyeri</DialogTitle>
                            <DialogDescription>
                                Pilih instrumen pengukuran nyeri yang sesuai
                                dengan usia dan kondisi pasien · Skor{" "}
                                {computedNyeri.score} ({computedNyeri.statusText})
                            </DialogDescription>
                        </DialogHeader>

                        <Tabs
                            value={nyeriEdukasi.metodeSkala}
                            onValueChange={(v) =>
                                onChange((prev) => ({
                                    ...prev,
                                    metodeSkala:
                                        v as NyeriEdukasiState["metodeSkala"],
                                }))
                            }
                            className="space-y-3"
                        >
                            <TabsList className="shrink-0">
                                {(
                                    [
                                        "Numeric",
                                        "Wong-Baker",
                                        "FLACC",
                                        "NIPS",
                                    ] as const
                                ).map((metode) => (
                                    <TabsTrigger key={metode} value={metode}>
                                        <span className="text-xs tracking-tight">
                                            {metode}
                                        </span>
                                    </TabsTrigger>
                                ))}
                            </TabsList>

                            {/* 1. NUMERIC */}
                            <TabsContent value="Numeric" className="mt-0">
                                <div className="flex items-center gap-3">
                                    <Input
                                        type="number"
                                        min={0}
                                        max={10}
                                        placeholder="0 - 10"
                                        value={nyeriEdukasi.numericScore}
                                        onChange={(e) =>
                                            onChange((prev) => ({
                                                ...prev,
                                                numericScore: e.target.value,
                                            }))
                                        }
                                        className="h-8 w-24 text-xs"
                                    />
                                    <Label className="text-xs font-medium text-foreground">
                                        Masukkan skor nyeri (0 hingga 10)
                                    </Label>
                                </div>
                            </TabsContent>

                            {/* 2. WONG-BAKER */}
                            <TabsContent value="Wong-Baker" className="mt-0">
                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-6">
                                    {wongBakerOptions.map((item) => (
                                        <button
                                            key={item.score}
                                            type="button"
                                            onClick={() =>
                                                onChange((prev) => ({
                                                    ...prev,
                                                    wongBakerScore: item.score,
                                                }))
                                            }
                                            className={`cursor-pointer rounded-md border px-2.5 py-2 text-center text-xs font-medium transition-colors ${
                                                nyeriEdukasi.wongBakerScore ===
                                                item.score
                                                    ? "border-primary bg-primary text-primary-foreground"
                                                    : "text-foreground hover:bg-muted/50"
                                            }`}
                                        >
                                            {item.label}
                                        </button>
                                    ))}
                                </div>
                            </TabsContent>

                            {/* 3. FLACC */}
                            <TabsContent value="FLACC" className="mt-0">
                                <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
                                    {flaccGroups.map((group) => (
                                        <div
                                            key={group.key}
                                            className="space-y-2"
                                        >
                                            <p className="text-xs font-medium text-foreground">
                                                {group.title}
                                            </p>
                                            <div className="space-y-1.5">
                                                {group.options.map((opt) => (
                                                    <button
                                                        key={opt.value}
                                                        type="button"
                                                        onClick={() =>
                                                            onChange(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    flacc: {
                                                                        ...prev.flacc,
                                                                        [group.key]:
                                                                            opt.value,
                                                                    },
                                                                }),
                                                            )
                                                        }
                                                        className={`w-full cursor-pointer rounded-md border px-2.5 py-1.5 text-left text-xs transition-colors ${
                                                            nyeriEdukasi.flacc[
                                                                group.key
                                                            ] === opt.value
                                                                ? "border-primary bg-primary text-primary-foreground"
                                                                : "text-foreground hover:bg-muted/50"
                                                        }`}
                                                    >
                                                        {opt.label}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </TabsContent>

                            {/* 4. NIPS */}
                            <TabsContent value="NIPS" className="mt-0">
                                <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
                                    {nipsGroups.map((group) => (
                                        <div
                                            key={group.key}
                                            className="space-y-2"
                                        >
                                            <p className="text-xs font-medium text-foreground">
                                                {group.title}
                                            </p>
                                            <div className="flex flex-wrap gap-1.5">
                                                {group.options.map((opt) => (
                                                    <button
                                                        key={opt.value}
                                                        type="button"
                                                        onClick={() =>
                                                            onChange(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    nips: {
                                                                        ...prev.nips,
                                                                        [group.key]:
                                                                            opt.value,
                                                                    },
                                                                }),
                                                            )
                                                        }
                                                        className={`cursor-pointer rounded-md border px-2.5 py-1.5 text-left text-xs transition-colors ${
                                                            nyeriEdukasi.nips[
                                                                group.key
                                                            ] === opt.value
                                                                ? "border-primary bg-primary text-primary-foreground"
                                                                : "text-foreground hover:bg-muted/50"
                                                        }`}
                                                    >
                                                        {opt.label}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </TabsContent>
                        </Tabs>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setModalNyeriOpen(false)}
                            >
                                Tutup
                            </Button>
                            <Button
                                type="button"
                                onClick={handleTerapkanSkor}
                            >
                                Terapkan Skor
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>

            {/* Kebutuhan Edukasi Pasien & Keluarga */}
            <div className="space-y-1.5">
                <span className="block text-xs font-medium text-foreground">
                    Kebutuhan edukasi pasien &amp; keluarga
                </span>
                <div className="flex flex-wrap items-center gap-2">
                    <Tabs
                        value={nyeriEdukasi.kebutuhanEdukasi}
                        onValueChange={(v) =>
                            onChange((prev) => ({
                                ...prev,
                                kebutuhanEdukasi:
                                    v === "Ada Kebutuhan"
                                        ? "Ada Kebutuhan"
                                        : "Tidak Ada",
                            }))
                        }
                        className="shrink-0"
                    >
                        <TabsList>
                            <TabsTrigger value="Tidak Ada">
                                <span className="text-xs tracking-tight">
                                    Tidak Ada
                                </span>
                            </TabsTrigger>
                            <TabsTrigger value="Ada Kebutuhan">
                                <span className="text-xs tracking-tight">
                                    Ada Kebutuhan
                                </span>
                            </TabsTrigger>
                        </TabsList>
                    </Tabs>

                    {nyeriEdukasi.kebutuhanEdukasi === "Ada Kebutuhan" && (
                        <Input
                            aria-label="Keterangan kebutuhan edukasi"
                            value={nyeriEdukasi.kebutuhanEdukasiKeterangan}
                            onChange={(e) =>
                                onChange((prev) => ({
                                    ...prev,
                                    kebutuhanEdukasiKeterangan: e.target.value,
                                }))
                            }
                            placeholder="Sebutkan kebutuhan edukasi pasien & keluarga"
                            className="h-8 min-w-44 flex-1 text-xs"
                        />
                    )}
                </div>
            </div>
        </div>
    );
}

export function RisikoJatuhDewasaSection({
    umur,
    poliId,
    risikoJatuh,
    onRisikoJatuhChange,
    skriningGizi,
    onSkriningGiziChange,
    nyeriEdukasi,
    onNyeriEdukasiChange,
    resikoTinggi,
    onToggleResikoTinggi,
    isSavingResikoTinggi,
    canSimpanResikoTinggi,
}: RisikoJatuhDewasaSectionProps) {
    const isGiziDewasa = umur === "dewasa";
    const skorGizi = getSkriningGiziScore(skriningGizi, isGiziDewasa);
    const hasilSkriningGizi = getNutritionAssessment(isGiziDewasa, skorGizi);

    const isBerisikoJatuh =
        risikoJatuh.pegangPenopang || risikoJatuh.berjalanTidakSeimbang;

    function handleToggleRisikoJatuh(
        field: "pegangPenopang" | "berjalanTidakSeimbang",
        checked: boolean,
    ) {
        onRisikoJatuhChange((prev) => {
            const next = { ...prev, [field]: checked };
            const autoText = buildAutoLangkahPencegahan(next);
            return {
                ...next,
                langkahPencegahan: autoText,
            };
        });
    }

    function handleHumptyDumptyScoreChange(score: ">=12" | "<12") {
        onRisikoJatuhChange((prev) => {
            const next = { ...prev, humptyDumptyScore: score };
            return {
                ...next,
                langkahPencegahan: buildAutoLangkahPencegahan(next),
            };
        });
    }

    const giziRiskBadgeClass =
        hasilSkriningGizi.riskLevel === "high"
            ? "text-destructive"
            : hasilSkriningGizi.riskLevel === "medium"
              ? "text-warning"
              : "text-primary";

    const giziRiskLabel =
        hasilSkriningGizi.riskLevel === "high"
            ? "Risiko Tinggi"
            : hasilSkriningGizi.riskLevel === "medium"
              ? "Risiko Sedang"
              : "Risiko Rendah";

    const pertanyaanGizi = isGiziDewasa
        ? ([
              ["terlihatKurus", "Apakah pasien terlihat kurus?"],
              ["pakaianLonggar", "Apakah pakaian terasa lebih longgar?"],
              [
                  "kehilanganBb",
                  "Apakah akhir-akhir ini pasien kehilangan berat badan secara tidak sengaja (3-6 bulan terakhir)?",
              ],
              [
                  "penurunanAsupan",
                  "Apakah asupan makan pasien menurun selama 1 minggu terakhir?",
              ],
              [
                  "lemahLelah",
                  "Apakah pasien merasa lemah, lelah, atau tidak bertenaga?",
              ],
              [
                  "penyakitPerubahanMakan",
                  "Apakah pasien menderita penyakit yang mengakibatkan perubahan jumlah atau jenis makanan?",
              ],
          ] as const)
        : ([
              ["anakTampakKurus", "Apakah pasien tampak kurus? (Skor 2)"],
              [
                  "anakPenurunanBeratBadan",
                  "Apakah terdapat penurunan berat badan selama satu bulan terakhir? (Skor 1)",
              ],
              [
                  "anakDiareMuntah",
                  "Apakah terdapat diare ≥ 5 kali/hari atau muntah > 3 kali/hari dalam seminggu terakhir? (Skor 1)",
              ],
              [
                  "anakKondisiBerisikoMalnutrisi",
                  "Apakah terdapat penyakit atau keadaan yang membuat pasien berisiko mengalami malnutrisi? (Skor 1)",
              ],
          ] as const);

    return (
        <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
            {/* KIRI: RISIKO JATUH / ASESMEN HD */}
            {poliId === "hd" ? (
                <Card className="flex min-w-0 flex-col gap-0 py-0 shadow-none">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                        <div className="flex items-center gap-2">
                            <Activity className="size-4 shrink-0 text-muted-foreground" />
                            <CardTitle className="text-sm font-medium">
                                Asesmen Hemodialisis
                            </CardTitle>
                        </div>
                    </CardHeader>

                    <CardContent className="flex flex-1 flex-col justify-between gap-3 p-3">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <Dialog>
                                <DialogTrigger
                                    render={
                                        <Button
                                            type="button"
                                            className="h-8 w-full rounded-lg bg-primary px-3 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                                        />
                                    }
                                >
                                    Pengkajian Nutrisi dan Risiko Jatuh HD
                                </DialogTrigger>
                                <PengkajianNutrisiResikoJatuhHdModal />
                            </Dialog>

                            <Dialog>
                                <DialogTrigger
                                    render={
                                        <Button
                                            type="button"
                                            className="h-8 w-full rounded-lg bg-primary px-3 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                                        />
                                    }
                                >
                                    Peresepan HD
                                </DialogTrigger>
                                <PeresepanHdModal />
                            </Dialog>
                        </div>

                        <NyeriDanEdukasiFields
                            nyeriEdukasi={nyeriEdukasi}
                            onChange={onNyeriEdukasiChange}
                        />
                    </CardContent>
                </Card>
            ) : umur === "anak" ? (
                <Card className="flex min-w-0 flex-col gap-0 py-0 shadow-none">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                        <div className="flex items-center gap-2">
                            <ShieldAlert className="size-4 shrink-0 text-muted-foreground" />
                            <CardTitle className="text-sm font-medium">
                                Risiko Jatuh Anak · Humpty Dumpty
                            </CardTitle>
                        </div>

                        <Badge
                            variant="outline"
                            className={`shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium ${
                                risikoJatuh.humptyDumptyScore === ""
                                    ? "text-warning"
                                    : risikoJatuh.humptyDumptyScore === ">=12"
                                      ? "text-destructive"
                                      : "text-primary"
                            }`}
                        >
                            {risikoJatuh.humptyDumptyScore === ""
                                ? "Belum dinilai"
                                : risikoJatuh.humptyDumptyScore === ">=12"
                                  ? "Risiko Tinggi"
                                  : "Risiko Rendah"}
                        </Badge>
                    </CardHeader>

                    <CardContent className="flex flex-1 flex-col justify-between gap-3 p-3">
                        <div className="space-y-2.5">
                            <div className="space-y-1.5">
                                <span className="block text-xs font-medium text-foreground">
                                    Skor Humpty Dumpty
                                </span>
                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            handleHumptyDumptyScoreChange(
                                                ">=12",
                                            )
                                        }
                                        className={`h-8 justify-start rounded-lg px-3 text-xs font-medium ${
                                            risikoJatuh.humptyDumptyScore ===
                                            ">=12"
                                                ? "border-destructive font-semibold text-destructive"
                                                : "text-foreground"
                                        }`}
                                    >
                                        Skor ≥ 12 (Risiko Tinggi)
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            handleHumptyDumptyScoreChange("<12")
                                        }
                                        className={`h-8 justify-start rounded-lg px-3 text-xs font-medium ${
                                            risikoJatuh.humptyDumptyScore ===
                                            "<12"
                                                ? "border-primary font-medium text-primary"
                                                : "text-foreground"
                                        }`}
                                    >
                                        Skor &lt; 12 (Risiko Rendah)
                                    </Button>
                                </div>
                                <p className="text-[11px] text-muted-foreground">
                                    Risiko tinggi: skor ≥ 12 · Risiko rendah:
                                    skor &lt; 12
                                </p>
                            </div>

                            <div className="space-y-0.5 rounded-lg border p-3">
                                <p className="text-xs font-medium text-foreground">
                                    Kesimpulan risiko jatuh anak
                                </p>
                                {risikoJatuh.humptyDumptyScore === "" ? (
                                    <p className="text-[11px] text-muted-foreground">
                                        Pilih kategori skor untuk menentukan
                                        langkah pencegahan.
                                    </p>
                                ) : (
                                    <p className="whitespace-pre-line text-[11px] leading-relaxed text-muted-foreground">
                                        {getHumptyDumptyEducation(
                                            risikoJatuh.humptyDumptyScore ===
                                                ">=12",
                                        )}
                                    </p>
                                )}
                            </div>
                        </div>

                        <NyeriDanEdukasiFields
                            nyeriEdukasi={nyeriEdukasi}
                            onChange={onNyeriEdukasiChange}
                        />
                    </CardContent>
                </Card>
            ) : (
                <Card className="flex min-w-0 flex-col gap-0 py-0 shadow-none">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                        <div className="flex items-center gap-2">
                            <ShieldAlert className="size-4 shrink-0 text-muted-foreground" />
                            <CardTitle className="text-sm font-medium">
                                Risiko Jatuh Dewasa
                            </CardTitle>
                        </div>

                        <Badge
                            variant="outline"
                            className={`shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium ${
                                isBerisikoJatuh
                                    ? "text-destructive"
                                    : "text-primary"
                            }`}
                        >
                            {isBerisikoJatuh ? "Berisiko" : "Tidak Berisiko"}
                        </Badge>
                    </CardHeader>

                    <CardContent className="flex flex-1 flex-col justify-between gap-3 p-3">
                        <div className="space-y-2.5 leading-relaxed">
                            <div className="flex items-start gap-2">
                                <Checkbox
                                    id="rj-penopang"
                                    checked={risikoJatuh.pegangPenopang}
                                    onCheckedChange={(v) =>
                                        handleToggleRisikoJatuh(
                                            "pegangPenopang",
                                            v === true,
                                        )
                                    }
                                    className="mt-0.5 cursor-pointer"
                                />
                                <Label
                                    htmlFor="rj-penopang"
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    Apakah pasien memegang pinggiran
                                    kursi/meja/benda lain sebagai penopang saat
                                    akan duduk?
                                </Label>
                            </div>

                            <div className="flex items-start gap-2">
                                <Checkbox
                                    id="rj-seimbang"
                                    checked={risikoJatuh.berjalanTidakSeimbang}
                                    onCheckedChange={(v) =>
                                        handleToggleRisikoJatuh(
                                            "berjalanTidakSeimbang",
                                            v === true,
                                        )
                                    }
                                    className="mt-0.5 cursor-pointer"
                                />
                                <Label
                                    htmlFor="rj-seimbang"
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    Cara berjalan pasien saat akan duduk di
                                    kursi. Apakah pasien tampak tidak
                                    seimbang/sempoyongan/limbung?
                                </Label>
                            </div>
                        </div>

                        <NyeriDanEdukasiFields
                            nyeriEdukasi={nyeriEdukasi}
                            onChange={onNyeriEdukasiChange}
                        />
                    </CardContent>
                </Card>
            )}

            {/* KANAN: SKRINING GIZI */}
            <Card className="flex min-w-0 flex-col gap-0 py-0 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                    <div className="flex items-center gap-2">
                        <Stethoscope className="size-4 shrink-0 text-muted-foreground" />
                        <CardTitle className="text-sm font-medium">
                            {isGiziDewasa
                                ? "Skrining Gizi pada Dewasa"
                                : "Skrining Gizi Anak"}
                        </CardTitle>
                    </div>

                    <Badge
                        variant="outline"
                        className="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium text-primary"
                    >
                        Skor: {skorGizi}
                    </Badge>
                </CardHeader>

                <CardContent className="flex flex-1 flex-col justify-between gap-3 p-3">
                    <div className="space-y-2 leading-relaxed">
                        {pertanyaanGizi.map(([key, text]) => (
                            <div key={key} className="flex items-start gap-2">
                                <Checkbox
                                    id={`gizi-${key}`}
                                    checked={skriningGizi[key]}
                                    onCheckedChange={(v) =>
                                        onSkriningGiziChange((prev) => ({
                                            ...prev,
                                            [key]: v === true,
                                        }))
                                    }
                                    className="mt-0.5 cursor-pointer"
                                />
                                <Label
                                    htmlFor={`gizi-${key}`}
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    {text}
                                </Label>
                            </div>
                        ))}
                    </div>

                    <div className="space-y-3">
                        <div className="flex items-center justify-between gap-2 rounded-lg border p-3">
                            <div className="space-y-0.5">
                                <p className="text-xs font-medium text-foreground">
                                    {hasilSkriningGizi.status}
                                </p>
                                <p className="text-[11px] text-muted-foreground">
                                    {hasilSkriningGizi.conclusion}
                                </p>
                            </div>
                            <Badge
                                variant="outline"
                                className={`shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium ${giziRiskBadgeClass}`}
                            >
                                {giziRiskLabel}
                            </Badge>
                        </div>

                        <div className="flex flex-wrap items-center gap-4 px-1">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="gizi-khusus"
                                    checked={resikoTinggi}
                                    disabled={
                                        !canSimpanResikoTinggi ||
                                        isSavingResikoTinggi
                                    }
                                    onCheckedChange={(v) =>
                                        onToggleResikoTinggi(v === true)
                                    }
                                    className="cursor-pointer"
                                />
                                <Label
                                    htmlFor="gizi-khusus"
                                    className="cursor-pointer text-xs font-normal text-destructive"
                                >
                                    Pasien Kondisi Khusus
                                </Label>
                            </div>

                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="gizi-rujuk"
                                    checked={skriningGizi.rujukAhliGizi}
                                    onCheckedChange={(v) =>
                                        onSkriningGiziChange((prev) => ({
                                            ...prev,
                                            rujukAhliGizi: v === true,
                                        }))
                                    }
                                    className="cursor-pointer"
                                />
                                <Label
                                    htmlFor="gizi-rujuk"
                                    className="cursor-pointer text-xs font-normal"
                                >
                                    Rekomendasi Rujuk Ahli Gizi
                                </Label>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
