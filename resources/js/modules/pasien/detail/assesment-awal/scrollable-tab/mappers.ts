import { wongBakerOptions } from "./consts";
import type {
    AlergiItem,
    AlergiJenis,
    AsesmenKeperawatanFormState,
    AsesmenKeperawatanResponse,
    AsesmenLanjutanResponse,
    NyeriEdukasiState,
    PengkajianKeperawatanResponse,
    PengkajianKeperawatanState,
    PsikososialResponse,
    PsikososialState,
    RisikoJatuhGiziResponse,
    RisikoJatuhState,
    SkriningGiziState,
    SpiritualResponse,
    SpiritualState,
    TindakanKeperawatanState,
    Umur,
} from "./types";

/* -------------------------------------------------------------------------- */
/*                               INITIAL STATES                               */
/* -------------------------------------------------------------------------- */

export const INITIAL_PENGKAJIAN: PengkajianKeperawatanState = {
    keluhanUtama: "",
    riwayatSekarang: "",
    rpdList: [],
    rpkList: [],
    alergiList: [],
    informasiLain: "",
    metodeAnamnesa: "Auto Anamnesa",
    sumberAnamnesa: "",
    alatBantu: "Tidak",
    cacatAdl: "Tidak",
    cacatAdlKeterangan: "",
};

export const INITIAL_RISIKO_JATUH: RisikoJatuhState = {
    pegangPenopang: false,
    berjalanTidakSeimbang: false,
    humptyDumptyScore: "",
    langkahPencegahan: "",
};

