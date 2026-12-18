<?php

declare(strict_types=1);

namespace App\Http\Helpers;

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
}
