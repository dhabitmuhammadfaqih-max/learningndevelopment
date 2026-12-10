<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('location')->nullable();
            $table->unsignedInteger('quota')->nullable();
            $table->string('flyer_path')->nullable();
            $table->timestamps();
            $table->index(['type', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_trainings');
    }
};