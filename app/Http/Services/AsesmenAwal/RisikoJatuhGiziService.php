<?php

namespace App\Http\Services\AsesmenAwal;

use App\Http\Services\BannerPasienService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RisikoJatuhGiziService
{
    public function __construct(
        private BannerPasienService $bannerPasienService
    ) {}

    public function getDetail(string $pasienId, string $medisId): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $gizi = DB::table(DB::raw('RS_ASS_GIZI WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'GD1', 'GD2', 'GD3', 'GD4', 'GD5', 'GD6',
                'GA1', 'GA2', 'GA3', 'GA4',
                'SKOR as skor_gizi',
                'KETERANGAN as ket_gizi',
                'RUJUK_AG as rujuk_ag',
                'RESIKO_TINGGI as resiko_tinggi',
            ])
            ->first();

        $jatuh = DB::table(DB::raw('RS_ASS_JATUH WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'RJD1', 'RJD2', 'RJA1',
                'HASIL as hasil_jatuh',
            ])
            ->first();

        $rj = Cache::store('file')->remember(
            "rs_ass_rawat_jalan:{$cleanMedisId}",
            60,
            function () use ($cleanMedisId): ?array {
                $result = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->first();

                return $result ? (array) $result : null;
            }
        );

        $banner = $this->bannerPasienService->getBannerData($cleanPasienId, $cleanMedisId);
        $isHd = (bool) ($banner['visit']['isHd'] ?? false);

        $hdRow = $isHd
            ? DB::table('RS_ASS_RAWAT_JALAN_HD')
                ->whereRaw('LTRIM(RTRIM(MEDIS_ID)) = ?', [$cleanMedisId])
                ->select([
                    'RIWAYAT_JATUH as riwayat_jatuh',
                    'DIAGNOSA_SEKUNDER as diagnosa_sekunder',
                    'ALAT_BANTU as alat_bantu',
                    'TERAPI_HEPARIN_LOCK as terapi_heparin_lock',
                    'CARA_JALAN as cara_jalan',
                    'STATUS_MENTAL as status_mental',
                    'SKOR_RESIKO_JATUH as skor_resiko_jatuh',
                    'HASIL_RESIKO_JATUH as hasil_resiko_jatuh',
                    'PERUBAHAN_BB as perubahan_bb',
                    'JUMLAH_BB_TURUN as jumlah_bb_turun',
                    'INTAKE_MAKANAN as intake_makanan',
                    'SKOR_NUTRISI as skor_nutrisi',
                    'HASIL_PENGKAJIAN_NUTRISI as hasil_pengkajian_nutrisi',
                ])
                ->first()
            : null;

        $hdAssessment = $hdRow ? [
            'perubahanBb' => $this->toBool($hdRow->perubahan_bb ?? null) ? 'Ya' : 'Tidak',
            'jumlahPenurunanBb' => match (trim((string) ($hdRow->jumlah_bb_turun ?? ''))) {
                '> 5 - 10 kg' => '5-10',
                '10 - 15 kg' => '10-15',
                '> 15 kg' => '>15',
                default => '0.5-5',
            },
            'intakeKurang' => $this->toBool($hdRow->intake_makanan ?? null) ? 'Ya' : 'Tidak',
            'riwayatJatuh' => $this->toBool($hdRow->riwayat_jatuh ?? null) ? 'Ya' : 'Tidak',
            'diagnosisSekunder' => $this->toBool($hdRow->diagnosa_sekunder ?? null) ? 'Ya' : 'Tidak',
            'alatBantuJalan' => match (strtolower(trim((string) ($hdRow->alat_bantu ?? '')))) {
                'penopang, tongkat' => 'penopang',
                'furnitur' => 'furnitur',
                default => 'normal',
            },
            'terapiHeparin' => $this->toBool($hdRow->terapi_heparin_lock ?? null) ? 'Ya' : 'Tidak',
            'caraBerjalan' => match (strtolower(trim((string) ($hdRow->cara_jalan ?? '')))) {
                'lemah' => 'lemah',
                'terganggu' => 'terganggu',
                default => 'normal',
            },
            'statusMental' => strtolower(trim((string) ($hdRow->status_mental ?? ''))) === 'lupa keterbatasan'
                ? 'lupa'
                : 'sesuai',
            'skorNutrisi' => (int) ($hdRow->skor_nutrisi ?? 0),
            'statusNutrisi' => trim((string) ($hdRow->hasil_pengkajian_nutrisi ?? '')),
            'skorRisikoJatuh' => (int) ($hdRow->skor_resiko_jatuh ?? 0),
            'kategoriRisikoJatuh' => trim((string) ($hdRow->hasil_resiko_jatuh ?? 'Tidak Berisiko')),
            'intervensiInput' => '',
            'daftarIntervensi' => [],
        ] : null;

        $kondisiKhusus = $this->toBool($gizi->resiko_tinggi ?? null)
            || strtolower(trim((string) ($rj['KONDISI_KHUSUS'] ?? $rj['kondisi_khusus'] ?? ''))) === 'kondisi khusus';

        return [
            'meta' => [
                'medisId' => $cleanMedisId,
                'pasienId' => $cleanPasienId,
            ],
           'risikoJatuh' => [
    'pegangPenopang' => $this->toBool($jatuh->RJD1 ?? $jatuh->rjd1 ?? null),
    'berjalanTidakSeimbang' => $this->toBool($jatuh->RJD2 ?? $jatuh->rjd2 ?? null),
    'humptyDumptyScore' => trim((string) ($jatuh->RJA1 ?? $jatuh->rja1 ?? '')),
    'hasil' => trim((string) ($jatuh->hasil_jatuh ?? '')),
    'jenis' => trim((string) ($rj['JENIS_RESIKO_JATUH'] ?? $rj['jenis_resiko_jatuh'] ?? '')),
    'nilai' => trim((string) ($rj['NILAI_RESIKO_JATUH'] ?? $rj['nilai_resiko_jatuh'] ?? '')),
    'keterangan' => trim((string) ($rj['KET_RESIKO_JATUH'] ?? $rj['ket_resiko_jatuh'] ?? '')),
    'tindakan' => trim((string) ($rj['TINDAKAN_RESIKO_JATUH'] ?? $rj['tindakan_resiko_jatuh'] ?? '')),
],
'skriningGizi' => [
    'terlihatKurus' => $this->toBool($gizi->GD1 ?? $gizi->gd1 ?? null),
    'pakaianLonggar' => $this->toBool($gizi->GD2 ?? $gizi->gd2 ?? null),
    'kehilanganBb' => $this->toBool($gizi->GD3 ?? $gizi->gd3 ?? null),
    'penurunanAsupan' => $this->toBool($gizi->GD4 ?? $gizi->gd4 ?? null),
    'lemahLelah' => $this->toBool($gizi->GD5 ?? $gizi->gd5 ?? null),
    'penyakitPerubahanMakan' => $this->toBool($gizi->GD6 ?? $gizi->gd6 ?? null),
    'anakTampakKurus' => $this->toBool($gizi->GA1 ?? $gizi->ga1 ?? null),
    'anakPenurunanBeratBadan' => $this->toBool($gizi->GA2 ?? $gizi->ga2 ?? null),
    'anakDiareMuntah' => $this->toBool($gizi->GA3 ?? $gizi->ga3 ?? null),
    'anakKondisiBerisikoMalnutrisi' => $this->toBool($gizi->GA4 ?? $gizi->ga4 ?? null),
    'jenis' => trim((string) ($rj['JENIS_SKRINING_GIZI'] ?? $rj['jenis_skrining_gizi'] ?? '')),
    'skor' => is_numeric($gizi->skor_gizi ?? null) ? (int) $gizi->skor_gizi : 0,
    'keterangan' => trim((string) ($gizi->ket_gizi ?? '')),
    'kesimpulan' => trim((string) ($rj['KESIMPULAN'] ?? $rj['kesimpulan'] ?? '')),
    'rujukAhliGizi' => $this->toBool($gizi->rujuk_ag ?? null),
    'kondisiKhusus' => $kondisiKhusus,
],
            'nyeri' => [
                'nyeri' => trim((string) ($rj['NYERI'] ?? 'tidak')),
                'metode' => trim((string) ($rj['METODE_NYERI'] ?? '')),
                'nilai' => trim((string) ($rj['NILAI_NYERI'] ?? '')),
                'keterangan' => trim((string) ($rj['KET_NYERI'] ?? '')),
            ],
            'kebutuhanEdukasi' => [
                'ada' => trim((string) ($rj['KEB_EDUKASI'] ?? 'tidak')),
                'keterangan' => trim((string) ($rj['KET_KEB_EDUKASI'] ?? '')),
            ],
            'hemodialisis' => $hdAssessment,
        ];
    }

    public function save(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
{
    $cleanPasienId = trim($pasienId);
    $cleanMedisId = trim($medisId);
    $toBit = fn (mixed $v): int => filter_var($v, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

    $jatuhInput = $input['risikoJatuh'] ?? [];
    $giziInput = $input['skriningGizi'] ?? [];
    $nyeriInput = $input['nyeri'] ?? [];
    $edukasiInput = $input['kebutuhanEdukasi'] ?? [];
    $hdInput = $input['hemodialisis'] ?? null;

    $gd1 = $toBit($giziInput['terlihatKurus'] ?? false);
    $gd2 = $toBit($giziInput['pakaianLonggar'] ?? false);
    $gd3 = $toBit($giziInput['kehilanganBb'] ?? false);
    $gd4 = $toBit($giziInput['penurunanAsupan'] ?? false);
    $gd5 = $toBit($giziInput['lemahLelah'] ?? false);
    $gd6 = $toBit($giziInput['penyakitPerubahanMakan'] ?? false);

    $ga1 = $toBit($giziInput['anakTampakKurus'] ?? false);
    $ga2 = $toBit($giziInput['anakPenurunanBeratBadan'] ?? false);
    $ga3 = $toBit($giziInput['anakDiareMuntah'] ?? false);
    $ga4 = $toBit($giziInput['anakKondisiBerisikoMalnutrisi'] ?? false);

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
            $rujukAg = $toBit($giziInput['rujukAhliGizi'] ?? false);
        } else {
            $keteranganGizi = '';
            $kesimpulanGizi = 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
            $rujukAg = 0;
        }
    } else {
        $jenisGiziDb = 'dewasa';
        $skorGizi = $gd1 + $gd2 + $gd3 + $gd4 + $gd5 + $gd6;

        if ($skorGizi < 3) {
            $keteranganGizi = 'Pasien tidak berisiko malnutrisi';
            $kesimpulanGizi = 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
            $rujukAg = 0;
        } else {
            $keteranganGizi = 'Pasien beresiko malnutrisi';
            $kesimpulanGizi = 'Pasien bersisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan assesmen gizi';
            $rujukAg = 1;
        }
    }

    $rujukAhliGiziDb = $rujukAg === 1 ? 'rujuk ahli gizi' : 'tidak perlu rujuk ahli gizi';
    $isKondisiKhusus = filter_var($giziInput['kondisiKhusus'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $resikoTinggiDb = $isKondisiKhusus ? '1' : '0';
    $kondisiKhususDb = $isKondisiKhusus ? 'kondisi khusus' : 'bukan kondisi khusus';

    $rja1 = $toBit($jatuhInput['humptyDumptyScore'] ?? false);
    if (is_numeric($jatuhInput['humptyDumptyScore'] ?? null) && (int) $jatuhInput['humptyDumptyScore'] >= 12) {
        $rja1 = 1;
    }

    DB::transaction(function () use (
        $cleanMedisId,
        $userId,
        $jatuhInput,
        $nyeriInput,
        $edukasiInput,
        $hdInput,
        $toBit,
        $gd1, $gd2, $gd3, $gd4, $gd5, $gd6,
        $ga1, $ga2, $ga3, $ga4,
        $jenisGiziDb, $skorGizi, $keteranganGizi, $kesimpulanGizi,
        $rujukAg, $rujukAhliGiziDb, $resikoTinggiDb, $kondisiKhususDb, $rja1
    ) {
        $jatuhPayload = [
            'RJD1' => (string) $toBit($jatuhInput['pegangPenopang'] ?? false),
            'RJD2' => (string) $toBit($jatuhInput['berjalanTidakSeimbang'] ?? false),
            'RJA1' => (string) $rja1,
            'HASIL' => trim((string) ($jatuhInput['hasil'] ?? '')),
        ];

        $jatuhRow = DB::table(DB::raw('RS_ASS_JATUH WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select(['TRX_ID'])
            ->first();

        if ($jatuhRow) {
            DB::table('RS_ASS_JATUH')
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->update($jatuhPayload);
        } else {
            $jatuhPayload['TRX_ID'] = $cleanMedisId;
            DB::table('RS_ASS_JATUH')->insert($jatuhPayload);
        }

        $giziPayload = [
            'GD1' => (string) $gd1,
            'GD2' => (string) $gd2,
            'GD3' => (string) $gd3,
            'GD4' => (string) $gd4,
            'GD5' => (string) $gd5,
            'GD6' => (string) $gd6,
            'GA1' => (string) $ga1,
            'GA2' => (string) $ga2,
            'GA3' => (string) $ga3,
            'GA4' => (string) $ga4,
            'SKOR' => (string) $skorGizi,
            'KETERANGAN' => $keteranganGizi,
            'RUJUK_AG' => (string) $rujukAg,
            'RESIKO_TINGGI' => $resikoTinggiDb,
        ];

        $giziRow = DB::table(DB::raw('RS_ASS_GIZI WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select(['TRX_ID'])
            ->first();

        if ($giziRow) {
            DB::table('RS_ASS_GIZI')
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->update($giziPayload);
        } else {
            $giziPayload['TRX_ID'] = $cleanMedisId;
            DB::table('RS_ASS_GIZI')->insert($giziPayload);
        }

        $rjRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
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
            'SKOR_GIZI' => (string) $skorGizi,
            'KESIMPULAN' => $kesimpulanGizi,
            'KONDISI_KHUSUS' => $kondisiKhususDb,
            'RUJUK_AHLI_GIZI' => $rujukAhliGiziDb,
            'MODIBY' => $userId,
            'MODIDATE' => DB::raw('GETDATE()'),
        ];

        if ($rjRow) {
            DB::table('RS_ASS_RAWAT_JALAN')
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->update($rjPayload);
        } else {
            $rjPayload['TRX_ID'] = $cleanMedisId;
            $rjPayload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
            DB::table('RS_ASS_RAWAT_JALAN')->insert($rjPayload);
        }

        if (is_array($hdInput)) {
            $skorJatuhHd = (int) ($hdInput['skorRisikoJatuh'] ?? 0);
            $hasilJatuhHd = $skorJatuhHd > 44
                ? 'Risiko Tinggi'
                : ($skorJatuhHd > 24 ? 'Risiko Rendah' : 'Tidak Berisiko');

            $skorNutrisiHd = (int) ($hdInput['skorNutrisi'] ?? 0);
            $hasilNutrisiHd = $skorNutrisiHd >= 4
                ? 'Perlu konsultasi dengan ahli gizi'
                : 'Tidak perlu konsultasi dengan ahli gizi';

            $hdPayload = [
                'RIWAYAT_JATUH' => $this->toBool($hdInput['riwayatJatuh'] ?? false) ? '1' : '0',
                'DIAGNOSA_SEKUNDER' => $this->toBool($hdInput['diagnosisSekunder'] ?? false) ? '1' : '0',
                'ALAT_BANTU' => match ($hdInput['alatBantuJalan'] ?? 'normal') {
                    'penopang' => 'Penopang, tongkat',
                    'furnitur' => 'Furnitur',
                    default => 'Normal',
                },
                'TERAPI_HEPARIN_LOCK' => $this->toBool($hdInput['terapiHeparin'] ?? false) ? '1' : '0',
                'CARA_JALAN' => match ($hdInput['caraBerjalan'] ?? 'normal') {
                    'lemah' => 'Lemah',
                    'terganggu' => 'Terganggu',
                    default => 'Normal/bedrest/imobilitas',
                },
                'STATUS_MENTAL' => ($hdInput['statusMental'] ?? 'sesuai') === 'lupa'
                    ? 'Lupa keterbatasan'
                    : 'Orientasi Sesuai Kemampuan',
                'SKOR_RESIKO_JATUH' => (string) $skorJatuhHd,
                'HASIL_RESIKO_JATUH' => $hasilJatuhHd,
                'PERUBAHAN_BB' => $this->toBool($hdInput['perubahanBb'] ?? false) ? '1' : '0',
                'JUMLAH_BB_TURUN' => match ($hdInput['jumlahPenurunanBb'] ?? '') {
                    '5-10' => '> 5 - 10 kg',
                    '10-15' => '10 - 15 kg',
                    '>15' => '> 15 kg',
                    '0.5-5' => '0,5-5 kg',
                    default => '',
                },
                'INTAKE_MAKANAN' => $this->toBool($hdInput['intakeKurang'] ?? false) ? '1' : '0',
                'SKOR_NUTRISI' => (string) $skorNutrisiHd,
                'HASIL_PENGKAJIAN_NUTRISI' => $hasilNutrisiHd,
            ];

            $hdRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN_HD WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(MEDIS_ID)) = ?', [$cleanMedisId])
                ->select(['MEDIS_ID'])
                ->first();

            if ($hdRow) {
                DB::table('RS_ASS_RAWAT_JALAN_HD')
                    ->whereRaw('LTRIM(RTRIM(MEDIS_ID)) = ?', [$cleanMedisId])
                    ->update($hdPayload);
            } else {
                $hdPayload['MEDIS_ID'] = $cleanMedisId;
                DB::table('RS_ASS_RAWAT_JALAN_HD')->insert($hdPayload);
            }
        }
    });

    Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
    Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
}

    private function toBool(mixed $value): bool
    {
        return in_array(strtoupper(trim((string) $value)), ['1', 'Y', 'YA', 'TRUE'], true);
    }
}