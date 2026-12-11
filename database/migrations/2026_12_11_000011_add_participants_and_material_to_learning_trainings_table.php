<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->text('participants_text')->nullable()->after('description');
            $table->text('training_material')->nullable()->after('participants_text');
            $table->date('start_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn(['participants_text', 'training_material']);
            $table->date('start_date')->nullable(false)->change();
        });
    }
};
