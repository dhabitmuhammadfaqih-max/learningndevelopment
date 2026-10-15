<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penilaian pegawai pindah dari skala 0-100 ke skala 1-4 per aspek.
     * - evaluations.rubrik_versi : 'skala100' (data lama, default) atau
     *   'skala4' (penilaian baru). Kolom `score` tetap 0-100 (hasil
     *   konversi) supaya index I/A/B/C/D, PDF, dan laporan tidak berubah.
     * - evaluation_notes : catatan (teks dan/atau satu file bukti) per
     *   aspek penilaian.
     */
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->string('rubrik_versi', 16)->default('skala100');
        });

        Schema::create('evaluation_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->string('aspek', 64);
            $table->text('catatan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'aspek']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_notes');

        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn('rubrik_versi');
        });
    }
};
