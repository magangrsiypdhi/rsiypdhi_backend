<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ---------- USER & AKSES ----------
        Schema::create('rs_menu', function (Blueprint $table) {
            $table->string('menu_id')->primary();
            $table->string('menu_name');
            $table->string('parent_menu')->nullable();
            $table->string('menu_form')->nullable();
            $table->string('menu_url')->nullable();
            $table->integer('menu_no')->nullable();
            $table->string('menu_image')->nullable();
            $table->integer('menu_level')->nullable();
            $table->string('active_status')->default('1');
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('dir')->nullable();
            $table->text('setting_user')->nullable();
        });

        Schema::create('rs_log_login', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('username')->index();
            $table->dateTime('jam_login');
            $table->string('versi_simrs')->nullable();
            $table->dateTime('jam_logout')->nullable();
            $table->string('ip_address', 45)->nullable();
        });

        Schema::create('rs_log_login_dokter', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('rs_user', 'user_id')->cascadeOnDelete();
            $table->dateTime('jam_login');
            $table->dateTime('jadwal_mulai')->nullable();
            $table->dateTime('jadwal_selesai')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('code')->nullable();
            $table->string('ip_address', 45)->nullable();
        });

        // ---------- PASIEN ----------
        Schema::create('rs_pasien', function (Blueprint $table) {
            $table->uuid('pasien_id')->primary();
            $table->string('no_rm')->unique();
            $table->string('tipe_pasien')->nullable();
            $table->string('dr_id')->nullable();
            $table->string('name');
            $table->string('family_name')->nullable();
            $table->text('address')->nullable();
            $table->string('prop_id')->nullable();
            $table->string('kab_id')->nullable();
            $table->string('kec_id')->nullable();
            $table->string('kel_id')->nullable();
            $table->string('postcode')->nullable();
            $table->string('tempat_lahir')->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->integer('umur')->nullable();
            $table->string('gol_darah')->nullable();
            $table->decimal('berat', 8, 2)->nullable();
            $table->decimal('tinggi', 8, 2)->nullable();
            $table->string('agama_id')->nullable();
            $table->string('gender')->nullable();
            $table->string('status_kawin')->nullable();
            $table->string('pasangan')->nullable();
            $table->string('warga_negara')->nullable();
            $table->string('nama_ayah')->nullable();
            $table->string('nama_ibu')->nullable();
            $table->string('pend_id')->nullable();
            $table->string('pek_id')->nullable();
            $table->string('ras_id')->nullable();
            $table->string('telephone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->dateTime('tgl_daftar')->nullable();
            $table->string('asuransi_id')->nullable();
            $table->string('prsh_id')->nullable();
            $table->string('kelas_asuransi')->nullable();
            $table->string('jenis_anggota')->nullable();
            $table->string('no_asuransi')->nullable();
            $table->string('asuransi_type_id')->nullable();
            $table->text('asuransi_info')->nullable();
            $table->string('asuransi_parent')->nullable();
            $table->string('asuransi_polis')->nullable();
            $table->string('rm_pos')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('status_rm')->nullable();
            $table->string('status_drm')->nullable();
            $table->string('status_daftar')->nullable();
            $table->text('alergi')->nullable();
            $table->string('status_covid')->nullable();
            $table->dateTime('tgl_kematian')->nullable();
            $table->dateTime('tgl_akhir_ralan')->nullable();
            $table->dateTime('tgl_akhir_ranap')->nullable();
            $table->uuid('medis_id_akhir_ralan')->nullable();
            $table->uuid('opname_id_akhir_ranap')->nullable();
            $table->string('no_passport')->nullable();
            $table->text('prmrj')->nullable();
            $table->string('email_asli')->nullable();
            $table->string('user_mobile')->nullable();
            $table->string('validasi_nik')->nullable();
            $table->string('validasi_hp')->nullable();
            $table->string('panggilan')->nullable();
            $table->string('ihs')->nullable();
            $table->string('mobile_jkn')->nullable();
            $table->string('status_aktif')->nullable();
            $table->string('ket_status')->nullable();
            $table->dateTime('tgl_non_aktif')->nullable();
            $table->string('nik_ibu')->nullable();
        });

        Schema::create('rs_medical_record', function (Blueprint $table) {
            $table->uuid('pasien_id');
            $table->integer('seq_no');
            $table->text('data_medis')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('dt_record')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('dr_id')->nullable();
            $table->string('diagnosa_id')->nullable();
            $table->integer('seq_no1')->nullable();

            $table->primary(['pasien_id', 'seq_no']);
            $table->foreign('pasien_id')->references('pasien_id')->on('rs_pasien')->cascadeOnDelete();
        });

        // ---------- RAWAT JALAN (MEDIS) ----------
        Schema::create('rs_pasien_medis', function (Blueprint $table) {
            $table->uuid('medis_id')->primary();
            $table->uuid('pasien_id');
            $table->string('dr_id')->nullable();
            $table->string('poli_id')->nullable();
            $table->string('radio_id')->nullable();
            $table->string('lab_id')->nullable();
            $table->text('diagnosa')->nullable();
            $table->string('status_bayar')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('datetime_medis')->nullable();
            $table->string('medis_type')->nullable();
            $table->string('medis_trx_type')->nullable();
            $table->string('paket_id')->nullable();
            $table->string('storage_id')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('rujukan_id')->nullable();
            $table->string('nama_rujukan')->nullable();
            $table->string('rujukan_data_id')->nullable();
            $table->string('antrian')->nullable();
            $table->string('trranap')->nullable();
            $table->string('norujukan')->nullable();
            $table->dateTime('tglrujukan')->nullable();
            $table->uuid('opname_id')->nullable();
            $table->string('tensi')->nullable();
            $table->string('nadi')->nullable();
            $table->string('suhu')->nullable();
            $table->string('respirasi')->nullable();
            $table->string('bb')->nullable();
            $table->string('tb')->nullable();
            $table->string('ketsep')->nullable();
            $table->string('nyeri')->nullable();
            $table->text('subjektif')->nullable();
            $table->string('status_antri')->nullable();
            $table->string('status_berkas')->nullable();
            $table->string('lk')->nullable();
            $table->text('catatan')->nullable();
            $table->string('potensi_prb')->nullable();
            $table->string('srb')->nullable();
            $table->string('status_srb')->nullable();
            $table->string('asuransi_id')->nullable();
            $table->dateTime('tgl_cetak_checklist')->nullable();
            $table->dateTime('tgl_diperiksa_dokter')->nullable();
            $table->text('prmrj')->nullable();
            $table->string('group_antrian')->nullable();
            $table->string('status_panggil_antri')->nullable();
            $table->string('skip')->nullable();
            $table->string('konfirmasi_kedatangan')->nullable();
            $table->dateTime('tgl_konfirmasi_kedatangan')->nullable();
            $table->string('status_kronis_akut')->nullable();
            $table->string('status_dns')->nullable();
            $table->string('status_covid')->nullable();
            $table->string('survei_rapid')->nullable();
            $table->string('fix_prb')->nullable();
            $table->string('status_kronis_akut_farmasi')->nullable();
            $table->dateTime('waktu_cek_in')->nullable();
            $table->string('prb')->nullable();
            $table->string('prioritas')->nullable();
            $table->string('pasien_baru')->nullable();
            $table->string('status_jpk')->nullable();
            $table->string('status_kasus')->nullable();
            $table->string('antrol')->nullable();
            $table->string('status_assesmen')->nullable();
            $table->string('konsul_id')->nullable();
            $table->string('biometrik')->nullable();

            $table->foreign('pasien_id')->references('pasien_id')->on('rs_pasien')->cascadeOnDelete();
        });

        Schema::create('rs_medis_tindakan', function (Blueprint $table) {
            $table->uuid('medis_id');
            $table->integer('seq_no');
            $table->string('tindakan_id')->nullable();
            $table->string('operasi_id')->nullable();
            $table->string('persalinan_id')->nullable();
            $table->string('dr_id')->nullable();
            $table->dateTime('date_time')->nullable();
            $table->text('note')->nullable();
            $table->decimal('harga', 15, 2)->nullable();
            $table->string('trx_pasien_mode')->nullable();
            $table->string('bill_type')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('perawat_id')->nullable();
            $table->string('tindakan_mode')->nullable();

            $table->primary(['medis_id', 'seq_no']);
            $table->foreign('medis_id')->references('medis_id')->on('rs_pasien_medis')->cascadeOnDelete();
        });

        Schema::create('rs_medis_detail', function (Blueprint $table) {
            $table->uuid('medis_id');
            $table->integer('seq_no');
            $table->string('detail_code')->nullable();
            $table->string('detail_type')->nullable();
            $table->string('dr_id')->nullable();
            $table->text('note')->nullable();
            $table->string('rpt_filename')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('perawat_id')->nullable();
            $table->string('info_01')->nullable();
            $table->string('info_02')->nullable();
            $table->string('info_03')->nullable();
            $table->decimal('harga', 15, 2)->nullable();

            $table->primary(['medis_id', 'seq_no']);
            $table->foreign('medis_id')->references('medis_id')->on('rs_pasien_medis')->cascadeOnDelete();
        });

        // ---------- RAWAT INAP (OPNAME) ----------
        Schema::create('rs_pasien_opname', function (Blueprint $table) {
            $table->uuid('opname_id')->primary();
            $table->uuid('pasien_id');
            $table->uuid('medis_id')->nullable();
            $table->string('kamar_id')->nullable();
            $table->string('rujukan_id')->nullable();
            $table->dateTime('datetime_in')->nullable();
            $table->dateTime('datetime_out')->nullable();
            $table->dateTime('datetime_move')->nullable();
            $table->string('dr_in')->nullable();
            $table->string('dr_out')->nullable();
            $table->text('diagnosa')->nullable();
            $table->string('opname_type')->nullable();
            $table->string('paket_id')->nullable();
            $table->string('jenis_pulang')->nullable();
            $table->string('status_bayar')->nullable();
            $table->dateTime('dt_condolence')->nullable();
            $table->string('tipe_tarif')->nullable();
            $table->text('note')->nullable();
            $table->string('storage_id')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('nama_rujukan')->nullable();
            $table->string('kartu_tunggu')->nullable();
            $table->string('rujukan_data_id')->nullable();
            $table->string('dpjp')->nullable();
            $table->decimal('total_perawatan', 15, 2)->nullable();
            $table->decimal('total_inacbg', 15, 2)->nullable();
            $table->dateTime('tgl_rencana_pulang')->nullable();
            $table->string('diagnosa_cm')->nullable();
            $table->text('komplain')->nullable();
            $table->string('resiko_biaya')->nullable();
            $table->string('diag_komplek')->nullable();
            $table->integer('los')->nullable();
            $table->text('psikososial')->nullable();
            $table->text('intervensi')->nullable();
            $table->string('ketsep')->nullable();
            $table->string('penyakit_bri')->nullable();
            $table->string('kondisi_rohani')->nullable();
            $table->string('dr_pengirim')->nullable();
            $table->text('alasan_dirawat')->nullable();
            $table->text('catatan')->nullable();
            $table->string('status_cppt_verif')->nullable();
            $table->string('ket_verifikator')->nullable();
            $table->dateTime('tgl_verif_verifikator')->nullable();
            $table->string('asuransi_id')->nullable();
            $table->text('saran_asuransi')->nullable();
            $table->text('saran_spi')->nullable();
            $table->dateTime('datetime_boleh_pulang')->nullable();
            $table->string('talqin')->nullable();
            $table->string('ppja')->nullable();
            $table->string('status_jpk')->nullable();
            $table->string('id_dpjp')->nullable();
            $table->string('kelas_asli')->nullable();
            $table->string('kelas_billing')->nullable();
            $table->string('status_titip')->nullable();
            $table->string('biometrik')->nullable();
            $table->string('status_kamar_pasien')->nullable();
            $table->dateTime('update_tgl_pulang')->nullable();

            $table->foreign('pasien_id')->references('pasien_id')->on('rs_pasien')->cascadeOnDelete();
        });

        Schema::create('rs_opname_tindakan', function (Blueprint $table) {
            $table->uuid('opname_id');
            $table->integer('seq_no');
            $table->string('tindakan_id')->nullable();
            $table->string('operasi_id')->nullable();
            $table->string('persalinan_id')->nullable();
            $table->string('dr_id')->nullable();
            $table->dateTime('date_time')->nullable();
            $table->text('note')->nullable();
            $table->decimal('harga', 15, 2)->nullable();
            $table->string('trx_pasien_mode')->nullable();
            $table->string('bill_type')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('perawat_id')->nullable();
            $table->string('tindakan_mode')->nullable();
            $table->string('kamar_id')->nullable();
            $table->string('kelas_billing')->nullable();
            $table->string('asuransi_id')->nullable();

            $table->primary(['opname_id', 'seq_no']);
            $table->foreign('opname_id')->references('opname_id')->on('rs_pasien_opname')->cascadeOnDelete();
        });

        Schema::create('rs_opname_detail', function (Blueprint $table) {
            $table->uuid('opname_id');
            $table->integer('seq_no');
            $table->string('detail_code')->nullable();
            $table->string('detail_type')->nullable();
            $table->string('dr_id')->nullable();
            $table->text('note')->nullable();
            $table->string('rpt_filename')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('perawat_id')->nullable();
            $table->string('info_01')->nullable();
            $table->string('info_02')->nullable();
            $table->string('info_03')->nullable();
            $table->decimal('harga', 15, 2)->nullable();

            $table->primary(['opname_id', 'seq_no']);
            $table->foreign('opname_id')->references('opname_id')->on('rs_pasien_opname')->cascadeOnDelete();
        });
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
        Schema::dropIfExists('rs_pasien');
        Schema::dropIfExists('rs_log_login_dokter');
        Schema::dropIfExists('rs_log_login');
        Schema::dropIfExists('rs_menu');
    }
};
