<?php

namespace App\Http\Services\AsesmenAwal;

use App\Http\Services\BannerPasienService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsesmenKeperawatanService
{
    public function __construct(
        private BannerPasienService $bannerPasienService
    ) {}

    public function saveAssAwalHd(string $medisId, array $input, string $pasienId = ''): void
    {
        $cleanMedisId = trim($medisId);
        if ($cleanMedisId === '') {
            return;
        }

        $cleanPasienId = trim($pasienId);
        $banner = $this->bannerPasienService->getBannerData($cleanPasienId, $cleanMedisId);
        if (! ($banner['visit']['isHd'] ?? false)) {
            return;
        }

        $resolvedPasienId = trim((string) ($banner['patient']['pasienId'] ?? $cleanPasienId));

        DB::transaction(function () use ($cleanMedisId, $input): void {
            $yes = static fn (mixed $value): bool => in_array(
                strtoupper(trim((string) $value)),
                ['1', 'YA', 'YES', 'TRUE'],
                true
            );
            $riwayatJatuh = $yes($input['riwayatJatuh'] ?? false);
            $diagnosaSekunder = $yes($input['diagnosisSekunder'] ?? false);
            $terapiHeparin = $yes($input['terapiHeparin'] ?? false);
            $perubahanBb = $yes($input['perubahanBb'] ?? false);
            $intakeMakanan = $yes($input['intakeKurang'] ?? false);

            $alatBantu = match (strtolower(trim((string) ($input['alatBantuJalan'] ?? 'normal')))) {
                'penopang' => ['Penopang, tongkat', 15],
                'furnitur' => ['Furnitur', 30],
                default => ['Normal', 0],
            };
            $caraJalan = match (strtolower(trim((string) ($input['caraBerjalan'] ?? 'normal')))) {
                'lemah' => ['Lemah', 15],
                'terganggu' => ['Terganggu', 30],
                default => ['Normal/bedrest/imobilitas', 0],
            };
            $statusMental = match (strtolower(trim((string) ($input['statusMental'] ?? 'sesuai')))) {
                'lupa' => ['Lupa keterbatasan', 15],
                default => ['Orientasi Sesuai Kemampuan', 0],
            };
            $scoreBbLoss = match (trim((string) ($input['jumlahPenurunanBb'] ?? '0.5-5'))) {
                '5-10' => 2,
                '10-15' => 3,
                '>15' => 4,
                default => 1,
            };
            $jumlahBbTurun = match (trim((string) ($input['jumlahPenurunanBb'] ?? '0.5-5'))) {
                '5-10' => '> 5 - 10 kg',
                '10-15' => '10 - 15 kg',
                '>15' => '> 15 kg',
                default => '0,5-5 kg',
            };

            $scoreRisikoJatuh = ($riwayatJatuh ? 25 : 0)
                + ($diagnosaSekunder ? 15 : 0)
                + $alatBantu[1]
                + ($terapiHeparin ? 25 : 0)
                + $caraJalan[1]
                + $statusMental[1];
            $hasilRisikoJatuh = $scoreRisikoJatuh > 44
                ? 'Risiko Tinggi'
                : ($scoreRisikoJatuh > 24 ? 'Risiko Rendah' : 'Tidak Berisiko');

            $scoreNutrisi = ($perubahanBb ? 2 + $scoreBbLoss : 0) + ($intakeMakanan ? 1 : 0);
            $hasilNutrisi = $scoreNutrisi >= 4
                ? 'Perlu konsultasi dengan ahli gizi'
                : 'Tidak perlu konsultasi dengan ahli gizi';

            DB::table('RS_ASS_RAWAT_JALAN_HD')->updateOrInsert(
                ['MEDIS_ID' => $cleanMedisId],
                [
                    'RIWAYAT_JATUH' => $riwayatJatuh ? '1' : '0',
                    'DIAGNOSA_SEKUNDER' => $diagnosaSekunder ? '1' : '0',
                    'ALAT_BANTU' => $alatBantu[0],
                    'TERAPI_HEPARIN_LOCK' => $terapiHeparin ? '1' : '0',
                    'CARA_JALAN' => $caraJalan[0],
                    'STATUS_MENTAL' => $statusMental[0],
                    'SKOR_RESIKO_JATUH' => (string) $scoreRisikoJatuh,
                    'HASIL_RESIKO_JATUH' => $hasilRisikoJatuh,
                    'PERUBAHAN_BB' => $perubahanBb ? '1' : '0',
                    'JUMLAH_BB_TURUN' => $jumlahBbTurun,
                    'INTAKE_MAKANAN' => $intakeMakanan ? '1' : '0',
                    'SKOR_NUTRISI' => (string) $scoreNutrisi,
                    'HASIL_PENGKAJIAN_NUTRISI' => $hasilNutrisi,
                ]
            );

            DB::table('RS_ASS_RAWAT_JALAN')
                ->where('TRX_ID', $cleanMedisId)
                ->update([
                    'JENIS_RESIKO_JATUH' => 'Asesmen HD',
                    'NILAI_RESIKO_JATUH' => '',
                    'KET_RESIKO_JATUH' => $hasilRisikoJatuh,
                ]);
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        if ($resolvedPasienId !== '') {
            $this->forgetAsesmenCaches($resolvedPasienId, $cleanMedisId);
            Cache::store('file')->forget("banner_pasien:{$resolvedPasienId}:{$cleanMedisId}");
        }
    }

    public function saveAll(string $pasienId, string $medisId, array $input, string $userId): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $toBit = fn (mixed $value): int => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        $pengkajian = is_array($input['pengkajianKeperawatan'] ?? null) ? $input['pengkajianKeperawatan'] : [];
        $risiko = is_array($input['risikoJatuhGizi'] ?? null) ? $input['risikoJatuhGizi'] : [];
        $jatuh = is_array($risiko['risikoJatuh'] ?? null) ? $risiko['risikoJatuh'] : [];
        $gizi = is_array($risiko['skriningGizi'] ?? null) ? $risiko['skriningGizi'] : [];
        $nyeri = is_array($risiko['nyeri'] ?? null) ? $risiko['nyeri'] : [];
        $edukasi = is_array($risiko['kebutuhanEdukasi'] ?? null) ? $risiko['kebutuhanEdukasi'] : [];
        $psikologis = is_array($input['asesmenPsikologis'] ?? null) ? $input['asesmenPsikologis'] : [];
        $spiritual = is_array($input['pengkajianSpiritual'] ?? null) ? $input['pengkajianSpiritual'] : [];
        $asesmenLanjutan = is_array($input['asesmenLanjutan'] ?? null) ? $input['asesmenLanjutan'] : [];
        $vitalSign = is_array($pengkajian['vitalSign'] ?? null) ? $pengkajian['vitalSign'] : [];
        $listToString = static function (mixed $list): string {
            if (! is_array($list)) {
                return '';
            }

            $lines = [];
            foreach ($list as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $penyakit = trim((string) ($item['penyakit'] ?? ''));
                $keterangan = trim((string) ($item['keterangan'] ?? ''));
                if ($penyakit !== '') {
                    $lines[] = $keterangan !== '' && $keterangan !== '-'
                        ? "{$penyakit} ({$keterangan})"
                        : $penyakit;
                }
            }

            return implode('; ', $lines);
        };

        $rpd = $listToString($pengkajian['rpdList'] ?? []);
        $rpk = $listToString($pengkajian['rpkList'] ?? []);
        $keluhan = trim((string) ($pengkajian['keluhanUtama'] ?? ''));
        $rps = trim((string) ($pengkajian['riwayatSekarang'] ?? ''));
        $informasiLain = trim((string) ($pengkajian['informasiLain'] ?? ''));
        $keluhanDb = $keluhan !== '' ? "Keluhan Utama: {$keluhan}" : 'Keluhan Utama: disangkal';
        $rpsDb = $rps !== '' ? "Riwayat Penyakit Sekarang: {$rps}" : 'Riwayat Penyakit Sekarang: disangkal';
        $rpdDb = $rpd !== '' ? "Riwayat Penyakit Dahulu: {$rpd}" : 'Riwayat Penyakit Dahulu: disangkal';
        $rpkDb = $rpk !== '' ? "Riwayat Penyakit Keluarga: {$rpk}" : 'Riwayat Penyakit Keluarga: disangkal';
        $informasiDb = $informasiLain !== '' ? "Informasi Lain: {$informasiLain}" : 'Informasi Lain: disangkal';
        $subyektif = implode("\r\n", [$keluhanDb, $rpsDb, $rpdDb, $rpkDb, $informasiDb]);

        $giziFields = [
            'GD1' => $toBit($gizi['terlihatKurus'] ?? false),
            'GD2' => $toBit($gizi['pakaianLonggar'] ?? false),
            'GD3' => $toBit($gizi['kehilanganBb'] ?? false),
            'GD4' => $toBit($gizi['penurunanAsupan'] ?? false),
            'GD5' => $toBit($gizi['lemahLelah'] ?? false),
            'GD6' => $toBit($gizi['penyakitPerubahanMakan'] ?? false),
            'GA1' => $toBit($gizi['anakTampakKurus'] ?? false),
            'GA2' => $toBit($gizi['anakPenurunanBeratBadan'] ?? false),
            'GA3' => $toBit($gizi['anakDiareMuntah'] ?? false),
            'GA4' => $toBit($gizi['anakKondisiBerisikoMalnutrisi'] ?? false),
        ];
        $jenisGizi = strtolower(trim((string) ($gizi['jenis'] ?? 'dewasa')));
        $skorGizi = is_numeric($gizi['skor'] ?? null)
            ? (int) $gizi['skor']
            : ($jenisGizi === 'dewasa'
                ? array_sum(array_slice($giziFields, 0, 6, true))
                : array_sum(array_slice($giziFields, 6, 4, true)));
        $keteranganGizi = trim((string) ($gizi['keterangan'] ?? ''));
        $kesimpulanGizi = trim((string) ($gizi['kesimpulan'] ?? ''));
        $rujukAhliGizi = $toBit($gizi['rujukAhliGizi'] ?? false);
        if ($jenisGizi === 'dewasa') {
            $rujukAhliGizi = $skorGizi >= 3 ? 1 : 0;
            $keteranganGizi = $rujukAhliGizi
                ? 'Pasien berisiko malnutrisi'
                : 'Pasien tidak berisiko malnutrisi';
            $kesimpulanGizi = $rujukAhliGizi
                ? 'Pasien bersisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan assesmen gizi'
                : 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
        }

        $resikoTinggi = $toBit($input['resikoTinggi'] ?? $gizi['kondisiKhusus'] ?? false);
        $kondisiKhususDb = $resikoTinggi ? 'kondisi khusus' : 'bukan kondisi khusus';
        $humptyDumpty = trim((string) ($jatuh['humptyDumptyScore'] ?? ''));
        $langkahPencegahan = trim((string) ($asesmenLanjutan['tindakanResikoJatuh'] ?? $jatuh['tindakan'] ?? ''));
        $alergi = trim((string) ($pengkajian['alergi'] ?? ''));

        $metodeAnamnesa = strtolower(trim((string) ($pengkajian['metodeAnamnesa'] ?? 'auto anamnesa')));
        $alatBantuInput = strtolower(trim((string) ($pengkajian['alatBantu'] ?? 'tidak')));
        $cacatAdl = strtolower(trim((string) ($pengkajian['cacatAdl'] ?? 'tidak')));
        $bimbingan = [];
        if ($toBit($psikologis['bimbinganSpiritual'] ?? false) || $toBit($spiritual['bimbinganSpiritual'] ?? false)) {
            $bimbingan[] = 'motivasi kesembuhan';
        }
        if ($toBit($psikologis['bimbinganIbadah'] ?? false) || $toBit($spiritual['bimbinganIbadah'] ?? false)) {
            $bimbingan[] = 'bimbingan ibadah';
        }
        $nilaiKeyakinan = trim((string) ($psikologis['nilaiKeyakinanKeterangan'] ?? ''));
        if ($toBit($psikologis['nilaiKebudayaanKhusus'] ?? false)) {
            $nilaiKeyakinan = $nilaiKeyakinan !== '' ? "ada {$nilaiKeyakinan}" : 'ada';
        } elseif ($toBit($spiritual['nilaiKeyakinan'] ?? false)) {
            $spiritualKeyakinan = trim((string) ($spiritual['nilaiKeyakinanKeterangan'] ?? ''));
            $nilaiKeyakinan = $spiritualKeyakinan !== '' ? "ya {$spiritualKeyakinan}" : 'ya';
        } else {
            $nilaiKeyakinan = 'tidak ada';
        }

        $tambahanSpiritual = [];
        foreach ([
            'kondisiEmosionalBerat' => 'Kondisi Emosional dan Psikis berat',
            'hambatanThoharoh' => 'Hambatan thoharoh',
            'hambatanIbadah' => 'Hambatan Ibadah',
            'kebutuhanKonseling' => 'Kebutuhan konseling spiritual',
            'faseTerminal' => 'Fase terminal dalam waktu lama',
            'kondisiSekaratulMaut' => 'Kondisi sekaratul maut',
        ] as $key => $label) {
            if ($toBit($spiritual[$key] ?? false)) {
                $tambahanSpiritual[] = $label;
            }
        }

        DB::transaction(function () use (
            $cleanPasienId,
            $cleanMedisId,
            $userId,
            $input,
            $nyeri,
            $edukasi,
            $alergi,
            $pengkajian,
            $jatuh,
            $psikologis,
            $spiritual,
            $giziFields,
            $jenisGizi,
            $skorGizi,
            $keteranganGizi,
            $kesimpulanGizi,
            $rujukAhliGizi,
            $resikoTinggi,
            $kondisiKhususDb,
            $humptyDumpty,
            $langkahPencegahan,
            $metodeAnamnesa,
            $alatBantuInput,
            $cacatAdl,
            $bimbingan,
            $nilaiKeyakinan,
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
                'KEADAAN_UMUM' => trim((string) ($vitalSign['keadaanUmum'] ?? '')),
                'KESADARAN' => trim((string) ($vitalSign['kesadaran'] ?? '')),
            ];
            $periksaRow = DB::table('RS_PERIKSA')
                ->where('TRX_ID', $cleanMedisId)
                ->select(['TRX_ID'])
                ->first();
            if ($periksaRow) {
                DB::table('RS_PERIKSA')->where('TRX_ID', $cleanMedisId)->update($periksaPayload);
            } else {
                $periksaPayload['TRX_ID'] = $cleanMedisId;
                $periksaPayload['DT_PERIKSA'] = DB::raw('GETDATE()');
                DB::table('RS_PERIKSA')->insert($periksaPayload);
            }

            $rjPayload = [
                'KELUHAN_UTAMA' => trim((string) ($pengkajian['keluhanUtama'] ?? '')),
                'METODE_ANAMNESA' => $metodeAnamnesa,
                'KET_ANAMNESA' => $metodeAnamnesa === 'allo anamnesa'
                    ? trim((string) ($pengkajian['sumberAnamnesa'] ?? ''))
                    : '',
                'ALAT_BANTU' => in_array($alatBantuInput, ['tongkat', 'kursi roda'], true) ? $alatBantuInput : 'tidak',
                'CACAT_TUBUH' => in_array($cacatAdl, ['ada', 'ya'], true) ? 'ya' : 'tidak',
                'KET_CACAT_TUBUH' => in_array($cacatAdl, ['ada', 'ya'], true)
                    ? trim((string) ($pengkajian['cacatAdlKeterangan'] ?? ''))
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
                'JENIS_SKRINING_GIZI' => $jenisGizi,
                'SKOR_GIZI' => $skorGizi,
                'KESIMPULAN' => $kesimpulanGizi,
                'KONDISI_KHUSUS' => $kondisiKhususDb,
                'RUJUK_AHLI_GIZI' => $rujukAhliGizi,
                'ASS_PSIKOLOGIS' => strtolower(trim((string) ($psikologis['emosi'] ?? 'tenang'))),
                'MASALAH_PERILAKU' => $this->formatBooleanText(
                    $psikologis['masalahPerilaku'] ?? false,
                    'masalah perilaku ' . trim((string) ($psikologis['masalahPerilakuKeterangan'] ?? ''))
                ),
                'GANGGUAN_JIWA' => $this->formatBooleanText($psikologis['riwayatGangguanJiwa'] ?? false, 'ada'),
                'KELUARGA_GANGGUAN_JIWA' => $this->formatBooleanText($psikologis['riwayatKeluargaGangguanJiwa'] ?? false, 'ada'),
                'HUB_DENGAN_KELUARGA' => $this->formatBooleanText(
                    ! ($psikologis['hubunganKeluargaBaik'] ?? true),
                    'tidak baik',
                    'baik'
                ),
                'TEMPAT_TINGGAL' => match (strtolower(trim((string) ($psikologis['tempatTinggal'] ?? 'keluarga')))) {
                    'sendiri' => 'tinggal di rumah sendiri',
                    'lainnya' => trim('lainnya ' . (string) ($psikologis['tempatTinggalKeterangan'] ?? '')),
                    default => 'keluarga',
                },
                'STATUS_EKONOMI' => strtolower(trim((string) ($psikologis['statusEkonomi'] ?? 'baik'))),
                'BIMBINGAN' => ! empty($bimbingan) ? implode(', ', array_unique($bimbingan)) : 'tidak ada',
                'NILAI_KEYAKINAN' => $nilaiKeyakinan,
                'RIWAYAT_PENGOBATAN' => $this->formatBooleanText($psikologis['riwayatPengobatan'] ?? false, 'ada', 'tidak ada'),
                'OBAT_DIPAKAI' => trim((string) ($psikologis['obatDipakai'] ?? '')),
                'WAJIB_IBADAH' => ($spiritual['baligh'] ?? true) ? 'baligh' : 'belum baligh',
                'HALANGAN' => ($spiritual['halanganIbadah'] ?? false) ? 'halangan' : 'tidak halangan',
                'THOHAROH' => ($spiritual['thoharohBerwudhu'] ?? true) ? 'berwudhu' : 'tayamum',
                'SHOLAT' => strtolower(trim((string) ($spiritual['posisiSholat'] ?? 'berbaring'))),
                'DIAGNOSA_SPIRITUAL' => match (strtolower(trim((string) ($spiritual['diagnosisSpiritual'] ?? '')))) {
                    'perlu bimbingan', 'bimbingan' => 'perlu bimbingan',
                    'lainnya' => trim((string) ($spiritual['diagnosisSpiritualLainnya'] ?? '')),
                    default => 'bisa melakukan ibadah standar',
                },
                'TAMBAHAN_SPIRITUAL' => ! empty($tambahanSpiritual) ? implode('|', $tambahanSpiritual) . '|' : '',
                'TINDAKAN_KEP_MANDIRI' => trim((string) ($input['tindakanMandiri'] ?? '')),
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];
            $rjRow = DB::table('RS_ASS_RAWAT_JALAN')
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();
            if ($rjRow) {
                DB::table('RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($rjPayload);
            } else {
                $rjPayload['TRX_ID'] = $cleanMedisId;
                $rjPayload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('RS_ASS_RAWAT_JALAN')->insert($rjPayload);
            }

            $rjd1 = filter_var($jatuh['pegangPenopang'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            $rjd2 = filter_var($jatuh['berjalanTidakSeimbang'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            DB::table('RS_ASS_JATUH')->updateOrInsert(
                ['TRX_ID' => $cleanMedisId],
                [
                    'RJD1' => $rjd1,
                    'RJD2' => $rjd2,
                    'RJA1' => $humptyDumpty === '>=12' ? 1 : 0,
                    'HASIL' => $langkahPencegahan,
                ]
            );
            DB::table('RS_ASS_GIZI')->updateOrInsert(
                ['TRX_ID' => $cleanMedisId],
                array_merge($giziFields, [
                    'SKOR' => $skorGizi,
                    'KETERANGAN' => $keteranganGizi,
                    'RUJUK_AG' => $rujukAhliGizi,
                    'RESIKO_TINGGI' => (string) $resikoTinggi,
                ])
            );

            if ($alergi !== '') {
                DB::table('RS_PASIEN')
                    ->where('PASIEN_ID', $cleanPasienId)
                    ->update(['ALERGI' => $alergi]);
            }

            $hdInput = is_array($input['asesmenHd'] ?? null) ? $input['asesmenHd'] : [];
            $this->saveAssAwalHd($cleanMedisId, $hdInput, $cleanPasienId);
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        $this->forgetAsesmenCaches($cleanPasienId, $cleanMedisId);

        if ($alergi !== '') {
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
            $row = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->first();

            return $row ? (array) $row : null;
        }
    );
}

    public function getDetail(string $pasienId, string $medisId): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $cacheKey = "asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}";

        return Cache::store('file')->remember($cacheKey, 60, function () use ($cleanPasienId, $cleanMedisId) {
            $rj = $this->getRawatJalanRow($cleanMedisId);

            $gizi = DB::table(DB::raw('RS_ASS_GIZI WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['RESIKO_TINGGI as resiko_tinggi'])
                ->first();

            $diagnosaList = DB::table(DB::raw('RS_DATA_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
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
                    'penyakitId' => trim((string) ($row->PENYAKIT_ID ?? $row->penyakit_id ?? '')),
                    'diagnosa' => trim((string) ($row->DIAGNOSA ?? $row->diagnosa ?? '')),
                    'seqNo' => (int) ($row->SEQ_NO ?? $row->seq_no ?? 0),
                    'perawatId' => trim((string) ($row->PERAWAT_ID ?? $row->perawat_id ?? '')),
                    'namaPerawat' => trim((string) ($row->NAMA_PERAWAT ?? $row->nama_perawat ?? '')),
                    'dtDiagnosa' => (string) ($row->DT_DIAGNOSA ?? $row->dt_diagnosa ?? ''),
                ])
                ->values()
                ->all();

            $rekonsiliasiList = DB::table(DB::raw('RS_REKONSILIASI_OBAT_RAJAL WITH (NOLOCK)'))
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
                    'idObat' => (int) ($row->ID_OBAT ?? $row->id_obat ?? 0),
                    'namaObat' => trim((string) ($row->NAMA_OBAT ?? $row->nama_obat ?? '')),
                    'dosis' => trim((string) ($row->DOSIS ?? $row->dosis ?? '')),
                    'penggunaanTerakhir' => trim((string) ($row->PENGGUNAAN_TERAKHIR ?? $row->penggunaan_terakhir ?? '')),
                ])
                ->values()
                ->all();

           $resikoTinggiVal = trim((string) ($gizi->resiko_tinggi ?? '0'));
           $kondisiKhususVal = strtolower(trim((string) ($rj['KONDISI_KHUSUS'] ?? $rj['kondisi_khusus'] ?? '')));
$isResikoTinggi = $resikoTinggiVal === '1' || $kondisiKhususVal === 'kondisi khusus';
$riwayatObatVal = trim((string) ($rj['RIWAYAT_PENGOBATAN'] ?? $rj['riwayat_pengobatan'] ?? '0'));

return [
    'meta' => [
        'pasienId' => $cleanPasienId,
        'medisId' => $cleanMedisId,
    ],
    'tindakanKeperawatanMandiri' => trim((string) ($rj['TINDAKAN_KEP_MANDIRI'] ?? $rj['tindakan_kep_mandiri'] ?? '')),
    'resikoTinggi' => $isResikoTinggi,
    'kondisiKhusus' => $isResikoTinggi ? 'kondisi khusus' : 'bukan kondisi khusus',
    'riwayatPengobatan' => $riwayatObatVal === '1' || strtolower($riwayatObatVal) === 'ada',
    'obatDipakai' => trim((string) ($rj['OBAT_DIPAKAI'] ?? $rj['obat_dipakai'] ?? '')),
    'diagnosaList' => $diagnosaList,
    'rekonsiliasiList' => $rekonsiliasiList,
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
            $giziRow = DB::table(DB::raw('RS_ASS_GIZI WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($giziRow) {
                DB::table('RS_ASS_GIZI')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update(['RESIKO_TINGGI' => $resikoTinggiDb]);
            } else {
                DB::table('RS_ASS_GIZI')->insert([
                    'TRX_ID' => $cleanMedisId,
                    'RESIKO_TINGGI' => $resikoTinggiDb,
                ]);
            }

            $rjRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payloadRj = [
                'KONDISI_KHUSUS' => $kondisiKhususDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($payloadRj);
            } else {
                $payloadRj['TRX_ID'] = $cleanMedisId;
                $payloadRj['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('RS_ASS_RAWAT_JALAN')->insert($payloadRj);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
    }

    public function searchMasterObat(string $keyword = ''): array
    {
        $cleanKeyword = trim($keyword);

        $query = DB::table(DB::raw('RS_MASTER_ITEM WITH (NOLOCK)'))
            ->select([
                'ITEM_CODE as itemCode',
                'ITEM_NAME as itemName',
                'QTY_STOCK as qtyStock',
                'ITEM_PRICE as itemPrice',
            ])
            ->orderBy('ITEM_NAME')
            ->limit(50);

        if ($cleanKeyword !== '') {
            $query->where('ITEM_NAME', 'LIKE', "%{$cleanKeyword}%");
        }

        return $query->get()->all();
    }

    public function addRekonsiliasiObat(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $namaObat = trim((string) ($input['namaObat'] ?? ''));
        $dosis = trim((string) ($input['dosis'] ?? ''));
        $penggunaanTerakhir = trim((string) ($input['penggunaanTerakhir'] ?? ''));

        DB::transaction(function () use ($cleanMedisId, $namaObat, $dosis, $penggunaanTerakhir, $userId) {
            DB::table('RS_REKONSILIASI_OBAT_RAJAL')->insert([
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

    public function deleteRekonsiliasiObat(string $pasienId, string $medisId, int $idObat, string $userId = 'SYSTEM'): bool
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $deleted = DB::transaction(function () use ($cleanMedisId, $idObat, $userId) {
            $count = DB::table('RS_REKONSILIASI_OBAT_RAJAL')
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
        $items = DB::table(DB::raw('RS_REKONSILIASI_OBAT_RAJAL WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->orderBy('ID_OBAT')
            ->select([
                'NAMA_OBAT as namaObat',
                'DOSIS as dosis',
                'PENGGUNAAN_TERAKHIR as penggunaanTerakhir',
            ])
            ->get()
            ->all();

        $ringkasan = [];
        foreach ($items as $item) {
            $ringkasan[] = trim((string) ($item->namaObat ?? ''))
                . '|' . trim((string) ($item->dosis ?? ''))
                . '|' . trim((string) ($item->penggunaanTerakhir ?? ''));
        }

        $riwayatDb = ! empty($ringkasan) ? '1' : '0';
        $obatDipakaiDb = implode("\n", $ringkasan);

        $rjRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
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
            DB::table('RS_ASS_RAWAT_JALAN')
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->update($payload);
        } else {
            $payload['TRX_ID'] = $cleanMedisId;
            $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
            DB::table('RS_ASS_RAWAT_JALAN')->insert($payload);
        }
    }

    public function searchMasterDiagnosa(string $keyword = ''): array
    {
        $cleanKeyword = trim($keyword);

        $query = DB::table(DB::raw('RS_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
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
                'kodeDiagnosa' => trim((string) ($row->KODE_DIAGNOSA ?? $row->kode_diagnosa ?? '')),
                'idTemplate' => trim((string) ($row->ID_TEMPLATE ?? $row->id_template ?? '')),
            ])
            ->values()
            ->all();
    }

    public function saveTindakanMandiri(string $pasienId, string $medisId, string $tindakan, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        DB::transaction(function () use ($cleanMedisId, $tindakan, $userId) {
            $rjRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payload = [
                'TINDAKAN_KEP_MANDIRI' => trim($tindakan),
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($payload);
            } else {
                $payload['TRX_ID'] = $cleanMedisId;
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('RS_ASS_RAWAT_JALAN')->insert($payload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
    }

    public function addDiagnosa(string $pasienId, string $medisId, array $input): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $diagnosa = trim((string) ($input['diagnosa'] ?? ''));
        $penyakitId = trim((string) ($input['penyakitId'] ?? ''));
        $idTemplate = trim((string) ($input['idTemplate'] ?? $penyakitId));
        $perawatId = trim((string) ($input['perawatId'] ?? ''));
        $namaPerawat = trim((string) ($input['namaPerawat'] ?? ''));
        $userId = trim((string) ($input['userId'] ?? 'SYSTEM'));
        $isHd = filter_var($input['isHd'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $result = DB::transaction(function () use (
            $cleanMedisId,
            $diagnosa,
            $penyakitId,
            $perawatId,
            $namaPerawat,
            $userId
        ) {
            $duplicate = DB::table(DB::raw('RS_DATA_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(DIAGNOSA_ID)) = ?', [$cleanMedisId])
                ->where('DIAGNOSA', $diagnosa)
                ->exists();

            if ($duplicate) {
                return ['duplicate' => true, 'seqNo' => null];
            }

            $maxSeq = DB::table(DB::raw('RS_DATA_DIAGNOSA_KEPERAWATAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(DIAGNOSA_ID)) = ?', [$cleanMedisId])
                ->max('SEQ_NO');

            $nextSeq = ((int) ($maxSeq ?? 0)) + 1;

            DB::table('RS_DATA_DIAGNOSA_KEPERAWATAN')->insert([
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

            return ['duplicate' => false, 'seqNo' => $nextSeq];
        });

        if ($result['duplicate']) {
            return [
                'duplicate' => true,
                'seqNo' => null,
                'hdIntervensiSuggestions' => [],
            ];
        }

        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");

        $hdIntervensiSuggestions = [];
        if ($isHd && $idTemplate !== '') {
            $hdIntervensiSuggestions = $this->getHdIntervensiSuggestions($idTemplate);
        }

        return [
            'duplicate' => false,
            'seqNo' => $result['seqNo'],
            'hdIntervensiSuggestions' => $hdIntervensiSuggestions,
        ];
    }

    public function deleteDiagnosa(string $pasienId, string $medisId, int $seqNo): bool
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $deleted = DB::table('RS_DATA_DIAGNOSA_KEPERAWATAN')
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
        $param = DB::table(DB::raw('RS_PARAM WITH (NOLOCK)'))
            ->where('PARAM_CODE', 'Diagnosa_intervensi')
            ->value('PARAM_VALUE');

        if (! $param || stripos((string) $param, $idTemplate) === false) {
            return [];
        }

        return DB::table(DB::raw('RS_INTERVENSI_KEPERAWATAN WITH (NOLOCK)'))
            ->where('DIAGNOSA_TEMPLATE', 'LIKE', "%{$idTemplate}%")
            ->get()
            ->all();
    }
}