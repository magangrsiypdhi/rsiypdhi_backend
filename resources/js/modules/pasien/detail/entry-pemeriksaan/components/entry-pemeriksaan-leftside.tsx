import {
    Activity,
    AlertCircle,
    ClipboardList,
    FileCheck2,
    FileText,
    FolderOpen,
    HeartPulse,
    Pill,
    Printer,
    Save,
    Stethoscope,
    type LucideIcon,
} from "lucide-react";
import { useMemo } from "react";
import { Button } from "~/components/ui/button";
import { Card } from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
import { Item, ItemContent, ItemMedia, ItemTitle } from "~/components/ui/item";
import { Label } from "~/components/ui/label";
import { ScrollArea } from "~/components/ui/scroll-area";
import type { SetURLSearchParams } from "~/lib/router";
import { cn } from "~/lib/utils";

export type BagianPengisianId =
    | "anamnesa"
    | "vital_sign"
    | "permasalahan_medis"
    | "layanan_kedokteran"
    | "diagnosa_prosedur"
    | "resep_obat"
    | "tata_laksana"
    | "tindakan_billing"
    | "catatan_penting_status"
    | "penunjang_histori";

export type DiagnosaItem = {
    id: string;
    kodeIcd10: string;
    nama: string;
    prioritas: "Primer" | "Sekunder" | "Banding";
};

export type ProsedurItem = {
    id: string;
    kodeIcd9: string;
    nama: string;
};

export type MasalahMedisItem = {
    id: string;
    masalah: string;
    sasaran: string;
};

export type ResepItem = {
    id: string;
    kodeObat: string;
    namaObat: string;
    jumlah: string;
    aturanPakai: string;
    catatan: string;
    isRacikan: boolean;
    detailRacikan?: string;
};

export type TindakanItem = {
    id: string;
    kodeTindakan: string;
    namaTindakan: string;
    mode: "Reguler" | "Cito";
    keterangan: string;
};

export type PemeriksaanUIState = {
    // Identitas & Konteks
    noRm: string;
    namaPasien: string;
    jenisLayanan: "RAWAT JALAN" | "RAWAT INAP";
    poliId: string;
    namaPoli: string;
    tanggal: string;
    jam: string;
    isPrb: boolean;
    konsulLabel: string;

    // 1. Anamnesa & Pemeriksaan Fisik
    keluhanUtama: string;
    rps: string;
    rpd: string;
    rpk: string;
    informasiLain: string;
    alergi: string;
    keadaanUmum: string;
    kesadaran: string;
    pfKepala: string;
    pfLeher: string;
    pfThorax: string;
    pfCor: string;
    pfPulmo: string;
    pfAbdomen: string;
    pfEkstremitas: string;
    pfStatusLokalis: string;
    pfStatusMental: string;
    pfPemLain: string;

    // 2. Vital Sign
    tensi: string;
    nadi: string;
    resp: string;
    suhu: string;
    spo2: string;
    nyeri: string;
    bb: string;
    tb: string;
    lk: string;

    // 3. Permasalahan Medis
    masalahList: MasalahMedisItem[];
    tolakUkur: string;

    // 4. Diagnosa & Prosedur
    diagnosaList: DiagnosaItem[];
    prosedurList: ProsedurItem[];

    // 5. Resep Obat
    resepList: ResepItem[];
    isIter: boolean;
    tglIter: string;

    // 6. Tata Laksana
    preventif: string;
    promotif: string;
    rehabilitatif: string;
    kuratifTambahan: string;
    rencanaPenunjang: string;
    intervensiSpiritual: string;
    ketIntSpiritual: string;
    ketPulang: string;
    ketPulangDetail: string;
    edukasiKepada: "pasien" | "keluarga" | "tidak";
    namaKeluarga: string;
    hubunganKeluarga: string;
    alasanEdukasi: string;
    // Rehab Medis (KFR)
    terapiFT: boolean;
    terapiOT: boolean;
    terapiTW: boolean;
    rehabAnjuran: string;
    rehabEvaluasi: string;
    rehabTindakan: string;
    rehabFrekuensi: string;
    rehabSuspekPenyakitKerja: "Ya" | "Tidak";

    // 7. Tindakan Billing
    tindakanList: TindakanItem[];

    // 8. Catatan Penting & Status
    catatanPenting: string;
    statusKasus: "baru" | "lama";
    sifatPenyakit: "akut" | "kronis";
    isPrmrj: boolean;
    kewaspadaan: string[];
    tingkatPenularan: "tidak-menular" | "menular" | "mudah-menular";
    ruangIsolasi: "ya" | "tidak";
    sendToCppt: boolean;
};

