<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 9)->unique(); // format 2026/2027
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        // Hanya satu tahun ajaran boleh aktif (unique partial index, PostgreSQL).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX tahun_ajaran_satu_aktif ON tahun_ajaran (is_active) WHERE is_active');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tahun_ajaran');
    }
};
