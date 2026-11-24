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
        Schema::create('rs_user', function (Blueprint $table) {
            $table->uuid('user_id')->primary();
            $table->string('group_id')->nullable();
            $table->string('user_name')->unique();
            $table->string('password');
            $table->string('login_status')->default('0');
            $table->dateTime('last_login')->nullable();
            $table->string('lock_status')->default('0');
            $table->string('change_password')->default('0');
            $table->dateTime('password_date')->nullable();
            $table->string('user_rule')->nullable();
            $table->string('modiby')->nullable();
            $table->dateTime('modidate')->nullable();
            $table->string('default_poli')->nullable();
            $table->string('default_bangsal')->nullable();
            $table->string('dr_id')->nullable();
            $table->string('perawat_id')->nullable();
            $table->string('md5')->nullable();
            $table->string('nik_karyawan')->nullable();
            $table->string('user_asli')->nullable();
            $table->text('menu_user')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('rs_user', 'user_id')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('rs_user');
    }
};