export const INITIAL_SKRINING_GIZI: SkriningGiziState = {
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

export const INITIAL_NYERI_EDUKASI: NyeriEdukasiState = {
    keluhanNyeri: "Tidak Nyeri",
    skorNyeri: 0,
    kebutuhanEdukasi: "Tidak Ada",
    kebutuhanEdukasiKeterangan: "",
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

export const INITIAL_TINDAKAN: TindakanKeperawatanState = {
    tindakanMandiri: "",
    catatanMasalah: "",
};

export const INITIAL_PSIKOSOSIAL: PsikososialState = {
    emosi: "Tenang",
    masalahPerilaku: false,
    masalahPerilakuKeterangan: "",
    hubunganKeluargaBaik: true,
    tempatTinggal: "Keluarga",
    tempatTinggalKeterangan: "",
    bimbinganSpiritual: true,
    bimbinganIbadah: true,
    nilaiKebudayaanKhusus: false,
    nilaiKebudayaanKhususKeterangan: "",
    statusEkonomi: "Baik",
    riwayatGangguanJiwa: false,
    riwayatGangguanJiwaKeterangan: "",
    riwayatKeluargaGangguanJiwa: false,
};

export const INITIAL_SPIRITUAL: SpiritualState = {
    baligh: true,
    halanganIbadah: false,
    thoharohBerwudhu: true,
    posisiSholat: "Berbaring",
    diagnosisSpiritual: "Bisa Melakukan Ibadah Standar",
    diagnosisSpiritualLainnya: "",
    kondisiEmosionalBerat: false,
    hambatanThoharoh: false,
    hambatanIbadah: false,
    kebutuhanKonseling: false,
    faseTerminal: false,
    kondisiSekaratulMaut: false,
};

export const INITIAL_ASESMEN_FORM: AsesmenKeperawatanFormState = {
    resikoTinggi: false,
    riwayatPengobatan: false,
    obatDipakai: "",
    pengkajian: INITIAL_PENGKAJIAN,
    risikoJatuh: INITIAL_RISIKO_JATUH,
    skriningGizi: INITIAL_SKRINING_GIZI,
    nyeriEdukasi: INITIAL_NYERI_EDUKASI,
    asesmenHd: null,
    tindakan: INITIAL_TINDAKAN,
    psikososial: INITIAL_PSIKOSOSIAL,
    spiritual: INITIAL_SPIRITUAL,
    asesmenLanjutan: { subAsesmenAktif: null },
};

export type AsesmenHydrationSources = {
    keperawatan?: AsesmenKeperawatanResponse | null;
    pengkajianKeperawatan?: PengkajianKeperawatanResponse | null;
    risikoJatuhGizi?: RisikoJatuhGiziResponse | null;
    psikososial?: PsikososialResponse | null;
    spiritual?: SpiritualResponse | null;
    lanjutan?: AsesmenLanjutanResponse | null;
};

export function buildInitialAsesmenForm(
    sources: AsesmenHydrationSources,
): AsesmenKeperawatanFormState {
    let form = INITIAL_ASESMEN_FORM;

    if (sources.keperawatan) {
        const resikoTinggi = Boolean(sources.keperawatan.resiko_tinggi);
        form = {
            ...form,
            resikoTinggi,
            skriningGizi: {
                ...form.skriningGizi,
                kondisiKhusus: resikoTinggi,
            },
            tindakan: {
                ...form.tindakan,
                tindakanMandiri:
                    sources.keperawatan.tindakan_keperawatan_mandiri ?? "",
            },
        };
    }

    if (sources.pengkajianKeperawatan) {
        form = {
            ...form,
            pengkajian: mapPengkajianFromApi(
                sources.pengkajianKeperawatan,
                form.pengkajian,
            ),
        };
    }

    if (sources.risikoJatuhGizi) {
        form = {
            ...form,
            risikoJatuh: mapRisikoJatuhFromApi(
                sources.risikoJatuhGizi,
                form.risikoJatuh,
            ),
            skriningGizi: mapSkriningGiziFromApi(
                sources.risikoJatuhGizi,
                form.skriningGizi,
                form.resikoTinggi,
            ),
            nyeriEdukasi: mapNyeriEdukasiFromApi(
                sources.risikoJatuhGizi,
                form.nyeriEdukasi,
            ),
            asesmenHd: sources.risikoJatuhGizi.hemodialisis ?? form.asesmenHd,
        };
    }

    if (sources.psikososial) {
        form = {
            ...form,
            riwayatPengobatan: Boolean(sources.psikososial.riwayat_pengobatan),
            obatDipakai: sources.psikososial.obat_dipakai ?? "",
            psikososial: mapPsikososialFromApi(
                sources.psikososial,
                form.psikososial,
            ),
        };
    }

    if (sources.spiritual) {
        form = {
            ...form,
            spiritual: mapSpiritualFromApi(sources.spiritual, form.spiritual),
        };
    }

    if (sources.lanjutan) {
        form = {
            ...form,
            risikoJatuh: mapLanjutanTindakanFromApi(
                sources.lanjutan,
                form.risikoJatuh,
            ),
        };
    }

    return form;
}

/* -------------------------------------------------------------------------- */
/*                              DOMAIN HELPERS                                */
/* -------------------------------------------------------------------------- */

export function cekUmurPasienEnums(umurParam: string | null): Umur {
    if (!umurParam) return "dewasa";
    const parsed = Number(umurParam);
    return !Number.isNaN(parsed) && parsed <= 17 ? "anak" : "dewasa";
}

export function generateLocalId(): string {
    if (
        typeof crypto !== "undefined" &&
        typeof crypto.randomUUID === "function"
    ) {
        return crypto.randomUUID();
    }

    return `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

export function parseAlergiText(raw?: string | null): AlergiItem[] {
    const trimmed = (raw ?? "").trim().replace(/^Alergi\s*:\s*/i, "");
    if (!trimmed) return [];

    return trimmed
        .split(";")
        .map((part) => part.trim())
        .filter(Boolean)
        .map((part, idx) => {
            const [firstPart = "", reaksi = "", ...rest] = part
                .split(" - ")
                .map((s) => s.trim());

            const jenisMatch = firstPart.match(
                /^(Obat|Makanan|Lainnya)\s*:\s*(.*)$/i,
            );
            const rawJenis = jenisMatch?.[1];
            const jenis: AlergiJenis | undefined = rawJenis
                ? ((rawJenis.charAt(0).toUpperCase() +
                      rawJenis.slice(1).toLowerCase()) as AlergiJenis)
                : undefined;

            return {
                id: `db-alergi-${idx + 1}`,
                jenisAlergi: jenis ?? "Lainnya",
                pemicu: jenisMatch ? jenisMatch[2].trim() : firstPart,
                reaksi,
                keterangan: rest.join(" - ").trim(),
            };
        });
}

export function buildAlergiText(list: AlergiItem[]): string {
    return list
        .map((item) =>
            [
                item.jenisAlergi
                    ? `${item.jenisAlergi}: ${item.pemicu}`
                    : item.pemicu,
                item.reaksi,
                item.keterangan,
            ]
                .filter(Boolean)
                .join(" - "),
        )
        .filter(Boolean)
        .join("; ");
}

const TEKS_RISIKO_RENDAH = [
    "Memberikan edukasi kepada keluarga untuk selalu mendampingi pasien, membantu untuk mobilisasi.",
    "Jika pasien menggunakan kursi roda/brandcard pastikan roda terkunci dan pengaman brancard selalu dinaikan.",
].join("\n");

const TEKS_RISIKO_TINGGI = [
    "Memberikan edukasi kepada keluarga untuk selalu mendampingi pasien, membantu untuk mobilisasi.",
    "Jika pasien menggunakan kursi roda/brandcard pastikan roda terkunci dan pengaman brancard selalu dinaikan.",
    "Dan memasangkan tanda resiko jatuh (kalung kuning) serta menjelaskan bahwa kalung tersebut harus selalu dipakai hingga selesai administrasi rawat jalan",
].join("\n");

export function getHumptyDumptyEducation(isHighRisk: boolean): string {
    const supervision =
        "Memberikan edukasi kepada keluarga untuk selalu mendampingi pasien dan membantu mobilisasi.";
    const safeTransport =
        "Jika pasien menggunakan kursi roda/brancard, pastikan roda terkunci dan pengaman brancard selalu dinaikkan.";

    if (isHighRisk) {
        return `${supervision}\n${safeTransport}\nPasangkan tanda risiko jatuh (kalung kuning) dan jelaskan bahwa kalung harus selalu dipakai hingga administrasi rawat jalan selesai.`;
    }

    return `${supervision}\n${safeTransport}`;
}

export function buildAutoLangkahPencegahan(
    risikoJatuh: RisikoJatuhState,
): string {
    const scoreRaw = String(risikoJatuh.humptyDumptyScore ?? "").trim();
    if (scoreRaw !== "") {
        const score = Number(scoreRaw);
        if (!Number.isNaN(score)) {
            return score >= 12 ? TEKS_RISIKO_TINGGI : TEKS_RISIKO_RENDAH;
        }
        if (scoreRaw === ">=12") return TEKS_RISIKO_TINGGI;
        if (scoreRaw === "<12") return TEKS_RISIKO_RENDAH;
    }

    const checkedCount =
        (risikoJatuh.pegangPenopang ? 1 : 0) +
        (risikoJatuh.berjalanTidakSeimbang ? 1 : 0);

    if (checkedCount === 2) return TEKS_RISIKO_TINGGI;
    if (checkedCount === 1) return TEKS_RISIKO_RENDAH;
    return "";
}

export function getSkriningGiziScore(
    skriningGizi: SkriningGiziState,
    isDewasa: boolean,
): number {
    if (isDewasa) {
        return [
            skriningGizi.terlihatKurus,
            skriningGizi.pakaianLonggar,
            skriningGizi.kehilanganBb,
            skriningGizi.penurunanAsupan,
            skriningGizi.lemahLelah,
            skriningGizi.penyakitPerubahanMakan,
        ].filter(Boolean).length;
    }

    return (
        (skriningGizi.anakTampakKurus ? 2 : 0) +
        (skriningGizi.anakPenurunanBeratBadan ? 1 : 0) +
        (skriningGizi.anakDiareMuntah ? 1 : 0) +
        (skriningGizi.anakKondisiBerisikoMalnutrisi ? 1 : 0)
    );
}

export function getNutritionAssessment(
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

export function getCalculatedNyeriScore(state: NyeriEdukasiState): {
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

/* -------------------------------------------------------------------------- */
/*                            API -> STATE MAPPERS                            */
/* -------------------------------------------------------------------------- */

const EMOSI_OPTIONS: readonly PsikososialState["emosi"][] = [
    "Tenang",
    "Cemas",
    "Takut",
    "Marah",
    "Sedih",
    "Kecenderungan Bunuh Diri",
];

const EKONOMI_OPTIONS: readonly PsikososialState["statusEkonomi"][] = [
    "Baik",
    "Cukup",
    "Kurang",
];

export function mapPengkajianFromApi(
    data: PengkajianKeperawatanResponse,
    prev: PengkajianKeperawatanState,
): PengkajianKeperawatanState {
    return {
        ...prev,
        keluhanUtama: data.keluhan_utama ?? "",
        riwayatSekarang: data.rps ?? "",
        rpdList: data.rpd_list ?? [],
        rpkList: data.rpk_list ?? [],
        alergiList: parseAlergiText(data.alergi),
        informasiLain: data.informasi_lain ?? "",
        metodeAnamnesa: data.metode_anamnesa ?? prev.metodeAnamnesa,
        sumberAnamnesa: data.sumber_anamnesa ?? "",
        alatBantu: data.alat_bantu ?? prev.alatBantu,
        cacatAdl: data.cacat_adl ?? prev.cacatAdl,
        cacatAdlKeterangan: data.cacat_adl_keterangan ?? "",
    };
}

export function mapRisikoJatuhFromApi(
    data: RisikoJatuhGiziResponse,
    prev: RisikoJatuhState,
): RisikoJatuhState {
    const rj = data.risiko_jatuh;
    if (!rj) return prev;

    const rawScore = String(rj.humpty_dumpty_score ?? "").trim();
    const mappedHdScore: RisikoJatuhState["humptyDumptyScore"] =
        rawScore === "1" || rawScore === ">=12"
            ? ">=12"
            : rawScore === "0" || rawScore === "<12"
              ? "<12"
              : "";

    return {
        ...prev,
        pegangPenopang: Boolean(rj.pegang_penopang),
        berjalanTidakSeimbang: Boolean(rj.berjalan_tidak_seimbang),
        humptyDumptyScore: mappedHdScore,
        langkahPencegahan: prev.langkahPencegahan || rj.hasil || "",
    };
}

export function mapSkriningGiziFromApi(
    data: RisikoJatuhGiziResponse,
    prev: SkriningGiziState,
    resikoTinggiOverride?: boolean,
): SkriningGiziState {
    const gizi = data.skrining_gizi;
    if (!gizi) return prev;

    return {
        ...prev,
        terlihatKurus: Boolean(gizi.terlihat_kurus),
        pakaianLonggar: Boolean(gizi.pakaian_longgar),
        kehilanganBb: Boolean(gizi.kehilangan_bb),
        penurunanAsupan: Boolean(gizi.penurunan_asupan),
        lemahLelah: Boolean(gizi.lemah_lelah),
        penyakitPerubahanMakan: Boolean(gizi.penyakit_perubahan_makan),
        anakTampakKurus: Boolean(gizi.anak_tampak_kurus),
        anakPenurunanBeratBadan: Boolean(gizi.anak_penurunan_berat_badan),
        anakDiareMuntah: Boolean(gizi.anak_diare_muntah),
        anakKondisiBerisikoMalnutrisi: Boolean(
            gizi.anak_kondisi_berisiko_malnutrisi,
        ),
        kondisiKhusus:
            typeof resikoTinggiOverride === "boolean"
                ? resikoTinggiOverride
                : Boolean(gizi.kondisi_khusus),
        rujukAhliGizi: Boolean(gizi.rujuk_ahli_gizi),
    };
}

export function mapNyeriEdukasiFromApi(
    data: RisikoJatuhGiziResponse,
    prev: NyeriEdukasiState,
): NyeriEdukasiState {
    let next = { ...prev };

    const nyeri = data.nyeri;
    if (nyeri) {
        const nyeriLower = (nyeri.nyeri ?? "").trim().toLowerCase();
        const isAdaNyeri = ["ya", "ada", "ada nyeri"].includes(nyeriLower);
        const metode = nyeri.metode;
        const nilaiNumber = Number(nyeri.nilai);

        next = {
            ...next,
            keluhanNyeri: isAdaNyeri ? "Ada Nyeri" : "Tidak Nyeri",
            skorNyeri: Number.isFinite(nilaiNumber)
                ? nilaiNumber
                : next.skorNyeri,
            metodeSkala:
                metode === "Numeric" ||
                metode === "Wong-Baker" ||
                metode === "FLACC" ||
                metode === "NIPS"
                    ? metode
                    : next.metodeSkala,
            numericScore:
                metode === "Numeric" && typeof nyeri.nilai === "string"
                    ? nyeri.nilai
                    : next.numericScore,
            wongBakerScore:
                metode === "Wong-Baker" &&
                [0, 2, 4, 6, 8, 10].includes(nilaiNumber)
                    ? (nilaiNumber as NyeriEdukasiState["wongBakerScore"])
                    : next.wongBakerScore,
        };
    }

    const edukasi = data.kebutuhan_edukasi;
    if (edukasi) {
        const edukasiLower = (edukasi.ada ?? "").trim().toLowerCase();
        const isAdaEdukasi = ["ada", "ada kebutuhan"].includes(edukasiLower);

        next = {
            ...next,
            kebutuhanEdukasi: isAdaEdukasi ? "Ada Kebutuhan" : "Tidak Ada",
            kebutuhanEdukasiKeterangan:
                edukasi.keterangan ?? next.kebutuhanEdukasiKeterangan,
        };
    }

    return next;
}

export function mapPsikososialFromApi(
    apiData: PsikososialResponse,
    prev: PsikososialState,
): PsikososialState {
    const emosiLower = (apiData.ass_psikologis ?? "").trim().toLowerCase();
    const tempatLower = (apiData.tempat_tinggal ?? "").trim().toLowerCase();
    const ekonomiLower = (apiData.status_ekonomi ?? "").trim().toLowerCase();

    return {
        ...prev,
        emosi:
            EMOSI_OPTIONS.find((item) => item.toLowerCase() === emosiLower) ??
            "Tenang",
        masalahPerilaku: Boolean(apiData.masalah_perilaku),
        masalahPerilakuKeterangan: apiData.masalah_perilaku_keterangan ?? "",
        hubunganKeluargaBaik:
            (apiData.hub_dengan_keluarga ?? "baik").trim().toLowerCase() !==
            "tidak baik",
        tempatTinggal:
            tempatLower === "sendiri" ||
            tempatLower.startsWith("tinggal di rumah sendiri")
                ? "Sendiri"
                : tempatLower.startsWith("lainnya")
                  ? "Lainnya"
                  : "Keluarga",
        tempatTinggalKeterangan: apiData.tempat_tinggal_keterangan ?? "",
        bimbinganSpiritual:
            apiData.bimbingan_spiritual ?? prev.bimbinganSpiritual,
        bimbinganIbadah: apiData.bimbingan_ibadah ?? prev.bimbinganIbadah,
        nilaiKebudayaanKhusus: Boolean(apiData.nilai_keyakinan),
        nilaiKebudayaanKhususKeterangan:
            apiData.nilai_keyakinan_keterangan ?? "",
        statusEkonomi:
            EKONOMI_OPTIONS.find(
                (item) => item.toLowerCase() === ekonomiLower,
            ) ?? "Baik",
        riwayatGangguanJiwa: Boolean(apiData.gangguan_jiwa),
        riwayatGangguanJiwaKeterangan:
            apiData.riwayat_gangguan_jiwa_keterangan ??
            apiData.gangguan_jiwa_keterangan ??
            "",
        riwayatKeluargaGangguanJiwa: Boolean(apiData.keluarga_gangguan_jiwa),
    };
}

export function mapSpiritualFromApi(
    apiData: SpiritualResponse,
    prev: SpiritualState,
): SpiritualState {
    const posisiLower = String(apiData.posisi_sholat ?? "")
        .trim()
        .toLowerCase();
    const diagLower = (apiData.diagnosa_spiritual ?? "").trim().toLowerCase();
    const tambahanLower = (apiData.tambahan_spiritual ?? []).map((item) =>
        item.trim().toLowerCase(),
    );
    const hasTambahan = (label: string) =>
        tambahanLower.includes(label.toLowerCase());

    return {
        ...prev,
        baligh: apiData.baligh ?? prev.baligh,
        halanganIbadah: Boolean(apiData.halangan_ibadah),
        thoharohBerwudhu: apiData.thoharoh_berwudhu ?? prev.thoharohBerwudhu,
        posisiSholat:
            posisiLower === "berdiri"
                ? "Berdiri"
                : posisiLower === "duduk"
                  ? "Duduk"
                  : "Berbaring",
        diagnosisSpiritual:
            diagLower === "bimbingan" || diagLower === "perlu bimbingan"
                ? "Perlu Bimbingan"
                : diagLower === "lainnya"
                  ? "Lainnya"
                  : "Bisa Melakukan Ibadah Standar",
        diagnosisSpiritualLainnya: apiData.diagnosa_spiritual_lainnya ?? "",
        kondisiEmosionalBerat: hasTambahan(
            "Kondisi Emosional dan Psikis berat",
        ),
        hambatanThoharoh: hasTambahan("Hambatan thoharoh"),
        hambatanIbadah: hasTambahan("Hambatan Ibadah"),
        kebutuhanKonseling: hasTambahan("Kebutuhan konseling spiritual"),
        faseTerminal: hasTambahan("Fase terminal dalam waktu lama"),
        kondisiSekaratulMaut: hasTambahan("Kondisi sekaratul maut"),
    };
}

export function mapLanjutanTindakanFromApi(
    apiData: AsesmenLanjutanResponse,
    prev: RisikoJatuhState,
): RisikoJatuhState {
    if (apiData.tindakan_resiko_jatuh === undefined) return prev;
    return {
        ...prev,
        langkahPencegahan: apiData.tindakan_resiko_jatuh ?? "",
    };
}

/* -------------------------------------------------------------------------- */
/*                           STATE -> API PAYLOAD                             */
/* -------------------------------------------------------------------------- */

type BuildSaveAsesmenPayloadParams = {
    medisId: string;
    isHd: boolean;
    umur: Umur;
    form: AsesmenKeperawatanFormState;
    pengkajianCached?: PengkajianKeperawatanResponse | null;
    risikoCached?: RisikoJatuhGiziResponse | null;
    keperawatanCached?: AsesmenKeperawatanResponse | null;
};

export function buildSaveAsesmenPayload({
    medisId,
    isHd,
    umur,
    form,
    pengkajianCached,
    risikoCached,
}: BuildSaveAsesmenPayloadParams) {
    const isGiziDewasa = umur === "dewasa";
    const skorGizi = getSkriningGiziScore(form.skriningGizi, isGiziDewasa);
    const hasilSkriningGizi = getNutritionAssessment(isGiziDewasa, skorGizi);

    return {
        medis_id: medisId,
        resiko_tinggi: form.resikoTinggi,
        tindakan_mandiri: form.tindakan.tindakanMandiri,
        ...(isHd && form.asesmenHd ? { asesmen_hd: form.asesmenHd } : {}),
        pengkajian_keperawatan: {
            keluhan_utama: form.pengkajian.keluhanUtama,
            riwayat_sekarang: form.pengkajian.riwayatSekarang,
            rpd_list: form.pengkajian.rpdList,
            rpk_list: form.pengkajian.rpkList,
            informasi_lain: form.pengkajian.informasiLain,
            alergi: buildAlergiText(form.pengkajian.alergiList),
            metode_anamnesa: form.pengkajian.metodeAnamnesa,
            sumber_anamnesa: form.pengkajian.sumberAnamnesa,
            alat_bantu: form.pengkajian.alatBantu,
            cacat_adl: form.pengkajian.cacatAdl,
            cacat_adl_keterangan: form.pengkajian.cacatAdlKeterangan,
            ...(pengkajianCached?.vital_sign
                ? { vital_sign: pengkajianCached.vital_sign }
                : {}),
        },
        risiko_jatuh_gizi: {
            risiko_jatuh: {
                pegang_penopang: form.risikoJatuh.pegangPenopang,
                berjalan_tidak_seimbang:
                    form.risikoJatuh.berjalanTidakSeimbang,
                humpty_dumpty_score: form.risikoJatuh.humptyDumptyScore,
                ...(risikoCached?.risiko_jatuh?.jenis
                    ? { jenis: risikoCached.risiko_jatuh.jenis }
                    : {}),
                ...(risikoCached?.risiko_jatuh?.nilai
                    ? { nilai: risikoCached.risiko_jatuh.nilai }
                    : {}),
                ...(risikoCached?.risiko_jatuh?.keterangan
                    ? { keterangan: risikoCached.risiko_jatuh.keterangan }
                    : {}),
                tindakan: form.risikoJatuh.langkahPencegahan,
            },
            skrining_gizi: {
                terlihat_kurus: form.skriningGizi.terlihatKurus,
                pakaian_longgar: form.skriningGizi.pakaianLonggar,
                kehilangan_bb: form.skriningGizi.kehilanganBb,
                penurunan_asupan: form.skriningGizi.penurunanAsupan,
                lemah_lelah: form.skriningGizi.lemahLelah,
                penyakit_perubahan_makan:
                    form.skriningGizi.penyakitPerubahanMakan,
                anak_tampak_kurus: form.skriningGizi.anakTampakKurus,
                anak_penurunan_berat_badan:
                    form.skriningGizi.anakPenurunanBeratBadan,
                anak_diare_muntah: form.skriningGizi.anakDiareMuntah,
                anak_kondisi_berisiko_malnutrisi:
                    form.skriningGizi.anakKondisiBerisikoMalnutrisi,
                jenis: isGiziDewasa ? "dewasa" : "anak",
                skor: skorGizi,
                keterangan: hasilSkriningGizi.status,
                kesimpulan: hasilSkriningGizi.conclusion,
                rujuk_ahli_gizi: form.skriningGizi.rujukAhliGizi,
                kondisi_khusus: form.skriningGizi.kondisiKhusus,
            },
            nyeri: {
                nyeri:
                    form.nyeriEdukasi.keluhanNyeri === "Ada Nyeri"
                        ? "ya"
                        : "tidak",
                metode: form.nyeriEdukasi.metodeSkala,
                nilai: String(form.nyeriEdukasi.skorNyeri),
                keterangan: risikoCached?.nyeri?.keterangan ?? "",
            },
            kebutuhan_edukasi: {
                ada:
                    form.nyeriEdukasi.kebutuhanEdukasi === "Ada Kebutuhan"
                        ? "ada"
                        : "tidak",
                keterangan: form.nyeriEdukasi.kebutuhanEdukasiKeterangan,
            },
        },
        asesmen_psikologis: {
            emosi: form.psikososial.emosi.toLowerCase(),
            masalah_perilaku: form.psikososial.masalahPerilaku,
            masalah_perilaku_keterangan:
                form.psikososial.masalahPerilakuKeterangan,
            riwayat_gangguan_jiwa: form.psikososial.riwayatGangguanJiwa,
            riwayat_gangguan_jiwa_keterangan:
                form.psikososial.riwayatGangguanJiwaKeterangan,
            riwayat_keluarga_gangguan_jiwa:
                form.psikososial.riwayatKeluargaGangguanJiwa,
            hubungan_keluarga_baik: form.psikososial.hubunganKeluargaBaik,
            tempat_tinggal: form.psikososial.tempatTinggal.toLowerCase(),
            tempat_tinggal_keterangan: form.psikososial.tempatTinggalKeterangan,
            status_ekonomi: form.psikososial.statusEkonomi.toLowerCase(),
            bimbingan_spiritual: form.psikososial.bimbinganSpiritual,
            bimbingan_ibadah: form.psikososial.bimbinganIbadah,
            nilai_kebudayaan_khusus: form.psikososial.nilaiKebudayaanKhusus,
            nilai_keyakinan_keterangan:
                form.psikososial.nilaiKebudayaanKhususKeterangan,
            riwayat_pengobatan: form.riwayatPengobatan,
            obat_dipakai: form.obatDipakai,
        },
        pengkajian_spiritual: {
            baligh: form.spiritual.baligh,
            halangan_ibadah: form.spiritual.halanganIbadah,
            thoharoh_berwudhu: form.spiritual.thoharohBerwudhu,
            posisi_sholat: form.spiritual.posisiSholat.toLowerCase(),
            diagnosis_spiritual:
                form.spiritual.diagnosisSpiritual === "Perlu Bimbingan"
                    ? "bimbingan"
                    : form.spiritual.diagnosisSpiritual === "Lainnya"
                      ? "lainnya"
                      : "standar",
            diagnosis_spiritual_lainnya:
                form.spiritual.diagnosisSpiritualLainnya,
            kondisi_emosional_berat: form.spiritual.kondisiEmosionalBerat,
            hambatan_thoharoh: form.spiritual.hambatanThoharoh,
            hambatan_ibadah: form.spiritual.hambatanIbadah,
            kebutuhan_konseling: form.spiritual.kebutuhanKonseling,
            fase_terminal: form.spiritual.faseTerminal,
            kondisi_sekaratul_maut: form.spiritual.kondisiSekaratulMaut,
            bimbingan_spiritual: form.psikososial.bimbinganSpiritual,
            bimbingan_ibadah: form.psikososial.bimbinganIbadah,
        },
        asesmen_lanjutan: {
            tindakan_resiko_jatuh: form.risikoJatuh.langkahPencegahan,
        },
    };
}
