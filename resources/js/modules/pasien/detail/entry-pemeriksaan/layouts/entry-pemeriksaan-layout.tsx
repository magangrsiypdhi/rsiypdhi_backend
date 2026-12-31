import { router, usePage } from "@inertiajs/react";
import {
    useCallback,
    useEffect,
    useMemo,
    useState,
    type ReactNode,
} from "react";
import { ScrollArea } from "~/components/ui/scroll-area";
import { toast } from "~/components/ui/toast";
import { useParams } from "~/lib/router";
import type { UserAuth } from "~/lib/types";
import { useReduceQueryParams } from "~/lib/use-reduce-query-params";
import EntryPemeriksaanLeftside, {
    initialPemeriksaanState,
    type BagianPengisianId,
    type DiagnosaItem,
    type MasalahMedisItem,
    type PemeriksaanUIState,
    type ProsedurItem,
    type ResepItem,
    type TindakanItem,
} from "../components/entry-pemeriksaan-leftside";
import { EntryPemeriksaanContext } from "../context/entry-pemeriksaan-context";

const DEFAULT_TAB: BagianPengisianId = "anamnesa";

type EntryPageProps = {
    auth?: { user?: UserAuth };
    pasien_id?: string;
    trx_id?: string;
    banner?: {
        patient?: {
            medical_record_no?: string;
            name?: string;
        };
        visit?: {
            poli_id?: string;
            poli_name?: string;
        };
    } | null;
    anamnesa?: Record<string, string> | null;
    vitalSign?: Record<string, string> | null;
    masalahMedis?: {
        items?: Array<{
            id: number;
            nama_masalah: string;
            sasaran: string;
        }>;
        summary?: { tolak_ukur?: string };
    } | null;
    diagnosa?: {
        items?: Array<{
            seq_no: number;
            icd10: string;
            diagnosa: string;
            jenis_label: "Primer" | "Sekunder" | "Banding";
        }>;
        status_kasus_key?: "baru" | "lama" | null;
    } | null;
    prosedur?: {
        items?: Array<{
            id: number;
            kode_icd9: string;
            nama: string;
        }>;
    } | null;
    resep?: {
        items?: Array<{
            id: number;
            kode_obat: string;
            nama_obat: string;
            jumlah: string;
            aturan_pakai: string;
            catatan: string;
            is_racikan: boolean;
            tipe_racik?: string;
        }>;
        is_iter?: boolean;
        resep_text?: string;
    } | null;
    tindakan?: {
        items?: Array<{
            seq_no: number;
            kode_tindakan: string;
            nama_tindakan: string;
            mode: "Reguler" | "Cito";
            keterangan: string;
        }>;
    } | null;
    tataLaksanaStatus?: {
        preventif?: string;
        promotif?: string;
        rehabilitatif?: string;
        kuratif_tambahan?: string;
        rencana_penunjang?: string;
        intervensi_spiritual?: string;
        ket_int_spiritual?: string;
        ket_pulang?: string;
        ket_pulang_detail?: string;
        edukasi_kepada?: "pasien" | "keluarga" | "tidak";
        nama_keluarga?: string;
        hubungan_keluarga?: string;
        alasan_edukasi?: string;
        terapi_ft?: boolean;
        terapi_ot?: boolean;
        terapi_tw?: boolean;
        rehab_anjuran?: string;
        rehab_evaluasi?: string;
        rehab_suspek_penyakit_kerja?: "Ya" | "Tidak";
        rehab_frekuensi?: string;
        rehab_tindakan?: string;
        catatan_penting?: string;
        status_kasus?: "baru" | "lama";
        sifat_penyakit?: "akut" | "kronis";
        is_prmrj?: boolean;
        kewaspadaan?: string[];
        tingkat_penularan?: "tidak-menular" | "menular" | "mudah-menular";
        ruang_isolasi?: "ya" | "tidak";
    } | null;
};