export const initialPemeriksaanState: PemeriksaanUIState = {
    noRm: "135157",
    namaPasien: "Pasien Tanpa Nama",
    jenisLayanan: "RAWAT JALAN",
    poliId: "PO01",
    namaPoli: "Poli Penyakit Dalam",
    tanggal: "07/12/2026",
    jam: "10:50",
    isPrb: false,
    konsulLabel: "",

    keluhanUtama: "",
    rps: "",
    rpd: "",
    rpk: "",
    informasiLain: "",
    alergi: "",
    keadaanUmum: "Baik",
    kesadaran: "Compos Mentis",
    pfKepala: "",
    pfLeher: "",
    pfThorax: "",
    pfCor: "",
    pfPulmo: "",
    pfAbdomen: "",
    pfEkstremitas: "",
    pfStatusLokalis: "",
    pfStatusMental: "",
    pfPemLain: "",

    tensi: "",
    nadi: "",
    resp: "",
    suhu: "",
    spo2: "",
    nyeri: "",
    bb: "",
    tb: "",
    lk: "",

    masalahList: [],
    tolakUkur: "",

    diagnosaList: [],
    prosedurList: [],

    resepList: [],
    isIter: false,
    tglIter: "",

    preventif: "",
    promotif: "",
    rehabilitatif: "",
    kuratifTambahan: "",
    rencanaPenunjang: "",
    intervensiSpiritual: "",
    ketIntSpiritual: "",
    ketPulang: "",
    ketPulangDetail: "",
    edukasiKepada: "pasien",
    namaKeluarga: "",
    hubunganKeluarga: "",
    alasanEdukasi: "",

    terapiFT: false,
    terapiOT: false,
    terapiTW: false,
    rehabAnjuran: "",
    rehabEvaluasi: "",
    rehabTindakan: "",
    rehabFrekuensi: "",
    rehabSuspekPenyakitKerja: "Tidak",

    tindakanList: [],

    catatanPenting: "",
    statusKasus: "baru",
    sifatPenyakit: "akut",
    isPrmrj: false,
    kewaspadaan: [],
    tingkatPenularan: "tidak-menular",
    ruangIsolasi: "tidak",
    sendToCppt: false,
};

type BagianPengisianItem = {
    id: BagianPengisianId;
    label: string;
    icon: LucideIcon;
};

const VALID_BAGIAN_IDS: BagianPengisianId[] = [
    "anamnesa",
    "vital_sign",
    "permasalahan_medis",
    "layanan_kedokteran",
    "diagnosa_prosedur",
    "resep_obat",
    "tata_laksana",
    "tindakan_billing",
    "catatan_penting_status",
    "penunjang_histori",
];

function resolveActiveTab(tabParam: string | null): BagianPengisianId {
    if (!tabParam || tabParam === "anamnesa_fisik") return "anamnesa";
    if (VALID_BAGIAN_IDS.includes(tabParam as BagianPengisianId)) {
        return tabParam as BagianPengisianId;
    }
    return "anamnesa";
}

type Props = {
    searchParams: URLSearchParams;
    setSearchParams: SetURLSearchParams;
    state: PemeriksaanUIState;
    onUpdate: <K extends keyof PemeriksaanUIState>(
        key: K,
        value: PemeriksaanUIState[K],
    ) => void;
    onSimpan?: () => void;
    isSubmitting?: boolean;
    onCetakResume?: () => void;
};

