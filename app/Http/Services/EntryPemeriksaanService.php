<?php

declare(strict_types=1);

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EntryPemeriksaanService
{
    public function __construct() {}

    public function getAnamnesa(string $trxId, string $pasienId): array
    {
        if (trim($trxId) === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        if (trim($pasienId) === '') {
            throw new InvalidArgumentException('PASIEN_ID tidak boleh kosong.');
        }

        $periksa = DB::table('dbo.RS_PERIKSA')
            ->select([
                'TRX_ID',
                'SUBYEKTIF',
                'KELUHAN_UTAMA',
                'RPS',
                'RPD',
                'RPK',
                'INFORMASI_LAIN',
                'OBYEKTIF',
                'PF_KEPALA',
                'PF_LEHER',
                'PF_THORAX',
                'PF_COR',
                'PF_PULMO',
                'PF_ABDOMEN',
                'PF_EKSTREMIS',
                'PF_STATUS_LOKALIS',
                'PF_PEM_LAIN',
                'PF_STATUS_MENTAL',
            ])
            ->where('TRX_ID', $trxId)
            ->first();

        if ($periksa !== null) {
            $kepalaRaw = (string) ($periksa->pf_kepala ?? $periksa->PF_KEPALA ?? '');
            $leherRaw = (string) ($periksa->pf_leher ?? $periksa->PF_LEHER ?? '');
            $thoraxRaw = (string) ($periksa->pf_thorax ?? $periksa->PF_THORAX ?? '');
            $corRaw = (string) ($periksa->pf_cor ?? $periksa->PF_COR ?? '');
            $pulmoRaw = (string) ($periksa->pf_pulmo ?? $periksa->PF_PULMO ?? '');
            $abdomenRaw = (string) ($periksa->pf_abdomen ?? $periksa->PF_ABDOMEN ?? '');
            $ekstremitasRaw = (string) ($periksa->pf_ekstremis ?? $periksa->PF_EKSTREMIS ?? '');
            $statusLokalisRaw = (string) ($periksa->pf_status_lokalis ?? $periksa->PF_STATUS_LOKALIS ?? '');
            $pemeriksaanLainRaw = (string) ($periksa->pf_pem_lain ?? $periksa->PF_PEM_LAIN ?? '');
            $statusMentalRaw = (string) ($periksa->pf_status_mental ?? $periksa->PF_STATUS_MENTAL ?? '');

            return [
                'source' => 'periksa',
                'trx_id' => $periksa->trx_id ?? $periksa->TRX_ID ?? $trxId,
                'keluhan_utama' => trim(explode(': ', (string) ($periksa->keluhan_utama ?? $periksa->KELUHAN_UTAMA ?? ''), 2)[1] ?? (string) ($periksa->keluhan_utama ?? $periksa->KELUHAN_UTAMA ?? '')),
                'rps' => trim(explode(': ', (string) ($periksa->rps ?? $periksa->RPS ?? ''), 2)[1] ?? (string) ($periksa->rps ?? $periksa->RPS ?? '')),
                'rpd' => trim(explode(': ', (string) ($periksa->rpd ?? $periksa->RPD ?? ''), 2)[1] ?? (string) ($periksa->rpd ?? $periksa->RPD ?? '')),
                'rpk' => trim(explode(': ', (string) ($periksa->rpk ?? $periksa->RPK ?? ''), 2)[1] ?? (string) ($periksa->rpk ?? $periksa->RPK ?? '')),
                'informasi_lain' => trim(explode(': ', (string) ($periksa->informasi_lain ?? $periksa->INFORMASI_LAIN ?? ''), 2)[1] ?? (string) ($periksa->informasi_lain ?? $periksa->INFORMASI_LAIN ?? '')),
                'kepala' => trim(explode(': ', $kepalaRaw, 2)[1] ?? $kepalaRaw),
                'leher' => trim(explode(': ', $leherRaw, 2)[1] ?? $leherRaw),
                'thorax' => trim(explode(': ', $thoraxRaw, 2)[1] ?? $thoraxRaw),
                'cor' => trim(explode(': ', $corRaw, 2)[1] ?? $corRaw),
                'pulmo' => trim(explode(': ', $pulmoRaw, 2)[1] ?? $pulmoRaw),
                'abdomen' => trim(explode(': ', $abdomenRaw, 2)[1] ?? $abdomenRaw),
                'ekstremitas' => trim(explode(': ', $ekstremitasRaw, 2)[1] ?? $ekstremitasRaw),
                'status_lokalis' => trim(explode(': ', $statusLokalisRaw, 2)[1] ?? $statusLokalisRaw),
                'pemeriksaan_lain' => trim(explode(': ', $pemeriksaanLainRaw, 2)[1] ?? $pemeriksaanLainRaw),
                'status_mental' => trim(explode(': ', $statusMentalRaw, 2)[1] ?? $statusMentalRaw),
            ];
        }

        $triase = DB::table('dbo.RS_TRIASE')
            ->select('KELUHAN_UTAMA')
            ->where('MEDIS_ID', $trxId)
            ->first();

        $riwayat = DB::table('dbo.RS_PASIEN_MEDIS as A')
            ->leftJoin('dbo.RS_PERIKSA as E', 'A.MEDIS_ID', '=', 'E.TRX_ID')
            ->select([
                'A.MEDIS_ID as trx_id',
                'E.RPD',
                'E.RPK',
                'A.DATETIME_MEDIS as datetime_medis',
            ])
            ->where('A.PASIEN_ID', $pasienId)
            ->where('A.STATUS_BAYAR', 1)
            ->whereRaw('YEAR(A.DATETIME_MEDIS) > (YEAR(GETDATE()) - 5)')
            ->orderByDesc('A.DATETIME_MEDIS')
            ->first();

        $keluhanTriase = (string) ($triase->keluhan_utama ?? $triase->KELUHAN_UTAMA ?? '');
        $rpdRaw = (string) ($riwayat->rpd ?? $riwayat->RPD ?? '');
        $rpkRaw = (string) ($riwayat->rpk ?? $riwayat->RPK ?? '');

        return [
            'source' => 'prefill',
            'trx_id' => $trxId,
            'keluhan_utama' => trim($keluhanTriase),
            'rps' => '',
            'rpd' => trim(explode(': ', $rpdRaw, 2)[1] ?? $rpdRaw),
            'rpk' => trim(explode(': ', $rpkRaw, 2)[1] ?? $rpkRaw),
            'informasi_lain' => '',
            'kepala' => '',
            'leher' => '',
            'thorax' => '',
            'cor' => '',
            'pulmo' => '',
            'abdomen' => '',
            'ekstremitas' => '',
            'status_lokalis' => '',
            'pemeriksaan_lain' => '',
            'status_mental' => '',
        ];
    }

    public function saveAnamnesa(
        string $trxId,
        string $drId,
        array $payload
    ): array {
        if (trim($trxId) === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $rawKeluhan = str_replace(':', '=', trim((string) ($payload['keluhan_utama'] ?? '')));
        $keluhanUtama = $rawKeluhan === ''
            ? "Keluhan Utama: - \r\n"
            : (str_contains($rawKeluhan, "\n") ? "Keluhan Utama: {$rawKeluhan}" : "Keluhan Utama: {$rawKeluhan}\r\n");

        $rawRps = str_replace(':', '=', trim((string) ($payload['rps'] ?? '')));
        $rps = $rawRps === ''
            ? "Riwayat Penyakit Sekarang:  \r\n"
            : (str_contains($rawRps, "\n") ? "Riwayat Penyakit Sekarang: {$rawRps}" : "Riwayat Penyakit Sekarang: {$rawRps}\r\n");

        $rawRpd = str_replace(':', '=', trim((string) ($payload['rpd'] ?? '')));
        $rpd = $rawRpd === ''
            ? "Riwayat Penyakit Dahulu: Disangkal \r\n"
            : (str_contains($rawRpd, "\n") ? "Riwayat Penyakit Dahulu: {$rawRpd}" : "Riwayat Penyakit Dahulu: {$rawRpd}\r\n");

        $rawRpk = str_replace(':', '=', trim((string) ($payload['rpk'] ?? '')));
        $rpk = $rawRpk === ''
            ? "Riwayat Penyakit Keluarga: Disangkal \r\n"
            : (str_contains($rawRpk, "\n") ? "Riwayat Penyakit Keluarga: {$rawRpk}" : "Riwayat Penyakit Keluarga: {$rawRpk}\r\n");

        $rawInfo = str_replace(':', '=', trim((string) ($payload['informasi_lain'] ?? '')));
        $informasiLain = $rawInfo === ''
            ? "Informasi Lain: Disangkal \r\n"
            : (str_contains($rawInfo, "\n") ? "Informasi Lain: {$rawInfo}" : "Informasi Lain: {$rawInfo}\r\n");

        $rawKepala = str_replace(':', '=', trim((string) ($payload['kepala'] ?? '')));
        $kepala = $rawKepala === ''
            ? "Kepala: CA(-/-) SI(-/-)\r\n"
            : (str_contains($rawKepala, "\n") ? "Kepala: {$rawKepala}" : "Kepala: {$rawKepala}\r\n");

        $rawLeher = str_replace(':', '=', trim((string) ($payload['leher'] ?? '')));
        $leher = $rawLeher === ''
            ? "Leher: Lnn ttb. JVP tidak meningkat\r\n"
            : (str_contains($rawLeher, "\n") ? "Leher: {$rawLeher}" : "Leher: {$rawLeher}\r\n");

        $rawThorax = str_replace(':', '=', trim((string) ($payload['thorax'] ?? '')));
        $thorax = $rawThorax === ''
            ? "Thorax: Simetris (+), Jejas (-)\r\n"
            : (str_contains($rawThorax, "\n") ? "Thorax: {$rawThorax}" : "Thorax: {$rawThorax}\r\n");

        $rawCor = str_replace(':', '=', trim((string) ($payload['cor'] ?? '')));
        $cor = $rawCor === ''
            ? "Cor: s1s2 Reg, Bising (-)\r\n"
            : (str_contains($rawCor, "\n") ? "Cor: {$rawCor}" : "Cor: {$rawCor}\r\n");

        $rawPulmo = str_replace(':', '=', trim((string) ($payload['pulmo'] ?? '')));
        $pulmo = $rawPulmo === ''
            ? "Pulmo: SDV (+/+) Rh(-/-) Whz(-/-)\r\n"
            : (str_contains($rawPulmo, "\n") ? "Pulmo: {$rawPulmo}" : "Pulmo: {$rawPulmo}\r\n");

        $rawAbdomen = str_replace(':', '=', trim((string) ($payload['abdomen'] ?? '')));
        $abdomen = $rawAbdomen === ''
            ? "Abdomen: supel (+) BU (+) N, NT (-), Hepar dan splin tidak teraba, Jejas (-), Ascites (-)\r\n"
            : (str_contains($rawAbdomen, "\n") ? "Abdomen: {$rawAbdomen}" : "Abdomen: {$rawAbdomen}\r\n");

        $rawEkstremitas = str_replace(':', '=', trim((string) ($payload['ekstremitas'] ?? '')));
        $ekstremitas = $rawEkstremitas === ''
            ? "Ekstremitas: akral hangat (+) nadi kuat (+) CRT<2\r\n"
            : (str_contains($rawEkstremitas, "\n") ? "Ekstremitas: {$rawEkstremitas}" : "Ekstremitas: {$rawEkstremitas}\r\n");

        $rawStatusLokalis = str_replace(':', '=', trim((string) ($payload['status_lokalis'] ?? '')));
        $statusLokalis = $rawStatusLokalis === ''
            ? "Status Lokalis: - \r\n"
            : (str_contains($rawStatusLokalis, "\n") ? "Status Lokalis: {$rawStatusLokalis}" : "Status Lokalis: {$rawStatusLokalis}\r\n");

        $rawPemLain = str_replace(':', '=', trim((string) ($payload['pemeriksaan_lain'] ?? '')));
        $pemeriksaanLain = $rawPemLain === ''
            ? "Pemeriksaan Lain: - \r\n"
            : (str_contains($rawPemLain, "\n") ? "Pemeriksaan Lain: {$rawPemLain}" : "Pemeriksaan Lain: {$rawPemLain}\r\n");

        $rawStatusMental = str_replace(':', '=', trim((string) ($payload['status_mental'] ?? '')));
        $statusMental = $rawStatusMental === ''
            ? "Status Mental: - \r\n"
            : (str_contains($rawStatusMental, "\n") ? "Status Mental: {$rawStatusMental}" : "Status Mental: {$rawStatusMental}\r\n");

        $subyektif = $keluhanUtama . $rps . $rpd . $rpk . $informasiLain;
        $obyektif = $kepala . $leher . $thorax . $cor . $pulmo . $abdomen . $ekstremitas . $statusLokalis . $pemeriksaanLain . $statusMental;

        $data = [
            'KELUHAN_UTAMA' => $keluhanUtama,
            'RPS' => $rps,
            'RPD' => $rpd,
            'RPK' => $rpk,
            'INFORMASI_LAIN' => $informasiLain,
            'SUBYEKTIF' => $subyektif,
            'PF_KEPALA' => $kepala,
            'PF_LEHER' => $leher,
            'PF_THORAX' => $thorax,
            'PF_COR' => $cor,
            'PF_PULMO' => $pulmo,
            'PF_ABDOMEN' => $abdomen,
            'PF_EKSTREMIS' => $ekstremitas,
            'PF_STATUS_LOKALIS' => $statusLokalis,
            'PF_PEM_LAIN' => $pemeriksaanLain,
            'PF_STATUS_MENTAL' => $statusMental,
            'OBYEKTIF' => $obyektif,
            'DT_PERIKSA' => now()->format('Y-m-d H:i:s'),
            'DR_ID' => $drId,
        ];

        $exists = DB::table('dbo.RS_PERIKSA')
            ->where('TRX_ID', $trxId)
            ->exists();

        if ($exists) {
            DB::table('dbo.RS_PERIKSA')
                ->where('TRX_ID', $trxId)
                ->update($data);

            $action = 'updated';
        } else {
            DB::table('dbo.RS_PERIKSA')->insert([
                'TRX_ID' => $trxId,
                'SEQ' => 1,
                ...$data,
            ]);

            $action = 'inserted';
        }

        return [
            'action' => $action,
            'trx_id' => $trxId,
            'keluhan_utama' => trim(explode(': ', $keluhanUtama, 2)[1] ?? $keluhanUtama),
            'rps' => trim(explode(': ', $rps, 2)[1] ?? $rps),
            'rpd' => trim(explode(': ', $rpd, 2)[1] ?? $rpd),
            'rpk' => trim(explode(': ', $rpk, 2)[1] ?? $rpk),
            'informasi_lain' => trim(explode(': ', $informasiLain, 2)[1] ?? $informasiLain),
            'kepala' => trim(explode(': ', $kepala, 2)[1] ?? $kepala),
            'leher' => trim(explode(': ', $leher, 2)[1] ?? $leher),
            'thorax' => trim(explode(': ', $thorax, 2)[1] ?? $thorax),
            'cor' => trim(explode(': ', $cor, 2)[1] ?? $cor),
            'pulmo' => trim(explode(': ', $pulmo, 2)[1] ?? $pulmo),
            'abdomen' => trim(explode(': ', $abdomen, 2)[1] ?? $abdomen),
            'ekstremitas' => trim(explode(': ', $ekstremitas, 2)[1] ?? $ekstremitas),
            'status_lokalis' => trim(explode(': ', $statusLokalis, 2)[1] ?? $statusLokalis),
            'pemeriksaan_lain' => trim(explode(': ', $pemeriksaanLain, 2)[1] ?? $pemeriksaanLain),
            'status_mental' => trim(explode(': ', $statusMental, 2)[1] ?? $statusMental),
        ];
    }
}
