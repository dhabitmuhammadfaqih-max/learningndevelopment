<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_training_id')->constrained('learning_trainings')->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 20)->default('file'); // file | link
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('url', 2048)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('learning_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_training_id')->constrained('learning_trainings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating_material');
            $table->unsignedTinyInteger('rating_trainer');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['learning_training_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_feedbacks');
        Schema::dropIfExists('learning_materials');
    }
};
