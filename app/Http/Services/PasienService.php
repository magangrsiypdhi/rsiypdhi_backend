<?php

namespace App\Http\Services;

class PasienService
{

    public function getPasienList(string $statusPeriksa)
    {
        // belum | sudah | mutasi | semua
        return $statusPeriksa;
    }
}
