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
import { useParams, useSearchParams } from "~/lib/router";
import type { UserAuth } from "~/lib/types";
import { AsesmenLanjutanSection } from "./asesmen-lanjutan-tab";
import { AsesmenPsikologisSection } from "./asesmen-psikologis-tab";
import {
    type AsesmenHydrationSources,
    buildInitialAsesmenForm,
    buildSaveAsesmenPayload,
    getUmurCategory,
    mapLanjutanTindakanFromApi,
    mapNyeriEdukasiFromApi,
    mapPengkajianFromApi,
    mapPsikososialFromApi,
    mapRisikoJatuhFromApi,
    mapSkriningGiziFromApi,
    mapSpiritualFromApi,
    SEARCH_DEBOUNCE_MS,
} from "./mappers";
import { PengkajianKeperawatanSection } from "./pengkajian-keperawatan-tab";
import { PengkajianSpiritualSection } from "./pengkajian-spiritual-tab";
import { RisikoJatuhDewasaSection } from "./risiko-jatuh-dewasa-tab";
import { TindakanDiagnosaSection } from "./tindakan-diagnosa-tab";
import type {
    AsesmenAwalSectionId,
    AsesmenKeperawatanFormState,
    AsesmenKeperawatanResponse,
    AsesmenLanjutanResponse,
    MasterDiagnosaItem,
    MasterObatItem,
    PengkajianKeperawatanResponse,
    PoliId,
    PsikososialResponse,
    RisikoJatuhGiziResponse,
    SpiritualResponse,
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

type BannerPatientAgeFields = {
    birth_date?: string | null;
    tanggal_lahir?: string | null;
    tgl_lahir?: string | null;
    dob?: string | null;
    age?: number | string | null;
    umur?: number | string | null;
    age_text?: string | null;
    umur_text?: string | null;
};

type AsesmenPageProps = {
    auth: { user: UserAuth };
    pasien_id?: string;
    medis_id?: string;
    banner?: {
        patient?: BannerPatientAgeFields | null;
        visit?: { poli_id?: string; is_hd?: boolean; dr_id?: string };
    } | null;
    keperawatan?: AsesmenKeperawatanResponse | null;
    pengkajianKeperawatan?: PengkajianKeperawatanResponse | null;
    risikoJatuhGizi?: RisikoJatuhGiziResponse | null;
    psikososial?: PsikososialResponse | null;
    spiritual?: SpiritualResponse | null;
    lanjutan?: AsesmenLanjutanResponse | null;
    masterObat?: MasterObatItem[];
    masterDiagnosa?: MasterDiagnosaItem[];
};

const ANAK_MAX_AGE = 18;

function resolveUmurFromBanner(
    patient?: BannerPatientAgeFields | null,
): Umur | null {
    if (!patient) return null;

    const rawAge = patient.age ?? patient.umur;
    if (typeof rawAge === "number" && Number.isFinite(rawAge)) {
        return rawAge < ANAK_MAX_AGE ? "anak" : "dewasa";
    }
    if (typeof rawAge === "string" && rawAge.trim() !== "") {
        const match = rawAge.match(/\d+/);
        if (match) {
            return Number(match[0]) < ANAK_MAX_AGE ? "anak" : "dewasa";
        }
    }

    const rawDob =
        patient.birth_date ??
        patient.tanggal_lahir ??
        patient.tgl_lahir ??
        patient.dob;
    if (rawDob) {
        const birthDate = new Date(rawDob);
        if (!Number.isNaN(birthDate.getTime())) {
            const today = new Date();
            let years = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();
            if (
                monthDiff < 0 ||
                (monthDiff === 0 && today.getDate() < birthDate.getDate())
            ) {
                years--;
            }
            return years < ANAK_MAX_AGE ? "anak" : "dewasa";
        }
    }

    const ageText = (patient.age_text ?? patient.umur_text ?? "").trim();
    if (ageText) {
        const match = ageText.match(/\d+/);
        if (match) {
            return Number(match[0]) < ANAK_MAX_AGE ? "anak" : "dewasa";
        }
    }

    return null;
}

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

export default function AssesmentKeperawatan({
    scrollRoot = null,
    onActiveSectionChange,
    onRegisterSave,
    onSavingChange,
}: AssesmentKeperawatanTabProps = {}) {
    const { pasien_id: paramPasienId = "" } = useParams<{
        pasien_id: string;
    }>();
    const [searchParams] = useSearchParams();
    const { props } = usePage<AsesmenPageProps>();

    const pasienId = props.pasien_id ?? paramPasienId;
    const medisId =
        searchParams.get("trx_id") ??
        searchParams.get("medisId") ??
        searchParams.get("medis_id") ??
        props.medis_id ??
        "";
    const effectiveDrId = (
        searchParams.get("dr_id") ??
        props.auth.user.dr_id ??
        props.banner?.visit?.dr_id ??
        ""
    ).trim();
    const poliId = (searchParams.get("poli-id") ??
        (props.banner?.visit?.is_hd ? "hd" : "non-hd")) as PoliId;
    const isHd = poliId === "hd";
    const umurParam = searchParams.get("umur");
    const umur: Umur =
        umurParam !== null && umurParam.trim() !== ""
            ? getUmurCategory(umurParam)
            : (resolveUmurFromBanner(props.banner?.patient) ??
              getUmurCategory(null));

    /* ---------------------------------------------------------------------- */
    /*                          LIFTED FORM STATE                             */
    /* ---------------------------------------------------------------------- */
    const [form, setForm] = useState<AsesmenKeperawatanFormState>(() =>
        buildInitialAsesmenForm(props),
    );
    const [syncedProps, setSyncedProps] = useState<AsesmenHydrationSources>(
        () => ({
            keperawatan: props.keperawatan,
            pengkajianKeperawatan: props.pengkajianKeperawatan,
            risikoJatuhGizi: props.risikoJatuhGizi,
            psikososial: props.psikososial,
            spiritual: props.spiritual,
            lanjutan: props.lanjutan,
        }),
    );

    const hasPropsChanged =
        syncedProps.keperawatan !== props.keperawatan ||
        syncedProps.pengkajianKeperawatan !== props.pengkajianKeperawatan ||
        syncedProps.risikoJatuhGizi !== props.risikoJatuhGizi ||
        syncedProps.psikososial !== props.psikososial ||
        syncedProps.spiritual !== props.spiritual ||
        syncedProps.lanjutan !== props.lanjutan;

    if (hasPropsChanged) {
        setSyncedProps({
            keperawatan: props.keperawatan,
            pengkajianKeperawatan: props.pengkajianKeperawatan,
            risikoJatuhGizi: props.risikoJatuhGizi,
            psikososial: props.psikososial,
            spiritual: props.spiritual,
            lanjutan: props.lanjutan,
        });

        setForm((prev) => {
            let next = prev;

            if (
                syncedProps.keperawatan !== props.keperawatan &&
                props.keperawatan
            ) {
                const resikoTinggi = Boolean(props.keperawatan.resiko_tinggi);
                next = {
                    ...next,
                    resikoTinggi,
                    skriningGizi: {
                        ...next.skriningGizi,
                        kondisiKhusus: resikoTinggi,
                    },
                    tindakan: {
                        ...next.tindakan,
                        tindakanMandiri:
                            props.keperawatan.tindakan_keperawatan_mandiri ??
                            "",
                    },
                };
            }

            if (
                syncedProps.pengkajianKeperawatan !==
                    props.pengkajianKeperawatan &&
                props.pengkajianKeperawatan
            ) {
                next = {
                    ...next,
                    pengkajian: mapPengkajianFromApi(
                        props.pengkajianKeperawatan,
                        next.pengkajian,
                    ),
                };
            }

            if (
                syncedProps.risikoJatuhGizi !== props.risikoJatuhGizi &&
                props.risikoJatuhGizi
            ) {
                next = {
                    ...next,
                    risikoJatuh: mapRisikoJatuhFromApi(
                        props.risikoJatuhGizi,
                        next.risikoJatuh,
                    ),
                    skriningGizi: mapSkriningGiziFromApi(
                        props.risikoJatuhGizi,
                        next.skriningGizi,
                        next.resikoTinggi,
                    ),
                    nyeriEdukasi: mapNyeriEdukasiFromApi(
                        props.risikoJatuhGizi,
                        next.nyeriEdukasi,
                    ),
                    asesmenHd:
                        props.risikoJatuhGizi.hemodialisis ?? next.asesmenHd,
                };
            }

            if (
                syncedProps.psikososial !== props.psikososial &&
                props.psikososial
            ) {
                next = {
                    ...next,
                    riwayatPengobatan: Boolean(
                        props.psikososial.riwayat_pengobatan,
                    ),
                    obatDipakai: props.psikososial.obat_dipakai ?? "",
                    psikososial: mapPsikososialFromApi(
                        props.psikososial,
                        next.psikososial,
                    ),
                };
            }

            if (syncedProps.spiritual !== props.spiritual && props.spiritual) {
                next = {
                    ...next,
                    spiritual: mapSpiritualFromApi(
                        props.spiritual,
                        next.spiritual,
                    ),
                };
            }

            if (syncedProps.lanjutan !== props.lanjutan && props.lanjutan) {
                next = {
                    ...next,
                    risikoJatuh: mapLanjutanTindakanFromApi(
                        props.lanjutan,
                        next.risikoJatuh,
                    ),
                };
            }

            return next;
        });
    }

    /* ---------------------------------------------------------------------- */
    /*                        EPHEMERAL / ACTION STATE                        */
    /* ---------------------------------------------------------------------- */
    const [isRekonsiliasiOpen, setIsRekonsiliasiOpen] = useState(false);
    const [namaObat, setNamaObat] = useState("");
    const [keywordObat, setKeywordObat] = useState("");
    const [dosisObat, setDosisObat] = useState("");
    const [penggunaanTerakhir, setPenggunaanTerakhir] = useState("");
    const [isFetchingObat, setIsFetchingObat] = useState(false);
    const searchObatTimerRef = useRef<ReturnType<typeof setTimeout> | null>(
        null,
    );

    const [isSavingResikoTinggi, setIsSavingResikoTinggi] = useState(false);
    const [isAddingRekonsiliasi, setIsAddingRekonsiliasi] = useState(false);
    const [isDeletingRekonsiliasi, setIsDeletingRekonsiliasi] = useState(false);

    /* ---------------------------------------------------------------------- */
    /*                          SECTION UPDATERS                              */
    /* ---------------------------------------------------------------------- */
    const updatePengkajian = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["pengkajian"],
            ) => AsesmenKeperawatanFormState["pengkajian"],
        ) => {
            setForm((prev) => ({
                ...prev,
                pengkajian: updater(prev.pengkajian),
            }));
        },
        [],
    );

    const updateRisikoJatuh = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["risikoJatuh"],
            ) => AsesmenKeperawatanFormState["risikoJatuh"],
        ) => {
            setForm((prev) => ({
                ...prev,
                risikoJatuh: updater(prev.risikoJatuh),
            }));
        },
        [],
    );

    const updateSkriningGizi = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["skriningGizi"],
            ) => AsesmenKeperawatanFormState["skriningGizi"],
        ) => {
            setForm((prev) => ({
                ...prev,
                skriningGizi: updater(prev.skriningGizi),
            }));
        },
        [],
    );

    const updateNyeriEdukasi = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["nyeriEdukasi"],
            ) => AsesmenKeperawatanFormState["nyeriEdukasi"],
        ) => {
            setForm((prev) => ({
                ...prev,
                nyeriEdukasi: updater(prev.nyeriEdukasi),
            }));
        },
        [],
    );

    const updateTindakan = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["tindakan"],
            ) => AsesmenKeperawatanFormState["tindakan"],
        ) => {
            setForm((prev) => ({
                ...prev,
                tindakan: updater(prev.tindakan),
            }));
        },
        [],
    );

    const updatePsikososial = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["psikososial"],
            ) => AsesmenKeperawatanFormState["psikososial"],
        ) => {
            setForm((prev) => ({
                ...prev,
                psikososial: updater(prev.psikososial),
            }));
        },
        [],
    );

    const updateSpiritual = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["spiritual"],
            ) => AsesmenKeperawatanFormState["spiritual"],
        ) => {
            setForm((prev) => ({
                ...prev,
                spiritual: updater(prev.spiritual),
            }));
        },
        [],
    );

    const updateAsesmenLanjutan = useCallback(
        (
            updater: (
                prev: AsesmenKeperawatanFormState["asesmenLanjutan"],
            ) => AsesmenKeperawatanFormState["asesmenLanjutan"],
        ) => {
            setForm((prev) => ({
                ...prev,
                asesmenLanjutan: updater(prev.asesmenLanjutan),
            }));
        },
        [],
    );

    /* ---------------------------------------------------------------------- */
    /*                        OBAT REKONSILIASI SEARCH                        */
    /* ---------------------------------------------------------------------- */
    function searchObat(value: string) {
        setNamaObat(value);
        setKeywordObat(value);

        if (searchObatTimerRef.current) {
            clearTimeout(searchObatTimerRef.current);
        }

        const trimmed = value.trim();
        if (!pasienId || trimmed.length === 0) return;

        searchObatTimerRef.current = setTimeout(() => {
            router.reload({
                data: { obat_q: trimmed },
                only: ["masterObat"],
                onStart: () => setIsFetchingObat(true),
                onFinish: () => setIsFetchingObat(false),
            });
        }, SEARCH_DEBOUNCE_MS);
    }

    const obatOptions =
        keywordObat.trim().length > 0 ? (props.masterObat ?? []) : [];
    const rekonsiliasiObat = Array.isArray(props.keperawatan?.rekonsiliasi_list)
        ? props.keperawatan.rekonsiliasi_list
        : [];
    const diagnosa = Array.isArray(props.keperawatan?.diagnosa_list)
        ? props.keperawatan.diagnosa_list
        : [];

    /* ---------------------------------------------------------------------- */
    /*                              MUTATIONS                                 */
    /* ---------------------------------------------------------------------- */
    const toggleResikoTinggi = useCallback(
        (checked: boolean) => {
            setForm((prev) => ({
                ...prev,
                resikoTinggi: checked,
                skriningGizi: {
                    ...prev.skriningGizi,
                    kondisiKhusus: checked,
                },
            }));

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
        [pasienId, medisId],
    );

    function addRekonsiliasi() {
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
                        description: "Obat rekonsiliasi berhasil ditambahkan.",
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
    }

    function deleteRekonsiliasi(idObat: number) {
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
    }

    const saveAsesmen = useCallback(() => {
        if (!pasienId || !medisId) {
            toast.add({
                type: "error",
                description: "ID pasien atau medis belum tersedia.",
            });
            return;
        }

        const payload = buildSaveAsesmenPayload({
            medisId,
            isHd,
            umur,
            form,
            pengkajianCached: props.pengkajianKeperawatan,
            risikoCached: props.risikoJatuhGizi,
            keperawatanCached: props.keperawatan,
        });

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/asesmen_awal/keperawatan`,
            payload as never,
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
                onStart: () => onSavingChange?.(true),
                onFinish: () => onSavingChange?.(false),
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
    }, [
        pasienId,
        medisId,
        isHd,
        umur,
        form,
        props.pengkajianKeperawatan,
        props.risikoJatuhGizi,
        props.keperawatan,
        onSavingChange,
    ]);

    const saveAsesmenRef = useRef(saveAsesmen);
    saveAsesmenRef.current = saveAsesmen;

    useEffect(() => {
        onRegisterSave?.(() => {
            saveAsesmenRef.current();
            return Promise.resolve();
        });
    }, [onRegisterSave]);

    return (
        <div className="space-y-3 text-xs">
            {/* 0. HEADER AKSI CEPAT */}
            <Card size="sm" className="gap-0 py-0">
                <CardContent className="flex flex-wrap items-center justify-end gap-3 p-3">
                    <div className="flex items-center gap-1.5">
                        <Checkbox
                            id="hdr-risiko-tinggi"
                            checked={form.resikoTinggi}
                            disabled={!medisId || isSavingResikoTinggi}
                            onCheckedChange={(checked) =>
                                toggleResikoTinggi(checked === true)
                            }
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
                            checked={form.riwayatPengobatan}
                            disabled={!medisId}
                            onCheckedChange={(checked) =>
                                setForm((prev) => ({
                                    ...prev,
                                    riwayatPengobatan: checked === true,
                                }))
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
                        Rekonsiliasi Obat ({rekonsiliasiObat.length})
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
                                    onChange={(e) =>
                                        searchObat(e.target.value)
                                    }
                                    placeholder="Cari nama obat..."
                                    className="h-8 text-xs"
                                />
                                {keywordObat.trim().length > 0 && (
                                    <div className="absolute z-10 mt-1 max-h-40 w-full overflow-y-auto rounded-md border bg-background shadow">
                                        {isFetchingObat ? (
                                            <p className="p-2 text-center text-2xs text-muted-foreground">
                                                Mencari obat...
                                            </p>
                                        ) : obatOptions.length === 0 ? (
                                            <p className="p-2 text-center text-2xs text-muted-foreground">
                                                Obat tidak ditemukan
                                            </p>
                                        ) : (
                                            obatOptions.map((item) => (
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
                                                    <span className="text-2xs text-muted-foreground">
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
                                    isAddingRekonsiliasi
                                }
                                onClick={addRekonsiliasi}
                                className="h-8 gap-1.5 text-xs"
                            >
                                <Plus className="size-3.5" />
                                {isAddingRekonsiliasi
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
                                {rekonsiliasiObat.length > 0 ? (
                                    rekonsiliasiObat.map((item) => (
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
                                                        isDeletingRekonsiliasi
                                                    }
                                                    onClick={() =>
                                                        deleteRekonsiliasi(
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
                    drId={effectiveDrId}
                    pengkajian={form.pengkajian}
                    onChange={updatePengkajian}
                />
            </SectionObserver>

            {/* 2. RISIKO JATUH, NYERI, EDUKASI & SKRINING GIZI */}
            <SectionObserver
                id="risiko_jatuh_nyeri_edukasi"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <RisikoJatuhDewasaSection
                    umur={umur}
                    poliId={poliId}
                    risikoJatuh={form.risikoJatuh}
                    onRisikoJatuhChange={updateRisikoJatuh}
                    skriningGizi={form.skriningGizi}
                    onSkriningGiziChange={updateSkriningGizi}
                    nyeriEdukasi={form.nyeriEdukasi}
                    onNyeriEdukasiChange={updateNyeriEdukasi}
                    resikoTinggi={form.resikoTinggi}
                    onToggleResikoTinggi={toggleResikoTinggi}
                    isSavingResikoTinggi={isSavingResikoTinggi}
                    canSimpanResikoTinggi={Boolean(pasienId && medisId)}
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
                    tindakan={form.tindakan}
                    onChange={updateTindakan}
                    diagnosa={diagnosa}
                    diagnosaOptions={props.masterDiagnosa ?? []}
                />
            </SectionObserver>

            {/* 5. ASESMEN PSIKOLOGIS & STATUS PSIKOSOSIAL EKONOMI */}
            <SectionObserver
                id="asesmen_psikologis_psikososial_ekonomi"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <AsesmenPsikologisSection
                    psikososial={form.psikososial}
                    onChange={updatePsikososial}
                    riwayatPengobatan={form.riwayatPengobatan}
                    onRiwayatPengobatanChange={(checked) =>
                        setForm((prev) => ({
                            ...prev,
                            riwayatPengobatan: checked,
                        }))
                    }
                    obatDipakai={form.obatDipakai}
                    onObatDipakaiChange={(value) =>
                        setForm((prev) => ({ ...prev, obatDipakai: value }))
                    }
                />
            </SectionObserver>

            {/* 6. PENGKAJIAN SPIRITUAL & ASESMEN SPIRITUAL TAMBAHAN */}
            <SectionObserver
                id="pengkajian_spiritual_tambahan"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <PengkajianSpiritualSection
                    spiritual={form.spiritual}
                    onChange={updateSpiritual}
                />
            </SectionObserver>

            {/* 7. ASESMEN LANJUTAN & PENCEGAHAN RISIKO */}
            <SectionObserver
                id="asesmen_lanjutan_pencegahan_risiko"
                root={scrollRoot}
                onActive={onActiveSectionChange}
            >
                <AsesmenLanjutanSection
                    asesmenLanjutan={form.asesmenLanjutan}
                    onAsesmenLanjutanChange={updateAsesmenLanjutan}
                    risikoJatuh={form.risikoJatuh}
                    onRisikoJatuhChange={updateRisikoJatuh}
                    isSubAsesmenEnabled={props.lanjutan?.is_saved === true}
                />
            </SectionObserver>
        </div>
    );
}