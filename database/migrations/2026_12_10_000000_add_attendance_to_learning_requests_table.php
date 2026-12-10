<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->timestamp('attended_at')->nullable()->after('decided_at');
            $table->text('attendance_note')->nullable()->after('attended_at');
            $table->foreignId('attendance_marked_by')->nullable()->after('attendance_note')
                ->constrained('users')->nullOnDelete();
            $table->index(['training_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->dropForeign(['attendance_marked_by']);
            $table->dropIndex(['training_id', 'status']);
            $table->dropColumn(['attended_at', 'attendance_note', 'attendance_marked_by']);
        });
    }
};
