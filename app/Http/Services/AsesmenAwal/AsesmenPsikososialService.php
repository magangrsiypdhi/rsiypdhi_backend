<?php

namespace App\Http\Services\AsesmenAwal;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsesmenPsikososialService
{
    public function getDetail(string $pasienId, string$medisId): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $row = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
            ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
            ->select([
                'ASS_PSIKOLOGIS as ass_psikologis',
                'MASALAH_PERILAKU as masalah_perilaku',
                'GANGGUAN_JIWA as gangguan_jiwa',
                'KELUARGA_GANGGUAN_JIWA as keluarga_gangguan_jiwa',
                'HUB_DENGAN_KELUARGA as hub_dengan_keluarga',
                'TEMPAT_TINGGAL as tempat_tinggal',
                'STATUS_EKONOMI as status_ekonomi',
                'BIMBINGAN as bimbingan',
                'NILAI_KEYAKINAN as nilai_keyakinan',
                'RIWAYAT_PENGOBATAN as riwayat_pengobatan',
                'OBAT_DIPAKAI as obat_dipakai',
            ])
            ->first();

        $masalahPerilakuRaw = trim((string) ($row->masalah_perilaku ?? ''));
        $hasMasalahPerilaku = $masalahPerilakuRaw !== '' && strcasecmp($masalahPerilakuRaw, 'tidak ada') !== 0;
        $masalahPerilakuKet =$hasMasalahPerilaku
            ? trim((string) preg_replace('/^masalah perilaku\s*/i', '', $masalahPerilakuRaw))
            : '';

        $tempatTinggalRaw = trim((string) ($row->tempat_tinggal ?? ''));
        $tempatTinggalJenis = 'keluarga';$tempatTinggalKet = '';

        if (stripos($tempatTinggalRaw, 'tinggal di rumah sendiri') === 0 || strcasecmp($tempatTinggalRaw, 'sendiri') === 0) {$tempatTinggalJenis = 'sendiri';
        } elseif (stripos($tempatTinggalRaw, 'lainnya') === 0) {$tempatTinggalJenis = 'lainnya';
            $tempatTinggalKet = trim((string) preg_replace('/^lainnya\s*/i', '',$tempatTinggalRaw));
        } elseif (strcasecmp($tempatTinggalRaw, 'keluarga') === 0) {$tempatTinggalJenis = 'keluarga';
        }

        // Parsing BIMBINGAN (Check8: Motivasi Kesembuhan, Check9: Bimbingan Ibadah)
        $bimbinganRaw = trim((string) ($row->bimbingan ?? ''));
        $bimbinganLower = strtolower($bimbinganRaw);
        $bimbinganSpiritual =$bimbinganRaw === ''
            ? true
            : (str_contains($bimbinganLower, 'motivasi') || str_contains($bimbinganLower, 'spiritual'));
        $bimbinganIbadah =$bimbinganRaw === ''
            ? true
            : str_contains($bimbinganLower, 'ibadah');

        // Parsing NILAI_KEYAKINAN (Check7, Text17)
       $nilaiKeyakinanRaw = trim((string) ($row->nilai_keyakinan ?? ''));
    $hasNilaiKeyakinan = $nilaiKeyakinanRaw !== ''
    && strcasecmp($nilaiKeyakinanRaw, 'tidak') !== 0
    && strcasecmp($nilaiKeyakinanRaw, 'tidak ada') !== 0;
    $nilaiKeyakinanKet = $hasNilaiKeyakinan
    ? trim((string) preg_replace('/^(ya|ada)\s*[:,-]?\s*/i', '', $nilaiKeyakinanRaw))
    : '';

        // Parsing RIWAYAT_PENGOBATAN (Check15) & OBAT_DIPAKAI (Text1)
        $riwayatPengobatanRaw = trim((string) ($row->riwayat_pengobatan ?? ''));
        $hasRiwayatPengobatan = in_array(strtolower($riwayatPengobatanRaw), ['ada', 'ya', '1', 'true'], true);
        $obatDipakai = trim((string) ($row->obat_dipakai ?? ''));

