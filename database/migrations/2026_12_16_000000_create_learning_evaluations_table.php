<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Form EVALUASI PELATIHAN (FRM.HRD.01.13) versi web.
 *
 * Satu baris = satu form milik satu peserta untuk satu training. Baris baru
 * dibuat saat peserta mengirim form (tidak ada draft), jadi status "Belum
 * diisi" dihitung dari peserta yang belum punya baris di tabel ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_training_id')->constrained('learning_trainings')->cascadeOnDelete();
            // Pendaftaran peserta yang menjadi dasar evaluasi ini (opsional:
            // bisa kosong kalau baris pendaftaran dihapus).
            $table->foreignId('learning_request_id')->nullable()->constrained('learning_requests')->nullOnDelete();
            $table->foreignId('participant_id')->constrained('users')->cascadeOnDelete();
            // Atasan penilai: users.supervisor_id peserta, disalin saat submit.
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->text('training_goal');
            // [{"plan": "...", "realization": "..."}] maksimal 10 baris.
            // Target realisasi TIDAK disimpan per baris: satu tanggal otomatis
            // 6 bulan setelah pelatihan (lihat LearningEvaluation::dueDateFor()).
            $table->json('work_plans');
            $table->text('creative_idea')->nullable();

            $table->date('review_date')->nullable();
            // Kode pilihan "Dievaluasi oleh" (boleh lebih dari satu).
            $table->json('evaluation_codes')->nullable();
            $table->text('supervisor_comment')->nullable();

            $table->timestamp('participant_submitted_at')->nullable();
            $table->timestamp('supervisor_submitted_at')->nullable();

            // HRD membuka kembali form supaya peserta/atasan bisa memperbaiki.
            $table->timestamp('reopened_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['learning_training_id', 'participant_id']);
            $table->index(['supervisor_id', 'supervisor_submitted_at']);
            $table->index(['participant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_evaluations');
    }
};
