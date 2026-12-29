import { router, usePage } from "@inertiajs/react";
import { Pill, Plus, Trash2, X } from "lucide-react";
import {
    type Dispatch,
    type ReactNode,
    type SetStateAction,
    useCallback,
    useEffect,
    useRef,
    useState,
} from "react";
import { useInView } from "react-intersection-observer";
import { useParams, useSearchParams } from "~/lib/router";
import { Button } from "~/components/ui/button";
import { Card, CardContent } from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "~/components/ui/table";
import { toast } from "~/components/ui/toast";
import type { UserAuth } from "~/lib/types";
import { AsesmenLanjutanSection } from "./asesmen-lanjutan-tab";
import { AsesmenPsikologisSection } from "./asesmen-psikologis-tab";
import { PengkajianKeperawatanSection } from "./pengkajian-keperawatan-tab";
import { PengkajianSpiritualSection } from "./pengkajian-spiritual-tab";
import { RisikoJatuhDewasaSection } from "./risiko-jatuh-dewasa-tab";
import { TindakanDiagnosaSection } from "./tindakan-diagnosa-tab";
import type {
    AlergiItem,
    AsesmenAwalSectionId,
    AsesmenKeperawatanResponse,
    MasterObatItem,
    PengkajianKeperawatanResponse,
    PengkajianKeperawatanState,
    PoliId,
    PsikososialState,
    RekonsiliasiItem,
    RisikoJatuhGiziResponse,
    RisikoJatuhSectionOutput,
    RisikoJatuhState,
    SpiritualState,
    Umur,
} from "./types";

type SectionObserverProps = {
    id: AsesmenAwalSectionId;
    root: Element | null;
    onActive?: (id: AsesmenAwalSectionId) => void;
    children: ReactNode;
};

type AssesmentKeperawatanTabProps = {
    scrollRoot?: Element | null;
    onActiveSectionChange?: (sectionId: AsesmenAwalSectionId) => void;
    onRegisterSave?: (handler: () => Promise<void>) => void;
    onSavingChange?: Dispatch<SetStateAction<boolean>>;
};

function SectionObserver({
    id,
    root,
    onActive,
    children,
}: SectionObserverProps) {
    const { ref } = useInView({
        root,
        rootMargin: "-15% 0px -75% 0px",
        onChange: (inView) => {
            if (inView) onActive?.(id);
        },
    });

    return (
        <section ref={ref} id={id} className="scroll-mt-3">
            {children}
        </section>
    );
}

function cekUmurPasienEnums(umurParam: string | null): Umur {
    if (!umurParam) return "dewasa";
    const parsed = Number(umurParam);
    return !Number.isNaN(parsed) && parsed <= 17 ? "anak" : "dewasa";
}

function getRegisteredState<T>(getter: (() => T) | null, label: string): T {
    if (!getter) {
        throw new Error(`Bagian ${label} belum siap, coba lagi sebentar.`);
    }

    return getter();
}

function buildAlergiText(list: AlergiItem[]): string {
    return list
        .map((item) =>
            [
                item.jenisAlergi
                    ? `${item.jenisAlergi}: ${item.jenisAlergi}`
                    : item.jenisAlergi,
                item.pemicu,
                item.keterangan,
            ]
                .filter(Boolean)
                .join(" - "),
        )
        .filter(Boolean)
        .join("; ");
}

