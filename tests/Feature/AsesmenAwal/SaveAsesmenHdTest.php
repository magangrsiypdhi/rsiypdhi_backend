<?php

namespace Tests\Feature\AsesmenAwal;

use App\Http\Services\AsesmenAwal\AsesmenKeperawatanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SaveAsesmenHdTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('RS_PASIEN_MEDIS', function (Blueprint $table): void {
            $table->string('MEDIS_ID')->primary();
            $table->string('PASIEN_ID');
            $table->string('POLI_ID');
        });

        Schema::create('RS_ASS_RAWAT_JALAN', function (Blueprint $table): void {
            $table->string('TRX_ID')->primary();
            $table->string('JENIS_RESIKO_JATUH')->nullable();
            $table->string('NILAI_RESIKO_JATUH')->nullable();
            $table->string('KET_RESIKO_JATUH')->nullable();
        });

        Schema::create('RS_ASS_RAWAT_JALAN_HD', function (Blueprint $table): void {
            $table->string('MEDIS_ID')->primary();
            $table->string('RIWAYAT_JATUH')->nullable();
            $table->string('DIAGNOSA_SEKUNDER')->nullable();
            $table->string('ALAT_BANTU')->nullable();
            $table->string('TERAPI_HEPARIN_LOCK')->nullable();
            $table->string('CARA_JALAN')->nullable();
            $table->string('STATUS_MENTAL')->nullable();
            $table->string('SKOR_RESIKO_JATUH')->nullable();
            $table->string('HASIL_RESIKO_JATUH')->nullable();
            $table->string('PERUBAHAN_BB')->nullable();
            $table->string('JUMLAH_BB_TURUN')->nullable();
            $table->string('INTAKE_MAKANAN')->nullable();
            $table->string('SKOR_NUTRISI')->nullable();
            $table->string('HASIL_PENGKAJIAN_NUTRISI')->nullable();
        });
    }

    public function test_it_saves_calculated_hd_assessment_and_syncs_rawat_jalan(): void
    {
        DB::table('RS_PASIEN_MEDIS')->insert([
            'MEDIS_ID' => 'MED-001',
            'PASIEN_ID' => 'PAT-001',
            'POLI_ID' => ' hemodialis ',
        ]);
        DB::table('RS_ASS_RAWAT_JALAN')->insert(['TRX_ID' => 'MED-001']);

        $service = new AsesmenKeperawatanService;
        $input = [
            'riwayatJatuh' => 'Ya',
            'diagnosisSekunder' => 'Ya',
            'alatBantuJalan' => 'furnitur',
            'terapiHeparin' => 'Ya',
            'caraBerjalan' => 'terganggu',
            'statusMental' => 'lupa',
            'perubahanBb' => 'Ya',
            'jumlahPenurunanBb' => '>15',
            'intakeKurang' => 'Ya',
        ];

        $service->saveAssAwalHd(' MED-001 ', $input);
        $service->saveAssAwalHd('MED-001', array_merge($input, ['riwayatJatuh' => 'Tidak']));

        $this->assertSame(1, DB::table('RS_ASS_RAWAT_JALAN_HD')->count());
        $this->assertSame('115', DB::table('RS_ASS_RAWAT_JALAN_HD')->value('SKOR_RESIKO_JATUH'));
        $this->assertSame('Risiko Tinggi', DB::table('RS_ASS_RAWAT_JALAN_HD')->value('HASIL_RESIKO_JATUH'));
        $this->assertSame('7', DB::table('RS_ASS_RAWAT_JALAN_HD')->value('SKOR_NUTRISI'));
        $this->assertSame(
            'Perlu konsultasi dengan ahli gizi',
            DB::table('RS_ASS_RAWAT_JALAN_HD')->value('HASIL_PENGKAJIAN_NUTRISI')
        );
        $this->assertSame('Asesmen HD', DB::table('RS_ASS_RAWAT_JALAN')->value('JENIS_RESIKO_JATUH'));
        $this->assertSame('', DB::table('RS_ASS_RAWAT_JALAN')->value('NILAI_RESIKO_JATUH'));
        $this->assertSame('Risiko Tinggi', DB::table('RS_ASS_RAWAT_JALAN')->value('KET_RESIKO_JATUH'));
        $this->assertSame('0', DB::table('RS_ASS_RAWAT_JALAN_HD')->value('RIWAYAT_JATUH'));
    }

    public function test_it_does_not_save_hd_assessment_for_non_hd_visits(): void
    {
        DB::table('RS_PASIEN_MEDIS')->insert([
            'MEDIS_ID' => 'MED-002',
            'PASIEN_ID' => 'PAT-002',
            'POLI_ID' => 'POLI UMUM',
        ]);

        (new AsesmenKeperawatanService)->saveAssAwalHd('MED-002', ['riwayatJatuh' => 'Ya']);

        $this->assertSame(0, DB::table('RS_ASS_RAWAT_JALAN_HD')->count());
    }
}
