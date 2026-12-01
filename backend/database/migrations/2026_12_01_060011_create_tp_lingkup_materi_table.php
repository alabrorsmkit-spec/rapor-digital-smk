<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tp_lingkup_materi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_mapel_kelas_id')->constrained('guru_mapel_kelas')->cascadeOnDelete();
            $table->smallInteger('urutan'); // TP/LM Ke-1, Ke-2, dst.
            $table->text('ringkasan_html'); // hasil Quill, tersanitasi server
            $table->text('ringkasan_plain');
            $table->decimal('batas_ketercapaian', 5, 2)->default(75);
            $table->timestamps();
            $table->unique(['guru_mapel_kelas_id', 'urutan']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE tp_lingkup_materi ADD CONSTRAINT tp_batas_check CHECK (batas_ketercapaian >= 0 AND batas_ketercapaian <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tp_lingkup_materi');
    }
};
