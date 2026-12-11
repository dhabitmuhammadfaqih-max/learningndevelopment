<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_post_test_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_training_id')->constrained('learning_trainings')->cascadeOnDelete();
            $table->text('question');
            $table->string('option_a');
            $table->string('option_b');
            $table->string('option_c');
            $table->string('option_d');
            $table->char('correct_option', 1);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['learning_training_id', 'position']);
        });

        Schema::create('learning_post_test_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_training_id')->constrained('learning_trainings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->unsignedInteger('correct_count');
            $table->unsignedInteger('question_count');
            $table->json('answers')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->unique(['learning_training_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_post_test_attempts');
        Schema::dropIfExists('learning_post_test_questions');
    }
};
