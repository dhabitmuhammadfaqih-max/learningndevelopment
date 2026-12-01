<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan perubahan tanggapan penilaian (Penilai / Atasan Penilai) yang
 * harus disetujui HRD dulu sebelum benar-benar mengubah data. Lihat
 * App\Models\EvaluationEditRequest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_edit_requests', function (Blueprint $table) {
            $table->id();
            // penilai_pegawai | atasan_pegawai | penilai_pejabat | atasan_pejabat
            $table->string('type', 30);
            // id baris di tabel sesuai type (evaluations, supervisor_feedbacks,
            // official_evaluations, official_supervisor_feedbacks).
            $table->unsignedBigInteger('target_id');
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            // Pegawai/pejabat yang dinilai.
            $table->foreignId('subject_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->text('alasan');
            $table->json('old_values');
            $table->json('new_values');
            // pending | approved | rejected
            $table->string('status', 12)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['type', 'target_id', 'status']);
            $table->index(['status', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_edit_requests');
    }
};
