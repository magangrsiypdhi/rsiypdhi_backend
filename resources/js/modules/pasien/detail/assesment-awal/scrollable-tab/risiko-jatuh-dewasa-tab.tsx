import { router, usePage } from "@inertiajs/react";
import { Activity, ShieldAlert, Stethoscope } from "lucide-react";
import {
    useCallback,
    useEffect,
    useMemo,
    useState,
    type ComponentProps,
    type Dispatch,
    type SetStateAction,
} from "react";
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
import { PengkajianNutrisiResikoJatuhHdModal } from "./pengkajian-nutrisi-resiko-jatuh-hd";
import { PeresepanHdModal } from "./peresepan-hd";
import type {
    NyeriEdukasiState,
    PoliId,
    RisikoJatuhGiziResponse,
    RisikoJatuhSectionOutput,
    RisikoJatuhState,
    SkriningGiziState,
    Umur,
} from "./types";

type RisikoJatuhDewasaSectionProps = {
    pasienId: string;
    medisId: string;
    umur: Umur;
    poliId: PoliId;
    risikoJatuh: RisikoJatuhState;
    setRisikoJatuh: Dispatch<SetStateAction<RisikoJatuhState>>;
    registerGetter?: (getter: () => RisikoJatuhSectionOutput) => void;
    resikoTinggi?: boolean;
    onKondisiKhususChange?: (checked: boolean) => void;
};

const INITIAL_SKRINING_GIZI: SkriningGiziState = {
    terlihatKurus: false,
    pakaianLonggar: false,
    kehilanganBb: false,
    penurunanAsupan: false,
    lemahLelah: false,
    penyakitPerubahanMakan: false,
    anakTampakKurus: false,
    anakPenurunanBeratBadan: false,
    anakDiareMuntah: false,
    anakKondisiBerisikoMalnutrisi: false,
    kondisiKhusus: false,
    rujukAhliGizi: false,
};

const INITIAL_NYERI_EDUKASI: NyeriEdukasiState = {
    tampilkanPanelNyeri: false,
    keluhanNyeri: "Tidak Nyeri",
    skorNyeri: 0,
    kebutuhanEdukasi: "Tidak Ada",
    kebutuhanEdukasiKeterangan: "",
    modalNyeriOpen: false,
    metodeSkala: "Numeric",
    numericScore: "",
    wongBakerScore: 0,
    flacc: { face: 0, legs: 0, activity: 0, cry: 0, consolability: 0 },
    nips: {
        facialExpression: 0,
        cry: 0,
        breathingPatterns: 0,
        arms: 0,
        legs: 0,
        stateOfArousal: 0,
    },
};

function getHumptyDumptyEducation(isHighRisk: boolean): string {
    const supervision =
        "Memberikan edukasi kepada keluarga untuk selalu mendampingi pasien dan membantu mobilisasi.";
    const safeTransport =
        "Jika pasien menggunakan kursi roda/brancard, pastikan roda terkunci dan pengaman brancard selalu dinaikkan.";

    if (isHighRisk) {
        return `${supervision}\n${safeTransport}\nPasangkan tanda risiko jatuh (kalung kuning) dan jelaskan bahwa kalung harus selalu dipakai hingga administrasi rawat jalan selesai.`;
    }

    return `${supervision}\n${safeTransport}`;
}

function getNutritionAssessment(
    isAdult: boolean,
    score: number,
): {
    status: string;
    conclusion: string;
    riskLevel: "low" | "medium" | "high";
} {
    if (isAdult) {
        return score >= 3
            ? {
                  status: "Pasien berisiko malnutrisi",
                  conclusion:
                      "Pasien bersisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan assesmen gizi",
                  riskLevel: "high",
              }
            : {
                  status: "Pasien tidak berisiko malnutrisi",
                  conclusion:
                      "Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi",
                  riskLevel: "low",
              };
    }

    if (score === 0) {
        return {
            status: "Resiko Rendah",
            conclusion:
                "Tidak ada intervensi gizi yang diperlukan. Periksa berat badan secara teratur dan evaluasi risiko gizi setiap minggu (atau menurut kebijakan RS)",
            riskLevel: "low",
        };
    }

    if (score < 4) {
        return {
            status: "Resiko Sedang",
            conclusion:
                "Konsultasikan dg dokter untuk diagnosa lengkap, pertimbangkan intervensi gizi dg ahli gizi. periksa BB 2x seminggu & evaluasi risiko gizi tiap minggu. Bila perlu konsultasikan pada spesialis dokter untuk diagnosa lengkap",
            riskLevel: "medium",
        };
    }

    return {
        status: "Resiko Tinggi",
        conclusion:
            "Konsultasikan kpd dokter dan ahli gizi untuk diagnosis lengkap, serta konsultasikan kpd ahli gizi untuk rekomendasi gizi individu & tindak lanjut",
        riskLevel: "high",
    };
}

