<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('start_date');
            $table->time('end_time')->nullable()->after('end_date');
        });

        Schema::table('learning_requests', function (Blueprint $table) {
            $table->time('proposed_start_time')->nullable()->after('proposed_start_date');
            $table->time('proposed_end_time')->nullable()->after('proposed_end_date');
        });
    }

    public function down(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time']);
        });

        Schema::table('learning_requests', function (Blueprint $table) {
            $table->dropColumn(['proposed_start_time', 'proposed_end_time']);
        });
    }
};
