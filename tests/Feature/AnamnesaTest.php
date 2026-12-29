<?php

namespace Tests\Feature;

use App\Http\Services\EntryPemeriksaanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AnamnesaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Service menulis ke tabel ber-skema "rs.", jadi skema "rs." di-attach dulu.
        DB::statement("ATTACH DATABASE ':memory:' AS rs");

        Schema::create('rs.RS_PASIEN', function (Blueprint $table): void {
            $table->string('PASIEN_ID')->primary();
            $table->string('ALERGI')->nullable();
        });

        Schema::create('rs.RS_PERIKSA', function (Blueprint $table): void {
            $table->string('TRX_ID')->primary();
            $table->integer('SEQ')->nullable();
            $table->string('KELUHAN_UTAMA')->nullable();
            $table->string('RPS')->nullable();
            $table->string('RPD')->nullable();
            $table->string('RPK')->nullable();
            $table->string('INFORMASI_LAIN')->nullable();
            $table->string('SUBYEKTIF')->nullable();
            $table->string('OBYEKTIF')->nullable();
            $table->string('PF_KEPALA')->nullable();
            $table->string('PF_LEHER')->nullable();
            $table->string('PF_THORAX')->nullable();
            $table->string('PF_COR')->nullable();
            $table->string('PF_PULMO')->nullable();
            $table->string('PF_ABDOMEN')->nullable();
            $table->string('PF_EKSTREMIS')->nullable();
            $table->string('PF_STATUS_LOKALIS')->nullable();
            $table->string('PF_PEM_LAIN')->nullable();
            $table->string('PF_STATUS_MENTAL')->nullable();
            $table->string('DT_PERIKSA')->nullable();
            $table->string('DR_ID')->nullable();
        });
    }

    public function test_get_anamnesa_returns_raw_patient_allergy(): void
    {
        DB::table('rs.RS_PASIEN')->insert([
            'PASIEN_ID' => 'PAT-1',
            'ALERGI' => 'Obat: Amoxicillin - Ruam merah - Gatal; Makanan: Udang - Sesak',
        ]);
        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-1',
            'KELUHAN_UTAMA' => 'Keluhan Utama: Nyeri perut',
        ]);

        $result = app(EntryPemeriksaanService::class)->getAnamnesa('TRX-1', 'PAT-1');

        $this->assertSame('periksa', $result['source']);
        $this->assertSame(
            'Obat: Amoxicillin - Ruam merah - Gatal; Makanan: Udang - Sesak',
            $result['alergi'],
        );
    }

    public function test_get_anamnesa_returns_empty_allergy_when_patient_has_none(): void
    {
        DB::table('rs.RS_PASIEN')->insert(['PASIEN_ID' => 'PAT-1']);
        DB::table('rs.RS_PERIKSA')->insert(['TRX_ID' => 'TRX-1']);

        $result = app(EntryPemeriksaanService::class)->getAnamnesa('TRX-1', 'PAT-1');

        $this->assertSame('', $result['alergi']);
    }

    public function test_save_anamnesa_writes_allergy_to_patient_record(): void
    {
        DB::table('rs.RS_PASIEN')->insert([
            'PASIEN_ID' => 'PAT-1',
            'ALERGI' => 'Lama',
        ]);

        app(EntryPemeriksaanService::class)->saveAnamnesa('TRX-1', 'DR-1', 'PAT-1', [
            'keluhan_utama' => 'Nyeri perut',
            'alergi' => 'Obat: Amoxicillin - Ruam merah - Gatal; Makanan: Udang - Sesak',
        ]);

        $this->assertSame(
            'Obat: Amoxicillin - Ruam merah - Gatal; Makanan: Udang - Sesak',
            DB::table('rs.RS_PASIEN')->where('PASIEN_ID', 'PAT-1')->value('ALERGI'),
        );
        $this->assertStringStartsWith(
            'Keluhan Utama: Nyeri perut',
            (string) DB::table('rs.RS_PERIKSA')->where('TRX_ID', 'TRX-1')->value('KELUHAN_UTAMA'),
        );
    }

    public function test_save_anamnesa_without_allergy_key_keeps_existing_allergy(): void
    {
        DB::table('rs.RS_PASIEN')->insert([
            'PASIEN_ID' => 'PAT-1',
            'ALERGI' => 'Debu',
        ]);

        app(EntryPemeriksaanService::class)->saveAnamnesa('TRX-1', 'DR-1', 'PAT-1', [
            'keluhan_utama' => 'Nyeri perut',
        ]);

        $this->assertSame(
            'Debu',
            DB::table('rs.RS_PASIEN')->where('PASIEN_ID', 'PAT-1')->value('ALERGI'),
        );
    }
}
