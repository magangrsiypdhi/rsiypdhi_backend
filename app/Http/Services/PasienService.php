<?php

namespace App\Http\Services;

use App\Models\RsPasienMedis;
use Illuminate\Support\Facades\Log;


$gpl = [
    'statusPeriksa' => 'belum',
    'page' => 1,
    'per_page' => 10
];

class PasienService
{

    private function _statusAntriMapping(string $status)
    {
        $statusAntriMapping = [
            'sudah' => 0,
            'belum_selesai' => 1,
            'sedang_diperiksa' => 2
        ];

        return $statusAntriMapping[$status];
    }

    public function getPasienList(array $gpl)
    {
        $pasiens = RsPasienMedis::query()
                    ->leftJoin('rs_pasien', function ($j) {
                        $j->on('rs_pasien_medis.pasien_id', '=', 'rs_pasien.pasien_id');
                    })
                    ->where('rs_pasien_medis.status_antri', $this->_statusAntriMapping($gpl['statusPeriksa']))
                    ->offset(($gpl['page'] - 1) * $gpl['per_page'])
                    ->limit($gpl['per_page'])
                    ->get();

        return $pasiens;
    }
}
