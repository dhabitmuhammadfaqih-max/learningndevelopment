<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->timestamp('last_reminder_at')->nullable()->after('attendance_marked_by');
        });
    }

    public function down(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->dropColumn('last_reminder_at');
        });
    }
};
