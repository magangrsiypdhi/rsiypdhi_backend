<?php

namespace App\Http\Services\AsesmenAwal;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsesmenPsikososialService
{
    public function getDetail(string $pasienId, string $medisId): array
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $row = Cache::store('file')->remember(
            "rs_ass_rawat_jalan:{$cleanMedisId}",
            60,
            function () use ($cleanMedisId): ?array {
                $result = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->first();

                return $result ? (array) $result : null;
            }
        );

        $masalahPerilakuRaw = trim((string) ($row['MASALAH_PERILAKU'] ?? $row['masalah_perilaku'] ?? ''));
        $hasMasalahPerilaku = $masalahPerilakuRaw !== '' && strcasecmp($masalahPerilakuRaw, 'tidak ada') !== 0;
        $masalahPerilakuKet = $hasMasalahPerilaku
            ? trim((string) preg_replace('/^masalah perilaku\s*/i', '', $masalahPerilakuRaw))
            : '';

        $tempatTinggalRaw = trim((string) ($row['TEMPAT_TINGGAL'] ?? $row['tempat_tinggal'] ?? ''));
        $tempatTinggalJenis = 'keluarga';
        $tempatTinggalKet = '';

        if (stripos($tempatTinggalRaw, 'tinggal di rumah sendiri') === 0 || strcasecmp($tempatTinggalRaw, 'sendiri') === 0) {
            $tempatTinggalJenis = 'sendiri';
        } elseif (stripos($tempatTinggalRaw, 'lainnya') === 0) {
            $tempatTinggalJenis = 'lainnya';
            $tempatTinggalKet = trim((string) preg_replace('/^lainnya\s*/i', '', $tempatTinggalRaw));
        } elseif (strcasecmp($tempatTinggalRaw, 'keluarga') === 0) {
            $tempatTinggalJenis = 'keluarga';
        }

        $bimbinganRaw = trim((string) ($row['BIMBINGAN'] ?? $row['bimbingan'] ?? ''));
        $bimbinganLower = strtolower($bimbinganRaw);
        $bimbinganSpiritual = $bimbinganRaw === ''
            ? true
            : (str_contains($bimbinganLower, 'motivasi') || str_contains($bimbinganLower, 'spiritual'));
        $bimbinganIbadah = $bimbinganRaw === ''
            ? true
            : str_contains($bimbinganLower, 'ibadah');

        $nilaiKeyakinanRaw = trim((string) ($row['NILAI_KEYAKINAN'] ?? $row['nilai_keyakinan'] ?? ''));
        $hasNilaiKeyakinan = $nilaiKeyakinanRaw !== ''
            && strcasecmp($nilaiKeyakinanRaw, 'tidak') !== 0
            && strcasecmp($nilaiKeyakinanRaw, 'tidak ada') !== 0;
        $nilaiKeyakinanKet = $hasNilaiKeyakinan
            ? trim((string) preg_replace('/^(ya|ada)\s*[:,-]?\s*/i', '', $nilaiKeyakinanRaw))
            : '';

        $riwayatPengobatanRaw = trim((string) ($row['RIWAYAT_PENGOBATAN'] ?? $row['riwayat_pengobatan'] ?? ''));
        $hasRiwayatPengobatan = in_array(strtolower($riwayatPengobatanRaw), ['ada', 'ya', '1', 'true'], true);
        $obatDipakai = trim((string) ($row['OBAT_DIPAKAI'] ?? $row['obat_dipakai'] ?? ''));

        $assPsikologisRaw = trim((string) ($row['ASS_PSIKOLOGIS'] ?? $row['ass_psikologis'] ?? ''));
        $gangguanJiwaRaw = trim((string) ($row['GANGGUAN_JIWA'] ?? $row['gangguan_jiwa'] ?? ''));
        $keluargaJiwaRaw = trim((string) ($row['KELUARGA_GANGGUAN_JIWA'] ?? $row['keluarga_gangguan_jiwa'] ?? ''));
        $hubKeluargaRaw = trim((string) ($row['HUB_DENGAN_KELUARGA'] ?? $row['hub_dengan_keluarga'] ?? ''));
        $statusEkonomiRaw = trim((string) ($row['STATUS_EKONOMI'] ?? $row['status_ekonomi'] ?? ''));

