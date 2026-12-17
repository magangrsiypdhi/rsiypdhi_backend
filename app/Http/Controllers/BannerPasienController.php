<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BannerPasienController
{
    public function show(Request $request, string $pasienId)
    {
        $cleanId = trim($pasienId);
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? ''));
        $cacheKey = "banner_pasien:{$cleanId}:{$medisId}";

        $payload = Cache::store('file')->remember($cacheKey, 60, function () use ($cleanId, $medisId) {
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

            $pasien = null;
            $isNumericId = ctype_digit($cleanId);

            if ($isNumericId && strlen($cleanId) >= 10) {
                $pasien = DB::table(DB::raw('RS_PASIEN WITH (NOLOCK)'))
                    ->where('PASIEN_ID', $cleanId)
                    ->select($columns)
                    ->first();
            }

            if (! $pasien) {
                $pasien = DB::table(DB::raw('RS_PASIEN WITH (NOLOCK)'))
                    ->where('NO_RM', (string) $cleanId)
                    ->select($columns)
                    ->first();
            }

            if (! $pasien && ! ($isNumericId && strlen($cleanId) >= 10)) {
                $pasien = DB::table(DB::raw('RS_PASIEN WITH (NOLOCK)'))
                    ->where('PASIEN_ID', $cleanId)
                    ->select($columns)
                    ->first();
            }

            if (! $pasien) {
                return null;
            }

            // Ambil NO_SEP dari RS_SEP (TRX_ID = MEDIS_ID)
            $medisQuery = DB::table(DB::raw('RS_PASIEN_MEDIS as m WITH (NOLOCK)'))
                ->leftJoin(
                    DB::raw('RS_SEP as s WITH (NOLOCK)'),
                    DB::raw('CAST(s.TRX_ID AS VARCHAR(50))'),
                    '=',
                    DB::raw('CAST(m.MEDIS_ID AS VARCHAR(50))')
                )
                ->select([
                    'm.MEDIS_ID as medis_id',
                    's.NO_SEP as no_sep',
                ]);

            if ($medisId !== '') {
                $medis = $medisQuery->where('m.MEDIS_ID', $medisId)->first();
            } else {
                $medis = $medisQuery
                    ->where('m.PASIEN_ID', $pasien->pasien_id)
                    ->orderBy('m.MEDIS_ID', 'desc')
                    ->first();
            }

            $noSep = trim((string) ($medis->no_sep ?? ''));

            $genderCode = trim((string) ($pasien->gender ?? ''));
            $genderText = match ($genderCode) {
                '1'     => 'Laki-laki',
                '2'     => 'Perempuan',
                default => '-',
            };

            $agamaCode = strtoupper(trim((string) ($pasien->agama_id ?? '')));
            $agamaText = match ($agamaCode) {
                'AG00'  => 'Non-Islam',
                'AG01'  => 'Islam',
                default => $agamaCode !== '' ? $agamaCode : '-',
            };

            $tglLahirFormatted = $pasien->tgl_lahir
                ? Carbon::parse($pasien->tgl_lahir)->format('d M Y')
                : '-';

            $umurDb = trim((string) ($pasien->umur ?? ''));
            if ($umurDb !== '') {
                $umurText = is_numeric($umurDb) ? "{$umurDb} th" : $umurDb;
            } elseif ($pasien->tgl_lahir) {
                $umurText = Carbon::parse($pasien->tgl_lahir)->age . ' th';
            } else {
                $umurText = '0 th';
            }

            $asuransiCode = strtoupper(trim((string) ($pasien->asuransi_id ?? '')));
            $insuranceText = in_array($asuransiCode, ['BPJS', '0001'])
                ? 'BPJS'
                : ($asuransiCode !== '' ? $asuransiCode : 'UMUM');

            $alergiRaw = trim((string) ($pasien->alergi ?? ''));
            $allergies = $alergiRaw !== ''
                ? array_values(array_filter(array_map('trim', explode(',', $alergiRaw))))
                : [];

            return [
                'patient' => [
                    'pasienId'   => (string) $pasien->pasien_id,
                    'name'       => (string) ($pasien->name ?? 'Tanpa Nama'),
                    'rmNumber'   => (string) ($pasien->no_rm ?? ''),
                    'address'    => (string) ($pasien->address ?? ''),
                    'religion'   => $agamaText,
                    'weightKg'   => is_numeric($pasien->berat) ? (float) $pasien->berat : 0,
                    'heightCm'   => is_numeric($pasien->tinggi) ? (float) $pasien->tinggi : 0,
                    'insurance'  => $insuranceText,
                    'birthDate'  => $tglLahirFormatted,
                    'age'        => $umurText,
                    'gender'     => $genderText,
                    'allergies'  => $allergies,
                    'avatarUrl'  => '',
                    'occupation' => 'Web Developer',
                    'cardNo'     => (string) ($pasien->asuransi_polis ?? ''),
                    'status'     => 'Aktif',
                ],
                'visit' => [
                    'type'          => 'Rawat Jalan',
                    'category'      => 'Umum',
                    'unit'          => 'Poliklinik',
                    'transactionNo' => (string) ($medis->medis_id ?? 'TRX-261201-004'),
                    'noSep'         => $noSep !== '' ? $noSep : '-',
                    'date'          => '1 Des 2026',
                    'doctor'        => 'dr. Andi Wijaya, Sp.PD',
                ],
            ];
        });

        if (! $payload) {
            return response()->json([
                'ok'      => false,
                'message' => 'Data pasien tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }
}