function getCalculatedScore(state: NyeriEdukasiState): {
    score: number;
    statusText: string;
} {
    if (state.metodeSkala === "Numeric") {
        const parsed = Number(state.numericScore);
        const hasValue =
            state.numericScore.trim() !== "" && !Number.isNaN(parsed);
        const score = hasValue ? Math.max(0, Math.min(10, parsed)) : 0;
        return {
            score,
            statusText: hasValue
                ? score === 0
                    ? "Tidak Nyeri"
                    : "Nyeri"
                : "Pilih Skala",
        };
    }

    if (state.metodeSkala === "Wong-Baker") {
        const option = wongBakerOptions.find(
            (o) => o.score === state.wongBakerScore,
        );
        const label = option ? option.label.split(" - ")[1] : "Tidak Sakit";
        return { score: state.wongBakerScore, statusText: label };
    }

    if (state.metodeSkala === "FLACC") {
        const score =
            state.flacc.face +
            state.flacc.legs +
            state.flacc.activity +
            state.flacc.cry +
            state.flacc.consolability;
        return { score, statusText: score === 0 ? "Tidak Nyeri" : "Ada Nyeri" };
    }

    const score =
        state.nips.facialExpression +
        state.nips.cry +
        state.nips.breathingPatterns +
        state.nips.arms +
        state.nips.legs +
        state.nips.stateOfArousal;

    return {
        score,
        statusText: score === 0 ? "Tidak Perlu Intervensi" : "Perlu Intervensi",
    };
}

type NyeriDanEdukasiFieldsProps = {
    nyeriEdukasi: NyeriEdukasiState;
    setNyeriEdukasi: Dispatch<SetStateAction<NyeriEdukasiState>>;
};

