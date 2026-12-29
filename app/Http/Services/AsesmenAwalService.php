<?php

declare(strict_types=1);

namespace App\Http\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsesmenAwalService
{
    /** @var array<string, array<string, mixed>|null> */
    private array $rawatJalanMemo = [];

    private ?CacheRepository $fileCache = null;

    public function __construct(
        private readonly BannerPasienService $bannerPasienService,
    ) {}

    /**
     * Resolve pasien & transaksi medis dari context Banner.
     *
     * @return array{pasien_id: string, medis_id: string}
     */
    public function resolveBannerContext(
        string $pasienId,
        string $medisId,
    ): array {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $banner = $this->bannerPasienService->getBannerData(
            $cleanId,
            $cleanMedisId,
        );

        return [
            "pasien_id" => trim(
                (string) ($banner["patient"]["pasien_id"] ?? $cleanId),
            ),
            "medis_id" =>
                $cleanMedisId !== ""
                    ? $cleanMedisId
                    : trim((string) ($banner["visit"]["transaction_no"] ?? "")),
        ];
    }

    // ASESMEN KEPERAWATAN
    public function saveAssAwalHd(
        string $medisId,
        array $input,
        string $pasienId = "",
    ): void {
        // dinonaktifkan sementara (menunggu hak akses rs.RS_ASS_RAWAT_JALAN_HD)

        // $cleanMedisId = trim($medisId);
        // if ($cleanMedisId === '') {
        //     return;
        // }
        //
        // $cleanPasienId = trim($pasienId);
        // $banner = $this->bannerPasienService->getBannerData($cleanPasienId, $cleanMedisId);
        // if (! ($banner['visit']['is_hd'] ?? false)) {
        //     return;
        // }
        //
        // $resolvedPasienId = trim((string) ($banner['patient']['pasien_id'] ?? $cleanPasienId));
        //
        // DB::transaction(function () use ($cleanMedisId, $input): void {
        //     $this->persistAssAwalHd($cleanMedisId, $input);
        // });
        //
        // $this->forgetRawatJalanCache($cleanMedisId);
        // if ($resolvedPasienId !== '') {
        //     $this->forgetBannerCache($resolvedPasienId, $cleanMedisId);
        // }
    }

    private function persistAssAwalHd(string $cleanMedisId, array $input): void
    {
        // dinonaktifkan sementara (menunggu hak akses rs.RS_ASS_RAWAT_JALAN_HD)
    }

    public function saveAll(
        string $pasienId,
        string $medisId,
        array $input,
        string $userId,
    ): void {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return;
        }

        if ($cleanPasienId === "") {
            $cleanPasienId = trim(
                (string) (DB::table(DB::raw("rs.RS_PASIEN_MEDIS WITH (NOLOCK)"))
                    ->where("MEDIS_ID", $cleanMedisId)
                    ->value("PASIEN_ID") ?? ""),
            );
        }