function mapServerLists(props: EntryPageProps) {
    const masalahList: MasalahMedisItem[] = (
        props.masalahMedis?.items ?? []
    ).map((item) => ({
        id: String(item.id),
        masalah: item.nama_masalah,
        sasaran: item.sasaran,
    }));

    const diagnosaList: DiagnosaItem[] = (props.diagnosa?.items ?? []).map(
        (item) => ({
            id: String(item.seq_no),
            kodeIcd10: item.icd10,
            nama: item.diagnosa,
            prioritas: item.jenis_label ?? "Sekunder",
        }),
    );

    const prosedurList: ProsedurItem[] = (props.prosedur?.items ?? []).map(
        (item) => ({
            id: String(item.id),
            kodeIcd9: item.kode_icd9,
            nama: item.nama,
        }),
    );

    const resepList: ResepItem[] = (props.resep?.items ?? []).map((item) => ({
        id: String(item.id),
        kodeObat: item.kode_obat,
        namaObat: item.nama_obat,
        jumlah: item.jumlah,
        aturanPakai: item.aturan_pakai,
        catatan: item.catatan,
        isRacikan: Boolean(item.is_racikan),
        detailRacikan: item.tipe_racik,
    }));

    const tindakanList: TindakanItem[] = (props.tindakan?.items ?? []).map(
        (item) => ({
            id: `${item.kode_tindakan}-${item.seq_no}`,
            kodeTindakan: item.kode_tindakan,
            namaTindakan: item.nama_tindakan,
            mode: item.mode ?? "Reguler",
            keterangan: item.keterangan ?? "",
        }),
    );

    return {
        masalahList,
        diagnosaList,
        prosedurList,
        resepList,
        tindakanList,
    };
}

function buildInitialState(props: EntryPageProps): PemeriksaanUIState {
    const anamnesa = props.anamnesa ?? {};
    const vital = props.vitalSign ?? {};
    const tl = props.tataLaksanaStatus ?? {};
    const lists = mapServerLists(props);

    return {
        ...initialPemeriksaanState,
        noRm:
            props.banner?.patient?.medical_record_no ??
            props.pasien_id ??
            initialPemeriksaanState.noRm,
        namaPasien:
            props.banner?.patient?.name ?? initialPemeriksaanState.namaPasien,
        poliId: props.banner?.visit?.poli_id ?? initialPemeriksaanState.poliId,
        namaPoli:
            props.banner?.visit?.poli_name ?? initialPemeriksaanState.namaPoli,

        keluhanUtama: anamnesa.keluhan_utama ?? "",
        rps: anamnesa.rps ?? "",
        rpd: anamnesa.rpd ?? "",
        rpk: anamnesa.rpk ?? "",
        informasiLain: anamnesa.informasi_lain ?? "",
        alergi: anamnesa.alergi ?? "",
        pfKepala: anamnesa.kepala ?? "",
        pfLeher: anamnesa.leher ?? "",
        pfThorax: anamnesa.thorax ?? "",
        pfCor: anamnesa.cor ?? "",
        pfPulmo: anamnesa.pulmo ?? "",
        pfAbdomen: anamnesa.abdomen ?? "",
        pfEkstremitas: anamnesa.ekstremitas ?? "",
        pfStatusLokalis: anamnesa.status_lokalis ?? "",
        pfStatusMental: anamnesa.status_mental ?? "",
        pfPemLain: anamnesa.pemeriksaan_lain ?? "",

        tensi: vital.tensi ?? "",
        nadi: vital.nadi ?? "",
        resp: vital.resp ?? "",
        suhu: vital.suhu ?? "",
        spo2: vital.saturasi ?? "",
        nyeri: vital.nyeri ?? "",
        bb: vital.bb ?? "",
        tb: vital.tb ?? "",
        lk: vital.lk ?? "",
        keadaanUmum: vital.ku || initialPemeriksaanState.keadaanUmum,
        kesadaran: vital.kesadaran || initialPemeriksaanState.kesadaran,

        masalahList: lists.masalahList,
        tolakUkur: props.masalahMedis?.summary?.tolak_ukur ?? "",
        diagnosaList: lists.diagnosaList,
        prosedurList: lists.prosedurList,
        resepList: lists.resepList,
        isIter: Boolean(props.resep?.is_iter),
        tindakanList: lists.tindakanList,

        preventif: tl.preventif ?? "",
        promotif: tl.promotif ?? "",
        rehabilitatif: tl.rehabilitatif ?? "",
        kuratifTambahan: tl.kuratif_tambahan ?? "",
        rencanaPenunjang: tl.rencana_penunjang ?? "",
        intervensiSpiritual: tl.intervensi_spiritual ?? "",
        ketIntSpiritual: tl.ket_int_spiritual ?? "",
        ketPulang: tl.ket_pulang ?? "",
        ketPulangDetail: tl.ket_pulang_detail ?? "",
        edukasiKepada: tl.edukasi_kepada ?? "pasien",
        namaKeluarga: tl.nama_keluarga ?? "",
        hubunganKeluarga: tl.hubungan_keluarga ?? "",
        alasanEdukasi: tl.alasan_edukasi ?? "",

        terapiFT: Boolean(tl.terapi_ft),
        terapiOT: Boolean(tl.terapi_ot),
        terapiTW: Boolean(tl.terapi_tw),
        rehabAnjuran: tl.rehab_anjuran ?? "",
        rehabEvaluasi: tl.rehab_evaluasi ?? "",
        rehabTindakan: tl.rehab_tindakan ?? "",
        rehabFrekuensi: tl.rehab_frekuensi ?? "",
        rehabSuspekPenyakitKerja: tl.rehab_suspek_penyakit_kerja ?? "Tidak",

        catatanPenting: tl.catatan_penting ?? "",
        statusKasus:
            tl.status_kasus ?? props.diagnosa?.status_kasus_key ?? "baru",
        sifatPenyakit: tl.sifat_penyakit ?? "akut",
        isPrmrj: Boolean(tl.is_prmrj),
        kewaspadaan: tl.kewaspadaan ?? [],
        tingkatPenularan: tl.tingkat_penularan ?? "tidak-menular",
        ruangIsolasi: tl.ruang_isolasi ?? "tidak",
    };
}

