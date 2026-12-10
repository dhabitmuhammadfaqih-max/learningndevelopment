<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_training_id')->constrained('learning_trainings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('number')->unique();
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->unique(['learning_training_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_certificates');
    }
};
