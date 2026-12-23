<?php

declare(strict_types=1);

namespace App\Http\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsesmenAwalService
{
    public function __construct(
        private readonly BannerPasienService $bannerPasienService,
    ) {}

    /**
     * Resolve pasien & transaksi medis dari context Banner.
     *
     * @return array{pasien_id: string, medis_id: string}
     */
    public function resolveBannerContext(string $pasienId, string $medisId): array
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $banner = $this->bannerPasienService->getBannerData($cleanId, $cleanMedisId);

        return [
            'pasien_id' => trim((string) ($banner['patient']['pasien_id'] ?? $cleanId)),
            'medis_id' => $cleanMedisId !== ''
                ? $cleanMedisId
                : trim((string) ($banner['visit']['transaction_no'] ?? '')),
        ];
    }

    // ASESMEN KEPERAWATAN
    public function saveAssAwalHd(string $medisId, array $input, string $pasienId = ''): void
    {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === '') {
            return;
        }

        $cleanPasienId = trim($pasienId);
        $banner = $this->bannerPasienService->getBannerData($cleanPasienId, $cleanMedisId);
        if (! ($banner['visit']['is_hd'] ?? false)) {
            return;
        }

        $resolvedPasienId = trim((string) ($banner['patient']['pasien_id'] ?? $cleanPasienId));

        DB::transaction(function () use ($cleanMedisId, $input): void {
            $this->persistAssAwalHd($cleanMedisId, $input);
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        if ($resolvedPasienId !== '') {
            $this->forgetAsesmenCaches($resolvedPasienId, $cleanMedisId);
            Cache::store('file')->forget("banner_pasien:{$resolvedPasienId}:{$cleanMedisId}");
        }
    }

    private function persistAssAwalHd(string $cleanMedisId, array $input): void
    {
        // dinonaktifkan sementara (menunggu hak akses rs.RS_ASS_RAWAT_JALAN_HD)
    }

    public function saveAll(string $pasienId, string $medisId, array $input, string $userId): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $toBit = fn (mixed $value): int => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

        $banner = $this->bannerPasienService->getBannerData($cleanPasienId, $cleanMedisId);
        $isHd = (bool) ($banner['visit']['is_hd'] ?? false);

        $pengkajian = is_array($input['pengkajian_keperawatan'] ?? null) ? $input['pengkajian_keperawatan'] : [];
        $risiko = is_array($input['risiko_jatuh_gizi'] ?? null) ? $input['risiko_jatuh_gizi'] : [];
        $jatuh = is_array($risiko['risiko_jatuh'] ?? null) ? $risiko['risiko_jatuh'] : [];
        $gizi = is_array($risiko['skrining_gizi'] ?? null) ? $risiko['skrining_gizi'] : [];
        $nyeri = is_array($risiko['nyeri'] ?? null) ? $risiko['nyeri'] : [];
        $edukasi = is_array($risiko['kebutuhan_edukasi'] ?? null) ? $risiko['kebutuhan_edukasi'] : [];
        $psikologis = is_array($input['asesmen_psikologis'] ?? null) ? $input['asesmen_psikologis'] : [];
        $spiritual = is_array($input['pengkajian_spiritual'] ?? null) ? $input['pengkajian_spiritual'] : [];
        $asesmenLanjutan = is_array($input['asesmen_lanjutan'] ?? null) ? $input['asesmen_lanjutan'] : [];
        $vitalSign = is_array($pengkajian['vital_sign'] ?? null) ? $pengkajian['vital_sign'] : [];

        $rpd = $this->formatListToString($pengkajian['rpd_list'] ?? []);
        $rpk = $this->formatListToString($pengkajian['rpk_list'] ?? []);
        $keluhan = trim((string) ($pengkajian['keluhan_utama'] ?? ''));
        $rps = trim((string) ($pengkajian['riwayat_sekarang'] ?? ''));
        $informasiLain = trim((string) ($pengkajian['informasi_lain'] ?? ''));
        $keluhanDb = $keluhan !== '' ? "Keluhan Utama: {$keluhan}" : 'Keluhan Utama: disangkal';
        $rpsDb = $rps !== '' ? "Riwayat Penyakit Sekarang: {$rps}" : 'Riwayat Penyakit Sekarang: disangkal';
        $rpdDb = $rpd !== '' ? "Riwayat Penyakit Dahulu: {$rpd}" : 'Riwayat Penyakit Dahulu: disangkal';
        $rpkDb = $rpk !== '' ? "Riwayat Penyakit Keluarga: {$rpk}" : 'Riwayat Penyakit Keluarga: disangkal';
        $informasiDb = $informasiLain !== '' ? "Informasi Lain: {$informasiLain}" : 'Informasi Lain: disangkal';
        $subyektif = implode("\r\n", [$keluhanDb, $rpsDb, $rpdDb, $rpkDb, $informasiDb]);

        $giziFields = [
            'GD1' => $toBit($gizi['terlihat_kurus'] ?? false),
            'GD2' => $toBit($gizi['pakaian_longgar'] ?? false),
            'GD3' => $toBit($gizi['kehilangan_bb'] ?? false),
            'GD4' => $toBit($gizi['penurunan_asupan'] ?? false),
            'GD5' => $toBit($gizi['lemah_lelah'] ?? false),
            'GD6' => $toBit($gizi['penyakit_perubahan_makan'] ?? false),
            'GA1' => $toBit($gizi['anak_tampak_kurus'] ?? false),
            'GA2' => $toBit($gizi['anak_penurunan_berat_badan'] ?? false),
            'GA3' => $toBit($gizi['anak_diare_muntah'] ?? false),
            'GA4' => $toBit($gizi['anak_kondisi_berisiko_malnutrisi'] ?? false),
        ];

        $jenisGizi = strtolower(trim((string) ($gizi['jenis'] ?? 'dewasa')));
        $isAnak = $jenisGizi === 'strong kidz' || $jenisGizi === 'anak';

        if ($isAnak) {
            $jenisGiziDb = 'strong kidz';
            $skorGizi = ($giziFields['GA1'] * 2) + $giziFields['GA2'] + $giziFields['GA3'] + $giziFields['GA4'];

            if ($skorGizi >= 4) {
                $keteranganGizi = 'Resiko Tinggi';
                $kesimpulanGizi = 'Pasien berisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan asesmen gizi';
                $rujukAhliGizi = 1;
            } elseif ($skorGizi >= 1) {
                $keteranganGizi = 'Resiko Sedang';
                $kesimpulanGizi = trim((string) ($gizi['kesimpulan'] ?? 'Resiko Sedang'));
                $rujukAhliGizi = $toBit($gizi['rujuk_ahli_gizi'] ?? false);
            } else {
                $keteranganGizi = '';
                $kesimpulanGizi = 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
                $rujukAhliGizi = 0;
            }
        } else {
            $jenisGiziDb = 'dewasa';
            $skorGizi = $giziFields['GD1'] + $giziFields['GD2'] + $giziFields['GD3'] + $giziFields['GD4'] + $giziFields['GD5'] + $giziFields['GD6'];
            $manualRujuk = $toBit($gizi['rujuk_ahli_gizi'] ?? false);

            if ($skorGizi < 3) {
                $keteranganGizi = 'Pasien tidak berisiko malnutrisi';
                $kesimpulanGizi = 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
                $rujukAhliGizi = $manualRujuk;
            } else {
                $keteranganGizi = 'Pasien beresiko malnutrisi';
                $kesimpulanGizi = 'Pasien bersisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan assesmen gizi';
                $rujukAhliGizi = 1;
            }
        }

        $rujukAhliGiziDb = $rujukAhliGizi === 1 ? 'rujuk ahli gizi' : 'tidak perlu rujuk ahli gizi';
        $resikoTinggi = $toBit($input['resiko_tinggi'] ?? $gizi['kondisi_khusus'] ?? false);
        $kondisiKhususDb = $resikoTinggi ? 'kondisi khusus' : 'bukan kondisi khusus';
        $humptyDumpty = trim((string) ($jatuh['humpty_dumpty_score'] ?? ''));
        $langkahPencegahan = trim((string) ($asesmenLanjutan['tindakan_resiko_jatuh'] ?? $jatuh['tindakan'] ?? ''));
        $alergi = trim((string) ($pengkajian['alergi'] ?? ''));

        $metodeAnamnesa = strtolower(trim((string) ($pengkajian['metode_anamnesa'] ?? 'auto anamnesa')));
        $alatBantuInput = strtolower(trim((string) ($pengkajian['alat_bantu'] ?? 'tidak')));
        $cacatAdl = strtolower(trim((string) ($pengkajian['cacat_adl'] ?? 'tidak')));
        $bimbingan = [];
        if ($toBit($psikologis['bimbingan_spiritual'] ?? false) || $toBit($spiritual['bimbingan_spiritual'] ?? false)) {
            $bimbingan[] = 'motivasi kesembuhan';
        }
        if ($toBit($psikologis['bimbingan_ibadah'] ?? false) || $toBit($spiritual['bimbingan_ibadah'] ?? false)) {
            $bimbingan[] = 'bimbingan ibadah';
        }

        if ($toBit($psikologis['nilai_kebudayaan_khusus'] ?? false)) {
            $ket = trim((string) ($psikologis['nilai_keyakinan_keterangan'] ?? ''));
            $nilaiKeyakinan = $ket !== '' ? "ada {$ket}" : 'ada';
        } elseif ($toBit($spiritual['nilai_keyakinan'] ?? false)) {
            $spiritualKeyakinan = trim((string) ($spiritual['nilai_keyakinan_keterangan'] ?? ''));
            $nilaiKeyakinan = $spiritualKeyakinan !== '' ? "ada {$spiritualKeyakinan}" : 'ada';
        } else {
            $nilaiKeyakinan = 'tidak ada';
        }

        $tambahanSpiritual = [];
        foreach ([
            'kondisi_emosional_berat' => 'Kondisi Emosional dan Psikis berat',
            'hambatan_thoharoh' => 'Hambatan thoharoh',
            'hambatan_ibadah' => 'Hambatan Ibadah',
            'kebutuhan_konseling' => 'Kebutuhan konseling spiritual',
            'fase_terminal' => 'Fase terminal dalam waktu lama',
            'kondisi_sekaratul_maut' => 'Kondisi sekaratul maut',
        ] as $key => $label) {
            if ($toBit($spiritual[$key] ?? false)) {
                $tambahanSpiritual[] = $label;
            }
        }

        $hasRiwayatPengobatan = $toBit($psikologis['riwayat_pengobatan'] ?? false) === 1;
        $riwayatPengobatanDb = $hasRiwayatPengobatan ? '1' : '0';

        DB::transaction(function () use (
            $cleanPasienId,
            $cleanMedisId,
            $userId,
            $nyeri,
            $edukasi,
            $alergi,
            $pengkajian,
            $jatuh,
            $psikologis,
            $spiritual,
            $giziFields,
            $jenisGiziDb,
            $skorGizi,
            $keteranganGizi,
            $kesimpulanGizi,
            $rujukAhliGizi,
            $rujukAhliGiziDb,
            $resikoTinggi,
            $kondisiKhususDb,
            $humptyDumpty,
            $langkahPencegahan,
            $metodeAnamnesa,
            $alatBantuInput,
            $cacatAdl,
            $bimbingan,
            $nilaiKeyakinan,
            $riwayatPengobatanDb,
            $tambahanSpiritual,
            $vitalSign,
            $keluhanDb,
            $rpsDb,
            $rpdDb,
            $rpkDb,
            $informasiDb,
            $subyektif
        ) {
            $periksaPayload = [
                'SEQ' => 1,
                'SUBYEKTIF' => $subyektif,
                'KELUHAN_UTAMA' => $keluhanDb,
                'RPS' => $rpsDb,
                'RPD' => $rpdDb,
                'RPK' => $rpkDb,
                'INFORMASI_LAIN' => $informasiDb,
                'TENSI' => trim((string) ($vitalSign['tensi'] ?? '')),
                'SUHU' => trim((string) ($vitalSign['suhu'] ?? '')),
                'NADI' => trim((string) ($vitalSign['nadi'] ?? '')),
                'RESP' => trim((string) ($vitalSign['resp'] ?? '')),
                'BB' => trim((string) ($vitalSign['bb'] ?? '')),
                'TB' => trim((string) ($vitalSign['tb'] ?? '')),
                'LK' => trim((string) ($vitalSign['lk'] ?? '')),
                'SPO2' => trim((string) ($vitalSign['spo2'] ?? '')),
                'KEADAAN_UMUM' => trim((string) ($vitalSign['keadaan_umum'] ?? '')),
                'KESADARAN' => trim((string) ($vitalSign['kesadaran'] ?? '')),
            ];

            $periksaRow = DB::table(DB::raw('rs.RS_PERIKSA WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($periksaRow) {
                DB::table('rs.RS_PERIKSA')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($periksaPayload);
            } else {
                $periksaPayload['TRX_ID'] = $cleanMedisId;
                $periksaPayload['DT_PERIKSA'] = DB::raw('GETDATE()');
                DB::table('rs.RS_PERIKSA')->insert($periksaPayload);
            }

            $rjPayload = [
                'KELUHAN_UTAMA' => trim((string) ($pengkajian['keluhan_utama'] ?? '')),
                'METODE_ANAMNESA' => $metodeAnamnesa,
                'KET_ANAMNESA' => $metodeAnamnesa === 'allo anamnesa'
                    ? trim((string) ($pengkajian['sumber_anamnesa'] ?? ''))
                    : '',
                'ALAT_BANTU' => in_array($alatBantuInput, ['tongkat', 'kursi roda'], true) ? $alatBantuInput : 'tidak',
                'CACAT_TUBUH' => in_array($cacatAdl, ['ada', 'ya'], true) ? 'ya' : 'tidak',
                'KET_CACAT_TUBUH' => in_array($cacatAdl, ['ada', 'ya'], true)
                    ? trim((string) ($pengkajian['cacat_adl_keterangan'] ?? ''))
                    : '',
                'NYERI' => strtolower(trim((string) ($nyeri['nyeri'] ?? 'tidak'))),
                'METODE_NYERI' => trim((string) ($nyeri['metode'] ?? '')),
                'NILAI_NYERI' => trim((string) ($nyeri['nilai'] ?? '')),
                'KET_NYERI' => trim((string) ($nyeri['keterangan'] ?? '')),
                'KEB_EDUKASI' => strtolower(trim((string) ($edukasi['ada'] ?? 'tidak'))),
                'KET_KEB_EDUKASI' => trim((string) ($edukasi['keterangan'] ?? '')),
                'JENIS_RESIKO_JATUH' => trim((string) ($jatuh['jenis'] ?? '')),
                'NILAI_RESIKO_JATUH' => trim((string) ($jatuh['nilai'] ?? '')),
                'KET_RESIKO_JATUH' => trim((string) ($jatuh['keterangan'] ?? $langkahPencegahan)),
                'TINDAKAN_RESIKO_JATUH' => $langkahPencegahan,
                'JENIS_SKRINING_GIZI' => $jenisGiziDb,
                'SKOR_GIZI' => $skorGizi,
                'KESIMPULAN' => $kesimpulanGizi,
                'KONDISI_KHUSUS' => $kondisiKhususDb,
                'RUJUK_AHLI_GIZI' => $rujukAhliGiziDb,
                'ASS_PSIKOLOGIS' => strtolower(trim((string) ($psikologis['emosi'] ?? 'tenang'))),
                'MASALAH_PERILAKU' => $this->formatBooleanText(
                    $psikologis['masalah_perilaku'] ?? false,
                    'masalah perilaku '.trim((string) ($psikologis['masalah_perilaku_keterangan'] ?? ''))
                ),
                'GANGGUAN_JIWA' => $this->formatBooleanText($psikologis['riwayat_gangguan_jiwa'] ?? false, 'ada'),
                'KELUARGA_GANGGUAN_JIWA' => $this->formatBooleanText($psikologis['riwayat_keluarga_gangguan_jiwa'] ?? false, 'ada'),
                'HUB_DENGAN_KELUARGA' => $this->formatBooleanText(
                    ! ($psikologis['hubungan_keluarga_baik'] ?? true),
                    'tidak baik',
                    'baik'
                ),
                'TEMPAT_TINGGAL' => match (strtolower(trim((string) ($psikologis['tempat_tinggal'] ?? 'keluarga')))) {
                    'sendiri' => 'tinggal di rumah sendiri',
                    'lainnya' => trim('lainnya '.(string) ($psikologis['tempat_tinggal_keterangan'] ?? '')),
                    default => 'keluarga',
                },
                'STATUS_EKONOMI' => strtolower(trim((string) ($psikologis['status_ekonomi'] ?? 'baik'))),
                'BIMBINGAN' => ! empty($bimbingan) ? implode(', ', array_unique($bimbingan)) : 'tidak ada',
                'NILAI_KEYAKINAN' => $nilaiKeyakinan,
                'RIWAYAT_PENGOBATAN' => $riwayatPengobatanDb,
                'OBAT_DIPAKAI' => trim((string) ($psikologis['obat_dipakai'] ?? '')),
                'WAJIB_IBADAH' => ($spiritual['baligh'] ?? true) ? 'baligh' : 'belum baligh',
                'HALANGAN' => ($spiritual['halangan_ibadah'] ?? false) ? 'halangan' : 'tidak halangan',
                'THOHAROH' => ($spiritual['thoharoh_berwudhu'] ?? true) ? 'berwudhu' : 'tayamum',
                'SHOLAT' => strtolower(trim((string) ($spiritual['posisi_sholat'] ?? 'berbaring'))),
                'DIAGNOSA_SPIRITUAL' => match (strtolower(trim((string) ($spiritual['diagnosis_spiritual'] ?? '')))) {
                    'perlu bimbingan', 'bimbingan' => 'perlu bimbingan',
                    'lainnya' => trim((string) ($spiritual['diagnosis_spiritual_lainnya'] ?? '')),
                    default => 'bisa melakukan ibadah standar',
                },
                'TAMBAHAN_SPIRITUAL' => ! empty($tambahanSpiritual) ? implode('|', $tambahanSpiritual).'|' : '',
              'TINDAKAN_KEP_MANDIRI' => trim((string) (
    $input['tindakan_keperawatan_mandiri']
    ?? $input['tindakan_mandiri']
    ?? $input['asesmen_keperawatan']['tindakan_keperawatan_mandiri']
    ?? $input['asesmen_keperawatan']['tindakan_mandiri']
    ?? ''
)),
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($rjPayload);
            } else {
                $rjPayload['TRX_ID'] = $cleanMedisId;
                $rjPayload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($rjPayload);
            }

            $rjd1 = filter_var($jatuh['pegang_penopang'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            $rjd2 = filter_var($jatuh['berjalan_tidak_seimbang'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            $jatuhPayload = [
                'RJD1' => $rjd1,
                'RJD2' => $rjd2,
                'RJA1' => $humptyDumpty === '>=12' ? 1 : 0,
                'HASIL' => $langkahPencegahan,
            ];

            $jatuhRow = DB::table(DB::raw('rs.RS_ASS_JATUH WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($jatuhRow) {
                DB::table('rs.RS_ASS_JATUH')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($jatuhPayload);
            } else {
                $jatuhPayload['TRX_ID'] = $cleanMedisId;
                DB::table('rs.RS_ASS_JATUH')->insert($jatuhPayload);
            }

            $giziPayload = array_merge($giziFields, [
                'SKOR' => $skorGizi,
                'KETERANGAN' => $keteranganGizi,
                'RUJUK_AG' => $rujukAhliGizi,
                'RESIKO_TINGGI' => (string) $resikoTinggi,
            ]);

            $giziRow = DB::table(DB::raw('rs.RS_ASS_GIZI WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($giziRow) {
                DB::table('rs.RS_ASS_GIZI')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($giziPayload);
            } else {
                $giziPayload['TRX_ID'] = $cleanMedisId;
                DB::table('rs.RS_ASS_GIZI')->insert($giziPayload);
            }

            if ($alergi !== '') {
                DB::table('rs.RS_PASIEN')
                    ->where('PASIEN_ID', $cleanPasienId)
                    ->update(['ALERGI' => $alergi]);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        $this->forgetAsesmenCaches($cleanPasienId, $cleanMedisId);

        if ($alergi !== '' || $isHd) {
            Cache::store('file')->forget("banner_pasien:{$cleanPasienId}:");
            Cache::store('file')->forget("banner_pasien:{$cleanPasienId}:{$cleanMedisId}");
        }
    }

    private function forgetAsesmenCaches(string $pasienId, string $medisId): void
    {
        foreach ([
            'asesmen_keperawatan',
            'risiko_jatuh_gizi',
            'asesmen_psikososial',
            'pengkajian_spiritual',
            'asesmen_lanjutan',
        ] as $cacheName) {
            Cache::store('file')->forget("{$cacheName}:{$pasienId}:{$medisId}");
        }
    }

    private function formatBooleanText(mixed $value, string $trueText, string $falseText = 'tidak ada'): string
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? trim($trueText) : $falseText;
    }

    private function getRawatJalanRow(string $cleanMedisId): ?array
    {
        return Cache::store('file')->remember(
            "rs_ass_rawat_jalan:{$cleanMedisId}",
            60,
            function () use ($cleanMedisId): ?array {
                $row = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->first();

                return $row ? (array) $row : null;
            }
        );
    }

    public function getDetailKeperawatan(string $pasienId, string $medisId): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $cacheKey = "asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}";

        return Cache::store('file')->remember($cacheKey, 60, function () use ($cleanPasienId, $cleanMedisId) {
            $rj = $this->getRawatJalanRow($cleanMedisId);

            $gizi = DB::table(DB::raw('rs.RS_ASS_GIZI WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['RESIKO_TINGGI'])
                ->first();

            $diagnosaList = DB::table(DB::raw('rs.RS_DATA_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(DIAGNOSA_ID)) = ?', [$cleanMedisId])
                ->orderBy('SEQ_NO')
                ->select([
                    'PENYAKIT_ID',
                    'DIAGNOSA',
                    'SEQ_NO',
                    'PERAWAT_ID',
                    'NAMA_PERAWAT',
                    'DT_DIAGNOSA',
                ])
                ->get()
                ->map(fn ($row) => [
                    'penyakit_id' => trim((string) ($row->PENYAKIT_ID ?? $row->penyakit_id ?? '')),
                    'diagnosa' => trim((string) ($row->DIAGNOSA ?? $row->diagnosa ?? '')),
                    'seq_no' => (int) ($row->SEQ_NO ?? $row->seq_no ?? 0),
                    'perawat_id' => trim((string) ($row->PERAWAT_ID ?? $row->perawat_id ?? '')),
                    'nama_perawat' => trim((string) ($row->NAMA_PERAWAT ?? $row->nama_perawat ?? '')),
                    'dt_diagnosa' => (string) ($row->DT_DIAGNOSA ?? $row->dt_diagnosa ?? ''),
                ])
                ->values()
                ->all();

            $rekonsiliasiList = DB::table(DB::raw('rs.RS_REKONSILIASI_OBAT_RAJAL WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->orderBy('ID_OBAT')
                ->select([
                    'ID_OBAT',
                    'NAMA_OBAT',
                    'DOSIS',
                    'PENGGUNAAN_TERAKHIR',
                ])
                ->get()
                ->map(fn ($row) => [
                    'id_obat' => (int) ($row->ID_OBAT ?? $row->id_obat ?? 0),
                    'nama_obat' => trim((string) ($row->NAMA_OBAT ?? $row->nama_obat ?? '')),
                    'dosis' => trim((string) ($row->DOSIS ?? $row->dosis ?? '')),
                    'penggunaan_terakhir' => trim((string) ($row->PENGGUNAAN_TERAKHIR ?? $row->penggunaan_terakhir ?? '')),
                ])
                ->values()
                ->all();

            $resikoTinggiVal = trim((string) ($gizi->RESIKO_TINGGI ?? $gizi->resiko_tinggi ?? '0'));
            $kondisiKhususVal = strtolower(trim((string) ($rj['KONDISI_KHUSUS'] ?? $rj['kondisi_khusus'] ?? '')));
            $isResikoTinggi = $resikoTinggiVal === '1' || $kondisiKhususVal === 'kondisi khusus';
            $riwayatObatVal = trim((string) ($rj['RIWAYAT_PENGOBATAN'] ?? $rj['riwayat_pengobatan'] ?? '0'));

            return [
                'meta' => [
                    'pasien_id' => $cleanPasienId,
                    'medis_id' => $cleanMedisId,
                ],
                'TINDAKAN_KEP_MANDIRI' => trim((string) ($input['tindakan_keperawatan_mandiri'] ?? $input['tindakan_mandiri'] ?? '')),
                'resiko_tinggi' => $isResikoTinggi,
                'kondisi_khusus' => $isResikoTinggi ? 'kondisi khusus' : 'bukan kondisi khusus',
                'riwayat_pengobatan' => in_array(strtolower($riwayatObatVal), ['1', 'ada', 'ya', 'true'], true),
                'obat_dipakai' => trim((string) ($rj['OBAT_DIPAKAI'] ?? $rj['obat_dipakai'] ?? '')),
                'diagnosa_list' => $diagnosaList,
                'rekonsiliasi_list' => $rekonsiliasiList,
            ];
        });
    }

    public function saveResikoTinggi(string $pasienId, string $medisId, bool $resikoTinggi, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $resikoTinggiDb = $resikoTinggi ? '1' : '0';
        $kondisiKhususDb = $resikoTinggi ? 'kondisi khusus' : 'bukan kondisi khusus';

        DB::transaction(function () use ($cleanMedisId, $resikoTinggiDb, $kondisiKhususDb, $userId) {
            $giziRow = DB::table(DB::raw('rs.RS_ASS_GIZI WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($giziRow) {
                DB::table('rs.RS_ASS_GIZI')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update(['RESIKO_TINGGI' => $resikoTinggiDb]);
            } else {
                DB::table('rs.RS_ASS_GIZI')->insert([
                    'TRX_ID' => $cleanMedisId,
                    'RESIKO_TINGGI' => $resikoTinggiDb,
                ]);
            }

            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payloadRj = [
                'KONDISI_KHUSUS' => $kondisiKhususDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($payloadRj);
            } else {
                $payloadRj['TRX_ID'] = $cleanMedisId;
                $payloadRj['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($payloadRj);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
        Cache::store('file')->forget("risiko_jatuh_gizi:{$cleanPasienId}:{$cleanMedisId}");
    }

    public function searchMasterObat(string $keyword = ''): array
    {
        $cleanKeyword = trim($keyword);

        $query = DB::table(DB::raw('rs.RS_MASTER_ITEM WITH (NOLOCK)'))
            ->select([
                'ITEM_CODE',
                'ITEM_NAME',
                'QTY_STOCK',
                'ITEM_PRICE',
            ])
            ->orderBy('ITEM_NAME')
            ->limit(50);

        if ($cleanKeyword !== '') {
            $query->where('ITEM_NAME', 'LIKE', "%{$cleanKeyword}%");
        }

        return $query->get()
            ->map(fn ($row) => [
                'itemCode' => trim((string) ($row->ITEM_CODE ?? $row->item_code ?? '')),
                'itemName' => trim((string) ($row->ITEM_NAME ?? $row->item_name ?? '')),
                'qtyStock' => $row->QTY_STOCK ?? $row->qty_stock ?? 0,
                'itemPrice' => $row->ITEM_PRICE ?? $row->item_price ?? 0,
            ])
            ->values()
            ->all();
    }

    public function addRekonsiliasiObat(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $namaObat = trim((string) ($input['nama_obat'] ?? ''));
        $dosis = trim((string) ($input['dosis'] ?? ''));
        $penggunaanTerakhir = trim((string) ($input['penggunaan_terakhir'] ?? ''));

        DB::transaction(function () use ($cleanMedisId, $namaObat, $dosis, $penggunaanTerakhir, $userId) {
            DB::table('rs.RS_REKONSILIASI_OBAT_RAJAL')->insert([
                'NAMA_OBAT' => $namaObat,
                'DOSIS' => $dosis,
                'PENGGUNAAN_TERAKHIR' => $penggunaanTerakhir,
                'MODIDATE' => DB::raw('GETDATE()'),
                'MODIBY' => $userId,
                'TRX_ID' => $cleanMedisId,
            ]);

            $this->syncRingkasanObat($cleanMedisId, $userId);
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
    }
public function getTindakanMandiri(string $medisId): string
    {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === '') {
            return '';
        }

        $rj = $this->getRawatJalanRow($cleanMedisId);

        return trim((string) ($rj['TINDAKAN_KEP_MANDIRI'] ?? $rj['tindakan_kep_mandiri'] ?? ''));
    }

    public function saveTindakanMandiri(string $pasienId, string $medisId, string $tindakan, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        DB::transaction(function () use ($cleanMedisId, $tindakan, $userId) {
            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payload = [
                'TINDAKAN_KEP_MANDIRI' => trim($tindakan),
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($payload);
            } else {
                $payload['TRX_ID'] = $cleanMedisId;
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($payload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
    }
    
    public function deleteRekonsiliasiObat(string $pasienId, string $medisId, int $idObat, string $userId = 'SYSTEM'): bool
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $deleted = DB::transaction(function () use ($cleanMedisId, $idObat, $userId) {
            $count = DB::table('rs.RS_REKONSILIASI_OBAT_RAJAL')
                ->where('ID_OBAT', $idObat)
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->delete();

            if ($count > 0) {
                $this->syncRingkasanObat($cleanMedisId, $userId);
            }

            return $count;
        });

        if ($deleted > 0) {
            Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
            Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
        }

        return $deleted > 0;
    }

    private function syncRingkasanObat(string $cleanMedisId, string $userId): void
    {
        $items = DB::table(DB::raw('rs.RS_REKONSILIASI_OBAT_RAJAL WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->orderBy('ID_OBAT')
            ->select([
                'NAMA_OBAT',
                'DOSIS',
                'PENGGUNAAN_TERAKHIR',
            ])
            ->get()
            ->map(fn ($item) => trim((string) ($item->NAMA_OBAT ?? $item->nama_obat ?? ''))
                .'|'.trim((string) ($item->DOSIS ?? $item->dosis ?? ''))
                .'|'.trim((string) ($item->PENGGUNAAN_TERAKHIR ?? $item->penggunaan_terakhir ?? '')))
            ->values()
            ->all();

        $riwayatDb = ! empty($items) ? '1' : '0';
        $obatDipakaiDb = implode("\n", $items);

        $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select(['TRX_ID'])
            ->first();

        $payload = [
            'RIWAYAT_PENGOBATAN' => $riwayatDb,
            'OBAT_DIPAKAI' => $obatDipakaiDb,
            'MODIBY' => $userId,
            'MODIDATE' => DB::raw('GETDATE()'),
        ];

        if ($rjRow) {
            DB::table('rs.RS_ASS_RAWAT_JALAN')
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->update($payload);
        } else {
            $payload['TRX_ID'] = $cleanMedisId;
            $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
            DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($payload);
        }
    }

    public function searchMasterDiagnosa(string $keyword = ''): array
    {
        $cleanKeyword = trim($keyword);

        $query = DB::table(DB::raw('rs.RS_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
            ->select([
                'ID',
                'NAME',
                'KODE_DIAGNOSA',
                'ID_TEMPLATE',
            ])
            ->orderBy('ID')
            ->limit(100);

        if ($cleanKeyword !== '') {
            $query->where(function ($q) use ($cleanKeyword) {
                $q->where('NAME', 'LIKE', "%{$cleanKeyword}%")
                    ->orWhere('ID', 'LIKE', "%{$cleanKeyword}%");
            });
        }

        return $query->get()
            ->map(fn ($row) => [
                'id' => trim((string) ($row->ID ?? $row->id ?? '')),
                'name' => trim((string) ($row->NAME ?? $row->name ?? '')),
                'kode_diagnosa' => trim((string) ($row->KODE_DIAGNOSA ?? $row->kode_diagnosa ?? '')),
                'id_template' => trim((string) ($row->ID_TEMPLATE ?? $row->id_template ?? '')),
            ])
            ->values()
            ->all();
    }

 

    public function addDiagnosa(string $pasienId, string $medisId, array $input): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $diagnosa = trim((string) ($input['diagnosa'] ?? ''));
        $penyakitId = trim((string) ($input['penyakit_id'] ?? ''));
        $idTemplate = trim((string) ($input['id_template'] ?? $penyakitId));
        $perawatId = trim((string) ($input['perawat_id'] ?? ''));
        $namaPerawat = trim((string) ($input['nama_perawat'] ?? ''));
        $userId = trim((string) ($input['user_id'] ?? 'SYSTEM'));
        $isHd = filter_var($input['is_hd'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $result = DB::transaction(function () use (
            $cleanMedisId,
            $diagnosa,
            $penyakitId,
            $perawatId,
            $namaPerawat,
            $userId
        ) {
            $duplicate = DB::table(DB::raw('rs.RS_DATA_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(DIAGNOSA_ID)) = ?', [$cleanMedisId])
                ->where('DIAGNOSA', $diagnosa)
                ->exists();

            if ($duplicate) {
                return ['duplicate' => true, 'seq_no' => null];
            }

            $maxSeq = DB::table(DB::raw('rs.RS_DATA_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(DIAGNOSA_ID)) = ?', [$cleanMedisId])
                ->max('SEQ_NO');

            $nextSeq = ((int) ($maxSeq ?? 0)) + 1;

            DB::table('rs.RS_DATA_DIAGNOSA_KEPERAWATAN')->insert([
                'DIAGNOSA_ID' => $cleanMedisId,
                'SEQ_NO' => $nextSeq,
                'PERAWAT_ID' => $perawatId,
                'DIAGNOSA' => $diagnosa,
                'DT_DIAGNOSA' => DB::raw('GETDATE()'),
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
                'PENYAKIT_ID' => $penyakitId,
                'NAMA_PERAWAT' => $namaPerawat,
            ]);

            return ['duplicate' => false, 'seq_no' => $nextSeq];
        });

        if ($result['duplicate']) {
            return [
                'duplicate' => true,
                'seq_no' => null,
                'hd_intervensi_suggestions' => [],
            ];
        }

        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");

        $hdIntervensiSuggestions = [];
        if ($isHd && $idTemplate !== '') {
            $hdIntervensiSuggestions = $this->getHdIntervensiSuggestions($idTemplate);
        }

        return [
            'duplicate' => false,
            'seq_no' => $result['seq_no'],
            'hd_intervensi_suggestions' => $hdIntervensiSuggestions,
        ];
    }

    public function deleteDiagnosa(string $pasienId, string $medisId, int $seqNo): bool
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $deleted = DB::table('rs.RS_DATA_DIAGNOSA_KEPERAWATAN')
            ->whereRaw('LTRIM(RTRIM(DIAGNOSA_ID)) = ?', [$cleanMedisId])
            ->where('SEQ_NO', $seqNo)
            ->delete();

        if ($deleted > 0) {
            Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
        }

        return $deleted > 0;
    }

    private function getHdIntervensiSuggestions(string $idTemplate): array
    {
        $param = DB::table(DB::raw('rs.RS_PARAM WITH (NOLOCK)'))
            ->where('PARAM_CODE', 'Diagnosa_intervensi')
            ->value('PARAM_VALUE');

        if (! $param || stripos((string) $param, $idTemplate) === false) {
            return [];
        }

        return DB::table(DB::raw('rs.RS_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
            ->where('DIAGNOSA_TEMPLATE', 'LIKE', "%{$idTemplate}%")
            ->get()
            ->all();
    }

    // ASESMEN PSIKOSOSIAL
    public function getDetailPsikososial(string $pasienId, string $medisId): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $row = $this->getRawatJalanRow($cleanMedisId);

        $masalahPerilakuRaw = trim((string) ($row['MASALAH_PERILAKU'] ?? $row['masalah_perilaku'] ?? ''));
        $hasMasalahPerilaku = $masalahPerilakuRaw !== '' && strcasecmp($masalahPerilakuRaw, 'tidak ada') !== 0;
        $masalahPerilakuKet = $hasMasalahPerilaku
            ? trim((string) preg_replace('/^masalah perilaku\s*/i', '', $masalahPerilakuRaw))
            : '';

        $tempatTinggalRaw = trim((string) ($row['TEMPAT_TINGGAL'] ?? $row['tempat_tinggal'] ?? ''));
        $tempatTinggalJenis = 'keluarga';
        $tempatTinggalKet = '';

        if (stripos($tempatTinggalRaw, 'tinggal di rumah sendiri') === 0 || strcasecmp($tempatTinggalRaw, 'sendiri') === 0) {
            $tempatTinggalJenis = 'sendiri';
        } elseif (stripos($tempatTinggalRaw, 'lainnya') === 0) {
            $tempatTinggalJenis = 'lainnya';
            $tempatTinggalKet = trim((string) preg_replace('/^lainnya\s*/i', '', $tempatTinggalRaw));
        } elseif (strcasecmp($tempatTinggalRaw, 'keluarga') === 0) {
            $tempatTinggalJenis = 'keluarga';
        }

        $bimbinganRaw = trim((string) ($row['BIMBINGAN'] ?? $row['bimbingan'] ?? ''));
        $bimbinganLower = strtolower($bimbinganRaw);
        $bimbinganSpiritual = $bimbinganRaw === ''
            ? true
            : (str_contains($bimbinganLower, 'motivasi') || str_contains($bimbinganLower, 'spiritual'));
        $bimbinganIbadah = $bimbinganRaw === ''
            ? true
            : str_contains($bimbinganLower, 'ibadah');

        $nilaiKeyakinanRaw = trim((string) ($row['NILAI_KEYAKINAN'] ?? $row['nilai_keyakinan'] ?? ''));
        $hasNilaiKeyakinan = $nilaiKeyakinanRaw !== ''
            && strcasecmp($nilaiKeyakinanRaw, 'tidak') !== 0
            && strcasecmp($nilaiKeyakinanRaw, 'tidak ada') !== 0;
        $nilaiKeyakinanKet = $hasNilaiKeyakinan
            ? trim((string) preg_replace('/^(ya|ada)\s*[:,-]?\s*/i', '', $nilaiKeyakinanRaw))
            : '';

        $riwayatPengobatanRaw = trim((string) ($row['RIWAYAT_PENGOBATAN'] ?? $row['riwayat_pengobatan'] ?? ''));
        $hasRiwayatPengobatan = in_array(strtolower($riwayatPengobatanRaw), ['ada', 'ya', '1', 'true'], true);
        $obatDipakai = trim((string) ($row['OBAT_DIPAKAI'] ?? $row['obat_dipakai'] ?? ''));

        $assPsikologisRaw = trim((string) ($row['ASS_PSIKOLOGIS'] ?? $row['ass_psikologis'] ?? ''));
        $gangguanJiwaRaw = trim((string) ($row['GANGGUAN_JIWA'] ?? $row['gangguan_jiwa'] ?? ''));
        $keluargaJiwaRaw = trim((string) ($row['KELUARGA_GANGGUAN_JIWA'] ?? $row['keluarga_gangguan_jiwa'] ?? ''));
        $hubKeluargaRaw = trim((string) ($row['HUB_DENGAN_KELUARGA'] ?? $row['hub_dengan_keluarga'] ?? ''));
        $statusEkonomiRaw = trim((string) ($row['STATUS_EKONOMI'] ?? $row['status_ekonomi'] ?? ''));

        return [
            'meta' => [
                'pasien_id' => $cleanPasienId,
                'medis_id' => $cleanMedisId,
            ],
            'ass_psikologis' => strtolower($assPsikologisRaw ?: 'tenang'),
            'masalah_perilaku' => $hasMasalahPerilaku,
            'masalah_perilaku_keterangan' => $masalahPerilakuKet,
            'gangguan_jiwa' => strtolower($gangguanJiwaRaw ?: 'tidak ada') === 'ada',
            'keluarga_gangguan_jiwa' => strtolower($keluargaJiwaRaw ?: 'tidak ada') === 'ada',
            'hub_dengan_keluarga' => strtolower($hubKeluargaRaw ?: 'baik'),
            'tempat_tinggal' => $tempatTinggalJenis,
            'tempat_tinggal_keterangan' => $tempatTinggalKet,
            'status_ekonomi' => strtolower($statusEkonomiRaw ?: 'baik'),
            'bimbingan_spiritual' => $bimbinganSpiritual,
            'bimbingan_ibadah' => $bimbinganIbadah,
            'nilai_keyakinan' => $hasNilaiKeyakinan,
            'nilai_keyakinan_keterangan' => $nilaiKeyakinanKet,
            'riwayat_pengobatan' => $hasRiwayatPengobatan,
            'obat_dipakai' => $obatDipakai,
            'raw' => [
                'ASS_PSIKOLOGIS' => $assPsikologisRaw,
                'MASALAH_PERILAKU' => $masalahPerilakuRaw,
                'GANGGUAN_JIWA' => $gangguanJiwaRaw,
                'KELUARGA_GANGGUAN_JIWA' => $keluargaJiwaRaw,
                'HUB_DENGAN_KELUARGA' => $hubKeluargaRaw,
                'TEMPAT_TINGGAL' => $tempatTinggalRaw,
                'STATUS_EKONOMI' => $statusEkonomiRaw,
                'BIMBINGAN' => $bimbinganRaw,
                'NILAI_KEYAKINAN' => $nilaiKeyakinanRaw,
                'RIWAYAT_PENGOBATAN' => $riwayatPengobatanRaw,
                'OBAT_DIPAKAI' => $obatDipakai,
            ],
        ];
    }

    public function savePsikososial(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $allowedPsikologis = ['tenang', 'cemas', 'takut', 'marah', 'sedih', 'kecenderungan bunuh diri'];
        $assPsikologis = strtolower(trim((string) ($input['ass_psikologis'] ?? 'tenang')));
        if (! in_array($assPsikologis, $allowedPsikologis, true)) {
            $assPsikologis = 'tenang';
        }

        $hasMasalahPerilaku = filter_var($input['masalah_perilaku'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $masalahPerilakuKet = trim((string) ($input['masalah_perilaku_keterangan'] ?? ''));
        $masalahPerilakuDb = $hasMasalahPerilaku
            ? trim("masalah perilaku {$masalahPerilakuKet}")
            : 'tidak ada';

        $gangguanJiwa = filter_var($input['gangguan_jiwa'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'ada'
            : 'tidak ada';

        $keluargaGangguanJiwa = filter_var($input['keluarga_gangguan_jiwa'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'ada'
            : 'tidak ada';

        $hubKeluarga = strtolower(trim((string) ($input['hub_dengan_keluarga'] ?? 'baik')));
        $hubKeluargaDb = $hubKeluarga === 'tidak baik' ? 'tidak baik' : 'baik';

        $tempatTinggal = strtolower(trim((string) ($input['tempat_tinggal'] ?? 'keluarga')));
        $tempatTinggalKet = trim((string) ($input['tempat_tinggal_keterangan'] ?? ''));
        $tempatTinggalDb = match ($tempatTinggal) {
            'sendiri', 'tinggal di rumah sendiri' => 'tinggal di rumah sendiri',
            'lainnya' => trim("lainnya {$tempatTinggalKet}"),
            default => 'keluarga',
        };

        $allowedEkonomi = ['baik', 'cukup', 'kurang'];
        $statusEkonomi = strtolower(trim((string) ($input['status_ekonomi'] ?? 'baik')));
        if (! in_array($statusEkonomi, $allowedEkonomi, true)) {
            $statusEkonomi = 'baik';
        }

        $bimbinganParts = [];
        if (filter_var($input['bimbingan_spiritual'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'motivasi kesembuhan';
        }
        if (filter_var($input['bimbingan_ibadah'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'bimbingan ibadah';
        }
        $bimbinganDb = ! empty($bimbinganParts) ? implode(', ', $bimbinganParts) : 'tidak ada';

        $hasNilaiKeyakinan = filter_var($input['nilai_keyakinan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $nilaiKeyakinanKet = trim((string) ($input['nilai_keyakinan_keterangan'] ?? ''));
        $nilaiKeyakinanDb = $hasNilaiKeyakinan
            ? ($nilaiKeyakinanKet !== '' ? "ada {$nilaiKeyakinanKet}" : 'ada')
            : 'tidak ada';

        $hasRiwayatPengobatan = filter_var($input['riwayat_pengobatan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $riwayatPengobatanDb = $hasRiwayatPengobatan ? '1' : '0';
        $obatDipakaiDb = $hasRiwayatPengobatan ? trim((string) ($input['obat_dipakai'] ?? '')) : '';

        DB::transaction(function () use (
            $cleanMedisId,
            $assPsikologis,
            $masalahPerilakuDb,
            $gangguanJiwa,
            $keluargaGangguanJiwa,
            $hubKeluargaDb,
            $tempatTinggalDb,
            $statusEkonomi,
            $bimbinganDb,
            $nilaiKeyakinanDb,
            $riwayatPengobatanDb,
            $obatDipakaiDb,
            $userId
        ) {
            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payload = [
                'ASS_PSIKOLOGIS' => $assPsikologis,
                'MASALAH_PERILAKU' => $masalahPerilakuDb,
                'GANGGUAN_JIWA' => $gangguanJiwa,
                'KELUARGA_GANGGUAN_JIWA' => $keluargaGangguanJiwa,
                'HUB_DENGAN_KELUARGA' => $hubKeluargaDb,
                'TEMPAT_TINGGAL' => $tempatTinggalDb,
                'STATUS_EKONOMI' => $statusEkonomi,
                'BIMBINGAN' => $bimbinganDb,
                'NILAI_KEYAKINAN' => $nilaiKeyakinanDb,
                'RIWAYAT_PENGOBATAN' => $riwayatPengobatanDb,
                'OBAT_DIPAKAI' => $obatDipakaiDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($payload);
            } else {
                $payload['TRX_ID'] = $cleanMedisId;
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($payload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_psikososial:{$cleanPasienId}:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
    }

    // ASESMEN LANJUTAN (PENCEGAHAN RISIKO JATUH)
    public function getDetailLanjutan(string $pasienId, string $medisId = ''): array
    {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx['pasien_id'];
        $resolvedMedisId = $ctx['medis_id'];

        $cacheKey = "asesmen_lanjutan:{$resolvedPasienId}:{$resolvedMedisId}";

        return Cache::store('file')->remember($cacheKey, 60, function () use ($resolvedPasienId, $resolvedMedisId) {
            $row = $this->getRawatJalanRow($resolvedMedisId);

            $isSaved = $row !== null;
            $jenis = trim((string) ($row['JENIS_RESIKO_JATUH'] ?? $row['jenis_resiko_jatuh'] ?? ''));
            $nilai = trim((string) ($row['NILAI_RESIKO_JATUH'] ?? $row['nilai_resiko_jatuh'] ?? ''));
            $ket = trim((string) ($row['KET_RESIKO_JATUH'] ?? $row['ket_resiko_jatuh'] ?? ''));
            $tindakan = trim((string) ($row['TINDAKAN_RESIKO_JATUH'] ?? $row['tindakan_resiko_jatuh'] ?? ''));

            return [
                'meta' => [
                    'pasien_id' => $resolvedPasienId,
                    'medis_id' => $resolvedMedisId,
                ],
                'is_saved' => $isSaved,
                'jenis_resiko_jatuh' => $jenis,
                'nilai_resiko_jatuh' => $nilai,
                'ket_resiko_jatuh' => $ket,
                'tindakan_resiko_jatuh' => $tindakan,
                'raw' => [
                    'JENIS_RESIKO_JATUH' => $jenis,
                    'NILAI_RESIKO_JATUH' => $nilai,
                    'KET_RESIKO_JATUH' => $ket,
                    'TINDAKAN_RESIKO_JATUH' => $tindakan,
                ],
            ];
        });
    }

    public function saveLanjutan(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx['pasien_id'];
        $resolvedMedisId = $ctx['medis_id'];

        $tindakan = trim((string) ($input['tindakan_resiko_jatuh'] ?? ''));

        DB::transaction(function () use ($resolvedMedisId, $tindakan, $userId) {
            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payload = [
                'TINDAKAN_RESIKO_JATUH' => $tindakan,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                    ->update($payload);
            } else {
                $payload['TRX_ID'] = $resolvedMedisId;
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($payload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$resolvedMedisId}");
        Cache::store('file')->forget("asesmen_lanjutan:{$resolvedPasienId}:{$resolvedMedisId}");
        Cache::store('file')->forget("risiko_jatuh_gizi:{$resolvedPasienId}:{$resolvedMedisId}");
    }

    // RISIKO JATUH & SKRINING GIZI
    public function getDetailRisikoJatuhGizi(string $pasienId, string $medisId): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $gizi = DB::table(DB::raw('rs.RS_ASS_GIZI WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'GD1', 'GD2', 'GD3', 'GD4', 'GD5', 'GD6',
                'GA1', 'GA2', 'GA3', 'GA4',
                'SKOR',
                'KETERANGAN',
                'RUJUK_AG',
                'RESIKO_TINGGI',
            ])
            ->first();

        $jatuh = DB::table(DB::raw('rs.RS_ASS_JATUH WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'RJD1', 'RJD2', 'RJA1',
                'HASIL',
            ])
            ->first();

        $rj = $this->getRawatJalanRow($cleanMedisId);

        $banner = $this->bannerPasienService->getBannerData($cleanPasienId, $cleanMedisId);
        $isHd = (bool) ($banner['visit']['is_hd'] ?? false);
        $hdRow = null;

        $hdAssessment = $isHd ? [
            'perubahan_bb' => $this->toBool($hdRow->PERUBAHAN_BB ?? $hdRow->perubahan_bb ?? null) ? 'Ya' : 'Tidak',
            'jumlah_penurunan_bb' => match (trim((string) ($hdRow->JUMLAH_BB_TURUN ?? $hdRow->jumlah_bb_turun ?? ''))) {
                '> 5 - 10 kg' => '5-10',
                '10 - 15 kg' => '10-15',
                '> 15 kg' => '>15',
                default => '0.5-5',
            },
            'intake_kurang' => $this->toBool($hdRow->INTAKE_MAKANAN ?? $hdRow->intake_makanan ?? null) ? 'Ya' : 'Tidak',
            'riwayat_jatuh' => $this->toBool($hdRow->RIWAYAT_JATUH ?? $hdRow->riwayat_jatuh ?? null) ? 'Ya' : 'Tidak',
            'diagnosis_sekunder' => $this->toBool($hdRow->DIAGNOSA_SEKUNDER ?? $hdRow->diagnosa_sekunder ?? null) ? 'Ya' : 'Tidak',
            'alat_bantu_jalan' => match (strtolower(trim((string) ($hdRow->ALAT_BANTU ?? $hdRow->alat_bantu ?? '')))) {
                'penopang, tongkat' => 'penopang',
                'furnitur' => 'furnitur',
                default => 'normal',
            },
            'terapi_heparin' => $this->toBool($hdRow->TERAPI_HEPARIN_LOCK ?? $hdRow->terapi_heparin_lock ?? null) ? 'Ya' : 'Tidak',
            'cara_berjalan' => match (strtolower(trim((string) ($hdRow->CARA_JALAN ?? $hdRow->cara_jalan ?? '')))) {
                'lemah' => 'lemah',
                'terganggu' => 'terganggu',
                default => 'normal',
            },
            'status_mental' => strtolower(trim((string) ($hdRow->STATUS_MENTAL ?? $hdRow->status_mental ?? ''))) === 'lupa keterbatasan'
                ? 'lupa'
                : 'sesuai',
            'skor_nutrisi' => (int) ($hdRow->SKOR_NUTRISI ?? $hdRow->skor_nutrisi ?? 0),
            'status_nutrisi' => trim((string) ($hdRow->HASIL_PENGKAJIAN_NUTRISI ?? $hdRow->hasil_pengkajian_nutrisi ?? 'Tidak perlu konsultasi dengan ahli gizi')),
            'skor_risiko_jatuh' => (int) ($hdRow->SKOR_RESIKO_JATUH ?? $hdRow->skor_resiko_jatuh ?? 0),
            'kategori_risiko_jatuh' => trim((string) ($hdRow->HASIL_RESIKO_JATUH ?? $hdRow->hasil_resiko_jatuh ?? 'Tidak Berisiko')),
            'intervensi_input' => '',
            'daftar_intervensi' => [],
        ] : null;

        $skorGiziRaw = $gizi->SKOR ?? $gizi->skor ?? null;
        $ketGiziRaw = $gizi->KETERANGAN ?? $gizi->keterangan ?? '';
        $rujukAgRaw = $gizi->RUJUK_AG ?? $gizi->rujuk_ag ?? null;
        $resikoTinggiRaw = $gizi->RESIKO_TINGGI ?? $gizi->resiko_tinggi ?? null;

        $kondisiKhusus = $this->toBool($resikoTinggiRaw)
            || strtolower(trim((string) ($rj['KONDISI_KHUSUS'] ?? $rj['kondisi_khusus'] ?? ''))) === 'kondisi khusus';

        return [
            'meta' => [
                'medis_id' => $cleanMedisId,
                'pasien_id' => $cleanPasienId,
                'is_hd' => $isHd,
            ],
            'risiko_jatuh' => [
                'pegang_penopang' => $this->toBool($jatuh->RJD1 ?? $jatuh->rjd1 ?? null),
                'berjalan_tidak_seimbang' => $this->toBool($jatuh->RJD2 ?? $jatuh->rjd2 ?? null),
                'humpty_dumpty_score' => trim((string) ($jatuh->RJA1 ?? $jatuh->rja1 ?? '')),
                'hasil' => trim((string) ($jatuh->HASIL ?? $jatuh->hasil ?? '')),
                'jenis' => trim((string) ($rj['JENIS_RESIKO_JATUH'] ?? $rj['jenis_resiko_jatuh'] ?? '')),
                'nilai' => trim((string) ($rj['NILAI_RESIKO_JATUH'] ?? $rj['nilai_resiko_jatuh'] ?? '')),
                'keterangan' => trim((string) ($rj['KET_RESIKO_JATUH'] ?? $rj['ket_resiko_jatuh'] ?? '')),
                'tindakan' => trim((string) ($rj['TINDAKAN_RESIKO_JATUH'] ?? $rj['tindakan_resiko_jatuh'] ?? '')),
            ],
            'skrining_gizi' => [
                'terlihat_kurus' => $this->toBool($gizi->GD1 ?? $gizi->gd1 ?? null),
                'pakaian_longgar' => $this->toBool($gizi->GD2 ?? $gizi->gd2 ?? null),
                'kehilangan_bb' => $this->toBool($gizi->GD3 ?? $gizi->gd3 ?? null),
                'penurunan_asupan' => $this->toBool($gizi->GD4 ?? $gizi->gd4 ?? null),
                'lemah_lelah' => $this->toBool($gizi->GD5 ?? $gizi->gd5 ?? null),
                'penyakit_perubahan_makan' => $this->toBool($gizi->GD6 ?? $gizi->gd6 ?? null),
                'anak_tampak_kurus' => $this->toBool($gizi->GA1 ?? $gizi->ga1 ?? null),
                'anak_penurunan_berat_badan' => $this->toBool($gizi->GA2 ?? $gizi->ga2 ?? null),
                'anak_diare_muntah' => $this->toBool($gizi->GA3 ?? $gizi->ga3 ?? null),
                'anak_kondisi_berisiko_malnutrisi' => $this->toBool($gizi->GA4 ?? $gizi->ga4 ?? null),
                'jenis' => trim((string) ($rj['JENIS_SKRINING_GIZI'] ?? $rj['jenis_skrining_gizi'] ?? '')),
                'skor' => is_numeric($skorGiziRaw) ? (int) $skorGiziRaw : 0,
                'keterangan' => trim((string) $ketGiziRaw),
                'kesimpulan' => trim((string) ($rj['KESIMPULAN'] ?? $rj['kesimpulan'] ?? '')),
                'rujuk_ahli_gizi' => $this->toBool($rujukAgRaw)
                    || strtolower(trim((string) ($rj['RUJUK_AHLI_GIZI'] ?? $rj['rujuk_ahli_gizi'] ?? ''))) === 'rujuk ahli gizi',
                'kondisi_khusus' => $kondisiKhusus,
            ],
            'nyeri' => [
                'nyeri' => trim((string) ($rj['NYERI'] ?? $rj['nyeri'] ?? 'tidak')),
                'metode' => trim((string) ($rj['METODE_NYERI'] ?? $rj['metode_nyeri'] ?? '')),
                'nilai' => trim((string) ($rj['NILAI_NYERI'] ?? $rj['nilai_nyeri'] ?? '')),
                'keterangan' => trim((string) ($rj['KET_NYERI'] ?? $rj['ket_nyeri'] ?? '')),
            ],
            'kebutuhan_edukasi' => [
                'ada' => trim((string) ($rj['KEB_EDUKASI'] ?? $rj['keb_edukasi'] ?? 'tidak')),
                'keterangan' => trim((string) ($rj['KET_KEB_EDUKASI'] ?? $rj['ket_keb_edukasi'] ?? '')),
            ],
            'hemodialisis' => $hdAssessment,
        ];
    }

    public function saveRisikoJatuhGizi(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $toBit = fn (mixed $v): int => filter_var($v, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

        $jatuhInput = $input['risiko_jatuh'] ?? [];
        $giziInput = $input['skrining_gizi'] ?? [];
        $nyeriInput = $input['nyeri'] ?? [];
        $edukasiInput = $input['kebutuhan_edukasi'] ?? [];

        $gd1 = $toBit($giziInput['terlihat_kurus'] ?? false);
        $gd2 = $toBit($giziInput['pakaian_longgar'] ?? false);
        $gd3 = $toBit($giziInput['kehilangan_bb'] ?? false);
        $gd4 = $toBit($giziInput['penurunan_asupan'] ?? false);
        $gd5 = $toBit($giziInput['lemah_lelah'] ?? false);
        $gd6 = $toBit($giziInput['penyakit_perubahan_makan'] ?? false);

        $ga1 = $toBit($giziInput['anak_tampak_kurus'] ?? false);
        $ga2 = $toBit($giziInput['anak_penurunan_berat_badan'] ?? false);
        $ga3 = $toBit($giziInput['anak_diare_muntah'] ?? false);
        $ga4 = $toBit($giziInput['anak_kondisi_berisiko_malnutrisi'] ?? false);

        $jenisGizi = strtolower(trim((string) ($giziInput['jenis'] ?? 'dewasa')));
        $isAnak = $jenisGizi === 'strong kidz' || $jenisGizi === 'anak';

        if ($isAnak) {
            $jenisGiziDb = 'strong kidz';
            $skorGizi = ($ga1 * 2) + $ga2 + $ga3 + $ga4;

            if ($skorGizi >= 4) {
                $keteranganGizi = 'Resiko Tinggi';
                $kesimpulanGizi = 'Pasien berisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan asesmen gizi';
                $rujukAg = 1;
            } elseif ($skorGizi >= 1) {
                $keteranganGizi = 'Resiko Sedang';
                $kesimpulanGizi = trim((string) ($giziInput['kesimpulan'] ?? 'Resiko Sedang'));
                $rujukAg = $toBit($giziInput['rujuk_ahli_gizi'] ?? false);
            } else {
                $keteranganGizi = '';
                $kesimpulanGizi = 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
                $rujukAg = 0;
            }
        } else {
            $jenisGiziDb = 'dewasa';
            $skorGizi = $gd1 + $gd2 + $gd3 + $gd4 + $gd5 + $gd6;
            $manualRujuk = $toBit($giziInput['rujuk_ahli_gizi'] ?? false);

            if ($skorGizi < 3) {
                $keteranganGizi = 'Pasien tidak berisiko malnutrisi';
                $kesimpulanGizi = 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
                $rujukAg = $manualRujuk;
            } else {
                $keteranganGizi = 'Pasien beresiko malnutrisi';
                $kesimpulanGizi = 'Pasien bersisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan assesmen gizi';
                $rujukAg = 1;
            }
        }

        $rujukAhliGiziDb = $rujukAg === 1 ? 'rujuk ahli gizi' : 'tidak perlu rujuk ahli gizi';
        $isKondisiKhusus = filter_var($giziInput['kondisi_khusus'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $resikoTinggiDb = $isKondisiKhusus ? '1' : '0';
        $kondisiKhususDb = $isKondisiKhusus ? 'kondisi khusus' : 'bukan kondisi khusus';

        $rja1 = $toBit($jatuhInput['humpty_dumpty_score'] ?? false);
        if (is_numeric($jatuhInput['humpty_dumpty_score'] ?? null) && (int) $jatuhInput['humpty_dumpty_score'] >= 12) {
            $rja1 = 1;
        }

        DB::transaction(function () use (
            $cleanMedisId,
            $userId,
            $jatuhInput,
            $nyeriInput,
            $edukasiInput,
            $toBit,
            $gd1, $gd2, $gd3, $gd4, $gd5, $gd6,
            $ga1, $ga2, $ga3, $ga4,
            $jenisGiziDb, $skorGizi, $keteranganGizi, $kesimpulanGizi,
            $rujukAg, $rujukAhliGiziDb, $resikoTinggiDb, $kondisiKhususDb, $rja1
        ) {
            $jatuhPayload = [
                'RJD1' => $toBit($jatuhInput['pegang_penopang'] ?? false),
                'RJD2' => $toBit($jatuhInput['berjalan_tidak_seimbang'] ?? false),
                'RJA1' => $rja1,
                'HASIL' => trim((string) ($jatuhInput['hasil'] ?? '')),
            ];

            $jatuhRow = DB::table(DB::raw('rs.RS_ASS_JATUH WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($jatuhRow) {
                DB::table('rs.RS_ASS_JATUH')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($jatuhPayload);
            } else {
                $jatuhPayload['TRX_ID'] = $cleanMedisId;
                DB::table('rs.RS_ASS_JATUH')->insert($jatuhPayload);
            }

            $giziPayload = [
                'GD1' => $gd1,
                'GD2' => $gd2,
                'GD3' => $gd3,
                'GD4' => $gd4,
                'GD5' => $gd5,
                'GD6' => $gd6,
                'GA1' => $ga1,
                'GA2' => $ga2,
                'GA3' => $ga3,
                'GA4' => $ga4,
                'SKOR' => $skorGizi,
                'KETERANGAN' => $keteranganGizi,
                'RUJUK_AG' => $rujukAg,
                'RESIKO_TINGGI' => $resikoTinggiDb,
            ];

            $giziRow = DB::table(DB::raw('rs.RS_ASS_GIZI WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($giziRow) {
                DB::table('rs.RS_ASS_GIZI')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($giziPayload);
            } else {
                $giziPayload['TRX_ID'] = $cleanMedisId;
                DB::table('rs.RS_ASS_GIZI')->insert($giziPayload);
            }

            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            $rjPayload = [
                'NYERI' => trim((string) ($nyeriInput['nyeri'] ?? 'tidak')),
                'METODE_NYERI' => trim((string) ($nyeriInput['metode'] ?? '')),
                'NILAI_NYERI' => trim((string) ($nyeriInput['nilai'] ?? '')),
                'KET_NYERI' => trim((string) ($nyeriInput['keterangan'] ?? '')),
                'KEB_EDUKASI' => trim((string) ($edukasiInput['ada'] ?? 'tidak')),
                'KET_KEB_EDUKASI' => trim((string) ($edukasiInput['keterangan'] ?? '')),
                'JENIS_RESIKO_JATUH' => trim((string) ($jatuhInput['jenis'] ?? '')),
                'NILAI_RESIKO_JATUH' => trim((string) ($jatuhInput['nilai'] ?? '')),
                'KET_RESIKO_JATUH' => trim((string) ($jatuhInput['keterangan'] ?? $jatuhInput['hasil'] ?? '')),
                'TINDAKAN_RESIKO_JATUH' => trim((string) ($jatuhInput['tindakan'] ?? '')),
                'JENIS_SKRINING_GIZI' => $jenisGiziDb,
                'SKOR_GIZI' => $skorGizi,
                'KESIMPULAN' => $kesimpulanGizi,
                'KONDISI_KHUSUS' => $kondisiKhususDb,
                'RUJUK_AHLI_GIZI' => $rujukAhliGiziDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($rjPayload);
            } else {
                $rjPayload['TRX_ID'] = $cleanMedisId;
                $rjPayload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($rjPayload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
        Cache::store('file')->forget("risiko_jatuh_gizi:{$cleanPasienId}:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_lanjutan:{$cleanPasienId}:{$cleanMedisId}");
    }

    public function saveRujukAhliGizi(string $pasienId, string $medisId, bool $rujukAhliGizi, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $rujukAgDb = $rujukAhliGizi ? 1 : 0;
        $rujukAhliGiziDb = $rujukAhliGizi ? 'rujuk ahli gizi' : 'tidak perlu rujuk ahli gizi';

        DB::transaction(function () use ($cleanMedisId, $rujukAgDb, $rujukAhliGiziDb, $userId) {
            $giziRow = DB::table(DB::raw('rs.RS_ASS_GIZI WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($giziRow) {
                DB::table('rs.RS_ASS_GIZI')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update(['RUJUK_AG' => $rujukAgDb]);
            } else {
                DB::table('rs.RS_ASS_GIZI')->insert([
                    'TRX_ID' => $cleanMedisId,
                    'RUJUK_AG' => $rujukAgDb,
                ]);
            }

            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payloadRj = [
                'RUJUK_AHLI_GIZI' => $rujukAhliGiziDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($payloadRj);
            } else {
                $payloadRj['TRX_ID'] = $cleanMedisId;
                $payloadRj['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($payloadRj);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
        Cache::store('file')->forget("risiko_jatuh_gizi:{$cleanPasienId}:{$cleanMedisId}");
    }

    public function getRujukAhliGizi(string $medisId): bool
    {
        $cleanMedisId = trim($medisId);

        $row = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN as rj WITH (NOLOCK)'))
            ->leftJoin(
                DB::raw('rs.RS_ASS_GIZI as g WITH (NOLOCK)'),
                DB::raw('LTRIM(RTRIM(g.TRX_ID))'),
                '=',
                DB::raw('LTRIM(RTRIM(rj.TRX_ID))')
            )
            ->whereRaw('LTRIM(RTRIM(rj.TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'g.RUJUK_AG',
                'rj.RUJUK_AHLI_GIZI',
            ])
            ->first();

        if (! $row) {
            return false;
        }

        $rujukAg = $this->toBool($row->RUJUK_AG ?? $row->rujuk_ag ?? null);
        $rujukText = strtolower(trim((string) ($row->RUJUK_AHLI_GIZI ?? $row->rujuk_ahli_gizi ?? '')));

        return $rujukAg || $rujukText === 'rujuk ahli gizi';
    }

    private function toBool(mixed $value): bool
    {
        return in_array(strtoupper(trim((string) $value)), ['1', 'Y', 'YA', 'TRUE'], true);
    }

    // PENGKAJIAN KEPERAWATAN
    public function getDetailPengkajianKeperawatan(string $pasienId, string $medisId): array
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $periksa = DB::table(DB::raw('rs.RS_PERIKSA WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'KELUHAN_UTAMA as keluhan_utama',
                'RPS as rps',
                'RPD as rpd',
                'RPK as rpk',
                'INFORMASI_LAIN as informasi_lain',
                'TENSI as tensi',
                'SUHU as suhu',
                'NADI as nadi',
                'RESP as resp',
                'LK as lk',
                'SPO2 as spo2',
                'BB as bb',
                'TB as tb',
                'KEADAAN_UMUM as keadaan_umum',
                'KESADARAN as kesadaran',
            ])
            ->first();

        $triase = DB::table(DB::raw('rs.RS_TRIASE WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(MEDIS_ID)) = ?', [$cleanMedisId])
            ->select([
                'KELUHAN_UTAMA as ku_triase',
                'TEKANAN_DARAH as triase_tensi',
                'TEMPERATUR as triase_suhu',
                'NADI as triase_nadi',
                'PERNAPASAN as triase_resp',
                'SATURASI as triase_spo2',
                'BB as triase_bb',
                'TB as triase_tb',
                'KESADARAN as triase_kesadaran',
                'NYERI as triase_nyeri',
                'RESIKO as triase_resiko',
            ])
            ->first();

        $ass = $this->getRawatJalanRow($cleanMedisId);
        $alergi = DB::table('rs.RS_PASIEN')
            ->where('PASIEN_ID', $cleanId)
            ->value('ALERGI');

        $pick = static function ($primary, $fallback): string {
            $val = trim((string) ($primary ?? ''));

            return $val !== '' ? $val : trim((string) ($fallback ?? ''));
        };

        $keluhanPeriksa = $this->stripPrefix((string) ($periksa->keluhan_utama ?? ''), 'Keluhan Utama:');
        $keluhanTriase = $this->stripPrefix((string) ($triase->ku_triase ?? ''), 'Keluhan Utama:');
        $keluhanUtama = $pick($keluhanPeriksa, $keluhanTriase);

        $rps = $this->stripPrefix((string) ($periksa->rps ?? ''), 'Riwayat Penyakit Sekarang:');
        $rpdRaw = $this->stripPrefix((string) ($periksa->rpd ?? ''), 'Riwayat Penyakit Dahulu:');
        $rpkRaw = $this->stripPrefix((string) ($periksa->rpk ?? ''), 'Riwayat Penyakit Keluarga:');
        $informasiLain = $this->stripPrefix((string) ($periksa->informasi_lain ?? ''), 'Informasi Lain:');

        $metodeRaw = strtolower(trim((string) ($ass['METODE_ANAMNESA'] ?? $ass['metode_anamnesa'] ?? '')));
        $metodeAnamnesa = $metodeRaw === 'allo anamnesa' ? 'Allo Anamnesa' : 'Auto Anamnesa';

        $alatRaw = strtolower(trim((string) ($ass['ALAT_BANTU'] ?? $ass['alat_bantu'] ?? '')));
        $alatBantu = match ($alatRaw) {
            'tongkat' => 'Tongkat',
            'kursi roda' => 'Kursi Roda',
            default => 'Tidak',
        };

        $cacatRaw = strtolower(trim((string) ($ass['CACAT_TUBUH'] ?? $ass['cacat_tubuh'] ?? '')));
        $cacatAdl = $cacatRaw === 'ya' ? 'Ada' : 'Tidak';

        return [
            'pasien_id' => $cleanId,
            'medis_id' => $cleanMedisId,
            'keluhan_utama' => $keluhanUtama,
            'rps' => $rps,
            'rpd_list' => $this->parseRiwayatToList($rpdRaw),
            'rpk_list' => $this->parseRiwayatToList($rpkRaw),
            'alergi' => trim((string) ($alergi ?? '')),
            'informasi_lain' => $informasiLain,
            'metode_anamnesa' => $metodeAnamnesa,
            'sumber_anamnesa' => trim((string) ($ass['KET_ANAMNESA'] ?? $ass['ket_anamnesa'] ?? '')),
            'alat_bantu' => $alatBantu,
            'cacat_adl' => $cacatAdl,
            'cacat_adl_keterangan' => trim((string) ($ass['KET_CACAT_TUBUH'] ?? $ass['ket_cacat_tubuh'] ?? '')),
            'vital_sign' => [
                'tensi' => $pick($periksa->tensi ?? null, $triase->triase_tensi ?? null),
                'suhu' => $pick($periksa->suhu ?? null, $triase->triase_suhu ?? null),
                'nadi' => $pick($periksa->nadi ?? null, $triase->triase_nadi ?? null),
                'resp' => $pick($periksa->resp ?? null, $triase->triase_resp ?? null),
                'lk' => trim((string) ($periksa->lk ?? '')),
                'spo2' => $pick($periksa->spo2 ?? null, $triase->triase_spo2 ?? null),
                'bb' => $pick($periksa->bb ?? null, $triase->triase_bb ?? null),
                'tb' => $pick($periksa->tb ?? null, $triase->triase_tb ?? null),
                'keadaan_umum' => trim((string) ($periksa->keadaan_umum ?? '')),
                'kesadaran' => $pick($periksa->kesadaran ?? null, $triase->triase_kesadaran ?? null),
                'nyeri' => trim((string) ($triase->triase_nyeri ?? '')),
                'resiko' => trim((string) ($triase->triase_resiko ?? '')),
            ],
            'sumber_data' => [
                'has_periksa' => $periksa !== null,
                'has_triase' => $triase !== null,
                'has_ass' => $ass !== null,
            ],
        ];
    }

    public function getLatestRiwayat(string $pasienId, string $drId, string $excludeMedisId = ''): array
    {
        $cleanId = trim($pasienId);
        $cleanDrId = trim($drId);
        $cleanExclude = trim($excludeMedisId);

        $query = DB::table(DB::raw('rs.RS_PASIEN_MEDIS as pm WITH (NOLOCK)'))
            ->join(DB::raw('rs.RS_PERIKSA as pr WITH (NOLOCK)'), 'pr.TRX_ID', '=', 'pm.MEDIS_ID')
            ->where('pm.PASIEN_ID', $cleanId)
            ->where('pm.STATUS_BAYAR', 1)
            ->where('pm.DR_ID', $cleanDrId)
            ->orderByDesc('pm.DATETIME_MEDIS')
            ->orderByDesc('pm.MEDIS_ID')
            ->select([
                'pm.MEDIS_ID as medis_id',
                'pr.KELUHAN_UTAMA as keluhan_utama',
                'pr.RPS as rps',
                'pr.RPD as rpd',
                'pr.RPK as rpk',
                'pr.INFORMASI_LAIN as informasi_lain',
            ]);

        if ($cleanExclude !== '') {
            $query->where('pm.MEDIS_ID', '!=', $cleanExclude);
        }

        $prev = $query->first();

        if (! $prev) {
            return [
                'medis_id' => null,
                'keluhan_utama' => '',
                'rps' => '',
                'rpd_list' => [],
                'rpk_list' => [],
                'informasi_lain' => '',
            ];
        }

        $rpdRaw = $this->stripPrefix((string) ($prev->rpd ?? ''), 'Riwayat Penyakit Dahulu:');
        $rpkRaw = $this->stripPrefix((string) ($prev->rpk ?? ''), 'Riwayat Penyakit Keluarga:');

        return [
            'medis_id' => (string) $prev->medis_id,
            'keluhan_utama' => $this->stripPrefix((string) ($prev->keluhan_utama ?? ''), 'Keluhan Utama:'),
            'rps' => $this->stripPrefix((string) ($prev->rps ?? ''), 'Riwayat Penyakit Sekarang:'),
            'rpd_list' => $this->parseRiwayatToList($rpdRaw),
            'rpk_list' => $this->parseRiwayatToList($rpkRaw),
            'informasi_lain' => $this->stripPrefix((string) ($prev->informasi_lain ?? ''), 'Informasi Lain:'),
        ];
    }

    public function getHistory(string $pasienId, string $cursor = '', int $limit = 15): array
    {
        $cleanId = trim($pasienId);
        $cleanCursor = trim($cursor);
        $safeLimit = min(max($limit, 1), 50);

        $query = DB::table(DB::raw('rs.RS_PASIEN_MEDIS as pm WITH (NOLOCK)'))
            ->leftJoin(DB::raw('rs.RS_PERIKSA as pr WITH (NOLOCK)'), 'pr.TRX_ID', '=', 'pm.MEDIS_ID')
            ->where('pm.PASIEN_ID', $cleanId)
            ->select([
                'pm.MEDIS_ID as medis_id',
                'pr.DT_PERIKSA as dt_periksa',
                'pr.KELUHAN_UTAMA as keluhan_utama',
                'pr.RPS as rps',
            ])
            ->orderByDesc('pm.MEDIS_ID')
            ->limit($safeLimit + 1);

        if ($cleanCursor !== '') {
            $query->where('pm.MEDIS_ID', '<', $cleanCursor);
        }

        $rows = $query->get();
        $hasMore = $rows->count() > $safeLimit;
        $items = $rows->take($safeLimit)->values();
        $nextCursor = $hasMore ? (string) $items->last()->medis_id : null;

        return [
            'data' => $items,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    public function savePengkajianKeperawatan(string $pasienId, string $medisId, array $input): void
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $keluhanText = trim((string) ($input['keluhan_utama'] ?? ''));
        $rpsText = trim((string) ($input['riwayat_sekarang'] ?? ''));
        $infoText = trim((string) ($input['informasi_lain'] ?? ''));
        $alergiText = trim((string) ($input['alergi'] ?? ''));
        $userId = trim((string) ($input['user_id'] ?? ''));

        $metodeAnamnesaDb = strtolower(trim((string) ($input['metode_anamnesa'] ?? 'auto anamnesa')));
        $ketAnamnesaDb = $metodeAnamnesaDb === 'allo anamnesa'
            ? trim((string) ($input['sumber_anamnesa'] ?? ''))
            : '';

        $alatBantuInput = strtolower(trim((string) ($input['alat_bantu'] ?? 'tidak')));
        $alatBantuDb = match ($alatBantuInput) {
            'tongkat' => 'tongkat',
            'kursi roda' => 'kursi roda',
            default => 'tidak',
        };

        $cacatInput = strtolower(trim((string) ($input['cacat_adl'] ?? 'tidak')));
        $cacatTubuhDb = $cacatInput === 'ada' || $cacatInput === 'ya' ? 'ya' : 'tidak';
        $ketCacatDb = $cacatTubuhDb === 'ya'
            ? trim((string) ($input['cacat_adl_keterangan'] ?? ''))
            : '';

        $rpdText = $this->formatListToString($input['rpd_list'] ?? []);
        $rpkText = $this->formatListToString($input['rpk_list'] ?? []);

        $dbKeluhan = $keluhanText !== '' ? "Keluhan Utama: {$keluhanText}" : 'Keluhan Utama: disangkal';
        $dbRps = $rpsText !== '' ? "Riwayat Penyakit Sekarang: {$rpsText}" : 'Riwayat Penyakit Sekarang: disangkal';
        $dbRpd = $rpdText !== '' ? "Riwayat Penyakit Dahulu: {$rpdText}" : 'Riwayat Penyakit Dahulu: disangkal';
        $dbRpk = $rpkText !== '' ? "Riwayat Penyakit Keluarga: {$rpkText}" : 'Riwayat Penyakit Keluarga: disangkal';
        $dbInfo = $infoText !== '' ? "Informasi Lain: {$infoText}" : 'Informasi Lain: disangkal';

        $dbSubyektif = implode("\r\n", [$dbKeluhan, $dbRps, $dbRpd, $dbRpk, $dbInfo]);

        $vs = is_array($input['vital_sign'] ?? null) ? $input['vital_sign'] : [];
        $vitalData = [
            'TENSI' => trim((string) ($vs['tensi'] ?? $input['tensi'] ?? '')),
            'SUHU' => trim((string) ($vs['suhu'] ?? $input['suhu'] ?? '')),
            'NADI' => trim((string) ($vs['nadi'] ?? $input['nadi'] ?? '')),
            'RESP' => trim((string) ($vs['resp'] ?? $input['resp'] ?? '')),
            'BB' => trim((string) ($vs['bb'] ?? $input['bb'] ?? '')),
            'TB' => trim((string) ($vs['tb'] ?? $input['tb'] ?? '')),
            'LK' => trim((string) ($vs['lk'] ?? $input['lk'] ?? '')),
            'SPO2' => trim((string) ($vs['spo2'] ?? $input['spo2'] ?? '')),
            'KEADAAN_UMUM' => trim((string) ($vs['keadaan_umum'] ?? $input['keadaan_umum'] ?? '')),
            'KESADARAN' => trim((string) ($vs['kesadaran'] ?? $input['kesadaran'] ?? '')),
        ];

        DB::transaction(function () use (
            $cleanMedisId,
            $cleanId,
            $keluhanText,
            $dbSubyektif,
            $dbKeluhan,
            $dbRps,
            $dbRpd,
            $dbRpk,
            $dbInfo,
            $vitalData,
            $metodeAnamnesaDb,
            $ketAnamnesaDb,
            $alatBantuDb,
            $cacatTubuhDb,
            $ketCacatDb,
            $alergiText,
            $userId
        ) {
            $periksaPayload = array_merge([
                'SEQ' => 1,
                'SUBYEKTIF' => $dbSubyektif,
                'KELUHAN_UTAMA' => $dbKeluhan,
                'RPS' => $dbRps,
                'RPD' => $dbRpd,
                'RPK' => $dbRpk,
                'INFORMASI_LAIN' => $dbInfo,
            ], $vitalData);

            $periksaRow = DB::table(DB::raw('rs.RS_PERIKSA WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($periksaRow) {
                DB::table('rs.RS_PERIKSA')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($periksaPayload);
            } else {
                DB::table('rs.RS_PERIKSA')->insert(array_merge([
                    'TRX_ID' => $cleanMedisId,
                    'DT_PERIKSA' => DB::raw('GETDATE()'),
                ], $periksaPayload));
            }

            $assPayload = [
                'KELUHAN_UTAMA' => $keluhanText,
                'METODE_ANAMNESA' => $metodeAnamnesaDb,
                'KET_ANAMNESA' => $ketAnamnesaDb,
                'ALAT_BANTU' => $alatBantuDb,
                'CACAT_TUBUH' => $cacatTubuhDb,
                'KET_CACAT_TUBUH' => $ketCacatDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            $assRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($assRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($assPayload);
            } else {
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert(array_merge([
                    'TRX_ID' => $cleanMedisId,
                    'TGL_ASSESMEN' => DB::raw('GETDATE()'),
                ], $assPayload));
            }

            if ($alergiText !== '') {
                DB::table('rs.RS_PASIEN')
                    ->where('PASIEN_ID', $cleanId)
                    ->update(['ALERGI' => $alergiText]);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanId}:{$cleanMedisId}");
        Cache::store('file')->forget("risiko_jatuh_gizi:{$cleanId}:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_lanjutan:{$cleanId}:{$cleanMedisId}");
        Cache::store('file')->forget("banner_pasien:{$cleanId}:");
        Cache::store('file')->forget("banner_pasien:{$cleanId}:{$cleanMedisId}");
    }

    private function stripPrefix(string $text, string $prefix): string
    {
        $trimmed = trim($text);
        if (stripos($trimmed, $prefix) === 0) {
            $trimmed = trim(substr($trimmed, strlen($prefix)));
        }

        if ($trimmed === '' || strcasecmp($trimmed, 'disangkal') === 0) {
            return '';
        }

        return $trimmed;
    }

    private function parseRiwayatToList(string $raw): array
    {
        if ($raw === '' || $raw === '-') {
            return [];
        }

        $parts = preg_split('/\r\n|\r|\n|;/', $raw) ?: [];
        $list = [];

        foreach ($parts as $idx => $part) {
            $line = trim($part);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^(.+?)\s*\((.+)\)$/', $line, $m)) {
                $penyakit = trim($m[1]);
                $keterangan = trim($m[2]);
            } else {
                $penyakit = $line;
                $keterangan = '-';
            }

            $list[] = [
                'id' => 'db-'.($idx + 1).'-'.md5($line),
                'penyakit' => $penyakit,
                'keterangan' => $keterangan,
            ];
        }

        return $list;
    }

    private function formatListToString(mixed $list): string
    {
        if (! is_array($list) || empty($list)) {
            return '';
        }

        $lines = [];
        foreach ($list as $item) {
            $penyakit = trim((string) ($item['penyakit'] ?? ''));
            $keterangan = trim((string) ($item['keterangan'] ?? ''));
            if ($penyakit === '') {
                continue;
            }
            $lines[] = ($keterangan !== '' && $keterangan !== '-')
                ? "{$penyakit} ({$keterangan})"
                : $penyakit;
        }

        return implode('; ', $lines);
    }

    // PENGKAJIAN SPIRITUAL
    public function getDetailSpiritual(string $pasienId, string $medisId = ''): array
    {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx['pasien_id'];
        $resolvedMedisId = $ctx['medis_id'];

        $cacheKey = "pengkajian_spiritual:{$resolvedPasienId}:{$resolvedMedisId}";

        return Cache::store('file')->remember($cacheKey, 60, function () use ($resolvedPasienId, $resolvedMedisId) {
            $row = $this->getRawatJalanRow($resolvedMedisId);

            $wajibIbadahRaw = strtolower(trim((string) ($row['WAJIB_IBADAH'] ?? $row['wajib_ibadah'] ?? '')));
            $halanganRaw = strtolower(trim((string) ($row['HALANGAN'] ?? $row['halangan'] ?? '')));
            $thoharohRaw = strtolower(trim((string) ($row['THOHAROH'] ?? $row['thoharoh'] ?? '')));
            $sholatRaw = strtolower(trim((string) ($row['SHOLAT'] ?? $row['sholat'] ?? '')));

            $diagnosaRaw = trim((string) ($row['DIAGNOSA_SPIRITUAL'] ?? $row['diagnosa_spiritual'] ?? ''));
            $diagnosaLower = strtolower($diagnosaRaw);
            $diagnosaJenis = 'standar';
            $diagnosaLainnya = '';

            if ($diagnosaRaw === '' || $diagnosaLower === 'bisa melakukan ibadah standar') {
                $diagnosaJenis = 'standar';
            } elseif ($diagnosaLower === 'perlu bimbingan') {
                $diagnosaJenis = 'bimbingan';
            } else {
                $diagnosaJenis = 'lainnya';
                $diagnosaLainnya = $diagnosaRaw;
            }

            $bimbinganRaw = trim((string) ($row['BIMBINGAN'] ?? $row['bimbingan'] ?? ''));
            $bimbinganLower = strtolower($bimbinganRaw);
            $bimbinganSpiritual = $bimbinganRaw !== '' && (str_contains($bimbinganLower, 'motivasi') || str_contains($bimbinganLower, 'spiritual'));
            $bimbinganIbadah = $bimbinganRaw !== '' && str_contains($bimbinganLower, 'ibadah');

            $nilaiKeyakinanRaw = trim((string) ($row['NILAI_KEYAKINAN'] ?? $row['nilai_keyakinan'] ?? ''));
            $hasNilaiKeyakinan = $nilaiKeyakinanRaw !== ''
                && strcasecmp($nilaiKeyakinanRaw, 'tidak') !== 0
                && strcasecmp($nilaiKeyakinanRaw, 'tidak ada') !== 0;
            $nilaiKeyakinanKet = $hasNilaiKeyakinan
                ? trim((string) preg_replace('/^(ya|ada)\s*[:,-]?\s*/i', '', $nilaiKeyakinanRaw))
                : '';

            $tambahanRaw = trim((string) ($row['TAMBAHAN_SPIRITUAL'] ?? $row['tambahan_spiritual'] ?? ''));
            $tambahanList = array_values(array_filter(
                array_map('trim', explode('|', $tambahanRaw)),
                fn (string $v): bool => $v !== ''
            ));

            return [
                'meta' => [
                    'pasien_id' => $resolvedPasienId,
                    'medis_id' => $resolvedMedisId,
                ],
                'baligh' => $wajibIbadahRaw !== 'belum baligh',
                'halangan_ibadah' => $halanganRaw === 'halangan',
                'thoharoh_berwudhu' => $thoharohRaw !== 'tayamum',
                'posisi_sholat' => in_array($sholatRaw, ['berdiri', 'duduk', 'berbaring'], true) ? $sholatRaw : 'berbaring',
                'diagnosa_spiritual' => $diagnosaJenis,
                'diagnosa_spiritual_lainnya' => $diagnosaLainnya,
                'bimbingan_spiritual' => $bimbinganSpiritual,
                'bimbingan_ibadah' => $bimbinganIbadah,
                'nilai_keyakinan' => $hasNilaiKeyakinan,
                'nilai_keyakinan_keterangan' => $nilaiKeyakinanKet,
                'tambahan_spiritual' => $tambahanList,
                'raw' => [
                    'WAJIB_IBADAH' => trim((string) ($row['WAJIB_IBADAH'] ?? $row['wajib_ibadah'] ?? '')),
                    'HALANGAN' => trim((string) ($row['HALANGAN'] ?? $row['halangan'] ?? '')),
                    'THOHAROH' => trim((string) ($row['THOHAROH'] ?? $row['thoharoh'] ?? '')),
                    'SHOLAT' => trim((string) ($row['SHOLAT'] ?? $row['sholat'] ?? '')),
                    'DIAGNOSA_SPIRITUAL' => $diagnosaRaw,
                    'BIMBINGAN' => $bimbinganRaw,
                    'NILAI_KEYAKINAN' => $nilaiKeyakinanRaw,
                    'TAMBAHAN_SPIRITUAL' => $tambahanRaw,
                ],
            ];
        });
    }

    public function saveSpiritual(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx['pasien_id'];
        $resolvedMedisId = $ctx['medis_id'];

        $wajibIbadahDb = filter_var($input['baligh'] ?? true, FILTER_VALIDATE_BOOLEAN)
            ? 'baligh'
            : 'belum baligh';

        $halanganDb = filter_var($input['halangan_ibadah'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'halangan'
            : 'tidak halangan';

        $thoharohDb = filter_var($input['thoharoh_berwudhu'] ?? true, FILTER_VALIDATE_BOOLEAN)
            ? 'berwudhu'
            : 'tayamum';

        $allowedSholat = ['berdiri', 'duduk', 'berbaring'];
        $sholatInput = strtolower(trim((string) ($input['posisi_sholat'] ?? 'berbaring')));
        $sholatDb = in_array($sholatInput, $allowedSholat, true) ? $sholatInput : 'berbaring';

        $diagnosaJenis = strtolower(trim((string) ($input['diagnosa_spiritual'] ?? 'standar')));
        $diagnosaLainnya = trim((string) ($input['diagnosa_spiritual_lainnya'] ?? ''));
        $diagnosaDb = match ($diagnosaJenis) {
            'bimbingan', 'perlu bimbingan' => 'perlu bimbingan',
            'lainnya' => $diagnosaLainnya,
            default => 'bisa melakukan ibadah standar',
        };

        $bimbinganParts = [];
        if (filter_var($input['bimbingan_spiritual'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'motivasi kesembuhan';
        }
        if (filter_var($input['bimbingan_ibadah'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'bimbingan ibadah';
        }
        $bimbinganDb = ! empty($bimbinganParts) ? implode(', ', $bimbinganParts) : 'tidak ada';

        $hasNilaiKeyakinan = filter_var($input['nilai_keyakinan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $nilaiKeyakinanKet = trim((string) ($input['nilai_keyakinan_keterangan'] ?? ''));
        $nilaiKeyakinanDb = $hasNilaiKeyakinan
            ? ($nilaiKeyakinanKet !== '' ? "ada {$nilaiKeyakinanKet}" : 'ada')
            : 'tidak ada';

        $tambahanInput = $input['tambahan_spiritual'] ?? [];
        $tambahanClean = is_array($tambahanInput)
            ? array_values(array_filter(array_map('trim', $tambahanInput), fn (string $v): bool => $v !== ''))
            : [];
        $tambahanDb = ! empty($tambahanClean) ? implode('|', $tambahanClean).'|' : '';

        DB::transaction(function () use (
            $resolvedMedisId,
            $wajibIbadahDb,
            $halanganDb,
            $thoharohDb,
            $sholatDb,
            $diagnosaDb,
            $bimbinganDb,
            $nilaiKeyakinanDb,
            $tambahanDb,
            $userId
        ) {
            $rjRow = DB::table(DB::raw('rs.RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payload = [
                'WAJIB_IBADAH' => $wajibIbadahDb,
                'HALANGAN' => $halanganDb,
                'THOHAROH' => $thoharohDb,
                'SHOLAT' => $sholatDb,
                'DIAGNOSA_SPIRITUAL' => $diagnosaDb,
                'BIMBINGAN' => $bimbinganDb,
                'NILAI_KEYAKINAN' => $nilaiKeyakinanDb,
                'TAMBAHAN_SPIRITUAL' => $tambahanDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('rs.RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                    ->update($payload);
            } else {
                $payload['TRX_ID'] = $resolvedMedisId;
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('rs.RS_ASS_RAWAT_JALAN')->insert($payload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$resolvedMedisId}");
        Cache::store('file')->forget("pengkajian_spiritual:{$resolvedPasienId}:{$resolvedMedisId}");
        Cache::store('file')->forget("asesmen_psikososial:{$resolvedPasienId}:{$resolvedMedisId}");
    }
}