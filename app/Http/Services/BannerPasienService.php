<?php

declare(strict_types=1);

namespace App\Http\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BannerPasienService
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function getBannerData(string $pasienId, string $medisId = ''): ?array
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $cacheKey = "banner_pasien:{$cleanId}:{$cleanMedisId}";

        return Cache::store('file')->remember($cacheKey, 60, function () use ($cleanId, $cleanMedisId) {
            $columns = [
                'PASIEN_ID as pasien_id',
                'NO_RM as no_rm',
                'NAME as name',
                'ADDRESS as address',
                'GENDER as gender',
                'TGL_LAHIR as tgl_lahir',
                'UMUR as umur',
                'AGAMA_ID as agama_id',
                'ASURANSI_ID as asuransi_id',
                'ASURANSI_POLIS as asuransi_polis',
                'ALERGI as alergi',
                'BERAT as berat',
                'TINGGI as tinggi',
            ];

            $pasien = $this->findPasien($cleanId, $columns);

            if (! $pasien) {
                return null;
            }

            $medis = $this->findMedis((string) $pasien->pasien_id, $cleanMedisId);

            return $this->formatPayload($pasien, $medis);
        });
    }

    public function isMedisDateToday(string $pasienId, string $medisId): bool
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        if ($cleanPasienId === '' || $cleanMedisId === '') {
            return false;
        }

        $datetimeMedis = DB::table('rs.RS_PASIEN_MEDIS')
            ->where('PASIEN_ID', $cleanPasienId)
            ->where('MEDIS_ID', $cleanMedisId)
            ->value('DATETIME_MEDIS');

        if ($datetimeMedis === null) {
            return false;
        }

        return Carbon::parse($datetimeMedis, self::LOCAL_TIMEZONE)->toDateString()
            === Carbon::now(self::LOCAL_TIMEZONE)->toDateString();
    }

    private function findPasien(string $cleanId, array $columns): ?object
    {
        $isNumericId = ctype_digit($cleanId);
        $pasien = null;

        if ($isNumericId && strlen($cleanId) >= 10) {
            $pasien = DB::table(DB::raw('rs.RS_PASIEN WITH (NOLOCK)'))
                ->where('PASIEN_ID', $cleanId)
                ->select($columns)
                ->first();
        }

        if (! $pasien) {
            $pasien = DB::table(DB::raw('rs.RS_PASIEN WITH (NOLOCK)'))
                ->where('NO_RM', $cleanId)
                ->select($columns)
                ->first();
        }

        if (! $pasien && ! ($isNumericId && strlen($cleanId) >= 10)) {
            $pasien = DB::table(DB::raw('rs.RS_PASIEN WITH (NOLOCK)'))
                ->where('PASIEN_ID', $cleanId)
                ->select($columns)
                ->first();
        }

        return $pasien;
    }

    private function findMedis(string $pasienId, string $medisId): ?object
    {
        $medisQuery = DB::table(DB::raw('rs.RS_PASIEN_MEDIS as m WITH (NOLOCK)'))
            ->leftJoin(
                DB::raw('rs.RS_SEP as s WITH (NOLOCK)'),
                's.TRX_ID',
                '=',
                'm.MEDIS_ID'
            )
            ->leftJoin(
                DB::raw('rs.RS_POLIKLINIK as p WITH (NOLOCK)'),
                'p.POLI_ID',
                '=',
                'm.POLI_ID'
            )
            ->leftJoin(
                DB::raw('rs.RS_DOKTER as d WITH (NOLOCK)'),
                'd.DR_ID',
                '=',
                'm.DR_ID'
            )
            ->where('m.PASIEN_ID', $pasienId)
            ->select([
                'm.MEDIS_ID as medis_id',
                'm.POLI_ID as poli_id',
                'p.NAME as name_poli',
                'm.DR_ID as dr_id',
                'd.NAME as name_dokter',
                'm.DATETIME_MEDIS as datetime_medis',
                's.NO_SEP as no_sep',
            ]);

        if ($medisId !== '') {
            return $medisQuery->where('m.MEDIS_ID', $medisId)->first();
        }

        return $medisQuery
            ->orderByDesc('m.DATETIME_MEDIS')
            ->orderByDesc('m.MEDIS_ID')
            ->first();
    }

    private function formatPayload(object $pasien, ?object $medis): array
    {
        $noSep = trim((string) ($medis->no_sep ?? ''));
        $poliIdRaw = strtoupper(trim((string) ($medis->poli_id ?? '')));
        $poliNameRaw = strtoupper(trim((string) ($medis->name_poli ?? '')));
        $isHd = in_array($poliIdRaw, ['HEMODIALIS', 'HEMODIALISIS', 'HEMODIALISA', 'HD'], true)
            || str_contains($poliIdRaw, 'HEMODIAL')
            || str_contains($poliNameRaw, 'HEMODIAL')
            || $poliNameRaw === 'HD';

        $genderCode = trim((string) ($pasien->gender ?? ''));
        $genderText = match ($genderCode) {
            '1' => 'Laki-laki',
            '2' => 'Perempuan',
            default => '-',
        };

        $agamaCode = strtoupper(trim((string) ($pasien->agama_id ?? '')));
        $agamaText = match ($agamaCode) {
            'AG00' => 'Non-Islam',
            'AG01' => 'Islam',
            default => $agamaCode !== '' ? $agamaCode : '-',
        };

        $tglLahirFormatted = $pasien->tgl_lahir
            ? Carbon::parse($pasien->tgl_lahir)->format('d M Y')
            : '-';

        $umurDb = trim((string) ($pasien->umur ?? ''));
        $ageYears = null;

        if ($pasien->tgl_lahir) {
            $ageYears = Carbon::parse($pasien->tgl_lahir)->age;
            $umurText = $umurDb !== ''
                ? (is_numeric($umurDb) ? "{$umurDb} th" : $umurDb)
                : "{$ageYears} th";
        } elseif ($umurDb !== '') {
            $umurText = is_numeric($umurDb) ? "{$umurDb} th" : $umurDb;
            if (is_numeric($umurDb)) {
                $ageYears = (int) $umurDb;
            }
        } else {
            $umurText = '0 th';
        }

        $jenisGizi = ($ageYears !== null && $ageYears >= 17) ? 'dewasa' : 'anak';
        $jenisRisikoJatuh = $isHd
            ? 'hd'
            : (($ageYears !== null && $ageYears <= 18) ? 'anak' : 'dewasa');

        $asuransiCode = strtoupper(trim((string) ($pasien->asuransi_id ?? '')));
        $insuranceText = in_array($asuransiCode, ['BPJS', '0001'], true)
            ? 'BPJS'
            : ($asuransiCode !== '' ? $asuransiCode : 'UMUM');

        $alergiRaw = trim((string) ($pasien->alergi ?? ''));
        $allergies = $alergiRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $alergiRaw))))
            : [];

        $visitDate = $medis && $medis->datetime_medis
            ? Carbon::parse($medis->datetime_medis)->format('d M Y')
            : '-';

        return [
            'patient' => [
                'pasien_id' => (string) $pasien->pasien_id,
                'name' => (string) ($pasien->name ?? 'Tanpa Nama'),
                'rm_number' => (string) ($pasien->no_rm ?? ''),
                'address' => (string) ($pasien->address ?? ''),
                'religion' => $agamaText,
                'weight_kg' => is_numeric($pasien->berat) ? (float) $pasien->berat : 0,
                'height_cm' => is_numeric($pasien->tinggi) ? (float) $pasien->tinggi : 0,
                'insurance' => $insuranceText,
                'birth_date' => $tglLahirFormatted,
                'age' => $umurText,
                'age_years' => $ageYears,
                'gender' => $genderText,
                'allergies' => $allergies,
                'avatar_url' => '',
                'occupation' => 'Web Developer',
                'card_no' => (string) ($pasien->asuransi_polis ?? ''),
                'status' => 'Aktif',
            ],
            'visit' => [
                'type' => 'Rawat Jalan',
                'category' => 'Umum',
                'unit' => trim((string) ($medis->name_poli ?? '')) ?: 'Poliklinik',
                'poli_id' => (string) ($medis->poli_id ?? ''),
                'poli_name' => trim((string) ($medis->name_poli ?? '')),
                'dr_id' => (string) ($medis->dr_id ?? ''),
                'transaction_no' => (string) ($medis->medis_id ?? ''),
                'no_sep' => $noSep !== '' ? $noSep : '-',
                'date' => $visitDate,
                'doctor' => trim((string) ($medis->name_dokter ?? '')) ?: (string) ($medis->dr_id ?? '-'),
                'is_hd' => $isHd,
                'jenis_gizi' => $jenisGizi,
                'jenis_risiko_jatuh' => $jenisRisikoJatuh,
            ],
        ];
    }
}