function NyeriDanEdukasiFields({
    nyeriEdukasi,
    setNyeriEdukasi,
}: NyeriDanEdukasiFieldsProps) {
    const computedNyeri = useMemo(
        () => getCalculatedScore(nyeriEdukasi),
        [nyeriEdukasi],
    );

    function handleKeluhanChange(value: string) {
        const nextValue = value === "Ada Nyeri" ? "Ada Nyeri" : "Tidak Nyeri";
        setNyeriEdukasi((prev) => ({
            ...prev,
            keluhanNyeri: nextValue,
            skorNyeri: nextValue === "Ada Nyeri" ? computedNyeri.score : 0,
            modalNyeriOpen: nextValue === "Ada Nyeri",
        }));
    }

    function handleTerapkanSkor() {
        setNyeriEdukasi((prev) => {
            const nextComputed = getCalculatedScore(prev);
            return {
                ...prev,
                skorNyeri: nextComputed.score,
                keluhanNyeri:
                    nextComputed.score > 0 ? "Ada Nyeri" : "Tidak Nyeri",
                modalNyeriOpen: false,
            };
        });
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

                <Dialog
                    open={nyeriEdukasi.modalNyeriOpen}
                    onOpenChange={(open) =>
                        setNyeriEdukasi((prev) => ({
                            ...prev,
                            modalNyeriOpen: open,
                        }))
                    }
                >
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
                    <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-4xl">
                        <DialogHeader className="flex flex-row items-start justify-between gap-2 space-y-0 pr-6">
                            <div className="space-y-0.5">
                                <DialogTitle className="text-sm font-medium">
                                    Metode Skala Nyeri
                                </DialogTitle>
                                <DialogDescription className="text-xs">
                                    Pilih instrumen pengukuran nyeri yang sesuai
                                    dengan usia dan kondisi pasien
                                </DialogDescription>
                            </div>

                            <Badge
                                variant="outline"
                                className="shrink-0 rounded-md px-2.5 py-0.5 text-[11px] font-medium text-warning"
                            >
                                Skor {computedNyeri.score} ·{" "}
                                {computedNyeri.statusText}
                            </Badge>
                        </DialogHeader>

                        <Tabs
                            value={nyeriEdukasi.metodeSkala}
                            onValueChange={(v) =>
                                setNyeriEdukasi((prev) => ({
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
                                            setNyeriEdukasi((prev) => ({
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
                                                setNyeriEdukasi((prev) => ({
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
                                                            setNyeriEdukasi(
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
                                                            setNyeriEdukasi(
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
                                size="xs"
                                onClick={() =>
                                    setNyeriEdukasi((prev) => ({
                                        ...prev,
                                        modalNyeriOpen: false,
                                    }))
                                }
                                className="h-7 px-3 text-xs"
                            >
                                Tutup
                            </Button>
                            <Button
                                type="button"
                                size="xs"
                                onClick={handleTerapkanSkor}
                                className="h-7 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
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
                            setNyeriEdukasi((prev) => ({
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
                                setNyeriEdukasi((prev) => ({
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

type RenderRisikoJatuhProps = {
    umur: Umur;
    poliId: PoliId;
    risikoJatuh: RisikoJatuhState;
    setRisikoJatuh: Dispatch<SetStateAction<RisikoJatuhState>>;
    skriningGizi: SkriningGiziState;
    setSkriningGizi: Dispatch<SetStateAction<SkriningGiziState>>;
    nyeriEdukasi: NyeriEdukasiState;
    setNyeriEdukasi: Dispatch<SetStateAction<NyeriEdukasiState>>;
    isGiziDewasa: boolean;
    skorGizi: number;
    hasilSkriningGizi: ReturnType<typeof getNutritionAssessment>;
    resikoTinggi?: boolean;
    onKondisiKhususChange?: (checked: boolean) => void;
    onToggleResikoTinggi: (checked: boolean) => void;
    isSavingResikoTinggi: boolean;
    canSimpanResikoTinggi: boolean;
};

function RenderRisikoJatuh({
    umur,
    poliId,
    risikoJatuh,
    setRisikoJatuh,
    skriningGizi,
    setSkriningGizi,
    nyeriEdukasi,
    setNyeriEdukasi,
    isGiziDewasa,
    skorGizi,
    hasilSkriningGizi,
    resikoTinggi,
    onKondisiKhususChange,
    onToggleResikoTinggi,
    isSavingResikoTinggi,
    canSimpanResikoTinggi,
}: RenderRisikoJatuhProps) {
    const isBerisikoJatuh =
        risikoJatuh.pegangPenopang || risikoJatuh.berjalanTidakSeimbang;

    function handleToggleRisikoJatuh(
        field: "pegangPenopang" | "berjalanTidakSeimbang",
        checked: boolean,
    ) {
        setRisikoJatuh((prev) => {
            const next = { ...prev, [field]: checked };
            const berisiko = next.pegangPenopang || next.berjalanTidakSeimbang;
            return {
                ...next,
                langkahPencegahan: berisiko
                    ? prev.langkahPencegahan ||
                      "Dekatkan bel panggil, pasang pengaman tempat tidur, orientasi lingkungan, dan dampingi saat mobilisasi."
                    : "",
            };
        });
    }

    function handleHumptyDumptyScoreChange(score: ">=12" | "<12") {
        setRisikoJatuh((prev) => ({
            ...prev,
            humptyDumptyScore: score,
            langkahPencegahan: getHumptyDumptyEducation(score === ">=12"),
        }));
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
        <>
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
                            setNyeriEdukasi={setNyeriEdukasi}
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
                            setNyeriEdukasi={setNyeriEdukasi}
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
                            setNyeriEdukasi={setNyeriEdukasi}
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
                                        setSkriningGizi((prev) => ({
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
                                    checked={
                                        resikoTinggi ??
                                        skriningGizi.kondisiKhusus
                                    }
                                    disabled={
                                        !canSimpanResikoTinggi ||
                                        isSavingResikoTinggi
                                    }
                                    onCheckedChange={(v) => {
                                        const checked = v === true;
                                        setSkriningGizi((prev) => ({
                                            ...prev,
                                            kondisiKhusus: checked,
                                        }));
                                        onKondisiKhususChange?.(checked);
                                        onToggleResikoTinggi(checked);
                                    }}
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
                                        setSkriningGizi((prev) => ({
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
        </>
    );
}

export function RisikoJatuhDewasaSection({
    pasienId,
    medisId,
    umur,
    poliId,
    risikoJatuh,
    setRisikoJatuh,
    registerGetter,
    resikoTinggi,
    onKondisiKhususChange,
}: RisikoJatuhDewasaSectionProps) {
    const { props } = usePage<{
        risikoJatuhGizi?: RisikoJatuhGiziResponse | null;
    }>();
    const data = props.risikoJatuhGizi;
    const [isSavingResikoTinggi, setIsSavingResikoTinggi] = useState(false);

    const [skriningGizi, setSkriningGizi] = useState<SkriningGiziState>(
        INITIAL_SKRINING_GIZI,
    );
    const [nyeriEdukasi, setNyeriEdukasi] = useState<NyeriEdukasiState>(
        INITIAL_NYERI_EDUKASI,
    );
    const [asesmenHd, setAsesmenHd] = useState<Record<string, unknown> | null>(
        null,
    );

    useEffect(() => {
        if (typeof resikoTinggi === "boolean") {
            setSkriningGizi((prev) =>
                prev.kondisiKhusus === resikoTinggi
                    ? prev
                    : { ...prev, kondisiKhusus: resikoTinggi },
            );
        }
    }, [resikoTinggi]);

    useEffect(() => {
        if (!data) return;

        const rj = data.risiko_jatuh;
        if (rj) {
            const rawScore = String(rj.humpty_dumpty_score ?? "").trim();
            const mappedHdScore: RisikoJatuhState["humptyDumptyScore"] =
                rawScore === "1" || rawScore === ">=12"
                    ? ">=12"
                    : rawScore === "0" || rawScore === "<12"
                      ? "<12"
                      : "";

            setRisikoJatuh((prev) => ({
                ...prev,
                pegangPenopang: Boolean(rj.pegang_penopang),
                berjalanTidakSeimbang: Boolean(rj.berjalan_tidak_seimbang),
                humptyDumptyScore: mappedHdScore,
                langkahPencegahan: prev.langkahPencegahan || rj.hasil || "",
            }));
        }

        const gizi = data.skrining_gizi;
        if (gizi) {
            setSkriningGizi((prev) => ({
                ...prev,
                terlihatKurus: Boolean(gizi.terlihat_kurus),
                pakaianLonggar: Boolean(gizi.pakaian_longgar),
                kehilanganBb: Boolean(gizi.kehilangan_bb),
                penurunanAsupan: Boolean(gizi.penurunan_asupan),
                lemahLelah: Boolean(gizi.lemah_lelah),
                penyakitPerubahanMakan: Boolean(gizi.penyakit_perubahan_makan),
                anakTampakKurus: Boolean(gizi.anak_tampak_kurus),
                anakPenurunanBeratBadan: Boolean(
                    gizi.anak_penurunan_berat_badan,
                ),
                anakDiareMuntah: Boolean(gizi.anak_diare_muntah),
                anakKondisiBerisikoMalnutrisi: Boolean(
                    gizi.anak_kondisi_berisiko_malnutrisi,
                ),
                kondisiKhusus: Boolean(gizi.kondisi_khusus),
                rujukAhliGizi: Boolean(gizi.rujuk_ahli_gizi),
            }));
        }

        const nyeri = data.nyeri;
        if (nyeri) {
            const nyeriLower = (nyeri.nyeri ?? "").trim().toLowerCase();
            const isAdaNyeri = ["ya", "ada", "ada nyeri"].includes(nyeriLower);
            const metode = nyeri.metode;
            const nilaiNumber = Number(nyeri.nilai);

            setNyeriEdukasi((prev) => ({
                ...prev,
                keluhanNyeri: isAdaNyeri ? "Ada Nyeri" : "Tidak Nyeri",
                skorNyeri: Number.isFinite(nilaiNumber)
                    ? nilaiNumber
                    : prev.skorNyeri,
                metodeSkala:
                    metode === "Numeric" ||
                    metode === "Wong-Baker" ||
                    metode === "FLACC" ||
                    metode === "NIPS"
                        ? metode
                        : prev.metodeSkala,
                numericScore:
                    metode === "Numeric" && typeof nyeri.nilai === "string"
                        ? nyeri.nilai
                        : prev.numericScore,
                wongBakerScore:
                    metode === "Wong-Baker" &&
                    [0, 2, 4, 6, 8, 10].includes(nilaiNumber)
                        ? (nilaiNumber as NyeriEdukasiState["wongBakerScore"])
                        : prev.wongBakerScore,
            }));
        }

        const edukasi = data.kebutuhan_edukasi;
        if (edukasi) {
            const edukasiLower = (edukasi.ada ?? "").trim().toLowerCase();
            const isAdaEdukasi = ["ada", "ada kebutuhan"].includes(
                edukasiLower,
            );

            setNyeriEdukasi((prev) => ({
                ...prev,
                kebutuhanEdukasi: isAdaEdukasi ? "Ada Kebutuhan" : "Tidak Ada",
                kebutuhanEdukasiKeterangan:
                    edukasi.keterangan ?? prev.kebutuhanEdukasiKeterangan,
            }));
        }

        const hd = data.hemodialisis;
        if (hd) setAsesmenHd(hd);
    }, [data, setRisikoJatuh]);

    const saveResikoTinggiMutation = {
        isPending: isSavingResikoTinggi,
        mutate: (checked: boolean) => {
            if (!pasienId || !medisId) return;

            router.post(
                `/dashboard/rawat_jalan/pasien/${pasienId}/asesmen_awal/keperawatan/resiko_tinggi`,
                {
                    medis_id: medisId,
                    resiko_tinggi: checked,
                },
                {
                    preserveScroll: true,
                    preserveState: true,
                    only: ["keperawatan", "risikoJatuhGizi", "flash"],
                    onStart: () => setIsSavingResikoTinggi(true),
                    onFinish: () => setIsSavingResikoTinggi(false),
                },
            );
        },
    };

    const isGiziDewasa = umur === "dewasa";

    const skorGizi = isGiziDewasa
        ? [
              skriningGizi.terlihatKurus,
              skriningGizi.pakaianLonggar,
              skriningGizi.kehilanganBb,
              skriningGizi.penurunanAsupan,
              skriningGizi.lemahLelah,
              skriningGizi.penyakitPerubahanMakan,
          ].filter(Boolean).length
        : (skriningGizi.anakTampakKurus ? 2 : 0) +
          (skriningGizi.anakPenurunanBeratBadan ? 1 : 0) +
          (skriningGizi.anakDiareMuntah ? 1 : 0) +
          (skriningGizi.anakKondisiBerisikoMalnutrisi ? 1 : 0);

    const hasilSkriningGizi = getNutritionAssessment(isGiziDewasa, skorGizi);

    useEffect(() => {
        registerGetter?.(() => ({
            risikoJatuh,
            skriningGizi,
            nyeriEdukasi,
            giziAssessment: {
                jenis: isGiziDewasa ? "dewasa" : "anak",
                skor: skorGizi,
                keterangan: hasilSkriningGizi.status,
                kesimpulan: hasilSkriningGizi.conclusion,
            },
            asesmenHd,
        }));
    }, [
        risikoJatuh,
        skriningGizi,
        nyeriEdukasi,
        isGiziDewasa,
        skorGizi,
        hasilSkriningGizi.status,
        hasilSkriningGizi.conclusion,
        asesmenHd,
        registerGetter,
    ]);

    const handleToggleResikoTinggi = useCallback(
        (checked: boolean) => {
            saveResikoTinggiMutation.mutate(checked);
        },
        [saveResikoTinggiMutation],
    );

    return (
        <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
            <RenderRisikoJatuh
                umur={umur}
                poliId={poliId}
                risikoJatuh={risikoJatuh}
                setRisikoJatuh={setRisikoJatuh}
                skriningGizi={skriningGizi}
                setSkriningGizi={setSkriningGizi}
                nyeriEdukasi={nyeriEdukasi}
                setNyeriEdukasi={setNyeriEdukasi}
                isGiziDewasa={isGiziDewasa}
                skorGizi={skorGizi}
                hasilSkriningGizi={hasilSkriningGizi}
                resikoTinggi={resikoTinggi}
                onKondisiKhususChange={onKondisiKhususChange}
                onToggleResikoTinggi={handleToggleResikoTinggi}
                isSavingResikoTinggi={saveResikoTinggiMutation.isPending}
                canSimpanResikoTinggi={Boolean(pasienId && medisId)}
            />
        </div>
    );
}