        return [
            'meta' => [
                'pasienId' => $cleanPasienId,
                'medisId' => $cleanMedisId,
            ],
            'assPsikologis' => strtolower(trim((string) ($row->ass_psikologis ?? 'tenang'))) ?: 'tenang',
            'masalahPerilaku' => $hasMasalahPerilaku,
            'masalahPerilakuKeterangan' => $masalahPerilakuKet,
            'gangguanJiwa' => strtolower(trim((string) ($row->gangguan_jiwa ?? 'tidak ada'))) === 'ada',
            'keluargaGangguanJiwa' => strtolower(trim((string) ($row->keluarga_gangguan_jiwa ?? 'tidak ada'))) === 'ada',
            'hubDenganKeluarga' => strtolower(trim((string) ($row->hub_dengan_keluarga ?? 'baik'))) ?: 'baik',
            'tempatTinggal' => $tempatTinggalJenis,
            'tempatTinggalKeterangan' => $tempatTinggalKet,
            'statusEkonomi' => strtolower(trim((string) ($row->status_ekonomi ?? 'baik'))) ?: 'baik',
            'bimbinganSpiritual' => $bimbinganSpiritual,
            'bimbinganIbadah' => $bimbinganIbadah,
            'nilaiKeyakinan' => $hasNilaiKeyakinan,
            'nilaiKeyakinanKeterangan' => $nilaiKeyakinanKet,
            'riwayatPengobatan' => $hasRiwayatPengobatan,
            'obatDipakai' => $obatDipakai,
            'raw' => [
                'ASS_PSIKOLOGIS' => trim((string) ($row->ass_psikologis ?? '')),
                'MASALAH_PERILAKU' => $masalahPerilakuRaw,
                'GANGGUAN_JIWA' => trim((string) ($row->gangguan_jiwa ?? '')),
                'KELUARGA_GANGGUAN_JIWA' => trim((string) ($row->keluarga_gangguan_jiwa ?? '')),
                'HUB_DENGAN_KELUARGA' => trim((string) ($row->hub_dengan_keluarga ?? '')),
                'TEMPAT_TINGGAL' => $tempatTinggalRaw,
                'STATUS_EKONOMI' => trim((string) ($row->status_ekonomi ?? '')),
                'BIMBINGAN' => $bimbinganRaw,
                'NILAI_KEYAKINAN' => $nilaiKeyakinanRaw,
                'RIWAYAT_PENGOBATAN' => $riwayatPengobatanRaw,
                'OBAT_DIPAKAI' => $obatDipakai,
            ],
        ];
    }

    public function save(string $pasienId, string$medisId, array $input, string$userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $allowedPsikologis = ['tenang', 'cemas', 'takut', 'marah', 'sedih', 'kecenderungan bunuh diri'];
        $assPsikologis = strtolower(trim((string) ($input['assPsikologis'] ?? 'tenang')));
        if (! in_array($assPsikologis, $allowedPsikologis, true)) {$assPsikologis = 'tenang';
        }

        $hasMasalahPerilaku = filter_var($input['masalahPerilaku'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $masalahPerilakuKet = trim((string) ($input['masalahPerilakuKeterangan'] ?? ''));
        $masalahPerilakuDb =$hasMasalahPerilaku
            ? trim("masalah perilaku {$masalahPerilakuKet}")
            : 'tidak ada';

        $gangguanJiwa = filter_var($input['gangguanJiwa'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'ada'
            : 'tidak ada';

        $keluargaGangguanJiwa = filter_var($input['keluargaGangguanJiwa'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'ada'
            : 'tidak ada';

        $hubKeluarga = strtolower(trim((string) ($input['hubDenganKeluarga'] ?? 'baik')));
        $hubKeluargaDb =$hubKeluarga === 'tidak baik' ? 'tidak baik' : 'baik';

        $tempatTinggal = strtolower(trim((string) ($input['tempatTinggal'] ?? 'keluarga')));
        $tempatTinggalKet = trim((string) ($input['tempatTinggalKeterangan'] ?? ''));
        $tempatTinggalDb = match ($tempatTinggal) {
            'sendiri', 'tinggal di rumah sendiri' => 'tinggal di rumah sendiri',
            'lainnya' => trim("lainnya {$tempatTinggalKet}"),
            default => 'keluarga',
        };

        $allowedEkonomi = ['baik', 'cukup', 'kurang'];
        $statusEkonomi = strtolower(trim((string) ($input['statusEkonomi'] ?? 'baik')));
        if (! in_array($statusEkonomi, $allowedEkonomi, true)) {$statusEkonomi = 'baik';
        }

        // Format BIMBINGAN
        $bimbinganParts = [];
        if (filter_var($input['bimbinganSpiritual'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'motivasi kesembuhan';
        }
        if (filter_var($input['bimbinganIbadah'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'bimbingan ibadah';
        }
        $bimbinganDb = ! empty($bimbinganParts) ? implode(', ', $bimbinganParts) : 'tidak ada';

        // Format NILAI_KEYAKINAN
        $hasNilaiKeyakinan = filter_var($input['nilaiKeyakinan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $nilaiKeyakinanKet = trim((string) ($input['nilaiKeyakinanKeterangan'] ?? ''));
        $nilaiKeyakinanDb =$hasNilaiKeyakinan
            ? ($nilaiKeyakinanKet !== '' ? "ada {$nilaiKeyakinanKet}" : 'ada')
            : 'tidak ada';

        // Format RIWAYAT_PENGOBATAN & OBAT_DIPAKAI
        $hasRiwayatPengobatan = filter_var($input['riwayatPengobatan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $riwayatPengobatanDb =$hasRiwayatPengobatan ? 'ada' : 'tidak ada';
        $obatDipakaiDb = $hasRiwayatPengobatan ? trim((string) ($input['obatDipakai'] ?? '')) : '';

        DB::transaction(function () use (
            $cleanMedisId,
            $assPsikologis,$masalahPerilakuDb,
            $gangguanJiwa,$keluargaGangguanJiwa,
            $hubKeluargaDb,$tempatTinggalDb,
            $statusEkonomi,$bimbinganDb,
            $nilaiKeyakinanDb,$riwayatPengobatanDb,
            $obatDipakaiDb,$userId
        ) {
            $exists = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->exists();

            $payload = [
                'ASS_PSIKOLOGIS' => $assPsikologis,
                'MASALAH_PERILAKU' => $masalahPerilakuDb,
                'GANGGUAN_JIWA' => $gangguanJiwa,
                'KELUARGA_GANGGUAN_JIWA' => $keluargaGangguanJiwa,
                'HUB_DENGAN_KELUARGA' => $hubKeluargaDb,
                'TEMPAT_TINGGAL' => $tempatTinggalDb,
                'STATUS_EKONOMI' => $statusEkonomi,
                'BIMBINGAN' => $bimbinganDb,
                'NILAI_KEYAKINAN' => $nilaiKeyakinanDb,
                'RIWAYAT_PENGOBATAN' => $riwayatPengobatanDb,
                'OBAT_DIPAKAI' => $obatDipakaiDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if (! $exists) {$payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
            }

            DB::table('RS_ASS_RAWAT_JALAN')->updateOrInsert(
                ['TRX_ID' => $cleanMedisId],$payload
            );
        });

        Cache::store('file')->forget("asesmen_psikososial:{$cleanPasienId}:{$cleanMedisId}");
    }
}