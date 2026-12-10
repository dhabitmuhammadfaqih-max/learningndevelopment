<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            // all | department | person
            $table->string('visibility_type', 20)->default('all')->after('quota');
            $table->string('visibility_department')->nullable()->after('visibility_type');
        });

        Schema::create('learning_training_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_training_id')->constrained('learning_trainings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['learning_training_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_training_user');

        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn(['visibility_type', 'visibility_department']);
        });
    }
};
