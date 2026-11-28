<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlsrv') {
            $this->createSqlServerTables();

            return;
        }

        Schema::create('rs_menu', function (Blueprint $table) {
            // Primary Key
            $table->string('menu_id', 20)->primary();

            // Menu Information
            $table->string('menu_name', 50)->nullable();
            $table->string('parent_menu', 20)->nullable();
            $table->string('menu_form', 50)->nullable();
            $table->string('menu_url', 50)->nullable();
            $table->string('menu_no', 10)->nullable();
            $table->string('menu_image', 50)->nullable();
            $table->integer('menu_level')->nullable();
            $table->char('active_status', 1)->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Additional Information
            $table->string('dir', 100)->nullable();
            $table->string('setting_user', 255)->nullable();
        });

        Schema::create('rs_log_login', function (Blueprint $table) {
            // IDENTITY
            $table->integer('id')->autoIncrement();

            // Login Information
            $table->string('username', 255)->nullable()->index();
            $table->dateTime('jam_login')->nullable();
            $table->string('versi_simrs', 255)->nullable();
            $table->dateTime('jam_logout')->nullable();

            // IP Address
            $table->string('ip_address', 255)->nullable();
        });

        Schema::create('rs_log_login_dokter', function (Blueprint $table) {
            // Primary Key (IDENTITY)
            $table->increments('id');

            // User Information
            $table->string('user_id', 50)->nullable();

            // Login Information
            $table->dateTime('jam_login')->nullable();

            // Schedule Information
            $table->string('jadwal_mulai', 20)->nullable();
            $table->string('jadwal_selesai', 20)->nullable();

            // Modification Information
            $table->dateTime('modidate')->nullable();

            // Additional Information
            $table->string('code', 255)->nullable();
            $table->string('ip_address', 255)->nullable();
        });

        Schema::create('rs_param', function (Blueprint $table) {
            $table->string('param_code', 50)->nullable();
            $table->string('param_name', 100)->nullable();
            $table->string('param_value', 2000)->nullable();
            $table->string('param_group', 10)->nullable();
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('ket', 2000)->nullable();
        });

        Schema::create('rs_pasien', function (Blueprint $table) {
            // Patient Identity
            $table->string('pasien_id', 12);

            // Medical Record
            $table->string('no_rm', 20)->nullable();

            // Patient Information
            $table->char('tipe_pasien', 1)->nullable();
            $table->string('dr_id', 20)->nullable();
            $table->string('name', 100)->nullable();
            $table->string('family_name', 100)->nullable();
            $table->string('address', 4000)->nullable();

            // Address Information
            $table->string('prop_id', 5)->nullable();
            $table->string('kab_id', 100)->nullable();
            $table->string('kec_id', 100)->nullable();
            $table->string('kel_id', 100)->nullable();
            $table->string('postcode', 20)->nullable();

            // Birth Information
            $table->string('tempat_lahir', 50)->nullable();
            $table->dateTime('tgl_lahir')->nullable();
            $table->integer('umur')->nullable();

            // Physical Information
            $table->string('gol_darah', 5)->nullable();
            $table->float('berat', 24)->nullable();
            $table->float('tinggi', 24)->nullable();

            // Personal Information
            $table->string('agama_id', 10)->nullable();
            $table->char('gender', 1)->nullable();
            $table->char('status_kawin', 1)->nullable();
            $table->string('pasangan', 50)->nullable();
            $table->string('warga_negara', 50)->nullable();
            $table->string('nama_ayah', 50)->nullable();
            $table->string('nama_ibu', 50)->nullable();

            // Education, Occupation & Race
            $table->string('pend_id', 10)->nullable();
            $table->string('pek_id', 10)->nullable();
            $table->string('ras_id', 10)->nullable();

            // Contact Information
            $table->string('telephone', 20)->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('email', 100)->nullable();

            // Registration Information
            $table->dateTime('tgl_daftar')->nullable();

            // Insurance Information
            $table->string('asuransi_id', 10)->nullable();
            $table->string('prsh_id', 100)->nullable();
            $table->string('kelas_asuransi', 10)->nullable();
            $table->string('jenis_anggota', 2)->nullable();
            $table->string('no_asuransi', 20)->nullable();
            $table->string('asuransi_type_id', 10)->nullable();
            $table->string('asuransi_info', 100)->nullable();
            $table->string('asuransi_parent', 100)->nullable();
            $table->string('asuransi_polis', 50)->nullable();

            // Medical Record Storage
            $table->string('rm_pos', 1000)->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Medical Record Status
            $table->char('status_rm', 1)->nullable();
            $table->char('status_drm', 1)->nullable();
            $table->char('status_daftar', 1)->nullable();

            // Allergy & COVID Information
            $table->string('alergi', 4000)->nullable();
            $table->string('status_covid', 20)->nullable();

            // Patient Death & Last Visit Information
            $table->dateTime('tgl_kematian')->nullable();
            $table->dateTime('tgl_akhir_ralan')->nullable();
            $table->dateTime('tgl_akhir_ranap')->nullable();
            $table->string('medis_id_akhir_ralan', 25)->nullable();
            $table->string('opname_id_akhir_ranap', 25)->nullable();

            // Additional Patient Information
            $table->string('no_passport', 255)->nullable();
            $table->integer('prmrj')->nullable();
            $table->string('email_asli', 255)->nullable();
            $table->integer('user_mobile')->nullable();
            $table->integer('validasi_nik')->nullable();
            $table->integer('validasi_hp')->nullable();
            $table->string('panggilan', 3)->nullable();
            $table->string('ihs', 150)->nullable();
            $table->string('mobile_jkn', 3)->nullable();
            $table->integer('status_aktif')->nullable();
            $table->string('ket_status', 50)->nullable();
            $table->dateTime('tgl_non_aktif')->nullable();
            $table->string('nik_ibu', 20)->nullable();
        });

        Schema::create('rs_medical_record', function (Blueprint $table) {
            // Composite Primary Key
            $table->string('pasien_id', 12);
            $table->integer('seq_no');

            // Medical Record Information
            $table->text('data_medis')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('dt_record')->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Doctor & Diagnosis Information
            $table->string('dr_id', 20)->nullable();
            $table->string('diagnosa_id', 25)->nullable();

            // Additional Information
            $table->integer('seq_no1')->nullable();

            // Composite Primary Key
            $table->primary(['pasien_id', 'seq_no']);
        });

        Schema::create('rs_pasien_medis', function (Blueprint $table) {
            // Patient & Medical Information
            $table->string('medis_id', 25)->nullable();
            $table->string('pasien_id', 12)->nullable();
            $table->string('dr_id', 20)->nullable();
            $table->string('poli_id', 10)->nullable();
            $table->string('radio_id', 10)->nullable();
            $table->string('lab_id', 10)->nullable();
            $table->string('diagnosa', 500)->nullable();
            $table->char('status_bayar', 1)->nullable();
            $table->string('note', 4000)->nullable();
            $table->dateTime('datetime_medis')->nullable();
            $table->char('medis_type', 1)->nullable();
            $table->char('medis_trx_type', 1)->nullable();

            // Package & Storage
            $table->string('paket_id', 10)->nullable();
            $table->string('storage_id', 20)->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Referral Information
            $table->string('rujukan_id', 10)->nullable();
            $table->string('nama_rujukan', 100)->nullable();
            $table->string('rujukan_data_id', 10)->nullable();

            // Queue Information
            $table->integer('antrian')->nullable();
            $table->integer('trranap')->nullable();
            $table->string('norujukan', 255)->nullable();
            $table->dateTime('tglrujukan')->nullable();
            $table->string('opname_id', 100)->nullable();

            // Vital Signs
            $table->string('tensi', 255)->nullable();
            $table->string('nadi', 255)->nullable();
            $table->string('suhu', 255)->nullable();
            $table->string('respirasi', 255)->nullable();
            $table->string('bb', 255)->nullable();
            $table->string('tb', 255)->nullable();
            $table->string('ketsep', 255)->nullable();
            $table->string('nyeri', 255)->nullable();
            $table->string('subjektif', 4000)->nullable();

            // Queue & Medical Status
            $table->integer('status_antri')->nullable();
            $table->integer('status_berkas')->nullable();
            $table->string('lk', 10)->nullable();
            $table->string('catatan', 300)->nullable();

            // PRB & Insurance Information
            $table->string('potensi_prb', 2)->nullable();
            $table->string('srb', 2)->nullable();
            $table->string('status_srb', 2)->nullable();
            $table->string('asuransi_id', 30)->nullable();

            // Examination Information
            $table->dateTime('tgl_cetak_checklist')->nullable();
            $table->dateTime('tgl_diperiksa_dokter')->nullable();
            $table->string('prmrj', 3)->nullable();
            $table->string('group_antrian', 5)->nullable();
            $table->string('status_panggil_antri', 255)->nullable();

            // Attendance Confirmation
            $table->integer('skip')->nullable();
            $table->integer('konfirmasi_kedatangan')->nullable();
            $table->dateTime('tgl_konfirmasi_kedatangan')->nullable();

            // Chronic Disease & COVID Status
            $table->integer('status_kronis_akut')->nullable();
            $table->integer('status_dns')->nullable();
            $table->string('status_covid', 15)->nullable();
            $table->string('survei_rapid', 500)->nullable();
            $table->string('fix_prb', 5)->nullable();
            $table->string('status_kronis_akut_farmasi', 5)->nullable();

            // Registration Information
            $table->string('waktu_cek_in', 20)->nullable();
            $table->integer('prb')->nullable();
            $table->string('prioritas', 255)->nullable();
            $table->integer('pasien_baru')->nullable();
            $table->integer('status_jpk')->nullable();
            $table->integer('status_kasus')->nullable();
            $table->integer('antrol')->nullable();

            // Assessment & Biometrics
            $table->char('status_assesmen', 1)->nullable();
            $table->string('konsul_id', 50)->nullable();
            $table->string('biometrik', 5)->nullable();
        });

        Schema::create('rs_medis_tindakan', function (Blueprint $table) {
            // Composite Primary Key
            $table->string('medis_id', 25);
            $table->integer('seq_no');

            // Treatment Information
            $table->string('tindakan_id', 10)->nullable();
            $table->string('operasi_id', 20)->nullable();
            $table->string('persalinan_id', 20)->nullable();
            $table->string('dr_id', 20)->nullable();
            $table->dateTime('date_time')->nullable();
            $table->string('note', 4000)->nullable();
            $table->decimal('harga', 18, 0)->nullable();

            // Transaction Information
            $table->char('trx_pasien_mode', 1)->nullable();
            $table->char('bill_type', 1)->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Medical Staff Information
            $table->string('perawat_id', 20)->nullable();
            $table->char('tindakan_mode', 1)->nullable();

            // Composite Primary Key
            $table->primary(['medis_id', 'seq_no']);
        });

        Schema::create('rs_medis_detail', function (Blueprint $table) {
            $table->string('medis_id', 25);
            $table->string('detail_code', 20);

            $table->char('detail_type', 1)->nullable();
            $table->string('dr_id', 20)->nullable();
            $table->text('note')->nullable();
            $table->string('rpt_filename', 50)->nullable();
            $table->integer('seq_no')->nullable();
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('perawat_id', 20)->nullable();
            $table->string('info_01', 100)->nullable();
            $table->string('info_02', 100)->nullable();
            $table->string('info_03', 100)->nullable();
            $table->decimal('harga', 18, 0)->nullable();
        });

        // ---------- RAWAT INAP (OPNAME) ----------
        Schema::create('rs_pasien_opname', function (Blueprint $table) {
            // Opname Information
            $table->string('opname_id', 25);
            $table->string('pasien_id', 12)->nullable();
            $table->string('medis_id', 25)->nullable();
            $table->string('kamar_id', 10)->nullable();
            $table->string('rujukan_id', 10)->nullable();

            // Admission Information
            $table->dateTime('datetime_in')->nullable();
            $table->dateTime('datetime_out')->nullable();
            $table->dateTime('datetime_move')->nullable();
            $table->string('dr_in', 20)->nullable();
            $table->string('dr_out', 20)->nullable();
            $table->string('diagnosa', 512)->nullable();
            $table->char('opname_type', 1)->nullable();
            $table->string('paket_id', 10)->nullable();
            $table->string('jenis_pulang', 30)->nullable();
            $table->char('status_bayar', 1)->nullable();
            $table->dateTime('dt_condolence')->nullable();
            $table->char('tipe_tarif', 1)->nullable();

            // Additional Information
            $table->string('note', 3000)->nullable();
            $table->string('storage_id', 20)->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Referral Information
            $table->string('nama_rujukan', 100)->nullable();
            $table->string('kartu_tunggu', 500)->nullable();
            $table->string('rujukan_data_id', 10)->nullable();

            // Billing Information
            $table->string('dpjp', 255)->nullable();
            $table->string('total_perawatan', 255)->nullable();
            $table->string('total_inacbg', 255)->nullable();

            // Discharge Information
            $table->dateTime('tgl_rencana_pulang')->nullable();
            $table->text('diagnosa_cm')->nullable();
            $table->string('komplain', 1)->nullable();
            $table->string('resiko_biaya', 1)->nullable();
            $table->string('diag_komplek', 1)->nullable();
            $table->string('los', 1)->nullable();
            $table->string('psikososial', 1)->nullable();
            $table->text('intervensi')->nullable();
            $table->string('ketsep', 255)->nullable();

            // Additional Medical Information
            $table->string('penyakit_bri', 2000)->nullable();
            $table->text('kondisi_rohani')->nullable();
            $table->string('dr_pengirim', 20)->nullable();
            $table->string('alasan_dirawat', 512)->nullable();
            $table->string('catatan', 255)->nullable();

            // Verification Information
            $table->string('status_cppt_verif', 2)->nullable();
            $table->string('ket_verifikator', 100)->nullable();
            $table->dateTime('tgl_verif_verifikator')->nullable();

            // Insurance Information
            $table->string('asuransi_id', 30)->nullable();
            $table->text('saran_asuransi')->nullable();
            $table->text('saran_spi')->nullable();

            // Other Information
            $table->dateTime('datetime_boleh_pulang')->nullable();
            $table->integer('talqin')->nullable();
            $table->string('ppja', 50)->nullable();
            $table->integer('status_jpk')->nullable();
            $table->string('id_dpjp', 30)->nullable();
            $table->string('kelas_asli', 10)->nullable();
            $table->string('kelas_billing', 10)->nullable();
            $table->string('status_titip', 5)->nullable();
            $table->string('biometrik', 5)->nullable();
            $table->string('status_kamar_pasien', 255)->nullable();
            $table->dateTime('update_tgl_pulang')->nullable();
        });

        Schema::create('rs_opname_tindakan', function (Blueprint $table) {
            // Composite Primary Key
            $table->string('opname_id', 25);
            $table->integer('seq_no');

            // Treatment Information
            $table->string('tindakan_id', 10)->nullable();
            $table->string('operasi_id', 20)->nullable();
            $table->string('persalinan_id', 20)->nullable();
            $table->string('dr_id', 20)->nullable();
            $table->dateTime('date_time')->nullable();
            $table->text('note')->nullable();
            $table->decimal('harga', 18, 0)->nullable();

            // Transaction Information
            $table->char('trx_pasien_mode', 1)->nullable();
            $table->char('bill_type', 1)->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Medical Staff Information
            $table->string('perawat_id', 20)->nullable();
            $table->char('tindakan_mode', 1)->nullable();

            // Additional Information
            $table->string('kamar_id', 10)->nullable();
            $table->string('kelas_billing', 25)->nullable();
            $table->string('asuransi_id', 25)->nullable();

            // Composite Primary Key
            $table->primary(['opname_id', 'seq_no']);
        });

        Schema::create('rs_opname_detail', function (Blueprint $table) {
            $table->string('opname_id', 25);
            $table->string('detail_code', 20);
            $table->char('detail_type', 1)->nullable();
            $table->string('dr_id', 20)->nullable();
            $table->string('note', 4000)->nullable();
            $table->string('rpt_filename', 50)->nullable();
            $table->integer('seq_no');
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('perawat_id', 20)->nullable();
            $table->string('info_01', 100)->nullable();
            $table->string('info_02', 100)->nullable();
            $table->string('info_03', 100)->nullable();
            $table->decimal('harga', 18, 0)->nullable();

            $table->primary(['opname_id', 'seq_no']);
        });
    }

    /**
     * Create the SQL Server tables using the reference column types.
     */
    private function createSqlServerTables(): void
    {
        $sql = file_get_contents(database_path('schema/reference.sql'));

        foreach (['rs_user', 'rs_group', 'rs_group_menu'] as $table) {
            $sql = preg_replace('/CREATE TABLE \['.$table.'\] \(.*?\n\);\s*/is', '', $sql);
        }

        foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
            $statement = trim($statement);

            if ($statement !== '') {
                DB::statement($statement);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rs_opname_detail');
        Schema::dropIfExists('rs_opname_tindakan');
        Schema::dropIfExists('rs_pasien_opname');
        Schema::dropIfExists('rs_medis_detail');
        Schema::dropIfExists('rs_medis_tindakan');
        Schema::dropIfExists('rs_pasien_medis');
        Schema::dropIfExists('rs_medical_record');
        Schema::dropIfExists('rs_param');
        Schema::dropIfExists('rs_pasien');
        Schema::dropIfExists('rs_log_login_dokter');
        Schema::dropIfExists('rs_log_login');
        Schema::dropIfExists('rs_menu');
    }
};