        $toBit = static fn(mixed $value): int => filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN,
        )
            ? 1
            : 0;

        $pengkajian = is_array($input["pengkajian_keperawatan"] ?? null)
            ? $input["pengkajian_keperawatan"]
            : [];
        $risiko = is_array($input["risiko_jatuh_gizi"] ?? null)
            ? $input["risiko_jatuh_gizi"]
            : [];
        $jatuh = is_array($risiko["risiko_jatuh"] ?? null)
            ? $risiko["risiko_jatuh"]
            : [];
        $gizi = is_array($risiko["skrining_gizi"] ?? null)
            ? $risiko["skrining_gizi"]
            : [];
        $nyeri = is_array($risiko["nyeri"] ?? null) ? $risiko["nyeri"] : [];
        $edukasi = is_array($risiko["kebutuhan_edukasi"] ?? null)
            ? $risiko["kebutuhan_edukasi"]
            : [];
        $psikologis = is_array($input["asesmen_psikologis"] ?? null)
            ? $input["asesmen_psikologis"]
            : [];
        $spiritual = is_array($input["pengkajian_spiritual"] ?? null)
            ? $input["pengkajian_spiritual"]
            : [];
        $asesmenLanjutan = is_array($input["asesmen_lanjutan"] ?? null)
            ? $input["asesmen_lanjutan"]
            : [];
        $vitalSign = is_array($pengkajian["vital_sign"] ?? null)
            ? $pengkajian["vital_sign"]
            : [];

        $tindakanKepMandiri = trim(
            (string) ($input["tindakan_keperawatan_mandiri"] ??
                ($input["tindakan_mandiri"] ??
                    ($input["tindakanKeperawatanMandiri"] ??
                        ($input["asesmen_keperawatan"][
                            "tindakan_keperawatan_mandiri"
                        ] ??
                            ($input["asesmen_keperawatan"][
                                "tindakan_mandiri"
                            ] ??
                                ""))))),
        );

        $giziFields = [
            "GD1" => $toBit($gizi["terlihat_kurus"] ?? false),
            "GD2" => $toBit($gizi["pakaian_longgar"] ?? false),
            "GD3" => $toBit($gizi["kehilangan_bb"] ?? false),
            "GD4" => $toBit($gizi["penurunan_asupan"] ?? false),
            "GD5" => $toBit($gizi["lemah_lelah"] ?? false),
            "GD6" => $toBit($gizi["penyakit_perubahan_makan"] ?? false),
            "GA1" => $toBit($gizi["anak_tampak_kurus"] ?? false),
            "GA2" => $toBit($gizi["anak_penurunan_berat_badan"] ?? false),
            "GA3" => $toBit($gizi["anak_diare_muntah"] ?? false),
            "GA4" => $toBit($gizi["anak_kondisi_berisiko_malnutrisi"] ?? false),
        ];

        $jenisGizi = strtolower(trim((string) ($gizi["jenis"] ?? "dewasa")));
        $isAnak = $jenisGizi === "strong kidz" || $jenisGizi === "anak";

        if ($isAnak) {
            $jenisGiziDb = "strong kidz";
            $skorGizi =
                $giziFields["GA1"] * 2 +
                $giziFields["GA2"] +
                $giziFields["GA3"] +
                $giziFields["GA4"];

            if ($skorGizi >= 4) {
                $keteranganGizi = "Resiko Tinggi";
                $kesimpulanGizi =
                    "Konsultasikan kpd dokter dan ahli gizi untuk diagnosa lengkap dan konsultasi gizi individu dan follow up. Cek BB tiap minggu dan evaluasi resiko malnutrisi tiap minggu.";
                $rujukAhliGizi = 1;
            } elseif ($skorGizi >= 1) {
                $keteranganGizi = "Resiko Sedang";
                $kesimpulanGizi =
                    "Konsultasikan dg dokter untuk diagnosa lengkap dan pertimbangkan intervensi gizi dg ahli gizi. Cek BB tiap minggu dan evaluasi resiko malnutrisi tiap minggu.";
                $rujukAhliGizi = $toBit($gizi["rujuk_ahli_gizi"] ?? false);
            } else {
                $keteranganGizi = "";
                $kesimpulanGizi =
                    "Tidak ada intervensi gizi yang diperlukan. Lakukan monitoring secara rutin.";
                $rujukAhliGizi = 0;
            }
        } else {
            $jenisGiziDb = "dewasa";
            $skorGizi =
                $giziFields["GD1"] +
                $giziFields["GD2"] +
                $giziFields["GD3"] +
                $giziFields["GD4"] +
                $giziFields["GD5"] +
                $giziFields["GD6"];
            $manualRujuk = $toBit($gizi["rujuk_ahli_gizi"] ?? false);

            if ($skorGizi < 3) {
                $keteranganGizi = "Pasien tidak berisiko malnutrisi";
                $kesimpulanGizi =
                    "Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi";
                $rujukAhliGizi = $manualRujuk;
            } else {
                $keteranganGizi = "Pasien beresiko malnutrisi";
                $kesimpulanGizi =
                    "Pasien bersisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan assesmen gizi";
                $rujukAhliGizi = 1;
            }
        }

        $rujukAhliGiziDb =
            $rujukAhliGizi === 1
                ? "rujuk ahli gizi"
                : "tidak perlu rujuk ahli gizi";
        $resikoTinggi = $toBit(
            $input["resiko_tinggi"] ?? ($gizi["kondisi_khusus"] ?? false),
        );
        $kondisiKhususDb = $resikoTinggi
            ? "kondisi khusus"
            : "bukan kondisi khusus";
        $humptyDumpty = trim((string) ($jatuh["humpty_dumpty_score"] ?? ""));
        $langkahPencegahan = trim(
            (string) ($asesmenLanjutan["tindakan_resiko_jatuh"] ??
                ($jatuh["tindakan"] ?? "")),
        );
        $langkahPencegahanSafe = mb_substr($langkahPencegahan, 0, 250);
        $ketRisikoJatuhSafe = mb_substr(
            trim((string) ($jatuh["keterangan"] ?? $langkahPencegahan)),
            0,
            250,
        );

        $hasAlergiKey =
            array_key_exists("alergi", $pengkajian) ||
            array_key_exists("riwayat_alergi", $pengkajian) ||
            array_key_exists("alergi", $input) ||
            array_key_exists("riwayat_alergi", $input);

        $alergi = trim(
            (string) ($pengkajian["alergi"] ??
                ($pengkajian["riwayat_alergi"] ??
                    ($input["alergi"] ?? ($input["riwayat_alergi"] ?? "")))),
        );

        $bimbingan = [];
        if (
            $toBit($psikologis["bimbingan_spiritual"] ?? false) ||
            $toBit($spiritual["bimbingan_spiritual"] ?? false)
        ) {
            $bimbingan[] = "motivasi kesembuhan";
        }
        if (
            $toBit($psikologis["bimbingan_ibadah"] ?? false) ||
            $toBit($spiritual["bimbingan_ibadah"] ?? false)
        ) {
            $bimbingan[] = "bimbingan ibadah";
        }

        if ($toBit($psikologis["nilai_kebudayaan_khusus"] ?? false)) {
            $ket = trim(
                (string) ($psikologis["nilai_keyakinan_keterangan"] ?? ""),
            );
            $nilaiKeyakinan = $ket !== "" ? "ada {$ket}" : "ada";
        } elseif ($toBit($spiritual["nilai_keyakinan"] ?? false)) {
            $spiritualKeyakinan = trim(
                (string) ($spiritual["nilai_keyakinan_keterangan"] ?? ""),
            );
            $nilaiKeyakinan =
                $spiritualKeyakinan !== ""
                    ? "ada {$spiritualKeyakinan}"
                    : "ada";
        } else {
            $nilaiKeyakinan = "tidak ada";
        }

        $tambahanSpiritual = [];
        foreach (
            [
                "kondisi_emosional_berat" =>
                    "Kondisi Emosional dan Psikis berat",
                "hambatan_thoharoh" => "Hambatan thoharoh",
                "hambatan_ibadah" => "Hambatan Ibadah",
                "kebutuhan_konseling" => "Kebutuhan konseling spiritual",
                "fase_terminal" => "Fase terminal dalam waktu lama",
                "kondisi_sekaratul_maut" => "Kondisi sekaratul maut",
            ]
            as $key => $label
        ) {
            if ($toBit($spiritual[$key] ?? false)) {
                $tambahanSpiritual[] = $label;
            }
        }

        $gangguanJiwaRawInput =
            $psikologis["riwayat_gangguan_jiwa"] ??
            ($psikologis["gangguan_jiwa"] ??
                ($input["riwayat_gangguan_jiwa"] ??
                    ($input["gangguan_jiwa"] ?? false)));
        $hasGangguanJiwa = $this->toBool($gangguanJiwaRawInput);
        $gangguanJiwaKet = trim(
            (string) ($psikologis["riwayat_gangguan_jiwa_keterangan"] ??
                ($psikologis["gangguan_jiwa_keterangan"] ??
                    ($input["riwayat_gangguan_jiwa_keterangan"] ??
                        ($input["gangguan_jiwa_keterangan"] ?? "")))),
        );
        $gangguanJiwaDb = $hasGangguanJiwa
            ? ($gangguanJiwaKet !== ""
                ? "ada {$gangguanJiwaKet}"
                : "ada")
            : "tidak ada";

        $hasRiwayatPengobatan = $this->toBool(
            $psikologis["riwayat_pengobatan"] ??
                ($input["riwayat_pengobatan"] ?? false),
        );
        $riwayatPengobatanDb = $hasRiwayatPengobatan ? "1" : "0";
        $obatDipakaiDb = $hasRiwayatPengobatan
            ? trim(
                (string) ($psikologis["obat_dipakai"] ??
                    ($input["obat_dipakai"] ?? "")),
            )
            : "";

        $periksaPayload = $this->buildPeriksaPayload($pengkajian, $vitalSign);
        $rjPayload = array_merge(
            $this->buildAnamnesaPayload($pengkajian, $userId),
            [
                "NYERI" => strtolower(
                    trim((string) ($nyeri["nyeri"] ?? "tidak")),
                ),
                "METODE_NYERI" => trim((string) ($nyeri["metode"] ?? "")),
                "NILAI_NYERI" => trim((string) ($nyeri["nilai"] ?? "")),
                "KET_NYERI" => trim((string) ($nyeri["keterangan"] ?? "")),
                "KEB_EDUKASI" => strtolower(
                    trim((string) ($edukasi["ada"] ?? "tidak")),
                ),
                "KET_KEB_EDUKASI" => trim(
                    (string) ($edukasi["keterangan"] ?? ""),
                ),
                "JENIS_RESIKO_JATUH" => trim((string) ($jatuh["jenis"] ?? "")),
                "NILAI_RESIKO_JATUH" => trim((string) ($jatuh["nilai"] ?? "")),
                "KET_RESIKO_JATUH" => $ketRisikoJatuhSafe,
                "TINDAKAN_RESIKO_JATUH" => $langkahPencegahanSafe,
                "JENIS_SKRINING_GIZI" => $jenisGiziDb,
                "SKOR_GIZI" => $skorGizi,
                "KESIMPULAN" => $kesimpulanGizi,
                "KONDISI_KHUSUS" => $kondisiKhususDb,
                "RUJUK_AHLI_GIZI" => $rujukAhliGiziDb,
                "ASS_PSIKOLOGIS" => strtolower(
                    trim((string) ($psikologis["emosi"] ?? "tenang")),
                ),
                "MASALAH_PERILAKU" => $this->formatBooleanText(
                    $psikologis["masalah_perilaku"] ?? false,
                    "masalah perilaku " .
                        trim(
                            (string) ($psikologis[
                                "masalah_perilaku_keterangan"
                            ] ?? ""),
                        ),
                ),
                "GANGGUAN_JIWA" => $gangguanJiwaDb,
                "KELUARGA_GANGGUAN_JIWA" => $this->formatBooleanText(
                    $psikologis["riwayat_keluarga_gangguan_jiwa"] ??
                        ($psikologis["keluarga_gangguan_jiwa"] ?? false),
                    "ada",
                ),
                "HUB_DENGAN_KELUARGA" => $this->formatBooleanText(
                    !($psikologis["hubungan_keluarga_baik"] ?? true),
                    "tidak baik",
                    "baik",
                ),
                "TEMPAT_TINGGAL" => match (
                    strtolower(
                        trim(
                            (string) ($psikologis["tempat_tinggal"] ??
                                "keluarga"),
                        ),
                    )
                ) {
                    "sendiri" => "tinggal di rumah sendiri",
                    "lainnya" => trim(
                        "lainnya " .
                            (string) ($psikologis[
                                "tempat_tinggal_keterangan"
                            ] ?? ""),
                    ),
                    default => "keluarga",
                },
                "STATUS_EKONOMI" => strtolower(
                    trim((string) ($psikologis["status_ekonomi"] ?? "baik")),
                ),
                "BIMBINGAN" =>
                    $bimbingan !== []
                        ? implode(", ", array_unique($bimbingan))
                        : "tidak ada",
                "NILAI_KEYAKINAN" => $nilaiKeyakinan,
                "RIWAYAT_PENGOBATAN" => $riwayatPengobatanDb,
                "OBAT_DIPAKAI" => $obatDipakaiDb,
                "WAJIB_IBADAH" =>
                    $spiritual["baligh"] ?? true ? "baligh" : "belum baligh",
                "HALANGAN" =>
                    $spiritual["halangan_ibadah"] ?? false
                        ? "halangan"
                        : "tidak halangan",
                "THOHAROH" =>
                    $spiritual["thoharoh_berwudhu"] ?? true
                        ? "berwudhu"
                        : "tayamum",
                "SHOLAT" => strtolower(
                    trim((string) ($spiritual["posisi_sholat"] ?? "berbaring")),
                ),
                "DIAGNOSA_SPIRITUAL" => match (
                    strtolower(
                        trim(
                            (string) ($spiritual["diagnosis_spiritual"] ?? ""),
                        ),
                    )
                ) {
                    "perlu bimbingan", "bimbingan" => "perlu bimbingan",
                    "lainnya" => trim(
                        (string) ($spiritual["diagnosis_spiritual_lainnya"] ??
                            ""),
                    ),
                    default => "bisa melakukan ibadah standar",
                },
                "TAMBAHAN_SPIRITUAL" =>
                    $tambahanSpiritual !== []
                        ? implode("|", $tambahanSpiritual) . "|"
                        : "",
                "TINDAKAN_KEP_MANDIRI" => $tindakanKepMandiri,
            ],
        );

        $rjd1 = $toBit($jatuh["pegang_penopang"] ?? false);
        $rjd2 = $toBit($jatuh["berjalan_tidak_seimbang"] ?? false);

        $jatuhPayload = [
            "RJD1" => $rjd1,
            "RJD2" => $rjd2,
            "RJA1" => $humptyDumpty === ">=12" ? 1 : 0,
            "HASIL" => $langkahPencegahanSafe,
        ];

        $giziPayload = array_merge($giziFields, [
            "SKOR" => $skorGizi,
            "KETERANGAN" => $keteranganGizi,
            "RUJUK_AG" => $rujukAhliGizi,
            "RESIKO_TINGGI" => (string) $resikoTinggi,
        ]);

        DB::transaction(function () use (
            $cleanPasienId,
            $cleanMedisId,
            $hasAlergiKey,
            $alergi,
            $periksaPayload,
            $rjPayload,
            $jatuhPayload,
            $giziPayload,
        ): void {
            $this->upsertByTrxId(
                "rs.RS_PERIKSA",
                $cleanMedisId,
                $periksaPayload,
                [
                    "DT_PERIKSA" => DB::raw("GETDATE()"),
                ],
            );
            $this->upsertByTrxId(
                "rs.RS_ASS_RAWAT_JALAN",
                $cleanMedisId,
                $rjPayload,
                [
                    "TGL_ASSESMEN" => DB::raw("GETDATE()"),
                ],
            );
            $this->upsertByTrxId(
                "rs.RS_ASS_JATUH",
                $cleanMedisId,
                $jatuhPayload,
            );
            $this->upsertByTrxId("rs.RS_ASS_GIZI", $cleanMedisId, $giziPayload);

            if ($hasAlergiKey && $cleanPasienId !== "") {
                DB::table("rs.RS_PASIEN")
                    ->where("PASIEN_ID", $cleanPasienId)
                    ->update(["ALERGI" => $alergi]);
            }
        });

        $this->forgetRawatJalanCache($cleanMedisId);

        if ($hasAlergiKey && $cleanPasienId !== "") {
            $this->forgetBannerCache($cleanPasienId, $cleanMedisId);
        }
    }

    private function cache(): CacheRepository
    {
        return $this->fileCache ??= Cache::store("file");
    }

    private function forgetRawatJalanCache(string $cleanMedisId): void
    {
        unset($this->rawatJalanMemo[$cleanMedisId]);
        $this->cache()->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
    }

    private function forgetBannerCache(
        string $cleanPasienId,
        string $cleanMedisId,
    ): void {
        $cache = $this->cache();
        $cache->forget("banner_pasien:{$cleanPasienId}:");
        $cache->forget("banner_pasien:{$cleanPasienId}:{$cleanMedisId}");
    }

    /**
     * Upsert satu baris berdasarkan TRX_ID dengan MERGE WITH (HOLDLOCK).
     *
     * @param  array<string, mixed>  $updatePayload
     * @param  array<string, mixed>  $insertExtras
     */
    // private function upsertByTrxId(
    //     string $table,
    //     string $trxId,
    //     array $updatePayload,
    //     array $insertExtras = []
    // ): void {
    //     if ($updatePayload === []) {
    //         return;
    //     }

    //     $grammar = DB::connection()->getQueryGrammar();
    //     $bindings = [$trxId];
    //     $updateClauses = [];

    //     foreach ($updatePayload as $column => $value) {
    //         if ($value instanceof Expression) {
    //             $updateClauses[] = "[{$column}] = {$value->getValue($grammar)}";
    //         } else {
    //             $updateClauses[] = "[{$column}] = ?";
    //             $bindings[] = $value;
    //         }
    //     }

    //     $insertData = array_merge($updatePayload, $insertExtras, ['TRX_ID' => $trxId]);
    //     $insertColumns = [];
    //     $insertValues = [];

    //     foreach ($insertData as $column => $value) {
    //         $insertColumns[] = "[{$column}]";
    //         if ($value instanceof Expression) {
    //             $insertValues[] = (string) $value->getValue($grammar);
    //         } else {
    //             $insertValues[] = '?';
    //             $bindings[] = $value;
    //         }
    //     }

    //     $sql = sprintf(
    //         'MERGE %s WITH (HOLDLOCK) AS target '
    //         .'USING (SELECT ? AS [TRX_ID]) AS source '
    //         .'ON target.[TRX_ID] = source.[TRX_ID] '
    //         .'WHEN MATCHED THEN UPDATE SET %s '
    //         .'WHEN NOT MATCHED THEN INSERT (%s) VALUES (%s);',
    //         $table,
    //         implode(', ', $updateClauses),
    //         implode(', ', $insertColumns),
    //         implode(', ', $insertValues)
    //     );

    //     DB::statement($sql, $bindings);
    // }
    private function upsertByTrxId(
        string $table,
        string $trxId,
        array $updatePayload,
        array $insertExtras = [],
    ): void {
        if ($updatePayload === []) {
            return;
        }

        $affected = DB::table($table)
            ->where("TRX_ID", $trxId)
            ->update($updatePayload);

        if ($affected === 0) {
            DB::table($table)->insert(
                array_merge($updatePayload, $insertExtras, [
                    "TRX_ID" => $trxId,
                ]),
            );
        }
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $vitalSign
     * @return array<string, mixed>
     */
    private function buildPeriksaPayload(array $source, array $vitalSign): array
    {
        $keluhan = trim((string) ($source["keluhan_utama"] ?? ""));
        $rps = trim(
            (string) ($source["riwayat_sekarang"] ?? ($source["rps"] ?? "")),
        );

        $rpdSource =
            $source["rpd"] ??
            ($source["riwayat_penyakit_dahulu"] ?? ($source["rpd_list"] ?? ""));
        $rpkSource =
            $source["rpk"] ??
            ($source["riwayat_penyakit_keluarga"] ??
                ($source["rpk_list"] ?? ""));

        $rpd = is_string($rpdSource)
            ? trim($rpdSource)
            : $this->formatListToString($rpdSource);
        $rpk = is_string($rpkSource)
            ? trim($rpkSource)
            : $this->formatListToString($rpkSource);
        $informasiLain = trim((string) ($source["informasi_lain"] ?? ""));

        $keluhanDb =
            $keluhan !== ""
                ? "Keluhan Utama: {$keluhan}"
                : "Keluhan Utama: disangkal";
        $rpsDb =
            $rps !== ""
                ? "Riwayat Penyakit Sekarang: {$rps}"
                : "Riwayat Penyakit Sekarang: disangkal";
        $rpdDb =
            $rpd !== ""
                ? "Riwayat Penyakit Dahulu: {$rpd}"
                : "Riwayat Penyakit Dahulu: disangkal";
        $rpkDb =
            $rpk !== ""
                ? "Riwayat Penyakit Keluarga: {$rpk}"
                : "Riwayat Penyakit Keluarga: disangkal";
        $informasiDb =
            $informasiLain !== ""
                ? "Informasi Lain: {$informasiLain}"
                : "Informasi Lain: disangkal";

        return [
            "SEQ" => 1,
            "SUBYEKTIF" => implode("\r\n", [
                $keluhanDb,
                $rpsDb,
                $rpdDb,
                $rpkDb,
                $informasiDb,
            ]),
            "KELUHAN_UTAMA" => $keluhanDb,
            "RPS" => $rpsDb,
            "RPD" => $rpdDb,
            "RPK" => $rpkDb,
            "INFORMASI_LAIN" => $informasiDb,
            "TENSI" => trim((string) ($vitalSign["tensi"] ?? "")),
            "SUHU" => trim((string) ($vitalSign["suhu"] ?? "")),
            "NADI" => trim((string) ($vitalSign["nadi"] ?? "")),
            "RESP" => trim((string) ($vitalSign["resp"] ?? "")),
            "BB" => trim((string) ($vitalSign["bb"] ?? "")),
            "TB" => trim((string) ($vitalSign["tb"] ?? "")),
            "LK" => trim((string) ($vitalSign["lk"] ?? "")),
            "SPO2" => trim((string) ($vitalSign["spo2"] ?? "")),
            "KEADAAN_UMUM" => trim((string) ($vitalSign["keadaan_umum"] ?? "")),
            "KESADARAN" => trim((string) ($vitalSign["kesadaran"] ?? "")),
        ];
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    private function buildAnamnesaPayload(array $source, string $userId): array
    {
        $metodeAnamnesa = $this->normalizeMetodeAnamnesa(
            $source["metode_anamnesa"] ?? "auto anamnesa",
        );
        $alatBantuInput = strtolower(
            trim((string) ($source["alat_bantu"] ?? "tidak")),
        );
        $cacatAdl = strtolower(
            trim((string) ($source["cacat_adl"] ?? "tidak")),
        );
        $hasCacat = in_array($cacatAdl, ["ada", "ya"], true);

        return [
            "KELUHAN_UTAMA" => trim((string) ($source["keluhan_utama"] ?? "")),
            "METODE_ANAMNESA" => $metodeAnamnesa,
            "KET_ANAMNESA" =>
                $metodeAnamnesa === "allo anamnesa"
                    ? trim((string) ($source["sumber_anamnesa"] ?? ""))
                    : "",
            "ALAT_BANTU" => in_array(
                $alatBantuInput,
                ["tongkat", "kursi roda"],
                true,
            )
                ? $alatBantuInput
                : "tidak",
            "CACAT_TUBUH" => $hasCacat ? "ya" : "tidak",
            "KET_CACAT_TUBUH" => $hasCacat
                ? trim((string) ($source["cacat_adl_keterangan"] ?? ""))
                : "",
            "MODIBY" => $userId,
            "MODIDATE" => DB::raw("GETDATE()"),
        ];
    }

    private function formatBooleanText(
        mixed $value,
        string $trueText,
        string $falseText = "tidak ada",
    ): string {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN)
            ? trim($trueText)
            : $falseText;
    }

    private function escapeLikePrefix(string $keyword): string
    {
        return str_replace(["[", "%", "_"], ["[[]", "[%]", "[_]"], $keyword) .
            "%";
    }

    /**
     * @param  array<string, mixed>|null  $row
     */
    private function rjVal(?array $row, string $upperKey): mixed
    {
        if ($row === null) {
            return null;
        }

        return $row[$upperKey] ?? ($row[strtolower($upperKey)] ?? null);
    }

    /**
     * @return array{spiritual: bool, ibadah: bool}
     */
    private function parseBimbingan(string $bimbinganRaw): array
    {
        $bimbinganLower = strtolower($bimbinganRaw);

        return [
            "spiritual" =>
                $bimbinganRaw !== "" &&
                (str_contains($bimbinganLower, "motivasi") ||
                    str_contains($bimbinganLower, "spiritual")),
            "ibadah" =>
                $bimbinganRaw !== "" && str_contains($bimbinganLower, "ibadah"),
        ];
    }

    /**
     * @return array{has: bool, keterangan: string}
     */
    private function parseAdaTidakKet(string $raw): array
    {
        $has =
            $raw !== "" &&
            strcasecmp($raw, "tidak") !== 0 &&
            strcasecmp($raw, "tidak ada") !== 0;

        return [
            "has" => $has,
            "keterangan" => $has
                ? trim(
                    (string) preg_replace("/^(ya|ada)\s*[:,-]?\s*/i", "", $raw),
                )
                : "",
        ];
    }

    private function getRawatJalanRow(string $cleanMedisId): ?array
    {
        if ($cleanMedisId === "") {
            return null;
        }

        if (array_key_exists($cleanMedisId, $this->rawatJalanMemo)) {
            return $this->rawatJalanMemo[$cleanMedisId];
        }

        $row = $this->cache()->remember(
            "rs_ass_rawat_jalan:{$cleanMedisId}",
            60,
            function () use ($cleanMedisId): ?array {
                $record = DB::table(
                    DB::raw("rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)"),
                )
                    ->where("TRX_ID", $cleanMedisId)
                    ->first();

                return $record ? (array) $record : null;
            },
        );

        return $this->rawatJalanMemo[$cleanMedisId] = $row;
    }

    public function getDetailKeperawatan(
        string $pasienId,
        string $medisId,
    ): array {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $rj = $this->getRawatJalanRow($cleanMedisId);

        $resikoTinggiVal = trim(
            (string) (DB::table(DB::raw("rs.RS_ASS_GIZI WITH (NOLOCK)"))
                ->where("TRX_ID", $cleanMedisId)
                ->value("RESIKO_TINGGI") ?? "0"),
        );

        $diagnosaList = DB::table(
            DB::raw("rs.RS_DATA_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)"),
        )
            ->where("DIAGNOSA_ID", $cleanMedisId)
            ->orderBy("SEQ_NO")
            ->select([
                "PENYAKIT_ID as penyakit_id",
                "DIAGNOSA as diagnosa",
                "SEQ_NO as seq_no",
                "PERAWAT_ID as perawat_id",
                "NAMA_PERAWAT as nama_perawat",
                "DT_DIAGNOSA as dt_diagnosa",
            ])
            ->get()
            ->map(
                fn($row) => [
                    "penyakit_id" => trim((string) ($row->penyakit_id ?? "")),
                    "diagnosa" => trim((string) ($row->diagnosa ?? "")),
                    "seq_no" => (int) ($row->seq_no ?? 0),
                    "perawat_id" => trim((string) ($row->perawat_id ?? "")),
                    "nama_perawat" => trim((string) ($row->nama_perawat ?? "")),
                    "dt_diagnosa" => (string) ($row->dt_diagnosa ?? ""),
                ],
            )
            ->values()
            ->all();

        $rekonsiliasiList = DB::table(
            DB::raw("rs.RS_REKONSILIASI_OBAT_RAJAL WITH (NOLOCK)"),
        )
            ->where("TRX_ID", $cleanMedisId)
            ->orderBy("ID_OBAT")
            ->select([
                "ID_OBAT as id_obat",
                "NAMA_OBAT as nama_obat",
                "DOSIS as dosis",
                "PENGGUNAAN_TERAKHIR as penggunaan_terakhir",
            ])
            ->get()
            ->map(
                fn($row) => [
                    "id_obat" => (int) ($row->id_obat ?? 0),
                    "nama_obat" => trim((string) ($row->nama_obat ?? "")),
                    "dosis" => trim((string) ($row->dosis ?? "")),
                    "penggunaan_terakhir" => trim(
                        (string) ($row->penggunaan_terakhir ?? ""),
                    ),
                ],
            )
            ->values()
            ->all();

        // $intervensiList = $this->getIntervensiKeperawatan($cleanMedisId);

        $kondisiKhususVal = strtolower(
            trim((string) ($this->rjVal($rj, "KONDISI_KHUSUS") ?? "")),
        );
        $isResikoTinggi =
            $resikoTinggiVal === "1" || $kondisiKhususVal === "kondisi khusus";
        $riwayatObatVal = trim(
            (string) ($this->rjVal($rj, "RIWAYAT_PENGOBATAN") ?? "0"),
        );

        return [
            "meta" => [
                "pasien_id" => $cleanPasienId,
                "medis_id" => $cleanMedisId,
            ],
            "tindakan_keperawatan_mandiri" => trim(
                (string) ($this->rjVal($rj, "TINDAKAN_KEP_MANDIRI") ?? ""),
            ),
            "resiko_tinggi" => $isResikoTinggi,
            "kondisi_khusus" => $isResikoTinggi
                ? "kondisi khusus"
                : "bukan kondisi khusus",
            "riwayat_pengobatan" => in_array(
                strtolower($riwayatObatVal),
                ["1", "ada", "ya", "true"],
                true,
            ),
            "obat_dipakai" => trim(
                (string) ($this->rjVal($rj, "OBAT_DIPAKAI") ?? ""),
            ),
            "diagnosa_list" => $diagnosaList,
            "rekonsiliasi_list" => $rekonsiliasiList,
            // 'intervensi_list' => $intervensiList,
        ];
    }

    public function saveResikoTinggi(
        string $pasienId,
        string $medisId,
        bool $resikoTinggi,
        string $userId = "SYSTEM",
    ): void {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return;
        }

        $resikoTinggiDb = $resikoTinggi ? "1" : "0";
        $kondisiKhususDb = $resikoTinggi
            ? "kondisi khusus"
            : "bukan kondisi khusus";

        DB::transaction(function () use (
            $cleanMedisId,
            $resikoTinggiDb,
            $kondisiKhususDb,
            $userId,
        ): void {
            $this->upsertByTrxId("rs.RS_ASS_GIZI", $cleanMedisId, [
                "RESIKO_TINGGI" => $resikoTinggiDb,
            ]);

            $this->upsertByTrxId(
                "rs.RS_ASS_RAWAT_JALAN",
                $cleanMedisId,
                [
                    "KONDISI_KHUSUS" => $kondisiKhususDb,
                    "MODIBY" => $userId,
                    "MODIDATE" => DB::raw("GETDATE()"),
                ],
                [
                    "TGL_ASSESMEN" => DB::raw("GETDATE()"),
                ],
            );
        });

        $this->forgetRawatJalanCache($cleanMedisId);
    }

    public function searchMasterObat(string $keyword = ""): array
    {
        $cleanKeyword = trim($keyword);

        if ($cleanKeyword === "") {
            return $this->cache()->remember(
                "master_obat:default",
                300,
                fn(): array => $this->fetchMasterObat(""),
            );
        }

        if (mb_strlen($cleanKeyword) < 2) {
            return [];
        }

        return $this->fetchMasterObat($cleanKeyword);
    }

    private function fetchMasterObat(string $cleanKeyword): array
    {
        $query = DB::table(DB::raw("rs.RS_MASTER_ITEM WITH (NOLOCK)"))
            ->select([
                "ITEM_CODE as item_code",
                "ITEM_NAME as item_name",
                "QTY_STOCK as qty_stock",
                "ITEM_PRICE as item_price",
            ])
            ->orderBy("ITEM_NAME")
            ->limit(50);

        if ($cleanKeyword !== "") {
            $query->where(
                "ITEM_NAME",
                "LIKE",
                $this->escapeLikePrefix($cleanKeyword),
            );
        }

        return $query
            ->get()
            ->map(
                fn($row) => [
                    "itemCode" => trim((string) ($row->item_code ?? "")),
                    "itemName" => trim((string) ($row->item_name ?? "")),
                    "qtyStock" => $row->qty_stock ?? 0,
                    "itemPrice" => $row->item_price ?? 0,
                ],
            )
            ->values()
            ->all();
    }

    public function addRekonsiliasiObat(
        string $pasienId,
        string $medisId,
        array $input,
        string $userId = "SYSTEM",
    ): void {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return;
        }

        $namaObat = trim((string) ($input["nama_obat"] ?? ""));
        $dosis = trim((string) ($input["dosis"] ?? ""));
        $penggunaanTerakhir = trim(
            (string) ($input["penggunaan_terakhir"] ?? ""),
        );

        DB::transaction(function () use (
            $cleanMedisId,
            $namaObat,
            $dosis,
            $penggunaanTerakhir,
            $userId,
        ): void {
            DB::table("rs.RS_REKONSILIASI_OBAT_RAJAL")->insert([
                "NAMA_OBAT" => $namaObat,
                "DOSIS" => $dosis,
                "PENGGUNAAN_TERAKHIR" => $penggunaanTerakhir,
                "MODIDATE" => DB::raw("GETDATE()"),
                "MODIBY" => $userId,
                "TRX_ID" => $cleanMedisId,
            ]);

            $this->syncRingkasanObat($cleanMedisId, $userId);
        });

        $this->forgetRawatJalanCache($cleanMedisId);
    }

    public function getTindakanMandiri(string $medisId): string
    {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return "";
        }

        $rj = $this->getRawatJalanRow($cleanMedisId);

        return trim((string) ($this->rjVal($rj, "TINDAKAN_KEP_MANDIRI") ?? ""));
    }

    public function saveTindakanMandiri(
        string $pasienId,
        string $medisId,
        string $tindakan,
        string $userId = "SYSTEM",
    ): void {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return;
        }

        DB::transaction(function () use (
            $cleanMedisId,
            $tindakan,
            $userId,
        ): void {
            $this->upsertByTrxId(
                "rs.RS_ASS_RAWAT_JALAN",
                $cleanMedisId,
                [
                    "TINDAKAN_KEP_MANDIRI" => trim($tindakan),
                    "MODIBY" => $userId,
                    "MODIDATE" => DB::raw("GETDATE()"),
                ],
                [
                    "TGL_ASSESMEN" => DB::raw("GETDATE()"),
                ],
            );
        });

        $this->forgetRawatJalanCache($cleanMedisId);
    }

    public function deleteRekonsiliasiObat(
        string $pasienId,
        string $medisId,
        int $idObat,
        string $userId = "SYSTEM",
    ): bool {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return false;
        }

        $deleted = DB::transaction(function () use (
            $cleanMedisId,
            $idObat,
            $userId,
        ): int {
            $count = DB::table("rs.RS_REKONSILIASI_OBAT_RAJAL")
                ->where("ID_OBAT", $idObat)
                ->where("TRX_ID", $cleanMedisId)
                ->delete();

            if ($count > 0) {
                $this->syncRingkasanObat($cleanMedisId, $userId);
            }

            return $count;
        });

        if ($deleted > 0) {
            $this->forgetRawatJalanCache($cleanMedisId);
        }

        return $deleted > 0;
    }

    private function syncRingkasanObat(
        string $cleanMedisId,
        string $userId,
    ): void {
        $items = DB::table(
            DB::raw("rs.RS_REKONSILIASI_OBAT_RAJAL WITH (UPDLOCK, HOLDLOCK)"),
        )
            ->where("TRX_ID", $cleanMedisId)
            ->orderBy("ID_OBAT")
            ->select([
                "NAMA_OBAT as nama_obat",
                "DOSIS as dosis",
                "PENGGUNAAN_TERAKHIR as penggunaan_terakhir",
            ])
            ->get()
            ->map(
                fn($item) => trim((string) ($item->nama_obat ?? "")) .
                    "|" .
                    trim((string) ($item->dosis ?? "")) .
                    "|" .
                    trim((string) ($item->penggunaan_terakhir ?? "")),
            )
            ->values()
            ->all();

        $this->upsertByTrxId(
            "rs.RS_ASS_RAWAT_JALAN",
            $cleanMedisId,
            [
                "RIWAYAT_PENGOBATAN" => $items !== [] ? "1" : "0",
                "OBAT_DIPAKAI" => implode("\n", $items),
                "MODIBY" => $userId,
                "MODIDATE" => DB::raw("GETDATE()"),
            ],
            [
                "TGL_ASSESMEN" => DB::raw("GETDATE()"),
            ],
        );
    }

    public function searchMasterDiagnosa(string $keyword = ""): array
    {
        $cleanKeyword = trim($keyword);

        if ($cleanKeyword === "") {
            return $this->cache()->remember(
                "master_diagnosa:default",
                300,
                fn(): array => $this->fetchMasterDiagnosa(""),
            );
        }

        if (mb_strlen($cleanKeyword) < 2) {
            return [];
        }

        return $this->fetchMasterDiagnosa($cleanKeyword);
    }

    private function fetchMasterDiagnosa(string $cleanKeyword): array
    {
        $query = DB::table(DB::raw("rs.RS_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)"))
            ->select([
                "ID as id",
                "NAME as name",
                "KODE_DIAGNOSA as kode_diagnosa",
                "ID_TEMPLATE as id_template",
            ])
            ->orderBy("ID")
            ->limit(100);

        if ($cleanKeyword !== "") {
            $prefix = $this->escapeLikePrefix($cleanKeyword);
            $query->where(function ($q) use ($prefix) {
                $q->where("NAME", "LIKE", $prefix)->orWhere(
                    "ID",
                    "LIKE",
                    $prefix,
                );
            });
        }

        return $query
            ->get()
            ->map(
                fn($row) => [
                    "id" => trim((string) ($row->id ?? "")),
                    "name" => trim((string) ($row->name ?? "")),
                    "kode_diagnosa" => trim(
                        (string) ($row->kode_diagnosa ?? ""),
                    ),
                    "id_template" => trim((string) ($row->id_template ?? "")),
                ],
            )
            ->values()
            ->all();
    }

    public function addDiagnosa(
        string $pasienId,
        string $medisId,
        array $input,
    ): array {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return [
                "duplicate" => false,
                "seq_no" => null,
                "hd_intervensi_suggestions" => [],
            ];
        }

        $diagnosa = trim((string) ($input["diagnosa"] ?? ""));
        $penyakitId = trim((string) ($input["penyakit_id"] ?? ""));
        // $idTemplate = trim((string) ($input['id_template'] ?? $penyakitId));
        $perawatId = trim((string) ($input["perawat_id"] ?? ""));
        $namaPerawat = trim((string) ($input["nama_perawat"] ?? ""));
        $userId = trim((string) ($input["user_id"] ?? "SYSTEM"));
        // $isHd = filter_var($input['is_hd'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $result = DB::transaction(function () use (
            $cleanMedisId,
            $diagnosa,
            $penyakitId,
            $perawatId,
            $namaPerawat,
            $userId,
        ): array {
            $duplicate = DB::table(
                DB::raw(
                    "rs.RS_DATA_DIAGNOSA_KEPERAWATAN WITH (UPDLOCK, HOLDLOCK)",
                ),
            )
                ->where("DIAGNOSA_ID", $cleanMedisId)
                ->where("DIAGNOSA", $diagnosa)
                ->exists();

            if ($duplicate) {
                return ["duplicate" => true, "seq_no" => null];
            }

            $maxSeq = DB::table(
                DB::raw(
                    "rs.RS_DATA_DIAGNOSA_KEPERAWATAN WITH (UPDLOCK, HOLDLOCK)",
                ),
            )
                ->where("DIAGNOSA_ID", $cleanMedisId)
                ->max("SEQ_NO");

            $nextSeq = ((int) ($maxSeq ?? 0)) + 1;

            DB::table("rs.RS_DATA_DIAGNOSA_KEPERAWATAN")->insert([
                "DIAGNOSA_ID" => $cleanMedisId,
                "SEQ_NO" => $nextSeq,
                "PERAWAT_ID" => $perawatId,
                "DIAGNOSA" => $diagnosa,
                "DT_DIAGNOSA" => DB::raw("GETDATE()"),
                "MODIBY" => $userId,
                "MODIDATE" => DB::raw("GETDATE()"),
                "PENYAKIT_ID" => $penyakitId,
                "NAMA_PERAWAT" => $namaPerawat,
            ]);

            return ["duplicate" => false, "seq_no" => $nextSeq];
        });

        if ($result["duplicate"]) {
            return [
                "duplicate" => true,
                "seq_no" => null,
                "hd_intervensi_suggestions" => [],
            ];
        }

        // $hdIntervensiSuggestions = [];
        // if ($isHd && $idTemplate !== '') {
        //     $hdIntervensiSuggestions = $this->getHdIntervensiSuggestions($idTemplate);
        // }

        return [
            "duplicate" => false,
            "seq_no" => $result["seq_no"],
            "hd_intervensi_suggestions" => [],
            // 'hd_intervensi_suggestions' => $hdIntervensiSuggestions,
        ];
    }

    public function deleteDiagnosa(
        string $pasienId,
        string $medisId,
        int $seqNo,
    ): bool {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return false;
        }

        $deleted = DB::table("rs.RS_DATA_DIAGNOSA_KEPERAWATAN")
            ->where("DIAGNOSA_ID", $cleanMedisId)
            ->where("SEQ_NO", $seqNo)
            ->delete();

        return $deleted > 0;
    }

    // INTERVENSI KEPERAWATAN
    // public function getIntervensiKeperawatan(string $medisId): array
    // {
    //     $cleanMedisId = trim($medisId);
    //     if ($cleanMedisId === '') {
    //         return [];
    //     }

    //     return DB::table(DB::raw('rs.RS_DATA_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
    //         ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
    //         ->orderBy('SEQ', 'asc')
    //         ->get()
    //         ->map(fn ($row) => [
    //             'seq' => (int) ($row->SEQ ?? $row->seq ?? 0),
    //             'intervensi' => trim((string) ($row->INTERVENSI ?? $row->intervensi ?? '')),
    //         ])
    //         ->values()
    //         ->all();
    // }

    // public function addIntervensiKeperawatan(string $pasienId, string $medisId, string $intervensi, string $userId = 'SYSTEM'): array
    // {
    //     $cleanPasienId = trim($pasienId);
    //     $cleanMedisId = trim($medisId);
    //     $cleanIntervensi = trim($intervensi);

    //     if ($cleanIntervensi === '') {
    //         throw new \InvalidArgumentException('Intervensi tidak boleh kosong.');
    //     }

    //     $result = DB::transaction(function () use ($cleanMedisId, $cleanIntervensi, $userId) {
    //         $exists = DB::table(DB::raw('rs.RS_DATA_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
    //             ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
    //             ->where('INTERVENSI', $cleanIntervensi)
    //             ->exists();

    //         if ($exists) {
    //             throw new \DomainException('Intervensi tersebut sudah ada.');
    //         }

    //         $maxSeq = DB::table(DB::raw('rs.RS_DATA_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
    //             ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
    //             ->max('SEQ');

    //         $nextSeq = ((int) ($maxSeq ?? 0)) + 1;

    //         DB::table('rs.RS_DATA_INTERVENSI_KEPERAWATAN')->insert([
    //             'TRX_ID' => $cleanMedisId,
    //             'SEQ' => $nextSeq,
    //             'INTERVENSI' => $cleanIntervensi,
    //             'MODIBY' => $userId,
    //             'MODIDATE' => DB::raw('GETDATE()'),
    //         ]);

    //         return $this->getIntervensiKeperawatan($cleanMedisId);
    //     });

    //     Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");

    //     return $result;
    // }

    // public function deleteIntervensiKeperawatan(string $pasienId, string $medisId, int $seq): array
    // {
    //     $cleanPasienId = trim($pasienId);
    //     $cleanMedisId = trim($medisId);

    //     $result = DB::transaction(function () use ($cleanMedisId, $seq) {
    //         DB::table('rs.RS_DATA_INTERVENSI_KEPERAWATAN')
    //             ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
    //             ->where('SEQ', $seq)
    //             ->delete();

    //         return $this->getIntervensiKeperawatan($cleanMedisId);
    //     });

    //     Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");

    //     return $result;
    // }

    // public function addIntervensiHdTemplate(string $pasienId, string $medisId, string $idTemplate, string $userId = 'SYSTEM'): array
    // {
    //     $cleanPasienId = trim($pasienId);
    //     $cleanMedisId = trim($medisId);
    //     $cleanTemplate = trim($idTemplate);

    //     if ($cleanTemplate === '') {
    //         return $this->getIntervensiKeperawatan($cleanMedisId);
    //     }

    //     $templates = $this->getHdIntervensiSuggestions($cleanTemplate);

    //     $result = DB::transaction(function () use ($cleanMedisId, $templates, $userId) {
    //         $existing = DB::table(DB::raw('rs.RS_DATA_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
    //             ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
    //             ->pluck('INTERVENSI')
    //             ->map(fn ($v) => strtolower(trim((string) $v)))
    //             ->all();

    //         $maxSeq = DB::table(DB::raw('rs.RS_DATA_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
    //             ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
    //             ->max('SEQ');

    //         $nextSeq = (int) ($maxSeq ?? 0);
    //         $rowsToInsert = [];

    //         foreach ($templates as $item) {
    //             $text = trim((string) (
    //                 $item->INTERVENSI
    //                 ?? $item->intervensi
    //                 ?? $item->NAME
    //                 ?? $item->name
    //                 ?? ''
    //             ));

    //             if ($text === '' || in_array(strtolower($text), $existing, true)) {
    //                 continue;
    //             }

    //             $nextSeq++;
    //             $rowsToInsert[] = [
    //                 'TRX_ID' => $cleanMedisId,
    //                 'SEQ' => $nextSeq,
    //                 'INTERVENSI' => $text,
    //                 'MODIBY' => $userId,
    //                 'MODIDATE' => DB::raw('GETDATE()'),
    //             ];
    //             $existing[] = strtolower($text);
    //         }

    //         if (! empty($rowsToInsert)) {
    //             DB::table('rs.RS_DATA_INTERVENSI_KEPERAWATAN')->insert($rowsToInsert);
    //         }

    //         return $this->getIntervensiKeperawatan($cleanMedisId);
    //     });

    //     Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");

    //     return $result;
    // }

    // private function getHdIntervensiSuggestions(string $idTemplate): array
    // {
    //     $param = DB::table(DB::raw('rs.RS_PARAM WITH (NOLOCK)'))
    //         ->where('PARAM_CODE', 'Diagnosa_intervensi')
    //         ->value('PARAM_VALUE');

    //     if (! $param || stripos((string) $param, $idTemplate) === false) {
    //         return [];
    //     }

    //     return DB::table(DB::raw('rs.RS_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
    //         ->where('DIAGNOSA_TEMPLATE', 'LIKE', "%{$idTemplate}%")
    //         ->get()
    //         ->all();
    // }

    // ASESMEN PSIKOSOSIAL
    public function getDetailPsikososial(
        string $pasienId,
        string $medisId,
    ): array {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $row = $this->getRawatJalanRow($cleanMedisId);

        $masalahPerilakuRaw = trim(
            (string) ($this->rjVal($row, "MASALAH_PERILAKU") ?? ""),
        );
        $hasMasalahPerilaku =
            $masalahPerilakuRaw !== "" &&
            strcasecmp($masalahPerilakuRaw, "tidak ada") !== 0;
        $masalahPerilakuKet = $hasMasalahPerilaku
            ? trim(
                (string) preg_replace(
                    "/^masalah perilaku\s*/i",
                    "",
                    $masalahPerilakuRaw,
                ),
            )
            : "";

        $tempatTinggalRaw = trim(
            (string) ($this->rjVal($row, "TEMPAT_TINGGAL") ?? ""),
        );
        $tempatTinggalJenis = "keluarga";
        $tempatTinggalKet = "";

        if (
            stripos($tempatTinggalRaw, "tinggal di rumah sendiri") === 0 ||
            strcasecmp($tempatTinggalRaw, "sendiri") === 0
        ) {
            $tempatTinggalJenis = "sendiri";
        } elseif (stripos($tempatTinggalRaw, "lainnya") === 0) {
            $tempatTinggalJenis = "lainnya";
            $tempatTinggalKet = trim(
                (string) preg_replace("/^lainnya\s*/i", "", $tempatTinggalRaw),
            );
        }

        $bimbinganRaw = trim((string) ($this->rjVal($row, "BIMBINGAN") ?? ""));
        $bimbingan = $this->parseBimbingan($bimbinganRaw);

        $nilaiKeyakinanRaw = trim(
            (string) ($this->rjVal($row, "NILAI_KEYAKINAN") ?? ""),
        );
        $nilaiKeyakinan = $this->parseAdaTidakKet($nilaiKeyakinanRaw);

        $riwayatPengobatanRaw = trim(
            (string) ($this->rjVal($row, "RIWAYAT_PENGOBATAN") ?? ""),
        );
        $hasRiwayatPengobatan = in_array(
            strtolower($riwayatPengobatanRaw),
            ["ada", "ya", "1", "true"],
            true,
        );
        $obatDipakai = trim(
            (string) ($this->rjVal($row, "OBAT_DIPAKAI") ?? ""),
        );

        $assPsikologisRaw = trim(
            (string) ($this->rjVal($row, "ASS_PSIKOLOGIS") ?? ""),
        );
        $gangguanJiwaRaw = trim(
            (string) ($this->rjVal($row, "GANGGUAN_JIWA") ?? ""),
        );
        $keluargaJiwaRaw = trim(
            (string) ($this->rjVal($row, "KELUARGA_GANGGUAN_JIWA") ?? ""),
        );
        $hubKeluargaRaw = trim(
            (string) ($this->rjVal($row, "HUB_DENGAN_KELUARGA") ?? ""),
        );
        $statusEkonomiRaw = trim(
            (string) ($this->rjVal($row, "STATUS_EKONOMI") ?? ""),
        );

        $gangguanJiwa = $this->parseAdaTidakKet($gangguanJiwaRaw);
        $isKeluargaGangguanJiwa =
            strtolower($keluargaJiwaRaw ?: "tidak ada") === "ada";

        return [
            "meta" => [
                "pasien_id" => $cleanPasienId,
                "medis_id" => $cleanMedisId,
            ],
            "ass_psikologis" => strtolower($assPsikologisRaw ?: "tenang"),
            "masalah_perilaku" => $hasMasalahPerilaku,
            "masalah_perilaku_keterangan" => $masalahPerilakuKet,
            "gangguan_jiwa" => $gangguanJiwa["has"],
            "gangguan_jiwa_keterangan" => $gangguanJiwa["keterangan"],
            "keluarga_gangguan_jiwa" => $isKeluargaGangguanJiwa,
            "riwayat_gangguan_jiwa" => $gangguanJiwa["has"],
            "riwayat_gangguan_jiwa_keterangan" => $gangguanJiwa["keterangan"],
            "riwayat_keluarga_gangguan_jiwa" => $isKeluargaGangguanJiwa,
            "hub_dengan_keluarga" => strtolower($hubKeluargaRaw ?: "baik"),
            "tempat_tinggal" => $tempatTinggalJenis,
            "tempat_tinggal_keterangan" => $tempatTinggalKet,
            "status_ekonomi" => strtolower($statusEkonomiRaw ?: "baik"),
            "bimbingan_spiritual" => $bimbingan["spiritual"],
            "bimbingan_ibadah" => $bimbingan["ibadah"],
            "nilai_keyakinan" => $nilaiKeyakinan["has"],
            "nilai_keyakinan_keterangan" => $nilaiKeyakinan["keterangan"],
            "riwayat_pengobatan" => $hasRiwayatPengobatan,
            "obat_dipakai" => $obatDipakai,
            "raw" => [
                "ASS_PSIKOLOGIS" => $assPsikologisRaw,
                "MASALAH_PERILAKU" => $masalahPerilakuRaw,
                "GANGGUAN_JIWA" => $gangguanJiwaRaw,
                "KELUARGA_GANGGUAN_JIWA" => $keluargaJiwaRaw,
                "HUB_DENGAN_KELUARGA" => $hubKeluargaRaw,
                "TEMPAT_TINGGAL" => $tempatTinggalRaw,
                "STATUS_EKONOMI" => $statusEkonomiRaw,
                "BIMBINGAN" => $bimbinganRaw,
                "NILAI_KEYAKINAN" => $nilaiKeyakinanRaw,
                "RIWAYAT_PENGOBATAN" => $riwayatPengobatanRaw,
                "OBAT_DIPAKAI" => $obatDipakai,
            ],
        ];
    }

    // ASESMEN LANJUTAN (PENCEGAHAN RISIKO JATUH)
    public function getDetailLanjutan(
        string $pasienId,
        string $medisId = "",
    ): array {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx["pasien_id"];
        $resolvedMedisId = $ctx["medis_id"];

        $row = $this->getRawatJalanRow($resolvedMedisId);

        $jenis = trim(
            (string) ($this->rjVal($row, "JENIS_RESIKO_JATUH") ?? ""),
        );
        $nilai = trim(
            (string) ($this->rjVal($row, "NILAI_RESIKO_JATUH") ?? ""),
        );
        $ket = trim((string) ($this->rjVal($row, "KET_RESIKO_JATUH") ?? ""));
        $tindakan = trim(
            (string) ($this->rjVal($row, "TINDAKAN_RESIKO_JATUH") ?? ""),
        );

        return [
            "meta" => [
                "pasien_id" => $resolvedPasienId,
                "medis_id" => $resolvedMedisId,
            ],
            "is_saved" => $row !== null,
            "jenis_resiko_jatuh" => $jenis,
            "nilai_resiko_jatuh" => $nilai,
            "ket_resiko_jatuh" => $ket,
            "tindakan_resiko_jatuh" => $tindakan,
            "raw" => [
                "JENIS_RESIKO_JATUH" => $jenis,
                "NILAI_RESIKO_JATUH" => $nilai,
                "KET_RESIKO_JATUH" => $ket,
                "TINDAKAN_RESIKO_JATUH" => $tindakan,
            ],
        ];
    }

    // RISIKO JATUH & SKRINING GIZI
    public function getDetailRisikoJatuhGizi(
        string $pasienId,
        string $medisId,
    ): array {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $row = DB::table(DB::raw("rs.RS_PASIEN_MEDIS as pm WITH (NOLOCK)"))
            ->leftJoin(
                DB::raw("rs.RS_ASS_GIZI as g WITH (NOLOCK)"),
                "g.TRX_ID",
                "=",
                "pm.MEDIS_ID",
            )
            ->leftJoin(
                DB::raw("rs.RS_ASS_JATUH as j WITH (NOLOCK)"),
                "j.TRX_ID",
                "=",
                "pm.MEDIS_ID",
            )
            ->where("pm.MEDIS_ID", $cleanMedisId)
            ->select([
                "g.GD1 as gd1",
                "g.GD2 as gd2",
                "g.GD3 as gd3",
                "g.GD4 as gd4",
                "g.GD5 as gd5",
                "g.GD6 as gd6",
                "g.GA1 as ga1",
                "g.GA2 as ga2",
                "g.GA3 as ga3",
                "g.GA4 as ga4",
                "g.SKOR as skor",
                "g.KETERANGAN as keterangan",
                "g.RUJUK_AG as rujuk_ag",
                "g.RESIKO_TINGGI as resiko_tinggi",
                "j.RJD1 as rjd1",
                "j.RJD2 as rjd2",
                "j.RJA1 as rja1",
                "j.HASIL as hasil",
            ])
            ->first();

        $rj = $this->getRawatJalanRow($cleanMedisId);

        // Aktifkan kembali pemanggilan banner saat query $hdRow sudah tersedia
        // $banner = $this->bannerPasienService->getBannerData($cleanPasienId, $cleanMedisId);
        // $isHd = (bool) ($banner['visit']['is_hd'] ?? false);
        $isHd = false;
        $hdRow = null;

        $hdAssessment = $isHd
            ? [
                "perubahan_bb" => $this->toBool(
                    $hdRow->PERUBAHAN_BB ?? ($hdRow->perubahan_bb ?? null),
                )
                    ? "Ya"
                    : "Tidak",
                "jumlah_penurunan_bb" => match (
                    trim(
                        (string) ($hdRow->JUMLAH_BB_TURUN ??
                            ($hdRow->jumlah_bb_turun ?? "")),
                    )
                ) {
                    "> 5 - 10 kg" => "5-10",
                    "10 - 15 kg" => "10-15",
                    "> 15 kg" => ">15",
                    default => "0.5-5",
                },
                "intake_kurang" => $this->toBool(
                    $hdRow->INTAKE_MAKANAN ?? ($hdRow->intake_makanan ?? null),
                )
                    ? "Ya"
                    : "Tidak",
                "riwayat_jatuh" => $this->toBool(
                    $hdRow->RIWAYAT_JATUH ?? ($hdRow->riwayat_jatuh ?? null),
                )
                    ? "Ya"
                    : "Tidak",
                "diagnosis_sekunder" => $this->toBool(
                    $hdRow->DIAGNOSA_SEKUNDER ??
                        ($hdRow->diagnosa_sekunder ?? null),
                )
                    ? "Ya"
                    : "Tidak",
                "alat_bantu_jalan" => match (
                    strtolower(
                        trim(
                            (string) ($hdRow->ALAT_BANTU ??
                                ($hdRow->alat_bantu ?? "")),
                        ),
                    )
                ) {
                    "penopang, tongkat" => "penopang",
                    "furnitur" => "furnitur",
                    default => "normal",
                },
                "terapi_heparin" => $this->toBool(
                    $hdRow->TERAPI_HEPARIN_LOCK ??
                        ($hdRow->terapi_heparin_lock ?? null),
                )
                    ? "Ya"
                    : "Tidak",
                "cara_berjalan" => match (
                    strtolower(
                        trim(
                            (string) ($hdRow->CARA_JALAN ??
                                ($hdRow->cara_jalan ?? "")),
                        ),
                    )
                ) {
                    "lemah" => "lemah",
                    "terganggu" => "terganggu",
                    default => "normal",
                },
                "status_mental" =>
                    strtolower(
                        trim(
                            (string) ($hdRow->STATUS_MENTAL ??
                                ($hdRow->status_mental ?? "")),
                        ),
                    ) === "lupa keterbatasan"
                        ? "lupa"
                        : "sesuai",
                "skor_nutrisi" =>
                    (int) ($hdRow->SKOR_NUTRISI ?? ($hdRow->skor_nutrisi ?? 0)),
                "status_nutrisi" => trim(
                    (string) ($hdRow->HASIL_PENGKAJIAN_NUTRISI ??
                        ($hdRow->hasil_pengkajian_nutrisi ??
                            "Tidak perlu konsultasi dengan ahli gizi")),
                ),
                "skor_risiko_jatuh" =>
                    (int) ($hdRow->SKOR_RESIKO_JATUH ??
                        ($hdRow->skor_resiko_jatuh ?? 0)),
                "kategori_risiko_jatuh" => trim(
                    (string) ($hdRow->HASIL_RESIKO_JATUH ??
                        ($hdRow->hasil_resiko_jatuh ?? "Tidak Berisiko")),
                ),
                "intervensi_input" => "",
                // 'daftar_intervensi' => $this->getIntervensiKeperawatan($cleanMedisId),
            ]
            : null;

        $skorGiziRaw = $row->skor ?? null;
        $ketGiziRaw = $row->keterangan ?? "";
        $rujukAgRaw = $row->rujuk_ag ?? null;
        $resikoTinggiRaw = $row->resiko_tinggi ?? null;

        $kondisiKhusus =
            $this->toBool($resikoTinggiRaw) ||
            strtolower(
                trim((string) ($this->rjVal($rj, "KONDISI_KHUSUS") ?? "")),
            ) === "kondisi khusus";

        return [
            "meta" => [
                "medis_id" => $cleanMedisId,
                "pasien_id" => $cleanPasienId,
                "is_hd" => $isHd,
            ],
            "risiko_jatuh" => [
                "pegang_penopang" => $this->toBool($row->rjd1 ?? null),
                "berjalan_tidak_seimbang" => $this->toBool($row->rjd2 ?? null),
                "humpty_dumpty_score" => trim((string) ($row->rja1 ?? "")),
                "hasil" => trim((string) ($row->hasil ?? "")),
                "jenis" => trim(
                    (string) ($this->rjVal($rj, "JENIS_RESIKO_JATUH") ?? ""),
                ),
                "nilai" => trim(
                    (string) ($this->rjVal($rj, "NILAI_RESIKO_JATUH") ?? ""),
                ),
                "keterangan" => trim(
                    (string) ($this->rjVal($rj, "KET_RESIKO_JATUH") ?? ""),
                ),
                "tindakan" => trim(
                    (string) ($this->rjVal($rj, "TINDAKAN_RESIKO_JATUH") ?? ""),
                ),
            ],
            "skrining_gizi" => [
                "terlihat_kurus" => $this->toBool($row->gd1 ?? null),
                "pakaian_longgar" => $this->toBool($row->gd2 ?? null),
                "kehilangan_bb" => $this->toBool($row->gd3 ?? null),
                "penurunan_asupan" => $this->toBool($row->gd4 ?? null),
                "lemah_lelah" => $this->toBool($row->gd5 ?? null),
                "penyakit_perubahan_makan" => $this->toBool($row->gd6 ?? null),
                "anak_tampak_kurus" => $this->toBool($row->ga1 ?? null),
                "anak_penurunan_berat_badan" => $this->toBool(
                    $row->ga2 ?? null,
                ),
                "anak_diare_muntah" => $this->toBool($row->ga3 ?? null),
                "anak_kondisi_berisiko_malnutrisi" => $this->toBool(
                    $row->ga4 ?? null,
                ),
                "jenis" => trim(
                    (string) ($this->rjVal($rj, "JENIS_SKRINING_GIZI") ?? ""),
                ),
                "skor" => is_numeric($skorGiziRaw) ? (int) $skorGiziRaw : 0,
                "keterangan" => trim((string) $ketGiziRaw),
                "kesimpulan" => trim(
                    (string) ($this->rjVal($rj, "KESIMPULAN") ?? ""),
                ),
                "rujuk_ahli_gizi" =>
                    $this->toBool($rujukAgRaw) ||
                    strtolower(
                        trim(
                            (string) ($this->rjVal($rj, "RUJUK_AHLI_GIZI") ??
                                ""),
                        ),
                    ) === "rujuk ahli gizi",
                "kondisi_khusus" => $kondisiKhusus,
            ],
            "nyeri" => [
                "nyeri" => trim(
                    (string) ($this->rjVal($rj, "NYERI") ?? "tidak"),
                ),
                "metode" => trim(
                    (string) ($this->rjVal($rj, "METODE_NYERI") ?? ""),
                ),
                "nilai" => trim(
                    (string) ($this->rjVal($rj, "NILAI_NYERI") ?? ""),
                ),
                "keterangan" => trim(
                    (string) ($this->rjVal($rj, "KET_NYERI") ?? ""),
                ),
            ],
            "kebutuhan_edukasi" => [
                "ada" => trim(
                    (string) ($this->rjVal($rj, "KEB_EDUKASI") ?? "tidak"),
                ),
                "keterangan" => trim(
                    (string) ($this->rjVal($rj, "KET_KEB_EDUKASI") ?? ""),
                ),
            ],
            "hemodialisis" => $hdAssessment,
        ];
    }

    public function saveRujukAhliGizi(
        string $pasienId,
        string $medisId,
        bool $rujukAhliGizi,
        string $userId = "SYSTEM",
    ): void {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return;
        }

        $rujukAgDb = $rujukAhliGizi ? 1 : 0;
        $rujukAhliGiziDb = $rujukAhliGizi
            ? "rujuk ahli gizi"
            : "tidak perlu rujuk ahli gizi";

        DB::transaction(function () use (
            $cleanMedisId,
            $rujukAgDb,
            $rujukAhliGiziDb,
            $userId,
        ): void {
            $this->upsertByTrxId("rs.RS_ASS_GIZI", $cleanMedisId, [
                "RUJUK_AG" => $rujukAgDb,
            ]);

            $this->upsertByTrxId(
                "rs.RS_ASS_RAWAT_JALAN",
                $cleanMedisId,
                [
                    "RUJUK_AHLI_GIZI" => $rujukAhliGiziDb,
                    "MODIBY" => $userId,
                    "MODIDATE" => DB::raw("GETDATE()"),
                ],
                [
                    "TGL_ASSESMEN" => DB::raw("GETDATE()"),
                ],
            );
        });

        $this->forgetRawatJalanCache($cleanMedisId);
    }

    public function getRujukAhliGizi(string $medisId): bool
    {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return false;
        }

        $rj = $this->getRawatJalanRow($cleanMedisId);
        $rujukText = strtolower(
            trim((string) ($this->rjVal($rj, "RUJUK_AHLI_GIZI") ?? "")),
        );
        if ($rujukText === "rujuk ahli gizi") {
            return true;
        }

        $rujukAg = DB::table(DB::raw("rs.RS_ASS_GIZI WITH (NOLOCK)"))
            ->where("TRX_ID", $cleanMedisId)
            ->value("RUJUK_AG");

        return $this->toBool($rujukAg);
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(
            strtoupper(trim((string) $value)),
            ["1", "Y", "YA", "ADA", "TRUE"],
            true,
        );
    }

    // PENGKAJIAN KEPERAWATAN
    public function getDetailPengkajianKeperawatan(
        string $pasienId,
        string $medisId,
    ): array {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $detail = DB::table(DB::raw("rs.RS_PASIEN_MEDIS as pm WITH (NOLOCK)"))
            ->leftJoin(
                DB::raw("rs.RS_PERIKSA as pr WITH (NOLOCK)"),
                "pr.TRX_ID",
                "=",
                "pm.MEDIS_ID",
            )
            ->leftJoin(
                DB::raw("rs.RS_TRIASE as tr WITH (NOLOCK)"),
                "tr.MEDIS_ID",
                "=",
                "pm.MEDIS_ID",
            )
            ->leftJoin(
                DB::raw("rs.RS_PASIEN as p WITH (NOLOCK)"),
                "p.PASIEN_ID",
                "=",
                "pm.PASIEN_ID",
            )
            ->where("pm.MEDIS_ID", $cleanMedisId)
            ->select([
                "pm.DR_ID as dr_id",
                "p.ALERGI as alergi",
                "pr.TRX_ID as periksa_trx_id",
                "pr.KELUHAN_UTAMA as keluhan_utama",
                "pr.RPS as rps",
                "pr.RPD as rpd",
                "pr.RPK as rpk",
                "pr.INFORMASI_LAIN as informasi_lain",
                "pr.TENSI as tensi",
                "pr.SUHU as suhu",
                "pr.NADI as nadi",
                "pr.RESP as resp",
                "pr.LK as lk",
                "pr.SPO2 as spo2",
                "pr.BB as bb",
                "pr.TB as tb",
                "pr.KEADAAN_UMUM as keadaan_umum",
                "pr.KESADARAN as kesadaran",
                "tr.MEDIS_ID as triase_medis_id",
                "tr.KELUHAN_UTAMA as ku_triase",
                "tr.TEKANAN_DARAH as triase_tensi",
                "tr.TEMPERATUR as triase_suhu",
                "tr.NADI as triase_nadi",
                "tr.PERNAPASAN as triase_resp",
                "tr.SATURASI as triase_spo2",
                "tr.BB as triase_bb",
                "tr.TB as triase_tb",
                "tr.KESADARAN as triase_kesadaran",
                "tr.NYERI as triase_nyeri",
                "tr.RESIKO as triase_resiko",
            ])
            ->first();

        $ass = $this->getRawatJalanRow($cleanMedisId);

        $pick = static function ($primary, $fallback): string {
            $val = trim((string) ($primary ?? ""));

            return $val !== "" ? $val : trim((string) ($fallback ?? ""));
        };

        $keluhanPeriksa = $this->stripPrefix(
            (string) ($detail->keluhan_utama ?? ""),
            "Keluhan Utama:",
        );
        $keluhanTriase = $this->stripPrefix(
            (string) ($detail->ku_triase ?? ""),
            "Keluhan Utama:",
        );
        $keluhanUtama = $pick($keluhanPeriksa, $keluhanTriase);

        $rps = $this->stripPrefix(
            (string) ($detail->rps ?? ""),
            "Riwayat Penyakit Sekarang:",
        );
        $rpdText = $this->stripPrefix(
            (string) ($detail->rpd ?? ""),
            "Riwayat Penyakit Dahulu:",
        );
        $rpkText = $this->stripPrefix(
            (string) ($detail->rpk ?? ""),
            "Riwayat Penyakit Keluarga:",
        );
        $informasiLain = $this->stripPrefix(
            (string) ($detail->informasi_lain ?? ""),
            "Informasi Lain:",
        );

        $drId = trim((string) ($detail->dr_id ?? ""));

        if (
            ($rpdText === "" || $rpkText === "") &&
            $cleanId !== "" &&
            $drId !== ""
        ) {
            $latest = $this->getLatestRiwayat($cleanId, $drId, $cleanMedisId);
            if ($rpdText === "") {
                $rpdText = $latest["rpd"];
            }
            if ($rpkText === "") {
                $rpkText = $latest["rpk"];
            }
        }

        $metodeRaw = $this->normalizeMetodeAnamnesa(
            $this->rjVal($ass, "METODE_ANAMNESA") ?? "",
        );
        $metodeAnamnesa =
            $metodeRaw === "allo anamnesa" ? "Allo Anamnesa" : "Auto Anamnesa";

        $alatRaw = strtolower(
            trim((string) ($this->rjVal($ass, "ALAT_BANTU") ?? "")),
        );
        $alatBantu = match ($alatRaw) {
            "tongkat" => "Tongkat",
            "kursi roda" => "Kursi Roda",
            default => "Tidak",
        };

        $cacatRaw = strtolower(
            trim((string) ($this->rjVal($ass, "CACAT_TUBUH") ?? "")),
        );
        $cacatAdl = $cacatRaw === "ya" ? "Ada" : "Tidak";

        return [
            "pasien_id" => $cleanId,
            "medis_id" => $cleanMedisId,
            "dr_id" => $drId,
            "keluhan_utama" => $keluhanUtama,
            "rps" => $rps,
            "rpd" => $rpdText,
            "rpk" => $rpkText,
            "rpd_list" => $this->parseRiwayatToList($rpdText),
            "rpk_list" => $this->parseRiwayatToList($rpkText),
            "alergi" => trim((string) ($detail->alergi ?? "")),
            "informasi_lain" => $informasiLain,
            "metode_anamnesa" => $metodeAnamnesa,
            "sumber_anamnesa" => trim(
                (string) ($this->rjVal($ass, "KET_ANAMNESA") ?? ""),
            ),
            "alat_bantu" => $alatBantu,
            "cacat_adl" => $cacatAdl,
            "cacat_adl_keterangan" => trim(
                (string) ($this->rjVal($ass, "KET_CACAT_TUBUH") ?? ""),
            ),
            "vital_sign" => [
                "tensi" => $pick(
                    $detail->tensi ?? null,
                    $detail->triase_tensi ?? null,
                ),
                "suhu" => $pick(
                    $detail->suhu ?? null,
                    $detail->triase_suhu ?? null,
                ),
                "nadi" => $pick(
                    $detail->nadi ?? null,
                    $detail->triase_nadi ?? null,
                ),
                "resp" => $pick(
                    $detail->resp ?? null,
                    $detail->triase_resp ?? null,
                ),
                "lk" => trim((string) ($detail->lk ?? "")),
                "spo2" => $pick(
                    $detail->spo2 ?? null,
                    $detail->triase_spo2 ?? null,
                ),
                "bb" => $pick($detail->bb ?? null, $detail->triase_bb ?? null),
                "tb" => $pick($detail->tb ?? null, $detail->triase_tb ?? null),
                "keadaan_umum" => trim((string) ($detail->keadaan_umum ?? "")),
                "kesadaran" => $pick(
                    $detail->kesadaran ?? null,
                    $detail->triase_kesadaran ?? null,
                ),
                "nyeri" => trim((string) ($detail->triase_nyeri ?? "")),
                "resiko" => trim((string) ($detail->triase_resiko ?? "")),
            ],
            "sumber_data" => [
                "has_periksa" => ($detail?->periksa_trx_id ?? null) !== null,
                "has_triase" => ($detail?->triase_medis_id ?? null) !== null,
                "has_ass" => $ass !== null,
            ],
        ];
    }

    public function getLatestRiwayat(
        string $pasienId,
        string $drId,
        string $excludeMedisId = "",
    ): array {
        $cleanId = trim($pasienId);
        $cleanDrId = trim($drId);
        $cleanExclude = trim($excludeMedisId);

        $query = DB::table(DB::raw("rs.RS_PASIEN_MEDIS as pm WITH (NOLOCK)"))
            ->join(
                DB::raw("rs.RS_PERIKSA as pr WITH (NOLOCK)"),
                "pr.TRX_ID",
                "=",
                "pm.MEDIS_ID",
            )
            ->where("pm.PASIEN_ID", $cleanId)
            ->where("pm.STATUS_BAYAR", 1)
            ->where("pm.DR_ID", $cleanDrId)
            ->orderByDesc("pm.DATETIME_MEDIS")
            ->orderByDesc("pm.MEDIS_ID")
            ->select([
                "pm.MEDIS_ID as medis_id",
                "pr.KELUHAN_UTAMA as keluhan_utama",
                "pr.RPS as rps",
                "pr.RPD as rpd",
                "pr.RPK as rpk",
                "pr.INFORMASI_LAIN as informasi_lain",
            ]);

        if ($cleanExclude !== "") {
            $query->where("pm.MEDIS_ID", "!=", $cleanExclude);
        }

        $prev = $query->first();

        if (!$prev) {
            return [
                "medis_id" => null,
                "keluhan_utama" => "",
                "rps" => "",
                "rpd" => "",
                "rpk" => "",
                "rpd_list" => [],
                "rpk_list" => [],
                "informasi_lain" => "",
            ];
        }

        $rpdText = $this->stripPrefix(
            (string) ($prev->rpd ?? ""),
            "Riwayat Penyakit Dahulu:",
        );
        $rpkText = $this->stripPrefix(
            (string) ($prev->rpk ?? ""),
            "Riwayat Penyakit Keluarga:",
        );

        return [
            "medis_id" => (string) $prev->medis_id,
            "keluhan_utama" => $this->stripPrefix(
                (string) ($prev->keluhan_utama ?? ""),
                "Keluhan Utama:",
            ),
            "rps" => $this->stripPrefix(
                (string) ($prev->rps ?? ""),
                "Riwayat Penyakit Sekarang:",
            ),
            "rpd" => $rpdText,
            "rpk" => $rpkText,
            "rpd_list" => $this->parseRiwayatToList($rpdText),
            "rpk_list" => $this->parseRiwayatToList($rpkText),
            "informasi_lain" => $this->stripPrefix(
                (string) ($prev->informasi_lain ?? ""),
                "Informasi Lain:",
            ),
        ];
    }

    public function getHistory(
        string $pasienId,
        string $cursor = "",
        int $limit = 15,
    ): array {
        $cleanId = trim($pasienId);
        $cleanCursor = trim($cursor);
        $safeLimit = min(max($limit, 1), 50);

        $query = DB::table(DB::raw("rs.RS_PASIEN_MEDIS as pm WITH (NOLOCK)"))
            ->leftJoin(
                DB::raw("rs.RS_PERIKSA as pr WITH (NOLOCK)"),
                "pr.TRX_ID",
                "=",
                "pm.MEDIS_ID",
            )
            ->where("pm.PASIEN_ID", $cleanId)
            ->select([
                "pm.MEDIS_ID as medis_id",
                "pr.DT_PERIKSA as dt_periksa",
                "pr.KELUHAN_UTAMA as keluhan_utama",
                "pr.RPS as rps",
            ])
            ->orderByDesc("pm.MEDIS_ID")
            ->limit($safeLimit + 1);

        if ($cleanCursor !== "") {
            $query->where("pm.MEDIS_ID", "<", $cleanCursor);
        }

        $rows = $query->get();
        $hasMore = $rows->count() > $safeLimit;
        $items = $rows->take($safeLimit)->values();
        $nextCursor = $hasMore ? (string) $items->last()->medis_id : null;

        return [
            "data" => $items,
            "next_cursor" => $nextCursor,
            "has_more" => $hasMore,
        ];
    }

    public function savePengkajianKeperawatan(
        string $pasienId,
        string $medisId,
        array $input,
    ): void {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === "") {
            return;
        }

        if ($cleanId === "") {
            $cleanId = trim(
                (string) (DB::table(DB::raw("rs.RS_PASIEN_MEDIS WITH (NOLOCK)"))
                    ->where("MEDIS_ID", $cleanMedisId)
                    ->value("PASIEN_ID") ?? ""),
            );
        }

        $hasAlergiKey =
            array_key_exists("alergi", $input) ||
            array_key_exists("riwayat_alergi", $input);
        $alergiText = trim(
            (string) ($input["alergi"] ?? ($input["riwayat_alergi"] ?? "")),
        );
        $userId = trim((string) ($input["user_id"] ?? ""));

        $vs = is_array($input["vital_sign"] ?? null)
            ? $input["vital_sign"]
            : [];
        $vitalSign = [
            "tensi" => $vs["tensi"] ?? ($input["tensi"] ?? ""),
            "suhu" => $vs["suhu"] ?? ($input["suhu"] ?? ""),
            "nadi" => $vs["nadi"] ?? ($input["nadi"] ?? ""),
            "resp" => $vs["resp"] ?? ($input["resp"] ?? ""),
            "bb" => $vs["bb"] ?? ($input["bb"] ?? ""),
            "tb" => $vs["tb"] ?? ($input["tb"] ?? ""),
            "lk" => $vs["lk"] ?? ($input["lk"] ?? ""),
            "spo2" => $vs["spo2"] ?? ($input["spo2"] ?? ""),
            "keadaan_umum" =>
                $vs["keadaan_umum"] ?? ($input["keadaan_umum"] ?? ""),
            "kesadaran" => $vs["kesadaran"] ?? ($input["kesadaran"] ?? ""),
        ];

        $periksaPayload = $this->buildPeriksaPayload($input, $vitalSign);
        $assPayload = $this->buildAnamnesaPayload($input, $userId);

        DB::transaction(function () use (
            $cleanMedisId,
            $cleanId,
            $periksaPayload,
            $assPayload,
            $hasAlergiKey,
            $alergiText,
        ): void {
            $this->upsertByTrxId(
                "rs.RS_PERIKSA",
                $cleanMedisId,
                $periksaPayload,
                [
                    "DT_PERIKSA" => DB::raw("GETDATE()"),
                ],
            );
            $this->upsertByTrxId(
                "rs.RS_ASS_RAWAT_JALAN",
                $cleanMedisId,
                $assPayload,
                [
                    "TGL_ASSESMEN" => DB::raw("GETDATE()"),
                ],
            );

            if ($hasAlergiKey && $cleanId !== "") {
                DB::table("rs.RS_PASIEN")
                    ->where("PASIEN_ID", $cleanId)
                    ->update(["ALERGI" => $alergiText]);
            }
        });

        $this->forgetRawatJalanCache($cleanMedisId);

        if ($hasAlergiKey && $cleanId !== "") {
            $this->forgetBannerCache($cleanId, $cleanMedisId);
        }
    }

    private function stripPrefix(string $text, string $prefix): string
    {
        $trimmed = trim($text);
        if (stripos($trimmed, $prefix) === 0) {
            $trimmed = trim(substr($trimmed, strlen($prefix)));
        }

        if ($trimmed === "" || strcasecmp($trimmed, "disangkal") === 0) {
            return "";
        }

        return $trimmed;
    }

    private function normalizeMetodeAnamnesa(mixed $value): string
    {
        $raw = strtolower(trim((string) $value));

        return str_contains($raw, "allo") ? "allo anamnesa" : "auto anamnesa";
    }

    private function parseRiwayatToList(string $raw): array
    {
        if ($raw === "" || $raw === "-") {
            return [];
        }

        $parts = preg_split('/\r\n|\r|\n|;/', $raw) ?: [];
        $list = [];

        foreach ($parts as $idx => $part) {
            $line = trim($part);
            if ($line === "") {
                continue;
            }

            if (preg_match('/^(.+?)\s*\((.+)\)$/', $line, $m)) {
                $penyakit = trim($m[1]);
                $keterangan = trim($m[2]);
            } else {
                $penyakit = $line;
                $keterangan = "-";
            }

            $list[] = [
                "id" => "db-" . ($idx + 1) . "-" . md5($line),
                "penyakit" => $penyakit,
                "keterangan" => $keterangan,
            ];
        }

        return $list;
    }

    private function formatListToString(mixed $list): string
    {
        if (is_string($list)) {
            return trim($list);
        }

        if (!is_array($list) || $list === []) {
            return "";
        }

        $lines = [];
        foreach ($list as $item) {
            if (is_string($item)) {
                $trimmed = trim($item);
                if ($trimmed !== "") {
                    $lines[] = $trimmed;
                }

                continue;
            }

            $penyakit = trim((string) ($item["penyakit"] ?? ""));
            $keterangan = trim((string) ($item["keterangan"] ?? ""));
            if ($penyakit === "") {
                continue;
            }
            $lines[] =
                $keterangan !== "" && $keterangan !== "-"
                    ? "{$penyakit} ({$keterangan})"
                    : $penyakit;
        }

        return implode("; ", $lines);
    }

    // PENGKAJIAN SPIRITUAL
    public function getDetailSpiritual(
        string $pasienId,
        string $medisId = "",
    ): array {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx["pasien_id"];
        $resolvedMedisId = $ctx["medis_id"];

        $row = $this->getRawatJalanRow($resolvedMedisId);

        $wajibIbadahRaw = strtolower(
            trim((string) ($this->rjVal($row, "WAJIB_IBADAH") ?? "")),
        );
        $halanganRaw = strtolower(
            trim((string) ($this->rjVal($row, "HALANGAN") ?? "")),
        );
        $thoharohRaw = strtolower(
            trim((string) ($this->rjVal($row, "THOHAROH") ?? "")),
        );
        $sholatRaw = strtolower(
            trim((string) ($this->rjVal($row, "SHOLAT") ?? "")),
        );

        $diagnosaRaw = trim(
            (string) ($this->rjVal($row, "DIAGNOSA_SPIRITUAL") ?? ""),
        );
        $diagnosaLower = strtolower($diagnosaRaw);
        $diagnosaJenis = "standar";
        $diagnosaLainnya = "";

        if (
            $diagnosaRaw === "" ||
            $diagnosaLower === "bisa melakukan ibadah standar"
        ) {
            $diagnosaJenis = "standar";
        } elseif ($diagnosaLower === "perlu bimbingan") {
            $diagnosaJenis = "bimbingan";
        } else {
            $diagnosaJenis = "lainnya";
            $diagnosaLainnya = $diagnosaRaw;
        }

        $bimbinganRaw = trim((string) ($this->rjVal($row, "BIMBINGAN") ?? ""));
        $bimbingan = $this->parseBimbingan($bimbinganRaw);

        $nilaiKeyakinanRaw = trim(
            (string) ($this->rjVal($row, "NILAI_KEYAKINAN") ?? ""),
        );
        $nilaiKeyakinan = $this->parseAdaTidakKet($nilaiKeyakinanRaw);

        $tambahanRaw = trim(
            (string) ($this->rjVal($row, "TAMBAHAN_SPIRITUAL") ?? ""),
        );
        $tambahanList = array_values(
            array_filter(
                array_map("trim", explode("|", $tambahanRaw)),
                static fn(string $v): bool => $v !== "",
            ),
        );

        return [
            "meta" => [
                "pasien_id" => $resolvedPasienId,
                "medis_id" => $resolvedMedisId,
            ],
            "baligh" => $wajibIbadahRaw !== "belum baligh",
            "halangan_ibadah" => $halanganRaw === "halangan",
            "thoharoh_berwudhu" => $thoharohRaw !== "tayamum",
            "posisi_sholat" => in_array(
                $sholatRaw,
                ["berdiri", "duduk", "berbaring"],
                true,
            )
                ? $sholatRaw
                : "berbaring",
            "diagnosa_spiritual" => $diagnosaJenis,
            "diagnosa_spiritual_lainnya" => $diagnosaLainnya,
            "bimbingan_spiritual" => $bimbingan["spiritual"],
            "bimbingan_ibadah" => $bimbingan["ibadah"],
            "nilai_keyakinan" => $nilaiKeyakinan["has"],
            "nilai_keyakinan_keterangan" => $nilaiKeyakinan["keterangan"],
            "tambahan_spiritual" => $tambahanList,
            "raw" => [
                "WAJIB_IBADAH" => trim(
                    (string) ($this->rjVal($row, "WAJIB_IBADAH") ?? ""),
                ),
                "HALANGAN" => trim(
                    (string) ($this->rjVal($row, "HALANGAN") ?? ""),
                ),
                "THOHAROH" => trim(
                    (string) ($this->rjVal($row, "THOHAROH") ?? ""),
                ),
                "SHOLAT" => trim((string) ($this->rjVal($row, "SHOLAT") ?? "")),
                "DIAGNOSA_SPIRITUAL" => $diagnosaRaw,
                "BIMBINGAN" => $bimbinganRaw,
                "NILAI_KEYAKINAN" => $nilaiKeyakinanRaw,
                "TAMBAHAN_SPIRITUAL" => $tambahanRaw,
            ],
        ];
    }

    public function getLatestMedisId(string $pasienId): string
    {
        $cleanId = trim($pasienId);

        $row = DB::table(DB::raw("rs.RS_PASIEN_MEDIS WITH (NOLOCK)"))
            ->where("PASIEN_ID", $cleanId)
            ->orderByDesc("DATETIME_MEDIS")
            ->orderByDesc("MEDIS_ID")
            ->select(["MEDIS_ID as medis_id"])
            ->first();

        return trim((string) ($row->medis_id ?? ""));
    }

    /**
     * @return array{success: bool, message: string, copied_diagnosa_count: int}
     */
    public function copyLatestDiagnosaForLaboratorium(
        string $pasienId,
        string $trxId,
        string $userId,
    ): array {
        $cleanPasienId = trim($pasienId);
        $cleanTrxId = trim($trxId);

        return DB::transaction(function () use (
            $cleanPasienId,
            $cleanTrxId,
            $userId,
        ): array {
            $currentVisit = DB::table("rs.RS_PASIEN_MEDIS")
                ->where("PASIEN_ID", $cleanPasienId)
                ->where("MEDIS_ID", $cleanTrxId)
                ->select(["DR_ID"])
                ->first();

            if (
                $currentVisit === null ||
                trim((string) ($currentVisit->DR_ID ?? "")) === ""
            ) {
                return [
                    "success" => false,
                    "message" => "Data kunjungan saat ini tidak ditemukan.",
                    "copied_diagnosa_count" => 0,
                ];
            }

            $previousVisit = DB::table("rs.RS_PASIEN_MEDIS")
                ->where("PASIEN_ID", $cleanPasienId)
                ->where("DR_ID", $currentVisit->DR_ID)
                ->whereRaw(
                    "CONVERT(VARCHAR(10), DATETIME_MEDIS, 120) <> CONVERT(VARCHAR(10), GETDATE(), 120)",
                )
                ->orderByDesc("DATETIME_MEDIS")
                ->select(["MEDIS_ID"])
                ->first();

            if ($previousVisit === null) {
                return [
                    "success" => false,
                    "message" => "Data Diagnosa tidak ada",
                    "copied_diagnosa_count" => 0,
                ];
            }

            $diagnoses = DB::table("rs.RS_DIAGNOSA")
                ->where("DIAGNOSA_ID", $previousVisit->MEDIS_ID)
                ->orderBy("SEQ_NO")
                ->get(["PENYAKIT_ID", "DIAGNOSA", "PS"]);

            $validDiagnoses = $diagnoses
                ->filter(static function ($diagnosis): bool {
                    $description = trim((string) ($diagnosis->DIAGNOSA ?? ""));

                    return $description !== "" && $description !== "....";
                })
                ->values();

            if ($validDiagnoses->isEmpty()) {
                return [
                    "success" => false,
                    "message" => "Data Diagnosa tidak ada",
                    "copied_diagnosa_count" => 0,
                ];
            }

            DB::table("rs.RS_DIAGNOSA")
                ->where("DIAGNOSA_ID", $cleanTrxId)
                ->delete();

            foreach ($validDiagnoses as $index => $diagnosis) {
                DB::table("rs.RS_DIAGNOSA")->insert([
                    "DIAGNOSA_ID" => $cleanTrxId,
                    "SEQ_NO" => $index + 1,
                    "PENYAKIT_ID" => $diagnosis->PENYAKIT_ID,
                    "DIAGNOSA" => $diagnosis->DIAGNOSA,
                    "DIAGNOSA_TYPE" => 2,
                    "DR_ID" => $currentVisit->DR_ID,
                    "DT_DIAGNOSA" => DB::raw("GETDATE()"),
                    "MODIBY" => $userId,
                    "MODIDATE" => DB::raw("GETDATE()"),
                    "PS" => $index === 0 ? 1 : 0,
                    "APPROVED" => 0,
                    "ACTIVE" => 1,
                ]);
            }

            DB::table("rs.RS_MEDICAL_RECORD")
                ->where("DIAGNOSA_ID", $cleanTrxId)
                ->delete();

            $nextMedicalRecordSeq =
                (int) DB::table("rs.RS_MEDICAL_RECORD")
                    ->where("PASIEN_ID", $cleanPasienId)
                    ->max("SEQ_NO") + 1;
            $nextMedicalRecordSeq1 = $nextMedicalRecordSeq;

            foreach ($validDiagnoses as $diagnosis) {
                DB::table("rs.RS_MEDICAL_RECORD")->insert([
                    "PASIEN_ID" => $cleanPasienId,
                    "SEQ_NO" => $nextMedicalRecordSeq++,
                    "DATA_MEDIS" => $diagnosis->DIAGNOSA,
                    "NOTE" => "",
                    "DT_RECORD" => DB::raw("GETDATE()"),
                    "DR_ID" => $currentVisit->DR_ID,
                    "MODIBY" => $userId,
                    "MODIDATE" => DB::raw("GETDATE()"),
                    "DIAGNOSA_ID" => $cleanTrxId,
                    "SEQ_NO1" => $nextMedicalRecordSeq1++,
                ]);
            }

            return [
                "success" => true,
                "message" => "Diagnosa terakhir berhasil disalin.",
                "copied_diagnosa_count" => $validDiagnoses->count(),
            ];
        });
    }
}
