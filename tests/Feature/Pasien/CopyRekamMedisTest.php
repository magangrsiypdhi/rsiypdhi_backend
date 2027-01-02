<?php

namespace Tests\Feature\Pasien;

use App\Http\Middleware\EnsureUserMiddleware;
use App\Http\Middleware\EnsureWebUserMiddleware;
use App\Http\Services\CopyRekamMedisService;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CopyRekamMedisTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("ATTACH DATABASE ':memory:' AS rs");

        Schema::create('rs.RS_PERIKSA', function (Blueprint $table): void {
            $table->string('TRX_ID')->primary();
            $table->string('KELUHAN_UTAMA')->nullable();
            $table->string('RPS')->nullable();
            $table->string('RPD')->nullable();
            $table->string('RPK')->nullable();
            $table->string('INFORMASI_LAIN')->nullable();
            $table->string('PF_KEPALA')->nullable();
            $table->string('PF_LEHER')->nullable();
            $table->string('PF_COR')->nullable();
            $table->string('PF_PULMO')->nullable();
            $table->string('PF_ABDOMEN')->nullable();
            $table->string('PF_EKSTREMIS')->nullable();
            $table->string('PF_STATUS_LOKALIS')->nullable();
            $table->string('PF_PEM_LAIN')->nullable();
        });

        Schema::create('rs.RS_DIAGNOSA', function (Blueprint $table): void {
            $table->string('DIAGNOSA_ID');
            $table->integer('SEQ_NO');
            $table->string('DIAGNOSA');
            $table->integer('DIAGNOSA_TYPE');
            $table->string('DR_ID')->nullable();
            $table->string('DT_DIAGNOSA')->nullable();
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
            $table->integer('PS');
            $table->integer('APPROVED');
            $table->integer('ACTIVE');
            $table->integer('STATUS_COPY')->nullable();
        });

        Schema::create('rs.RS_DIAGNOSA_DOKTER', function (Blueprint $table): void {
            $table->string('DIAGNOSA_ID');
            $table->integer('SEQ_NO');
            $table->string('PENYAKIT_ID')->nullable();
            $table->string('DIAGNOSA');
            $table->integer('DIAGNOSA_TYPE');
            $table->string('DR_ID')->nullable();
            $table->string('DT_DIAGNOSA')->nullable();
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
            $table->integer('PS');
            $table->integer('APPROVED');
            $table->integer('ACTIVE');
        });

        Schema::create('rs.RS_MEDICAL_RECORD', function (Blueprint $table): void {
            $table->string('PASIEN_ID');
            $table->integer('SEQ_NO');
            $table->string('DATA_MEDIS');
            $table->string('DT_RECORD')->nullable();
            $table->string('DR_ID')->nullable();
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
            $table->string('DIAGNOSA_ID');
            $table->integer('SEQ_NO1');
        });

        Schema::create('rs.RS_PROCEDURE_PASIEN_DOKTER', function (Blueprint $table): void {
            $table->string('TRX_ID');
            $table->string('ICD9')->nullable();
            $table->string('NAMA');
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
            $table->integer('ACTIVE');
        });

        Schema::create('rs.RS_PROCEDURE_PASIEN', function (Blueprint $table): void {
            $table->string('TRX_ID');
            $table->string('NAMA')->nullable();
            $table->integer('ACTIVE');
        });
    }

    public function test_copy_subjektif_inserts_when_target_does_not_exist(): void
    {
        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-OLD',
            'KELUHAN_UTAMA' => 'Demam 3 hari',
            'RPS' => 'Panas naik turun',
            'RPD' => 'Asma',
            'RPK' => 'Hipertensi',
            'INFORMASI_LAIN' => 'Alergi debu',
        ]);

        $service = $this->app->make(CopyRekamMedisService::class);
        $result = $service->copySubjektif([
            'source_trx_id' => 'TRX-OLD',
            'target_trx_id' => 'TRX-NEW',
        ]);

        $this->assertTrue($result['status']);

        $target = DB::table('rs.RS_PERIKSA')->where('TRX_ID', 'TRX-NEW')->first();
        $this->assertNotNull($target);
        $this->assertSame('Demam 3 hari', $target->keluhan_utama);
        $this->assertSame('Panas naik turun', $target->rps);
        $this->assertSame('Asma', $target->rpd);
        $this->assertSame('Hipertensi', $target->rpk);
        $this->assertSame('Alergi debu', $target->informasi_lain);
    }

    public function test_copy_subjektif_updates_existing_target_without_overwriting_objektif(): void
    {
        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-OLD',
            'KELUHAN_UTAMA' => 'Batuk',
            'RPS' => 'Sejak kemarin',
            'RPD' => '-',
            'RPK' => '-',
            'INFORMASI_LAIN' => null,
        ]);

        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-NEW',
            'KELUHAN_UTAMA' => 'Lama',
            'PF_KEPALA' => 'Normocephal',
        ]);

        $service = $this->app->make(CopyRekamMedisService::class);
        $result = $service->copySubjektif([
            'source_trx_id' => 'TRX-OLD',
            'target_trx_id' => 'TRX-NEW',
        ]);

        $this->assertTrue($result['status']);

        $target = DB::table('rs.RS_PERIKSA')->where('TRX_ID', 'TRX-NEW')->first();
        $this->assertSame('Batuk', $target->keluhan_utama);
        $this->assertSame('Sejak kemarin', $target->rps);
        $this->assertSame('Normocephal', $target->pf_kepala);
    }

    public function test_copy_objektif_inserts_and_updates_physical_exam_fields(): void
    {
        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-OLD',
            'PF_KEPALA' => 'Normocephal',
            'PF_LEHER' => 'Tidak ada pembesaran KGB',
            'PF_COR' => 'BJ I-II reguler',
            'PF_PULMO' => 'Vesikuler',
            'PF_ABDOMEN' => 'Supel',
            'PF_EKSTREMIS' => 'Akral hangat',
            'PF_STATUS_LOKALIS' => 'Tidak ada',
            'PF_PEM_LAIN' => 'Dalam batas normal',
        ]);

        $service = $this->app->make(CopyRekamMedisService::class);
        $result = $service->copyObjektif([
            'source_trx_id' => 'TRX-OLD',
            'target_trx_id' => 'TRX-NEW',
        ]);

        $this->assertTrue($result['status']);

        $target = DB::table('rs.RS_PERIKSA')->where('TRX_ID', 'TRX-NEW')->first();
        $this->assertNotNull($target);
        $this->assertSame('Normocephal', $target->pf_kepala);
        $this->assertSame('Tidak ada pembesaran KGB', $target->pf_leher);
        $this->assertSame('BJ I-II reguler', $target->pf_cor);
        $this->assertSame('Vesikuler', $target->pf_pulmo);
        $this->assertSame('Supel', $target->pf_abdomen);
        $this->assertSame('Akral hangat', $target->pf_ekstremis);
        $this->assertSame('Tidak ada', $target->pf_status_lokalis);
        $this->assertSame('Dalam batas normal', $target->pf_pem_lain);
    }

    public function test_copy_diagnosa_deactivates_old_inserts_new_and_syncs_medical_record(): void
    {
        DB::table('rs.RS_DIAGNOSA_DOKTER')->insert([
            [
                'DIAGNOSA_ID' => 'TRX-OLD',
                'SEQ_NO' => 1,
                'PENYAKIT_ID' => 'A09',
                'DIAGNOSA' => 'Gastroenteritis akut',
                'DIAGNOSA_TYPE' => 2,
                'PS' => 1,
                'APPROVED' => 0,
                'ACTIVE' => 1,
            ],
            [
                'DIAGNOSA_ID' => 'TRX-OLD',
                'SEQ_NO' => 2,
                'PENYAKIT_ID' => 'E86',
                'DIAGNOSA' => 'Dehidrasi ringan',
                'DIAGNOSA_TYPE' => 2,
                'PS' => 0,
                'APPROVED' => 0,
                'ACTIVE' => 1,
            ],
            [
                'DIAGNOSA_ID' => 'TRX-NEW',
                'SEQ_NO' => 1,
                'PENYAKIT_ID' => 'J00',
                'DIAGNOSA' => 'Diagnosa lama hari ini',
                'DIAGNOSA_TYPE' => 2,
                'PS' => 1,
                'APPROVED' => 0,
                'ACTIVE' => 1,
            ],
        ]);

        DB::table('rs.RS_DIAGNOSA')->insert([
            'DIAGNOSA_ID' => 'TRX-NEW',
            'SEQ_NO' => 1,
            'DIAGNOSA' => 'Diagnosa lama hari ini',
            'DIAGNOSA_TYPE' => 2,
            'PS' => 1,
            'APPROVED' => 0,
            'ACTIVE' => 1,
        ]);

        DB::table('rs.RS_MEDICAL_RECORD')->insert([
            'PASIEN_ID' => 'PAT-1',
            'SEQ_NO' => 1,
            'DATA_MEDIS' => 'Diagnosa lama hari ini',
            'DIAGNOSA_ID' => 'TRX-NEW',
            'SEQ_NO1' => 1,
        ]);

        $service = $this->app->make(CopyRekamMedisService::class);
        $result = $service->copyDiagnosa([
            'pasien_id' => 'PAT-1',
            'source_trx_id' => 'TRX-OLD',
            'target_trx_id' => 'TRX-NEW',
            'dr_id' => 'DR-1',
            'user_id' => 'USR-1',
            'perawatan' => 'RJ',
        ]);

        $this->assertTrue($result['status']);
        $this->assertSame(2, $result['copied']);

        $this->assertSame(
            0,
            DB::table('rs.RS_DIAGNOSA')->where('DIAGNOSA_ID', 'TRX-NEW')->where('SEQ_NO', 1)->value('ACTIVE'),
        );

        $activeDiagnosa = DB::table('rs.RS_DIAGNOSA')
            ->where('DIAGNOSA_ID', 'TRX-NEW')
            ->where('ACTIVE', 1)
            ->orderBy('SEQ_NO')
            ->get();

        $this->assertCount(2, $activeDiagnosa);
        $this->assertSame(2, $activeDiagnosa[0]->seq_no);
        $this->assertSame(1, $activeDiagnosa[0]->ps);
        $this->assertSame(1, $activeDiagnosa[0]->status_copy);
        $this->assertSame('Gastroenteritis akut', $activeDiagnosa[0]->diagnosa);
        $this->assertSame(3, $activeDiagnosa[1]->seq_no);
        $this->assertSame(0, $activeDiagnosa[1]->ps);

        $medicalRecords = DB::table('rs.RS_MEDICAL_RECORD')
            ->where('DIAGNOSA_ID', 'TRX-NEW')
            ->orderBy('SEQ_NO')
            ->get();

        $this->assertCount(2, $medicalRecords);
        $this->assertSame('Gastroenteritis akut', $medicalRecords[0]->data_medis);
        $this->assertSame('Dehidrasi ringan', $medicalRecords[1]->data_medis);
    }

    public function test_copy_procedure_deactivates_existing_and_inserts_new_procedures(): void
    {
        DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')->insert([
            [
                'TRX_ID' => 'TRX-OLD',
                'ICD9' => '99.18',
                'NAMA' => 'Nebulizer',
                'ACTIVE' => 1,
            ],
            [
                'TRX_ID' => 'TRX-NEW',
                'ICD9' => '00.01',
                'NAMA' => 'Prosedur lama',
                'ACTIVE' => 1,
            ],
        ]);

        DB::table('rs.RS_PROCEDURE_PASIEN')->insert([
            'TRX_ID' => 'TRX-NEW',
            'NAMA' => 'Prosedur coding lama',
            'ACTIVE' => 1,
        ]);

        $service = $this->app->make(CopyRekamMedisService::class);
        $result = $service->copyProcedure([
            'source_trx_id' => 'TRX-OLD',
            'target_trx_id' => 'TRX-NEW',
            'dr_id' => 'DR-1',
        ]);

        $this->assertTrue($result['status']);
        $this->assertSame(1, $result['copied']);

        $this->assertSame(
            0,
            DB::table('rs.RS_PROCEDURE_PASIEN')->where('TRX_ID', 'TRX-NEW')->value('ACTIVE'),
        );

        $activeProcedures = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
            ->where('TRX_ID', 'TRX-NEW')
            ->where('ACTIVE', 1)
            ->get();

        $this->assertCount(1, $activeProcedures);
        $this->assertSame('Nebulizer', $activeProcedures[0]->nama);
        $this->assertSame('DR-1', $activeProcedures[0]->modiby);
    }

    public function test_copy_endpoints_route_to_copy_rekam_medis_controller(): void
    {
        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-OLD',
            'KELUHAN_UTAMA' => 'Pusing',
        ]);

        $this->withoutMiddleware([EnsureUserMiddleware::class]);
        $this->actingAs(new User(['user_id' => 'USR-1']), 'sanctum');

        $response = $this->postJson('/api/rawat_jalan/pasien/PAT-1/rekam_medis/copy-subjektif', [
            'source_trx_id' => 'TRX-OLD',
            'target_trx_id' => 'TRX-NEW',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', true)
            ->assertJsonPath('data.data.KELUHAN_UTAMA', 'Pusing');
    }

    public function test_inertia_copy_endpoints_redirect_with_flash_messages(): void
    {
        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-OLD',
            'PF_KEPALA' => 'Normocephal',
        ]);

        $this->withoutMiddleware([EnsureWebUserMiddleware::class]);
        $this->actingAs(new User(['user_id' => 'USR-1']));

        $successResponse = $this->from('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->post('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis/copy-objektif', [
                'source_trx_id' => 'TRX-OLD',
                'target_trx_id' => 'TRX-NEW',
            ]);

        $successResponse->assertRedirect('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->assertSessionHas('success', 'Objektif berhasil digunakan pada kunjungan aktif.');

        $emptyResponse = $this->from('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->post('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis/copy-subjektif', [
                'source_trx_id' => 'TRX-MISSING',
                'target_trx_id' => 'TRX-NEW',
            ]);

        $emptyResponse->assertRedirect('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->assertSessionHas('error', 'Data subjektif tidak berhasil disalin.');
    }

    public function test_inertia_copy_endpoints_redirect_with_flash_messages(): void
    {
        DB::table('rs.RS_PERIKSA')->insert([
            'TRX_ID' => 'TRX-OLD',
            'PF_KEPALA' => 'Normocephal',
        ]);

        $this->withoutMiddleware([EnsureWebUserMiddleware::class]);
        $this->actingAs(new \App\Models\User(['user_id' => 'USR-1']));

        $successResponse = $this->from('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->post('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis/copy-objektif', [
                'source_trx_id' => 'TRX-OLD',
                'target_trx_id' => 'TRX-NEW',
            ]);

        $successResponse->assertRedirect('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->assertSessionHas('success', 'Objektif berhasil digunakan pada kunjungan aktif.');

        $emptyResponse = $this->from('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->post('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis/copy-subjektif', [
                'source_trx_id' => 'TRX-MISSING',
                'target_trx_id' => 'TRX-NEW',
            ]);

        $emptyResponse->assertRedirect('/dashboard/rawat_jalan/pasien/PAT-1/rekam_medis')
            ->assertSessionHas('error', 'Data subjektif tidak berhasil disalin.');
    }
}
