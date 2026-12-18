<?php

declare(strict_types=1);

namespace App\Http\Helpers;

use Illuminate\Support\Facades\DB;

class EntryPemeriksaanHelper
{
    public function __construct() {}

    public function formatAnamnesaField(
        array $payload,
        string $key,
        string $label,
        string $default
    ): string 
    {
        $value = str_replace(':', '=', trim((string) ($payload[$key] ?? '')));

        if ($value === '') {
            $value = $default;
        }

        $formatted = "{$label}: {$value}";

        return str_contains($value, "\n")
            ? $formatted
            : "{$formatted}\r\n";
    }

    public function formatRiwayatAnamnesa(object $periksa): array
    {
        $fields = [
            'keluhan_utama' => 'keluhan_utama',
            'rps' => 'rps',
            'rpd' => 'rpd',
            'rpk' => 'rpk',
            'informasi_lain' => 'informasi_lain',
            'kepala' => 'pf_kepala',
            'leher' => 'pf_leher',
            'thorax' => 'pf_thorax',
            'cor' => 'pf_cor',
            'pulmo' => 'pf_pulmo',
            'abdomen' => 'pf_abdomen',
            'ekstremitas' => 'pf_ekstremis',
            'status_lokalis' => 'pf_status_lokalis',
            'pemeriksaan_lain' => 'pf_pem_lain',
            'status_mental' => 'pf_status_mental',
        ];

        $result = [
            'source' => 'periksa',
            'trx_id' => $periksa->trx_id,
        ];

        foreach ($fields as $key => $column) {
            $raw = (string) ($periksa->{$column} ?? '');

            $result[$key] = trim(
                explode(': ', $raw, 2)[1] ?? $raw
            );
        }

        return $result;
    }

    public function formatRiwayatVitalSign(object $vitalSign): array
    {
        $fields = [
            'tensi' => 'tensi',
            'suhu' => 'suhu',
            'nadi' => 'nadi',
            'resp' => 'resp',
            'ku' => 'ku',
            'bb' => 'bb',
            'tb' => 'tb',
            'lk' => 'lk',
            'kesadaran' => 'kesadaran',
            'saturasi' => 'saturasi',
        ];

        $result = [
            'source' => 'periksa',
            'trx_id' => (string) ($vitalSign->trx_id ?? ''),
        ];

        foreach ($fields as $key => $column) {
            $result[$key] = trim((string) ($vitalSign->{$column} ?? ''));
        }

        $nyeriPeriksa = trim((string) ($vitalSign->nyeri_periksa ?? ''));
        $nilaiNyeri = trim((string) ($vitalSign->nilai_nyeri ?? ''));

        $result['nyeri'] = $nyeriPeriksa !== ''
            ? $nyeriPeriksa
            : $nilaiNyeri;

        return $result;
    }

    public function resolveTemplateSasaranMedis(string $drId, string $namaMasalah): string
    {
        if ($drId !== '') {
            $template = DB::table('dbo.RS_TEMPLATE_SASARAN_DOKTER')
                ->select('TEMPLATE')
                ->where('DR_ID', $drId)
                ->whereRaw('LTRIM(RTRIM(MASALAH)) = ?', [trim($namaMasalah)])
                ->orderByDesc('ID')
                ->first();

            $text = trim((string) ($template->template ?? $template->TEMPLATE ?? ''));
            if ($text !== '') {
                return $text;
            }
        }

        return 'Gejala dan keluhan ' . $namaMasalah . ' membaik.';
    }

    public function syncRingkasanMasalahMedis(string $trxId): void
    {
        $rows = DB::table('dbo.RS_PERMASALAHAN_MEDIS_PASIEN')
            ->select(['NAMA_MASALAH', 'SASARAN'])
            ->where('MEDIS_ID', $trxId)
            ->orderBy('ID')
            ->get();

        $masalahLines = [];
        $sasaranLines = [];

        foreach ($rows as $row) {
            $nama = trim((string) ($row->nama_masalah ?? $row->NAMA_MASALAH ?? ''));
            $sasaran = trim((string) ($row->sasaran ?? $row->SASARAN ?? ''));

            if ($nama !== '') {
                $masalahLines[] = "\t° " . $nama;
            }
            if ($sasaran !== '') {
                $sasaranLines[] = $sasaran;
            }
        }

        $summaryData = [
            'MASALAH_MEDIS' => implode("\r\n", $masalahLines),
            'TOLAK_UKUR' => implode("\r\n", $sasaranLines),
        ];

        $exists = DB::table('dbo.RS_PERIKSA')
            ->where('TRX_ID', $trxId)
            ->exists();

        if ($exists) {
            DB::table('dbo.RS_PERIKSA')
                ->where('TRX_ID', $trxId)
                ->update($summaryData);
        }
    }

    public function mapJenisDiagnosaToPs(?string $jenis, mixed $ps): int
    {
        if ($jenis !== null && trim($jenis) !== '') {
            return match (strtolower(trim($jenis))) {
                'primer', 'p', '1' => 1,
                'banding', 'dd', 'd', '2' => 2,
                default => 0,
            };
        }

        return in_array((int) $ps, [0, 1, 2], true) ? (int) $ps : 0;
    }
}