        return [
            'meta' => [
                'pasienId' => $cleanPasienId,
                'medisId' => $cleanMedisId,
            ],
            'assPsikologis' => strtolower($assPsikologisRaw ?: 'tenang'),
            'masalahPerilaku' => $hasMasalahPerilaku,
            'masalahPerilakuKeterangan' => $masalahPerilakuKet,
            'gangguanJiwa' => strtolower($gangguanJiwaRaw ?: 'tidak ada') === 'ada',
            'keluargaGangguanJiwa' => strtolower($keluargaJiwaRaw ?: 'tidak ada') === 'ada',
            'hubDenganKeluarga' => strtolower($hubKeluargaRaw ?: 'baik'),
            'tempatTinggal' => $tempatTinggalJenis,
            'tempatTinggalKeterangan' => $tempatTinggalKet,
            'statusEkonomi' => strtolower($statusEkonomiRaw ?: 'baik'),
            'bimbinganSpiritual' => $bimbinganSpiritual,
            'bimbinganIbadah' => $bimbinganIbadah,
            'nilaiKeyakinan' => $hasNilaiKeyakinan,
            'nilaiKeyakinanKeterangan' => $nilaiKeyakinanKet,
            'riwayatPengobatan' => $hasRiwayatPengobatan,
            'obatDipakai' => $obatDipakai,
            'raw' => [
                'ASS_PSIKOLOGIS' => $assPsikologisRaw,
                'MASALAH_PERILAKU' => $masalahPerilakuRaw,
                'GANGGUAN_JIWA' => $gangguanJiwaRaw,
                'KELUARGA_GANGGUAN_JIWA' => $keluargaJiwaRaw,
                'HUB_DENGAN_KELUARGA' => $hubKeluargaRaw,
                'TEMPAT_TINGGAL' => $tempatTinggalRaw,
                'STATUS_EKONOMI' => $statusEkonomiRaw,
                'BIMBINGAN' => $bimbinganRaw,
                'NILAI_KEYAKINAN' => $nilaiKeyakinanRaw,
                'RIWAYAT_PENGOBATAN' => $riwayatPengobatanRaw,
                'OBAT_DIPAKAI' => $obatDipakai,
            ],
        ];
    }

    public function save(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $cleanPasienId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $allowedPsikologis = ['tenang', 'cemas', 'takut', 'marah', 'sedih', 'kecenderungan bunuh diri'];
        $assPsikologis = strtolower(trim((string) ($input['assPsikologis'] ?? 'tenang')));
        if (! in_array($assPsikologis, $allowedPsikologis, true)) {
            $assPsikologis = 'tenang';
        }

        $hasMasalahPerilaku = filter_var($input['masalahPerilaku'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $masalahPerilakuKet = trim((string) ($input['masalahPerilakuKeterangan'] ?? ''));
        $masalahPerilakuDb = $hasMasalahPerilaku
            ? trim("masalah perilaku {$masalahPerilakuKet}")
            : 'tidak ada';

        $gangguanJiwa = filter_var($input['gangguanJiwa'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'ada'
            : 'tidak ada';

        $keluargaGangguanJiwa = filter_var($input['keluargaGangguanJiwa'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'ada'
            : 'tidak ada';

        $hubKeluarga = strtolower(trim((string) ($input['hubDenganKeluarga'] ?? 'baik')));
        $hubKeluargaDb = $hubKeluarga === 'tidak baik' ? 'tidak baik' : 'baik';

        $tempatTinggal = strtolower(trim((string) ($input['tempatTinggal'] ?? 'keluarga')));
        $tempatTinggalKet = trim((string) ($input['tempatTinggalKeterangan'] ?? ''));
        $tempatTinggalDb = match ($tempatTinggal) {
            'sendiri', 'tinggal di rumah sendiri' => 'tinggal di rumah sendiri',
            'lainnya' => trim("lainnya {$tempatTinggalKet}"),
            default => 'keluarga',
        };

        $allowedEkonomi = ['baik', 'cukup', 'kurang'];
        $statusEkonomi = strtolower(trim((string) ($input['statusEkonomi'] ?? 'baik')));
        if (! in_array($statusEkonomi, $allowedEkonomi, true)) {
            $statusEkonomi = 'baik';
        }

        $bimbinganParts = [];
        if (filter_var($input['bimbinganSpiritual'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'motivasi kesembuhan';
        }
        if (filter_var($input['bimbinganIbadah'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'bimbingan ibadah';
        }
        $bimbinganDb = ! empty($bimbinganParts) ? implode(', ', $bimbinganParts) : 'tidak ada';

        $hasNilaiKeyakinan = filter_var($input['nilaiKeyakinan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $nilaiKeyakinanKet = trim((string) ($input['nilaiKeyakinanKeterangan'] ?? ''));
        $nilaiKeyakinanDb = $hasNilaiKeyakinan
            ? ($nilaiKeyakinanKet !== '' ? "ada {$nilaiKeyakinanKet}" : 'ada')
            : 'tidak ada';

        $hasRiwayatPengobatan = filter_var($input['riwayatPengobatan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $riwayatPengobatanDb = $hasRiwayatPengobatan ? 'ada' : 'tidak ada';
        $obatDipakaiDb = $hasRiwayatPengobatan ? trim((string) ($input['obatDipakai'] ?? '')) : '';

        DB::transaction(function () use (
            $cleanMedisId,
            $assPsikologis,
            $masalahPerilakuDb,
            $gangguanJiwa,
            $keluargaGangguanJiwa,
            $hubKeluargaDb,
            $tempatTinggalDb,
            $statusEkonomi,
            $bimbinganDb,
            $nilaiKeyakinanDb,
            $riwayatPengobatanDb,
            $obatDipakaiDb,
            $userId
        ) {
            $rjRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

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

            if ($rjRow) {
                DB::table('RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($payload);
            } else {
                $payload['TRX_ID'] = $cleanMedisId;
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('RS_ASS_RAWAT_JALAN')->insert($payload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("asesmen_psikososial:{$cleanPasienId}:{$cleanMedisId}");
    }
}