function EntryPemeriksaanLayout({ children }: { children: ReactNode }) {
    const { pasien_id } = useParams();
    const { searchParams, setSearchParams } = useReduceQueryParams();
    const { props } = usePage<EntryPageProps>();

    const pasienId = props.pasien_id ?? pasien_id ?? "";
    const trxId = searchParams.get("trx_id") ?? props.trx_id ?? "";

    const [state, setState] = useState<PemeriksaanUIState>(() =>
        buildInitialState(props),
    );
    const [isSubmitting, setIsSubmitting] = useState(false);

    useEffect(() => {
        if (!searchParams.get("tab")) {
            setSearchParams((old) => ({
                ...Object.fromEntries(old),
                tab: DEFAULT_TAB,
            }));
        }
    }, []);

    // Re-hydrate full state only when trxId changes
    useEffect(() => {
        setState(buildInitialState(props));
    }, [trxId, pasienId]);

    // Sync server-managed lists when Inertia partial reloads occur
    useEffect(() => {
        const lists = mapServerLists(props);
        setState((prev) => ({
            ...prev,
            masalahList: lists.masalahList,
            tolakUkur: props.masalahMedis?.summary?.tolak_ukur ?? prev.tolakUkur,
            diagnosaList: lists.diagnosaList,
            prosedurList: lists.prosedurList,
            resepList: lists.resepList,
            tindakanList: lists.tindakanList,
        }));
    }, [
        props.masalahMedis,
        props.diagnosa,
        props.prosedur,
        props.resep,
        props.tindakan,
    ]);

    const updateField = useCallback(
        <K extends keyof PemeriksaanUIState>(
            key: K,
            value: PemeriksaanUIState[K],
        ) => {
            setState((prev) => ({ ...prev, [key]: value }));
        },
        [],
    );

    const patchState = useCallback((partial: Partial<PemeriksaanUIState>) => {
        setState((prev) => ({ ...prev, ...partial }));
    }, []);

    const handleSimpan = useCallback(() => {
        if (!trxId) {
            toast.add({
                type: "error",
                description: "Nomor transaksi (trx_id) tidak ditemukan.",
            });
            return;
        }

        if (state.rps.trim().length < 10) {
            toast.add({
                type: "error",
                description:
                    "Deskripsi Riwayat Penyakit Sekarang (RPS) mohon lebih detail (minimal 10 karakter).",
            });
            setSearchParams(
                (old) => {
                    const next = new URLSearchParams(old);
                    next.set("tab", "anamnesa");
                    return next;
                },
                { replace: true },
            );
            return;
        }

        const resepText =
            props.resep?.resep_text ||
            state.resepList
                .map((item) =>
                    item.isRacikan
                        ? `R_${item.namaObat}/${item.detailRacikan || ""}, Jumlah: ${item.jumlah}`
                        : `R/${item.namaObat}, Jumlah: ${item.jumlah}\r\n               ${item.aturanPakai}, ${item.catatan}\r\n___________________________________`,
                )
                .join("\r\n");

        const payload = {
            perawatan: state.jenisLayanan === "RAWAT INAP" ? "RI" : "RJ",
            no_rm: state.noRm,
            nama_poli: state.namaPoli,
            nama_dokter:
                props.auth?.user?.dokter?.name ??
                props.auth?.user?.user_name ??
                "",

            keluhan_utama: state.keluhanUtama,
            rps: state.rps,
            rpd: state.rpd,
            rpk: state.rpk,
            informasi_lain: state.informasiLain,
            alergi: state.alergi,
            kepala: state.pfKepala,
            leher: state.pfLeher,
            thorax: state.pfThorax,
            cor: state.pfCor,
            pulmo: state.pfPulmo,
            abdomen: state.pfAbdomen,
            ekstremitas: state.pfEkstremitas,
            status_lokalis: state.pfStatusLokalis,
            status_mental: state.pfStatusMental,
            pemeriksaan_lain: state.pfPemLain,

            tensi: state.tensi,
            nadi: state.nadi,
            resp: state.resp,
            suhu: state.suhu,
            spo2: state.spo2,
            nyeri: state.nyeri,
            bb: state.bb,
            tb: state.tb,
            lk: state.lk,
            keadaan_umum: state.keadaanUmum,
            kesadaran: state.kesadaran,

            tolak_ukur: state.tolakUkur,

            resep_text: resepText,
            is_iter: state.isIter,

            preventif: state.preventif,
            promotif: state.promotif,
            rehabilitatif: state.rehabilitatif,
            kuratif_tambahan: state.kuratifTambahan,
            rencana_penunjang: state.rencanaPenunjang,
            intervensi_spiritual: state.intervensiSpiritual,
            ket_int_spiritual: state.ketIntSpiritual,
            ket_pulang: state.ketPulang,
            ket_pulang_detail: state.ketPulangDetail,
            edukasi_kepada: state.edukasiKepada,
            nama_keluarga: state.namaKeluarga,
            hubungan_keluarga: state.hubunganKeluarga,
            alasan_edukasi: state.alasanEdukasi,

            terapi_ft: state.terapiFT,
            terapi_ot: state.terapiOT,
            terapi_tw: state.terapiTW,
            rehab_anjuran: state.rehabAnjuran,
            rehab_evaluasi: state.rehabEvaluasi,
            rehab_tindakan: state.rehabTindakan,
            rehab_frekuensi: state.rehabFrekuensi,
            rehab_suspek_penyakit_kerja: state.rehabSuspekPenyakitKerja,

            catatan_penting: state.catatanPenting,
            status_kasus: state.statusKasus,
            sifat_penyakit: state.sifatPenyakit,
            is_prmrj: state.isPrmrj,
            kewaspadaan: state.kewaspadaan,
            tingkat_penularan: state.tingkatPenularan,
            ruang_isolasi: state.ruangIsolasi,
            send_to_cppt: state.sendToCppt,
        };

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/submit?trx_id=${encodeURIComponent(trxId)}`,
            payload,
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsSubmitting(true),
                onFinish: () => setIsSubmitting(false),
                onSuccess: () => {
                    toast.add({
                        type: "success",
                        description: "Data pemeriksaan berhasil disimpan.",
                    });
                },
                onError: (errors) => {
                    const firstError = Object.values(errors)[0];
                    toast.add({
                        type: "error",
                        description:
                            typeof firstError === "string"
                                ? firstError
                                : "Gagal menyimpan data pemeriksaan.",
                    });
                },
            },
        );
    }, [
        trxId,
        pasienId,
        state,
        props.resep?.resep_text,
        props.auth?.user?.dokter?.name,
        props.auth?.user?.user_name,
    ]);

    const handleCetakResume = useCallback(() => {
        window.print();
    }, []);

    const contextValue = useMemo(
        () => ({
            state,
            pasienId,
            trxId,
            isSubmitting,
            updateField,
            patchState,
            onSimpan: handleSimpan,
            onCetakResume: handleCetakResume,
        }),
        [
            state,
            pasienId,
            trxId,
            isSubmitting,
            updateField,
            patchState,
            handleSimpan,
            handleCetakResume,
        ],
    );

    return (
        <EntryPemeriksaanContext.Provider value={contextValue}>
            <div className="grid h-full min-h-0 grid-cols-[260px_minmax(0,1fr)] gap-x-3">
                {/* Sidebar */}
                <EntryPemeriksaanLeftside
                    searchParams={searchParams}
                    setSearchParams={setSearchParams}
                    state={state}
                    onUpdate={updateField}
                    onSimpan={handleSimpan}
                    isSubmitting={isSubmitting}
                    onCetakResume={handleCetakResume}
                />

                {/* Main Content */}
                <ScrollArea className="h-full min-h-0">{children}</ScrollArea>
            </div>
        </EntryPemeriksaanContext.Provider>
    );
}

export default EntryPemeriksaanLayout;