export default function AssesmentKeperawatan({
    scrollRoot = null,
    onActiveSectionChange,
    onRegisterSave,
    onSavingChange,
}: AssesmentKeperawatanTabProps = {}) {
    const { pasien_id: paramPasienId = "" } = useParams<{
        pasien_id: string;
    }>();
    const [sp] = useSearchParams();
    const { props } = usePage<{
        auth: { user: UserAuth };
        pasien_id?: string;
        medis_id?: string;
        banner?: { visit?: { poli_id?: string; is_hd?: boolean } } | null;
        keperawatan?: AsesmenKeperawatanResponse | null;
        pengkajianKeperawatan?: PengkajianKeperawatanResponse | null;
        risikoJatuhGizi?: RisikoJatuhGiziResponse | null;
        masterObat?: MasterObatItem[];
    }>();

    const pasienId = props.pasien_id ?? paramPasienId;
    const medisId =
        sp.get("trx_id") ??
        sp.get("medisId") ??
        sp.get("medis_id") ??
        props.medis_id ??
        "";
    const drId = sp.get("dr_id") ?? props.auth.user.dr_id ?? "";
    const poliId = (sp.get("poli-id") ??
        (props.banner?.visit?.is_hd ? "hd" : "non-hd")) as PoliId;
    const isHd = poliId === "hd";
    const umur = cekUmurPasienEnums(sp.get("umur"));

    const [risikoJatuh, setRisikoJatuh] = useState<RisikoJatuhState>({
        pegangPenopang: false,
        berjalanTidakSeimbang: false,
        humptyDumptyScore: "",
        langkahPencegahan: "",
    });
    const [resikoTinggi, setResikoTinggi] = useState(false);
    const [riwayatPengobatan, setRiwayatPengobatan] = useState(false);
    const [obatDipakai, setObatDipakai] = useState("");
    const [rekonsiliasiList, setRekonsiliasiList] = useState<
        RekonsiliasiItem[]
    >([]);

    const [isRekonsiliasiOpen, setIsRekonsiliasiOpen] = useState(false);
    const [namaObat, setNamaObat] = useState("");
    const [keywordObat, setKeywordObat] = useState("");
    const [debouncedKeywordObat, setDebouncedKeywordObat] = useState("");
    const [dosisObat, setDosisObat] = useState("");
    const [penggunaanTerakhir, setPenggunaanTerakhir] = useState("");
    const [isSavingResikoTinggi, setIsSavingResikoTinggi] = useState(false);
    const [isAddingRekonsiliasi, setIsAddingRekonsiliasi] = useState(false);
    const [isDeletingRekonsiliasi, setIsDeletingRekonsiliasi] = useState(false);
    const [isSavingAll, setIsSavingAll] = useState(false);

    const pengkajianGetterRef = useRef<
        (() => PengkajianKeperawatanState) | null
    >(null);
    const risikoGetterRef = useRef<(() => RisikoJatuhSectionOutput) | null>(
        null,
    );
    const psikososialGetterRef = useRef<(() => PsikososialState) | null>(null);
    const spiritualGetterRef = useRef<(() => SpiritualState) | null>(null);
    const tindakanGetterRef = useRef<(() => string) | null>(null);

    const registerPengkajianGetter = useCallback(
        (getter: () => PengkajianKeperawatanState) => {
            pengkajianGetterRef.current = getter;
        },
        [],
    );
    const registerRisikoGetter = useCallback(
        (getter: () => RisikoJatuhSectionOutput) => {
            risikoGetterRef.current = getter;
        },
        [],
    );
    const registerPsikososialGetter = useCallback(
        (getter: () => PsikososialState) => {
            psikososialGetterRef.current = getter;
        },
        [],
    );
    const registerSpiritualGetter = useCallback(
        (getter: () => SpiritualState) => {
            spiritualGetterRef.current = getter;
        },
        [],
    );
    const registerTindakanGetter = useCallback((getter: () => string) => {
        tindakanGetterRef.current = getter;
    }, []);

    const asesmenData = props.keperawatan;

    useEffect(() => {
        if (!asesmenData) return;

        setResikoTinggi(Boolean(asesmenData.resiko_tinggi));
        setRekonsiliasiList(
            Array.isArray(asesmenData.rekonsiliasi_list)
                ? asesmenData.rekonsiliasi_list
                : [],
        );
    }, [asesmenData]);

    useEffect(() => {
        const timer = setTimeout(() => {
            setDebouncedKeywordObat(keywordObat.trim());
        }, 300);

        return () => clearTimeout(timer);
    }, [keywordObat]);

    const [isFetchingObat, setIsFetchingObat] = useState(false);

    useEffect(() => {
        if (
            !pasienId ||
            !isRekonsiliasiOpen ||
            debouncedKeywordObat.length === 0
        )
            return;

        router.reload({
            data: { obat_q: debouncedKeywordObat },
            only: ["masterObat"],
            onStart: () => setIsFetchingObat(true),
            onFinish: () => setIsFetchingObat(false),
        });
    }, [pasienId, isRekonsiliasiOpen, debouncedKeywordObat]);

    const masterObatList =
        debouncedKeywordObat.length > 0 ? (props.masterObat ?? []) : [];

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

    const addRekonsiliasiMutation = {
        isPending: isAddingRekonsiliasi,
        mutate: () => {
            if (!pasienId || !medisId || !namaObat.trim()) {
                toast.add({
                    type: "error",
                    description: "Nama obat wajib diisi.",
                });
                return;
            }

            router.post(
                `/dashboard/rawat_jalan/pasien/${pasienId}/asesmen_awal/keperawatan/obat`,
                {
                    medis_id: medisId,
                    nama_obat: namaObat.trim(),
                    dosis: dosisObat.trim(),
                    penggunaan_terakhir: penggunaanTerakhir.trim(),
                },
                {
                    preserveScroll: true,
                    preserveState: true,
                    only: ["keperawatan", "flash"],
                    onStart: () => setIsAddingRekonsiliasi(true),
                    onFinish: () => setIsAddingRekonsiliasi(false),
                    onSuccess: () => {
                        setNamaObat("");
                        setDosisObat("");
                        setPenggunaanTerakhir("");
                        setKeywordObat("");
                        toast.add({
                            type: "success",
                            description:
                                "Obat rekonsiliasi berhasil ditambahkan.",
                        });
                    },
                    onError: () => {
                        toast.add({
                            type: "error",
                            description: "Gagal menambahkan obat rekonsiliasi.",
                        });
                    },
                },
            );
        },
    };

    const deleteRekonsiliasiMutation = {
        isPending: isDeletingRekonsiliasi,
        mutate: (idObat: number) => {
            if (!pasienId || !medisId) return;

            router.post(
                `/dashboard/rawat_jalan/pasien/${pasienId}/asesmen_awal/keperawatan/obat/delete`,
                {
                    medis_id: medisId,
                    id_obat: idObat,
                },
                {
                    preserveScroll: true,
                    preserveState: true,
                    only: ["keperawatan", "flash"],
                    onStart: () => setIsDeletingRekonsiliasi(true),
                    onFinish: () => setIsDeletingRekonsiliasi(false),
                    onSuccess: () => {
                        toast.add({
                            type: "success",
                            description: "Obat rekonsiliasi berhasil dihapus.",
                        });
                    },
                    onError: () => {
                        toast.add({
                            type: "error",
                            description: "Gagal menghapus obat rekonsiliasi.",
                        });
                    },
                },
            );
        },
    };

    const saveAllMutation = {
        isPending: isSavingAll,
        mutate: () => {
            if (!pasienId || !medisId) {
                toast.add({
                    type: "error",
                    description: "ID pasien atau medis belum tersedia.",
                });
                return;
            }

            let pengkajian: PengkajianKeperawatanState;
            let risiko: RisikoJatuhSectionOutput;
            let psikososial: PsikososialState;
            let spiritual: SpiritualState;
            let tindakanMandiri: string;

            try {
                pengkajian = getRegisteredState(
                    pengkajianGetterRef.current,
                    "pengkajian keperawatan",
                );
                risiko = getRegisteredState(
                    risikoGetterRef.current,
                    "risiko jatuh dan gizi",
                );
                psikososial = getRegisteredState(
                    psikososialGetterRef.current,
                    "asesmen psikologis",
                );
                spiritual = getRegisteredState(
                    spiritualGetterRef.current,
                    "pengkajian spiritual",
                );
                tindakanMandiri = getRegisteredState(
                    tindakanGetterRef.current,
                    "tindakan mandiri",
                );
            } catch (err) {
                toast.add({
                    type: "error",
                    description:
                        err instanceof Error ? err.message : "Form belum siap.",
                });
                return;
            }

            const pengkajianCached = props.pengkajianKeperawatan;
            const risikoCached = props.risikoJatuhGizi;

            router.post(
                `/dashboard/rawat_jalan/pasien/${pasienId}/asesmen_awal/keperawatan`,
                {
                    medis_id: medisId,
                    resiko_tinggi: resikoTinggi,
                    tindakan_mandiri: tindakanMandiri,
                    ...(isHd && risiko.asesmenHd
                        ? { asesmen_hd: risiko.asesmenHd }
                        : {}),
                    pengkajian_keperawatan: {
                        keluhan_utama: pengkajian.keluhanUtama,
                        riwayat_sekarang: pengkajian.riwayatSekarang,
                        rpd_list: pengkajian.rpdList,
                        rpk_list: pengkajian.rpkList,
                        informasi_lain: pengkajian.informasiLain,
                        alergi: buildAlergiText(pengkajian.alergiList),
                        metode_anamnesa: pengkajian.metodeAnamnesa,
                        sumber_anamnesa: pengkajian.sumberAnamnesa,
                        alat_bantu: pengkajian.alatBantu,
                        cacat_adl: pengkajian.cacatAdl,
                        cacat_adl_keterangan: pengkajian.cacatAdlKeterangan,
                        ...(pengkajianCached?.vital_sign
                            ? { vital_sign: pengkajianCached.vital_sign }
                            : {}),
                    },
                    risiko_jatuh_gizi: {
                        risiko_jatuh: {
                            pegang_penopang: risiko.risikoJatuh.pegangPenopang,
                            berjalan_tidak_seimbang:
                                risiko.risikoJatuh.berjalanTidakSeimbang,
                            humpty_dumpty_score:
                                risiko.risikoJatuh.humptyDumptyScore,
                            ...(risikoCached?.risiko_jatuh?.jenis
                                ? { jenis: risikoCached.risiko_jatuh.jenis }
                                : {}),
                            ...(risikoCached?.risiko_jatuh?.nilai
                                ? { nilai: risikoCached.risiko_jatuh.nilai }
                                : {}),
                            ...(risikoCached?.risiko_jatuh?.keterangan
                                ? {
                                      keterangan:
                                          risikoCached.risiko_jatuh.keterangan,
                                  }
                                : {}),
                            tindakan: risiko.risikoJatuh.langkahPencegahan,
                        },
                        skrining_gizi: {
                            terlihat_kurus: risiko.skriningGizi.terlihatKurus,
                            pakaian_longgar: risiko.skriningGizi.pakaianLonggar,
                            kehilangan_bb: risiko.skriningGizi.kehilanganBb,
                            penurunan_asupan:
                                risiko.skriningGizi.penurunanAsupan,
                            lemah_lelah: risiko.skriningGizi.lemahLelah,
                            penyakit_perubahan_makan:
                                risiko.skriningGizi.penyakitPerubahanMakan,
                            anak_tampak_kurus:
                                risiko.skriningGizi.anakTampakKurus,
                            anak_penurunan_berat_badan:
                                risiko.skriningGizi.anakPenurunanBeratBadan,
                            anak_diare_muntah:
                                risiko.skriningGizi.anakDiareMuntah,
                            anak_kondisi_berisiko_malnutrisi:
                                risiko.skriningGizi
                                    .anakKondisiBerisikoMalnutrisi,
                            jenis: risiko.giziAssessment.jenis,
                            skor: risiko.giziAssessment.skor,
                            keterangan: risiko.giziAssessment.keterangan,
                            kesimpulan: risiko.giziAssessment.kesimpulan,
                            rujuk_ahli_gizi: risiko.skriningGizi.rujukAhliGizi,
                            kondisi_khusus: risiko.skriningGizi.kondisiKhusus,
                        },
                        nyeri: {
                            nyeri:
                                risiko.nyeriEdukasi.keluhanNyeri === "Ada Nyeri"
                                    ? "ya"
                                    : "tidak",
                            metode: risiko.nyeriEdukasi.metodeSkala,
                            nilai: String(risiko.nyeriEdukasi.skorNyeri),
                            keterangan: risikoCached?.nyeri?.keterangan ?? "",
                        },
                        kebutuhan_edukasi: {
                            ada:
                                risiko.nyeriEdukasi.kebutuhanEdukasi ===
                                "Ada Kebutuhan"
                                    ? "ada"
                                    : "tidak",
                            keterangan:
                                risiko.nyeriEdukasi.kebutuhanEdukasiKeterangan,
                        },
                    },
                    asesmen_psikologis: {
                        emosi: psikososial.emosi.toLowerCase(),
                        masalah_perilaku: psikososial.masalahPerilaku,
                        masalah_perilaku_keterangan:
                            psikososial.masalahPerilakuKeterangan,
                        riwayat_gangguan_jiwa: psikososial.riwayatGangguanJiwa,
                        riwayat_gangguan_jiwa_keterangan:
                            psikososial.riwayatGangguanJiwaKeterangan,
                        riwayat_keluarga_gangguan_jiwa:
                            psikososial.riwayatKeluargaGangguanJiwa,
                        hubungan_keluarga_baik:
                            psikososial.hubunganKeluargaBaik,
                        tempat_tinggal: psikososial.tempatTinggal.toLowerCase(),
                        tempat_tinggal_keterangan:
                            psikososial.tempatTinggalKeterangan,
                        status_ekonomi: psikososial.statusEkonomi.toLowerCase(),
                        bimbingan_spiritual: psikososial.bimbinganSpiritual,
                        bimbingan_ibadah: psikososial.bimbinganIbadah,
                        nilai_kebudayaan_khusus:
                            psikososial.nilaiKebudayaanKhusus,
                        nilai_keyakinan_keterangan:
                            psikososial.nilaiKebudayaanKhususKeterangan,
                        riwayat_pengobatan: riwayatPengobatan,
                        obat_dipakai: obatDipakai,
                    },
                    pengkajian_spiritual: {
                        baligh: spiritual.baligh,
                        halangan_ibadah: spiritual.halanganIbadah,
                        thoharoh_berwudhu: spiritual.thoharohBerwudhu,
                        posisi_sholat: spiritual.posisiSholat.toLowerCase(),
                        diagnosis_spiritual:
                            spiritual.diagnosisSpiritual === "Perlu Bimbingan"
                                ? "bimbingan"
                                : spiritual.diagnosisSpiritual === "Lainnya"
                                  ? "lainnya"
                                  : "standar",
                        diagnosis_spiritual_lainnya:
                            spiritual.diagnosisSpiritualLainnya,
                        kondisi_emosional_berat:
                            spiritual.kondisiEmosionalBerat,
                        hambatan_thoharoh: spiritual.hambatanThoharoh,
                        hambatan_ibadah: spiritual.hambatanIbadah,
                        kebutuhan_konseling: spiritual.kebutuhanKonseling,
                        fase_terminal: spiritual.faseTerminal,
                        kondisi_sekaratul_maut: spiritual.kondisiSekaratulMaut,
                        bimbingan_spiritual: psikososial.bimbinganSpiritual,
                        bimbingan_ibadah: psikososial.bimbinganIbadah,
                    },
                    asesmen_lanjutan: {
                        tindakan_resiko_jatuh:
                            risiko.risikoJatuh.langkahPencegahan,
                    },
                } as any,
                {
                    preserveScroll: true,
                    preserveState: true,
                    only: [
                        "keperawatan",
                        "pengkajianKeperawatan",
                        "risikoJatuhGizi",
                        "psikososial",
                        "spiritual",
                        "lanjutan",
                        "flash",
                    ],
                    onStart: () => setIsSavingAll(true),
                    onFinish: () => setIsSavingAll(false),
                    onSuccess: () => {
                        toast.add({
                            type: "success",
                            description:
                                "Asesmen awal rawat jalan berhasil disimpan.",
                        });
                    },
                    onError: () => {
                        toast.add({
                            type: "error",
                            description:
                                "Gagal menyimpan asesmen awal rawat jalan.",
                        });
                    },
                },
            );
        },
    };

    const saveAllMutationRef = useRef(saveAllMutation.mutate);
    useEffect(() => {
        saveAllMutationRef.current = saveAllMutation.mutate;
    });

    useEffect(() => {
        onRegisterSave?.(() => {
            saveAllMutationRef.current();
            return Promise.resolve();
        });
    }, [onRegisterSave]);

    useEffect(() => {
        onSavingChange?.(saveAllMutation.isPending);
    }, [onSavingChange, saveAllMutation.isPending]);

    return (
        <div className="space-y-3 text-xs">
            {/* 0. HEADER AKSI CEPAT */}
            <Card className="gap-0 py-0 shadow-none">
                <CardContent className="flex flex-wrap items-center justify-end gap-3 p-3">
                    <div className="flex items-center gap-1.5">
                        <Checkbox
                            id="hdr-risiko-tinggi"
                            checked={resikoTinggi}
                            disabled={
                                !medisId || saveResikoTinggiMutation.isPending
                            }
                            onCheckedChange={(checked) => {
                                const val = checked === true;
                                setResikoTinggi(val);
                                saveResikoTinggiMutation.mutate(val);
                            }}
                            className="cursor-pointer"
                        />
                        <Label
                            htmlFor="hdr-risiko-tinggi"
                            className="cursor-pointer text-xs font-medium"
                        >
                            Risiko Tinggi
                        </Label>
                    </div>

                    <div className="flex items-center gap-1.5">
                        <Checkbox
                            id="hdr-riwayat-pengobatan"
                            checked={riwayatPengobatan}
                            disabled={!medisId}
                            onCheckedChange={(checked) =>
                                setRiwayatPengobatan(checked === true)
                            }
                            className="cursor-pointer"
                        />
                        <Label
                            htmlFor="hdr-riwayat-pengobatan"
                            className="cursor-pointer text-xs font-medium"
                        >
                            Riwayat Pengobatan
                        </Label>
                    </div>

                    <Button
                        type="button"
                        variant={isRekonsiliasiOpen ? "default" : "outline"}
                        size="xs"
                        onClick={() => setIsRekonsiliasiOpen((prev) => !prev)}
                        className="h-7 gap-1.5 px-2.5 text-xs font-medium"
                    >
                        <Pill
                            className={
                                isRekonsiliasiOpen
                                    ? "size-3.5 text-primary-foreground"
                                    : "size-3.5 text-primary"
                            }
                        />
                        Rekonsiliasi Obat ({rekonsiliasiList.length})
                    </Button>
                </CardContent>

                {isRekonsiliasiOpen && (
                    <CardContent className="space-y-3 border-t p-3">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-medium text-foreground">
                                Rekonsiliasi Obat Rawat Jalan
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-xs"
                                onClick={() => setIsRekonsiliasiOpen(false)}
                                aria-label="Tutup rekonsiliasi obat"
                            >
                                <X className="size-3.5" />
                            </Button>
                        </div>

                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-4">
                            <div className="relative space-y-1">
                                <Input
                                    value={namaObat}
                                    onChange={(e) => {
                                        setNamaObat(e.target.value);
                                        setKeywordObat(e.target.value);
                                    }}
                                    placeholder="Cari nama obat..."
                                    className="h-8 text-xs"
                                />
                                {keywordObat.trim().length > 0 && (
                                    <div className="absolute z-10 mt-1 max-h-40 w-full overflow-y-auto rounded-md border bg-background shadow">
                                        {isFetchingObat ? (
                                            <p className="p-2 text-center text-[11px] text-muted-foreground">
                                                Mencari obat...
                                            </p>
                                        ) : masterObatList.length === 0 ? (
                                            <p className="p-2 text-center text-[11px] text-muted-foreground">
                                                Obat tidak ditemukan
                                            </p>
                                        ) : (
                                            masterObatList.map((item) => (
                                                <button
                                                    key={item.itemCode}
                                                    type="button"
                                                    onClick={() => {
                                                        setNamaObat(
                                                            item.itemName,
                                                        );
                                                        setKeywordObat("");
                                                    }}
                                                    className="flex w-full cursor-pointer items-center justify-between gap-2 border-b px-2 py-1.5 text-left text-xs last:border-b-0 hover:bg-muted/60"
                                                >
                                                    <span>{item.itemName}</span>
                                                    <span className="text-[11px] text-muted-foreground">
                                                        Stok: {item.qtyStock}
                                                    </span>
                                                </button>
                                            ))
                                        )}
                                    </div>
                                )}
                            </div>
                            <Input
                                value={dosisObat}
                                onChange={(e) => setDosisObat(e.target.value)}
                                placeholder="Dosis"
                                className="h-8 text-xs"
                            />
                            <Input
                                value={penggunaanTerakhir}
                                onChange={(e) =>
                                    setPenggunaanTerakhir(e.target.value)
                                }
                                placeholder="Penggunaan terakhir"
                                className="h-8 text-xs"
                            />
                            <Button
                                type="button"
                                size="xs"
                                disabled={
                                    !medisId ||
                                    !namaObat.trim() ||
                                    addRekonsiliasiMutation.isPending
                                }
                                onClick={() => addRekonsiliasiMutation.mutate()}
                                className="h-8 gap-1.5 text-xs"
                            >
                                <Plus className="size-3.5" />
                                {addRekonsiliasiMutation.isPending
                                    ? "Menambah..."
                                    : "Tambah Obat"}
                            </Button>
                        </div>

                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 px-2 text-xs font-medium text-muted-foreground">
                                        Nama Obat
                                    </TableHead>
                                    <TableHead className="h-8 px-2 text-xs font-medium text-muted-foreground">
                                        Dosis
                                    </TableHead>
                                    <TableHead className="h-8 px-2 text-xs font-medium text-muted-foreground">
                                        Penggunaan Terakhir
                                    </TableHead>
                                    <TableHead className="h-8 w-8 px-1" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {rekonsiliasiList.length > 0 ? (
                                    rekonsiliasiList.map((item) => (
                                        <TableRow key={item.id_obat}>
                                            <TableCell className="px-2 py-2 text-xs">
                                                {item.nama_obat}
                                            </TableCell>
                                            <TableCell className="px-2 py-2 text-xs">
                                                {item.dosis}
                                            </TableCell>
                                            <TableCell className="px-2 py-2 text-xs">
                                                {item.penggunaan_terakhir}
                                            </TableCell>
                                            <TableCell className="px-1 py-1">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-xs"
                                                    disabled={
                                                        deleteRekonsiliasiMutation.isPending
                                                    }
                                                    onClick={() =>
                                                        deleteRekonsiliasiMutation.mutate(
                                                            item.id_obat,
                                                        )
                                                    }
                                                    aria-label={`Hapus ${item.nama_obat}`}
                                                >
                                                    <Trash2 className="size-3.5 text-destructive" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell
                                            colSpan={4}
                                            className="py-4 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada daftar obat rekonsiliasi
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                )}
            </Card>

            {/* 1. PENGKAJIAN KEPERAWATAN & RIWAYAT ALERGI */}
            <SectionObserver
                id="pengkajian_keperawatan_riwayat_alergi"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <PengkajianKeperawatanSection
                    pasienId={pasienId}
                    medisId={medisId}
                    drId={drId}
                    registerGetter={registerPengkajianGetter}
                />
            </SectionObserver>

            {/* 2. RISIKO JATUH, NYERI, EDUKASI & SKRINING GIZI */}
            <SectionObserver
                id="risiko_jatuh_nyeri_edukasi"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <RisikoJatuhDewasaSection
                    pasienId={pasienId}
                    medisId={medisId}
                    umur={umur}
                    poliId={poliId}
                    risikoJatuh={risikoJatuh}
                    setRisikoJatuh={setRisikoJatuh}
                    registerGetter={registerRisikoGetter}
                    resikoTinggi={resikoTinggi}
                    onKondisiKhususChange={(checked) =>
                        setResikoTinggi(checked)
                    }
                />
            </SectionObserver>

            {/* 4. TINDAKAN KEPERAWATAN MANDIRI & DIAGNOSIS KEPERAWATAN */}
            <SectionObserver
                id="tindakan_diagnosa_keperawatan"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <TindakanDiagnosaSection
                    pasienId={pasienId}
                    medisId={medisId}
                    isHd={isHd}
                    registerGetter={registerTindakanGetter}
                />
            </SectionObserver>

            {/* 5. ASESMEN PSIKOLOGIS & STATUS PSIKOSOSIAL EKONOMI */}
            <SectionObserver
                id="asesmen_psikologis_psikososial_ekonomi"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <AsesmenPsikologisSection
                    pasienId={pasienId}
                    medisId={medisId}
                    riwayatPengobatan={riwayatPengobatan}
                    setRiwayatPengobatan={setRiwayatPengobatan}
                    obatDipakai={obatDipakai}
                    setObatDipakai={setObatDipakai}
                    registerGetter={registerPsikososialGetter}
                />
            </SectionObserver>

            {/* 6. PENGKAJIAN SPIRITUAL & ASESMEN SPIRITUAL TAMBAHAN */}
            <SectionObserver
                id="pengkajian_spiritual_tambahan"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <PengkajianSpiritualSection
                    pasienId={pasienId}
                    medisId={medisId}
                    registerGetter={registerSpiritualGetter}
                />
            </SectionObserver>

            {/* 7. ASESMEN LANJUTAN & PENCEGAHAN RISIKO */}
            <SectionObserver
                id="asesmen_lanjutan_pencegahan_risiko"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <AsesmenLanjutanSection
                    pasienId={pasienId}
                    medisId={medisId}
                    risikoJatuh={risikoJatuh}
                    setRisikoJatuh={setRisikoJatuh}
                />
            </SectionObserver>
        </div>
    );
}
