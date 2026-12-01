<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_sumatif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tp_id')->constrained('tp_lingkup_materi')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->timestamps();
            $table->unique(['tp_id', 'siswa_id']);
            $table->index('siswa_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE nilai_sumatif ADD CONSTRAINT nilai_sumatif_nilai_check CHECK (nilai >= 0 AND nilai <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_sumatif');
    }
};
