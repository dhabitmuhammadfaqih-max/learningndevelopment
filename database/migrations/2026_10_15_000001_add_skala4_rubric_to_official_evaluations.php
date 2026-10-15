<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Versi pejabat dari add_skala4_rubric_to_evaluations: penilaian
     * pejabat (OfficialEvaluation) memakai skor 1-4 per aspek plus
     * catatan/file per aspek. `score` tetap 0-100 (hasil konversi).
     */
    public function up(): void
    {
        Schema::table('official_evaluations', function (Blueprint $table) {
            $table->string('rubrik_versi', 16)->default('skala100');
        });

        Schema::create('official_evaluation_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('official_evaluation_id')->constrained('official_evaluations')->cascadeOnDelete();
            $table->string('aspek', 64);
            $table->text('catatan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();

            $table->unique(['official_evaluation_id', 'aspek'], 'oen_eval_aspek_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_evaluation_notes');

        Schema::table('official_evaluations', function (Blueprint $table) {
            $table->dropColumn('rubrik_versi');
        });
    }
};
