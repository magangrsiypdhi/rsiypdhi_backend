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
        Schema::dropIfExists('rs_group_menu');
        Schema::dropIfExists('rs_group');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');

        if (DB::connection()->getDriverName() === 'sqlsrv') {
            $reference = file_get_contents(database_path('schema/reference.sql'));

            foreach (['rs_group', 'rs_group_menu'] as $table) {
                if (preg_match('/CREATE TABLE \['.$table.'\] \(.*?\n\);/is', $reference, $matches) !== 1) {
                    throw new RuntimeException("{$table} definition was not found in the reference schema.");
                }

                DB::statement($matches[0]);
            }

            return;
        }

        Schema::create('rs_group', function (Blueprint $table) {
            $table->string('group_id', 10);
            $table->string('group_name', 100)->nullable();
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            $table->primary('group_id');
        });

        Schema::create('rs_group_menu', function (Blueprint $table) {
            $table->string('group_id', 10);
            $table->string('menu_id', 20);
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            $table->primary(['group_id', 'menu_id']);
            $table->foreign('group_id')->references('group_id')->on('rs_group');
            $table->foreign('menu_id')->references('menu_id')->on('rs_menu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rs_group_menu');
        Schema::dropIfExists('rs_group');
    }
};
