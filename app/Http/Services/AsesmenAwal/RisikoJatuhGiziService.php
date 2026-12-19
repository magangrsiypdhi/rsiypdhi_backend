<?php

namespace App\Http\Services\AsesmenAwal;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RisikoJatuhGiziService
{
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

        $rj = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'NYERI', 'METODE_NYERI', 'NILAI_NYERI', 'KET_NYERI',
                'KEB_EDUKASI', 'KET_KEB_EDUKASI',
                'JENIS_RESIKO_JATUH', 'NILAI_RESIKO_JATUH', 'KET_RESIKO_JATUH', 'TINDAKAN_RESIKO_JATUH',
                'JENIS_SKRINING_GIZI', 'SKOR_GIZI', 'KESIMPULAN', 'KONDISI_KHUSUS', 'RUJUK_AHLI_GIZI',
            ])
            ->first();

        $kondisiKhusus = $this->toBool($gizi->resiko_tinggi ?? null)
            || strtolower(trim((string) ($rj->KONDISI_KHUSUS ?? ''))) === 'kondisi khusus';

        return [
            'meta' => [
                'medisId' => $cleanMedisId,
                'pasienId' => $cleanPasienId,
            ],
            'risikoJatuh' => [
                'pegangPenopang' => $this->toBool($jatuh->RJD1 ?? null),
                'berjalanTidakSeimbang' => $this->toBool($jatuh->RJD2 ?? null),
                'humptyDumptyScore' => trim((string) ($jatuh->RJA1 ?? '')),
                'hasil' => trim((string) ($jatuh->hasil_jatuh ?? '')),
                'jenis' => trim((string) ($rj->JENIS_RESIKO_JATUH ?? '')),
                'nilai' => trim((string) ($rj->NILAI_RESIKO_JATUH ?? '')),
                'keterangan' => trim((string) ($rj->KET_RESIKO_JATUH ?? '')),
                'tindakan' => trim((string) ($rj->TINDAKAN_RESIKO_JATUH ?? '')),
            ],
            'skriningGizi' => [
                'terlihatKurus' => $this->toBool($gizi->GD1 ?? null),
                'pakaianLonggar' => $this->toBool($gizi->GD2 ?? null),
                'kehilanganBb' => $this->toBool($gizi->GD3 ?? null),
                'penurunanAsupan' => $this->toBool($gizi->GD4 ?? null),
                'lemahLelah' => $this->toBool($gizi->GD5 ?? null),
                'penyakitPerubahanMakan' => $this->toBool($gizi->GD6 ?? null),
                'anakTampakKurus' => $this->toBool($gizi->GA1 ?? null),
                'anakPenurunanBeratBadan' => $this->toBool($gizi->GA2 ?? null),
                'anakDiareMuntah' => $this->toBool($gizi->GA3 ?? null),
                'anakKondisiBerisikoMalnutrisi' => $this->toBool($gizi->GA4 ?? null),
                'jenis' => trim((string) ($rj->JENIS_SKRINING_GIZI ?? '')),
                'skor' => is_numeric($gizi->skor_gizi ?? null) ? (int) $gizi->skor_gizi : 0,
                'keterangan' => trim((string) ($gizi->ket_gizi ?? '')),
                'kesimpulan' => trim((string) ($rj->KESIMPULAN ?? '')),
                'rujukAhliGizi' => $this->toBool($gizi->rujuk_ag ?? null),
                'kondisiKhusus' => $kondisiKhusus,
            ],
            'nyeri' => [
                'nyeri' => trim((string) ($rj->NYERI ?? 'tidak')),
                'metode' => trim((string) ($rj->METODE_NYERI ?? '')),
                'nilai' => trim((string) ($rj->NILAI_NYERI ?? '')),
                'keterangan' => trim((string) ($rj->KET_NYERI ?? '')),
            ],
            'kebutuhanEdukasi' => [
                'ada' => trim((string) ($rj->KEB_EDUKASI ?? 'tidak')),
                'keterangan' => trim((string) ($rj->KET_KEB_EDUKASI ?? '')),
            ],
            'hemodialisis' => null,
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
        $skorGizi = is_numeric($giziInput['skor'] ?? null)
            ? (int) $giziInput['skor']
            : ($jenisGizi === 'dewasa' ? ($gd1 + $gd2 + $gd3 + $gd4 + $gd5 + $gd6) : ($ga1 + $ga2 + $ga3 + $ga4));

        $keteranganGizi = trim((string) ($giziInput['keterangan'] ?? ''));
        $kesimpulanGizi = trim((string) ($giziInput['kesimpulan'] ?? ''));
        $rujukAg = $toBit($giziInput['rujukAhliGizi'] ?? false);

        if ($jenisGizi === 'dewasa') {
            $totalDewasa = $gd1 + $gd2 + $gd3 + $gd4 + $gd5 + $gd6;
            if ($totalDewasa < 3) {
                $keteranganGizi = 'Pasien tidak berisiko malnutrisi';
                $kesimpulanGizi = 'Pasien tidak beresiko malnutrisi, tidak dirujuk ahli gizi untuk dilanjutkan asesmen gizi';
                $rujukAg = 0;
            } else {
                $keteranganGizi = 'Pasien beresiko malnutrisi';
                $kesimpulanGizi = 'Pasien bersisiko malnutrisi, rujuk ahli gizi untuk dilanjutkan assesmen gizi';
                $rujukAg = 1;
            }
        }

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
            $toBit,
            $gd1, $gd2, $gd3, $gd4, $gd5, $gd6,
            $ga1, $ga2, $ga3, $ga4,
            $jenisGizi, $skorGizi, $keteranganGizi, $kesimpulanGizi, $rujukAg, $resikoTinggiDb, $kondisiKhususDb, $rja1
        ) {
            // DB::table('RS_ASS_JATUH')->updateOrInsert(
            //     ['TRX_ID' => $cleanMedisId],
            //     [
            //         'RJD1' => $toBit($jatuhInput['pegangPenopang'] ?? false),
            //         'RJD2' => $toBit($jatuhInput['berjalanTidakSeimbang'] ?? false),
            //         'RJA1' => $rja1,
            //         'HASIL' => trim((string) ($jatuhInput['hasil'] ?? '')),
            //     ]
            // );

            // DB::table('RS_ASS_GIZI')->updateOrInsert(
            //     ['TRX_ID' => $cleanMedisId],
            //     [
            //         'GD1' => $gd1,
            //         'GD2' => $gd2,
            //         'GD3' => $gd3,
            //         'GD4' => $gd4,
            //         'GD5' => $gd5,
            //         'GD6' => $gd6,
            //         'GA1' => $ga1,
            //         'GA2' => $ga2,
            //         'GA3' => $ga3,
            //         'GA4' => $ga4,
            //         'SKOR' => $skorGizi,
            //         'KETERANGAN' => $keteranganGizi,
            //         'RUJUK_AG' => $rujukAg,
            //         'RESIKO_TINGGI' => $resikoTinggiDb,
            //     ]
            // );

            $existsRj = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->exists();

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
                'JENIS_SKRINING_GIZI' => $jenisGizi,
                'SKOR_GIZI' => $skorGizi,
                'KESIMPULAN' => $kesimpulanGizi,
                'KONDISI_KHUSUS' => $kondisiKhususDb,
                'RUJUK_AHLI_GIZI' => $rujukAg,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if (! $existsRj) {
                $rjPayload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
            }

            // DB::table('RS_ASS_RAWAT_JALAN')->updateOrInsert(
            //     ['TRX_ID' => $cleanMedisId],
            //     $rjPayload
            // );
        });

        Cache::store('file')->forget("asesmen_keperawatan:{$cleanPasienId}:{$cleanMedisId}");
    }

    private function toBool(mixed $value): bool
    {
        return in_array(strtoupper(trim((string) $value)), ['1', 'Y', 'YA', 'TRUE'], true);
    }
}