<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_requests', function (Blueprint $table) {
            $table->id();
            // Terisi untuk pendaftaran pelatihan INTERNAL. Untuk usulan
            // EXTERNAL dibiarkan null sampai HRD menyetujui & membuat
            // training-nya (lihat LearningController::approve()).
            $table->foreignId('training_id')->nullable()->constrained('learning_trainings')->nullOnDelete();
            $table->string('type', 20);
            $table->string('candidate_name');
            $table->foreignId('proposer_id')->constrained('users')->cascadeOnDelete();
            $table->string('proposer_nik')->nullable();
            $table->string('training_title');
            $table->date('proposed_start_date');
            $table->date('proposed_end_date')->nullable();
            $table->string('unit_kerja')->nullable();
            $table->unsignedBigInteger('estimated_price')->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index(['proposer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_requests');
    }
};