export default function EntryPemeriksaanLeftside({
    searchParams,
    setSearchParams,
    state,
    onUpdate,
    onSimpan,
    isSubmitting = false,
    onCetakResume,
}: Props) {
    const activeId = resolveActiveTab(searchParams.get("tab"));
    const isPoliRehab = ["PO10", "PO17", "PO23", "PO19"].includes(state.poliId);

    const bagianPengisianTabs: BagianPengisianItem[] = useMemo(() => {
        return [
            {
                id: "anamnesa",
                label: "Anamnesa",
                icon: ClipboardList,
            },
            {
                id: "vital_sign",
                label: "Vital Sign",
                icon: HeartPulse,
            },
            {
                id: "permasalahan_medis",
                label: "Permasalahan Medis",
                icon: AlertCircle,
            },
            {
                id: "layanan_kedokteran",
                label: "Layanan Kedokteran",
                icon: AlertCircle,
            },
            {
                id: "diagnosa_prosedur",
                label: "Diagnosa & Prosedur",
                icon: Stethoscope,
            },
            {
                id: "resep_obat",
                label: "Resep Obat",
                icon: Pill,
            },
            {
                id: "tata_laksana",
                label: isPoliRehab ? "Tata Laksana KFR" : "Tata Laksana",
                icon: FileCheck2,
            },
            {
                id: "tindakan_billing",
                label: "Tindakan Billing",
                icon: Activity,
            },
            {
                id: "catatan_penting_status",
                label: "Catatan Penting & Status",
                icon: FileText,
            },
            {
                id: "penunjang_histori",
                label: "Penunjang & Histori",
                icon: FolderOpen,
            },
        ];
    }, [isPoliRehab]);

    return (
        <div className="flex h-full flex-col gap-2">
            {/* DAFTAR BAGIAN PENGISIAN & RINGKASAN */}
            <Card className="flex h-full min-h-0 flex-1 flex-col gap-0 overflow-hidden py-0">
                <ScrollArea className="min-h-0 flex-1">
                    <div className="flex flex-col p-1.5">
                        {bagianPengisianTabs.map((tab) => {
                            const Icon = tab.icon;
                            const isActive = activeId === tab.id;

                            return (
                                <Item
                                    key={tab.id}
                                    size="xs"
                                    variant={isActive ? "muted" : "default"}
                                    onClick={() => {
                                        setSearchParams(
                                            (old) => {
                                                const next =
                                                    new URLSearchParams(old);
                                                next.set("tab", tab.id);
                                                return next;
                                            },
                                            { replace: true },
                                        );
                                    }}
                                    className={cn(
                                        "w-full cursor-pointer items-center justify-between gap-2 px-2.5 py-2 text-left transition-colors",
                                        isActive
                                            ? "bg-muted ring ring-foreground/10 font-medium text-foreground"
                                            : "hover:bg-muted/20",
                                    )}
                                >
                                    <div className="flex min-w-0 items-center gap-2">
                                        <ItemMedia
                                            variant="icon"
                                            className="shrink-0"
                                        >
                                            <Icon className="size-3.5" />
                                        </ItemMedia>
                                        <ItemContent className="min-w-0">
                                            <ItemTitle className="truncate text-xs leading-none">
                                                {tab.label}
                                            </ItemTitle>
                                        </ItemContent>
                                    </div>
                                </Item>
                            );
                        })}
                    </div>
                </ScrollArea>

                {/* FOOTER AKSI GLOBAL */}
                <div className="space-y-2 border-t bg-muted/20 p-2">
                    <div className="flex items-center gap-2 px-1">
                        <Checkbox
                            id="send-cppt"
                            checked={state.sendToCppt}
                            onCheckedChange={(checked) =>
                                onUpdate("sendToCppt", Boolean(checked))
                            }
                        />
                        <Label
                            htmlFor="send-cppt"
                            className="cursor-pointer text-xs font-normal text-muted-foreground"
                        >
                            Kirim otomatis ke CPPT
                        </Label>
                    </div>

                    <div className="flex items-center gap-1.5">
                        <Button
                            type="button"
                            size="sm"
                            onClick={onSimpan}
                            disabled={isSubmitting}
                            className="h-8 flex-1 gap-1.5 text-xs"
                        >
                            <Save className="size-3.5" />
                            {isSubmitting ? "Menyimpan..." : "Simpan & Selesai"}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            onClick={onCetakResume}
                            title="Cetak Resume Medis"
                            className="h-8 w-8 shrink-0"
                        >
                            <Printer className="size-3.5" />
                        </Button>
                    </div>
                </div>
            </Card>
        </div>
    );
}
