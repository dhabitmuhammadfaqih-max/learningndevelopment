<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->unsignedSmallInteger('planned_year')->nullable()->after('description');
            $table->unsignedTinyInteger('planned_month')->nullable()->after('planned_year');
        });
    }

    public function down(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn(['planned_year', 'planned_month']);
        });
    }
};
