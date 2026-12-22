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

    public function mockSearchProcedureMaster(string $query): array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return [];
        }

        $mockData = [
            [
                'kode_icd9' => '89.03',
                'nama'      => 'Interview and evaluation, described as brief',
                'note'      => 'Konsultasi / evaluasi singkat',
            ],
            [
                'kode_icd9' => '89.7',
                'nama'      => 'General physical examination',
                'note'      => 'Pemeriksaan fisik umum',
            ],
            [
                'kode_icd9' => '93.11',
                'nama'      => 'Prophylactic inoculations against certain viral diseases',
                'note'      => 'Vaksinasi / imunisasi',
            ],
            [
                'kode_icd9' => '93.54',
                'nama'      => 'Application of splint',
                'note'      => 'Pasang bidai / spalk',
            ],
            [
                'kode_icd9' => '96.59',
                'nama'      => 'Other irrigation of wound',
                'note'      => 'Perawatan / irigasi luka',
            ],
            [
                'kode_icd9' => '99.21',
                'nama'      => 'Injection of antibiotic',
                'note'      => 'Injeksi antibiotik',
            ],
            [
                'kode_icd9' => '99.29',
                'nama'      => 'Injection or infusion of other therapeutic or prophylactic substance',
                'note'      => 'Injeksi / infus terapi lain',
            ],
            [
                'kode_icd9' => '89.52',
                'nama'      => 'Electrocardiogram',
                'note'      => 'EKG',
            ],
        ];

        return array_values(array_slice(array_filter($mockData, function (array $item) use ($q): bool {
            return str_contains(mb_strtolower($item['kode_icd9']), $q)
                || str_contains(mb_strtolower($item['nama']), $q)
                || str_contains(mb_strtolower($item['note']), $q);
        }), 0, 100));
    }

    public function mockSearchMasalahMedis(string $keyword): array
    {
        $keyword = mb_strtolower(trim($keyword));
        $master = [
            [
                'id' => 1,
                'nama_masalah' => 'Nyeri akut',
                'sasaran_terapi' => 'Skala nyeri menurun dan keluhan membaik.',
            ],
            [
                'id' => 2,
                'nama_masalah' => 'Hipertensi tidak terkontrol',
                'sasaran_terapi' => 'Tekanan darah turun dan gejala pusing berkurang.',
            ],
            [
                'id' => 3,
                'nama_masalah' => 'Diabetes melitus tipe 2',
                'sasaran_terapi' => 'Kadar gula darah terkontrol sesuai target.',
            ],
            [
                'id' => 4,
                'nama_masalah' => 'Gangguan tidur',
                'sasaran_terapi' => 'Pola tidur membaik dan kelelahan berkurang.',
            ],
            [
                'id' => 5,
                'nama_masalah' => 'Infeksi saluran napas atas',
                'sasaran_terapi' => 'Demam turun, batuk/pilek berkurang.',
            ],
            [
                'id' => 6,
                'nama_masalah' => 'Gangguan mobilitas fisik',
                'sasaran_terapi' => 'Kemampuan gerak dan fungsi aktivitas meningkat.',
            ],
        ];

        if ($keyword !== '') {
            $master = array_values(array_filter(
                $master,
                static fn (array $item): bool => str_contains(mb_strtolower($item['nama_masalah']), $keyword)
                    || str_contains(mb_strtolower($item['sasaran_terapi']), $keyword)
            ));
        }

        return [
            'data' => array_slice($master, 0, 25),
        ];
    }

    public function mockSearchDiagnosaMaster(string $query): array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return [];
        }

        $mockData = [
            [
                'kode_icd10' => 'J06.9',
                'nama'       => 'Acute upper respiratory infection, unspecified',
                'note'       => 'ISPA',
            ],
            [
                'kode_icd10' => 'K29.5',
                'nama'       => 'Chronic gastritis, unspecified',
                'note'       => 'Gastritis kronis',
            ],
            [
                'kode_icd10' => 'I10',
                'nama'       => 'Essential (primary) hypertension',
                'note'       => 'Hipertensi esensial',
            ],
            [
                'kode_icd10' => 'E11.9',
                'nama'       => 'Type 2 diabetes mellitus without complications',
                'note'       => 'DM tipe 2',
            ],
            [
                'kode_icd10' => 'A09',
                'nama'       => 'Infectious gastroenteritis and colitis, unspecified',
                'note'       => 'Diare / GEA',
            ],
            [
                'kode_icd10' => 'R51',
                'nama'       => 'Headache',
                'note'       => 'Nyeri kepala',
            ],
            [
                'kode_icd10' => 'M54.5',
                'nama'       => 'Low back pain',
                'note'       => 'Nyeri punggung bawah',
            ],
            [
                'kode_icd10' => 'J45.9',
                'nama'       => 'Asthma, unspecified',
                'note'       => 'Asma',
            ],
        ];

        return array_values(array_slice(array_filter($mockData, function (array $item) use ($q): bool {
            return str_contains(mb_strtolower($item['kode_icd10']), $q)
                || str_contains(mb_strtolower($item['nama']), $q)
                || str_contains(mb_strtolower($item['note']), $q);
        }), 0, 25));
    }
}
