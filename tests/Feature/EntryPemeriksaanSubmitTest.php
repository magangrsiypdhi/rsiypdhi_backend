<?php

namespace Tests\Feature;

use App\Http\Services\EntryPemeriksaanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class EntryPemeriksaanSubmitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("ATTACH DATABASE ':memory:' AS rs");

        Schema::create('rs.RS_PASIEN', function (Blueprint $table): void {
            $table->string('PASIEN_ID')->primary();
            $table->string('ALERGI')->nullable();
            $table->string('PRMRJ')->nullable();
        });

        Schema::create('rs.RS_PASIEN_MEDIS', function (Blueprint $table): void {
            $table->string('MEDIS_ID')->primary();
            $table->string('PASIEN_ID')->nullable();
            $table->string('DR_ID')->nullable();
            $table->string('POLI_ID')->nullable();
            $table->string('TENSI')->nullable();
            $table->string('NADI')->nullable();
            $table->string('SUHU')->nullable();
            $table->string('RESPIRASI')->nullable();
            $table->string('BB')->nullable();
            $table->string('TB')->nullable();
            $table->string('NYERI')->nullable();
            $table->string('LK')->nullable();
            $table->integer('STATUS_KASUS')->nullable();
            $table->integer('STATUS_KRONIS_AKUT')->nullable();
            $table->string('PRMRJ')->nullable();
            $table->string('DATETIME_MEDIS')->nullable();
        });

        Schema::create('rs.RS_PERIKSA', function (Blueprint $table): void {
            $table->string('TRX_ID')->primary();
            $table->integer('SEQ')->nullable();
            $table->text('PEMERIKSAAN')->nullable();
            $table->string('DT_PERIKSA')->nullable();
            $table->string('DR_ID')->nullable();
            $table->text('SUBYEKTIF')->nullable();
            $table->text('OBYEKTIF')->nullable();
            $table->text('ASSESMENT')->nullable();
            $table->text('PLANING')->nullable();
            $table->string('TENSI')->nullable();
            $table->string('SUHU')->nullable();
            $table->string('NADI')->nullable();
            $table->string('RESP')->nullable();
            $table->string('BB')->nullable();
            $table->string('TB')->nullable();
            $table->string('NYERI')->nullable();
            $table->string('LK')->nullable();
            $table->string('SPO2')->nullable();
            $table->text('TOLAK_UKUR')->nullable();
            $table->text('MASALAH_MEDIS')->nullable();
            $table->string('INTERVENSI_SPIRITUAL')->nullable();
            $table->string('KET_INT_SPIRITUAL')->nullable();
            $table->string('KET_PULANG')->nullable();
            $table->string('KET_PULANG_DETAIL')->nullable();
            $table->string('JENIS_KEWASPADAAN')->nullable();
            $table->string('TINGKAT_PENULARAN')->nullable();
            $table->string('RUANG_ISOLASI')->nullable();
            $table->integer('STATUS_ASSESMEN')->nullable();
            $table->text('DAFTAR_KEBUTUHAN')->nullable();
            $table->string('EDUKASI_KEPADA')->nullable();
            $table->string('NAMA_KELUARGA')->nullable();
            $table->string('HUBUNGAN_KELUARGA')->nullable();
            $table->string('ALASAN_EDUKASI')->nullable();
            $table->string('KELUHAN_UTAMA')->nullable();
            $table->text('RPS')->nullable();
            $table->text('RPD')->nullable();
            $table->text('RPK')->nullable();
            $table->text('INFORMASI_LAIN')->nullable();
            $table->string('PF_KEPALA')->nullable();
            $table->string('PF_LEHER')->nullable();
            $table->string('PF_COR')->nullable();
            $table->string('PF_PULMO')->nullable();
            $table->string('PF_ABDOMEN')->nullable();
            $table->string('PF_EKSTREMIS')->nullable();
            $table->string('PF_STATUS_LOKALIS')->nullable();
            $table->string('PF_STATUS_MENTAL')->nullable();
            $table->string('PF_PEM_LAIN')->nullable();
            $table->string('PF_THORAX')->nullable();
            $table->string('KEADAAN_UMUM')->nullable();
            $table->string('KESADARAN')->nullable();
            $table->text('REHAB_ANJURAN')->nullable();
            $table->text('REHAB_EVALUASI')->nullable();
            $table->string('REHAB_SUSPEK_PENYAKIT_KERJA')->nullable();
            $table->string('REHAB_FREKUENSI_TINDAKAN_SIKLUS')->nullable();
            $table->text('REHAB_TINDAKAN')->nullable();
            $table->text('CATATAN_PENTING')->nullable();
            $table->text('PREVENTIF')->nullable();
            $table->text('PROMOTIF')->nullable();
            $table->text('REHABILITATIF')->nullable();
            $table->text('KURATIF')->nullable();
            $table->text('PENUNJANG')->nullable();
        });

        Schema::create('rs.RS_ASS_RAWAT_JALAN', function (Blueprint $table): void {
            $table->string('TRX_ID')->primary();
        });

        Schema::create('rs.RS_DIAGNOSA_DOKTER', function (Blueprint $table): void {
            $table->string('DIAGNOSA_ID');
            $table->integer('SEQ_NO');
            $table->string('DIAGNOSA');
            $table->integer('PS')->default(0);
            $table->integer('ACTIVE')->default(1);
        });

        Schema::create('rs.RS_PERMASALAHAN_MEDIS_PASIEN', function (Blueprint $table): void {
            $table->increments('ID');
            $table->string('MEDIS_ID');
            $table->string('NAMA_MASALAH');
            $table->string('SASARAN')->nullable();
        });

        Schema::create('rs.RS_TEMP_TERAPI', function (Blueprint $table): void {
            $table->string('TRX_ID')->primary();
            $table->integer('FT')->default(0);
            $table->integer('OT')->default(0);
            $table->integer('TW')->default(0);
            $table->string('MODIDATE')->nullable();
            $table->string('KET')->nullable();
            $table->string('KETS')->nullable();
        });

        Schema::create('rs.RS_CATATAN_MEDIS_PASIEN', function (Blueprint $table): void {
            $table->increments('ID');
            $table->string('PASIEN_ID');
            $table->string('DOKTER_ID');
            $table->text('CATATAN')->nullable();
            $table->integer('STATUS')->default(1);
            $table->string('MODIDATE')->nullable();
            $table->string('MODIBY')->nullable();
        });

        Schema::create('rs.RS_CPPT', function (Blueprint $table): void {
            $table->increments('ID');
            $table->string('OPNAME_ID');
            $table->string('MODIDATE')->nullable();
            $table->string('PPA')->nullable();
            $table->string('NAMA')->nullable();
            $table->text('CATATAN')->nullable();
            $table->text('INSTRUKSI')->nullable();
            $table->string('VERIF')->nullable();
            $table->string('STATUS')->nullable();
            $table->string('TENSI')->nullable();
            $table->string('SUHU')->nullable();
            $table->string('NADI')->nullable();
            $table->string('RESP')->nullable();
            $table->string('BB')->nullable();
            $table->string('TB')->nullable();
            $table->string('NYERI')->nullable();
            $table->string('LK')->nullable();
            $table->text('RESEP')->nullable();
            $table->string('KESADARAN')->nullable();
            $table->string('TGL_CPPT')->nullable();
            $table->string('MODIBY')->nullable();
            $table->text('SUBJEKTIF')->nullable();
            $table->text('OBJEKTIF')->nullable();
            $table->text('ASESMEN')->nullable();
            $table->text('PLANING')->nullable();
        });

        Schema::create('rs.RS_ANTRI_RESEP', function (Blueprint $table): void {
            $table->increments('IDANTRI');
            $table->string('RESEP_ID');
            $table->text('RESEP')->nullable();
            $table->text('RESEP_FIX')->nullable();
            $table->string('DOKTER_ID')->nullable();
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
            $table->string('KET')->nullable();
            $table->string('PASIEN_ID')->nullable();
            $table->integer('APPROVED')->default(0);
            $table->integer('PROSES')->default(0);
            $table->string('ITER')->nullable();
        });

        Schema::create('rs.RS_ANTRI_RESEP_DETAIL', function (Blueprint $table): void {
            $table->increments('ID');
            $table->string('RESEP_ID');
            $table->string('KDOBAT')->nullable();
            $table->string('NAMA')->nullable();
            $table->string('JUMLAH')->nullable();
            $table->string('ATURAN_PAKAI')->nullable();
            $table->string('CATATAN')->nullable();
            $table->text('DESKRIPSI')->nullable();
            $table->string('RAWAT')->nullable();
            $table->string('DR_ID')->nullable();
            $table->string('POLI_ID')->nullable();
            $table->string('JENIS_OBAT')->nullable();
            $table->string('NO_RACIK')->nullable();
            $table->string('SNO')->nullable();
            $table->string('TIPE_RACIK')->nullable();
            $table->string('AKTIF')->nullable();
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
            $table->string('IDANTRI')->nullable();
        });

        Schema::create('rs.RS_ANTRI_RESEP_RACIK_DETAIL', function (Blueprint $table): void {
            $table->increments('ID');
            $table->string('RACIK_ID')->nullable();
            $table->string('KODE_OBAT')->nullable();
            $table->string('NAMA')->nullable();
            $table->string('DOSIS')->nullable();
            $table->string('AKTIF')->nullable();
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
        });

        Schema::create('rs.RS_MASTER_ITEM', function (Blueprint $table): void {
            $table->string('ITEM_CODE')->primary();
            $table->string('ITEM_NAME');
            $table->decimal('QTY_STOCK', 10, 2)->default(0);
            $table->decimal('ITEM_PRICE', 12, 2)->default(0);
        });

        Schema::create('rs.RS_MEDIS_TINDAKAN', function (Blueprint $table): void {
            $table->string('MEDIS_ID');
            $table->integer('SEQ_NO');
            $table->string('TINDAKAN_ID')->nullable();
            $table->string('OPERASI_ID')->nullable();
            $table->string('PERSALINAN_ID')->nullable();
            $table->string('DR_ID')->nullable();
            $table->string('DATE_TIME')->nullable();
            $table->string('NOTE')->nullable();
            $table->string('PERAWAT_ID')->nullable();
            $table->string('TINDAKAN_MODE')->nullable();
            $table->decimal('HARGA', 12, 2)->default(0);
            $table->string('BILL_TYPE')->nullable();
            $table->string('MODIBY')->nullable();
            $table->string('MODIDATE')->nullable();
        });

        Schema::create('rs.RS_TINDAKAN', function (Blueprint $table): void {
            $table->string('TINDAKAN_ID')->primary();
            $table->string('NAME');
            $table->integer('TINDAKAN_MODE')->default(0);
        });

        Schema::create('rs.RS_OPERASI', function (Blueprint $table): void {
            $table->string('OPERASI_ID')->primary();
            $table->string('NAME');
        });

        Schema::create('rs.RS_PERSALINAN', function (Blueprint $table): void {
            $table->string('PERSALINAN_ID')->primary();
            $table->string('NAME');
        });

        Schema::create('rs.RS_TRACKING_PETUGAS', function (Blueprint $table): void {
            $table->increments('ID');
            $table->string('MEDIS_ID');
            $table->string('PETUGAS');
            $table->string('TGL_KONTAK')->nullable();
            $table->string('NO_RM')->nullable();
            $table->string('BAGIAN')->nullable();
            $table->string('KETERANGAN')->nullable();
        });
    }

    public function test_submit_pemeriksaan_persists_periksa_medis_cppt_terapi_and_tracking(): void
    {
        DB::table('rs.RS_PASIEN')->insert(['PASIEN_ID' => 'PAT-1']);
        DB::table('rs.RS_PASIEN_MEDIS')->insert([
            'MEDIS_ID' => 'TRX-1',
            'PASIEN_ID' => 'PAT-1',
            'DR_ID' => 'DR-1',
            'POLI_ID' => 'PO01',
        ]);
        DB::table('rs.RS_DIAGNOSA_DOKTER')->insert([
            'DIAGNOSA_ID' => 'TRX-1',
            'SEQ_NO' => 1,
            'DIAGNOSA' => 'Gastritis kronis',
            'PS' => 1,
            'ACTIVE' => 1,
        ]);

        $result = app(EntryPemeriksaanService::class)->submitPemeriksaan(
            'TRX-1',
            'PAT-1',
            'DR-1',
            'USR-1',
            'RJ',
            [
                'no_rm' => '135157',
                'nama_poli' => 'Poli Penyakit Dalam',
                'nama_dokter' => 'dr. Ahmad, Sp.PD',
                'keluhan_utama' => 'Nyeri ulu hati',
                'rps' => 'Keluhan muncul sejak 3 hari lalu setelah makan pedas',
                'tensi' => '120/80',
                'nadi' => '80',
                'resp' => '20',
                'suhu' => '36.5',
                'preventif' => 'Hindari makanan pedas',
                'status_kasus' => 'lama',
                'sifat_penyakit' => 'kronis',
                'is_prmrj' => true,
                'kewaspadaan' => ['Kontak', 'Droplet'],
                'tingkat_penularan' => 'menular',
                'ruang_isolasi' => 'ya',
                'terapi_ft' => true,
                'catatan_penting' => 'Alergi NSAID',
                'send_to_cppt' => true,
                'resep_text' => 'R/ Omeprazole 20mg, Jumlah: 10',
                'is_iter' => true,
            ]
        );

        $this->assertTrue($result['saved']);

        $periksa = DB::table('rs.RS_PERIKSA')->where('TRX_ID', 'TRX-1')->first();
        $this->assertNotNull($periksa);
        $this->assertSame('Kontak|Droplet', $periksa->jenis_kewaspadaan);
        $this->assertSame('menular', $periksa->tingkat_penularan);
        $this->assertSame('ya', $periksa->ruang_isolasi);

        $medis = DB::table('rs.RS_PASIEN_MEDIS')->where('MEDIS_ID', 'TRX-1')->first();
        $this->assertSame(1, (int) $medis->status_kasus);
        $this->assertSame(0, (int) $medis->status_kronis_akut);
        $this->assertSame('1', $medis->prmrj);

        $this->assertDatabaseHas('rs.RS_TEMP_TERAPI', ['TRX_ID' => 'TRX-1', 'FT' => 1]);
        $this->assertDatabaseHas('rs.RS_CPPT', ['OPNAME_ID' => 'TRX-1', 'PPA' => 'DR-1']);
        $this->assertDatabaseHas('rs.RS_CATATAN_MEDIS_PASIEN', ['PASIEN_ID' => 'PAT-1', 'CATATAN' => 'Alergi NSAID', 'STATUS' => 1]);
        $this->assertDatabaseHas('rs.RS_ANTRI_RESEP', ['RESEP_ID' => 'TRX-1', 'ITER' => '1']);
        $this->assertDatabaseHas('rs.RS_TRACKING_PETUGAS', ['MEDIS_ID' => 'TRX-1', 'KETERANGAN' => 'PENGISIAN ERM']);
    }

    public function test_resep_detail_operations_are_disabled_when_table_is_missing(): void
    {
        $service = app(EntryPemeriksaanService::class);

        $saved = $service->saveResepItem('TRX-2', 'PAT-2', 'DR-1', 'USR-1', 'PO01', 'Poli Dalam', 'RJ', [
            'kode_obat' => 'OBT-1',
            'nama_obat' => 'Paracetamol 500mg',
            'jumlah' => '10',
            'aturan_pakai' => '3x1',
            'catatan' => 'Sesudah makan',
        ]);

        $this->assertSame('inserted', $saved['action']);
        $this->assertDatabaseHas('rs.RS_ANTRI_RESEP_DETAIL', ['ID' => $saved['id'], 'RESEP_ID' => 'TRX-2', 'AKTIF' => '1']);
        $list = $service->getResep('TRX-2');
        $this->assertCount(0, $list['items']);

        $service->deleteResepItem('TRX-2', $saved['id'], 'PAT-2', 'DR-1', 'USR-1', 'Poli Dalam', 'RJ');
        $this->assertDatabaseHas('rs.RS_ANTRI_RESEP_DETAIL', ['ID' => $saved['id'], 'AKTIF' => '0']);

        DB::table('rs.RS_ANTRI_RESEP')->where('RESEP_ID', 'TRX-2')->update(['PROSES' => 1]);
        $this->expectException(InvalidArgumentException::class);
        $service->saveResepItem('TRX-2', 'PAT-2', 'DR-1', 'USR-1', 'PO01', 'Poli Dalam', 'RJ', [
            'kode_obat' => 'OBT-2',
            'nama_obat' => 'Amoxicillin',
        ]);
    }

    public function test_save_and_delete_tindakan_billing(): void
    {
        DB::table('rs.RS_TINDAKAN')->insert([
            'TINDAKAN_ID' => 'B10001',
            'NAME' => 'Konsultasi Dokter',
            'TINDAKAN_MODE' => 0,
        ]);

        $service = app(EntryPemeriksaanService::class);
        $saved = $service->saveTindakan('TRX-3', 'DR-1', 'USR-1', 'RJ', [
            'kode_tindakan' => 'B10001',
            'mode' => 'Reguler',
            'keterangan' => 'Kontrol',
        ]);

        $this->assertSame(1, $saved['seq_no']);
        $list = $service->getTindakan('TRX-3', 'RJ');
        $this->assertCount(1, $list['items']);
        $this->assertSame('Konsultasi Dokter', $list['items'][0]['nama_tindakan']);

        $deleted = $service->deleteTindakan('TRX-3', 'B10001', 1, 'RJ');
        $this->assertTrue($deleted['deleted']);
        $this->assertCount(0, $service->getTindakan('TRX-3', 'RJ')['items']);
    }
}
