<?php

namespace App\Console\Commands;

use App\Models\LearningRequest;
use App\Models\LearningTraining;
use App\Models\Notification;
use Illuminate\Console\Command;

class LearningReminder extends Command
{
    protected $signature = 'learning:remind';

    protected $description = 'Kirim pengingat jadwal pelatihan (H-7, H-1, hari-H) ke peserta yang disetujui.';

    public function handle(): int
    {
        $labels = [7 => 'H-7', 1 => 'H-1', 0 => 'hari ini'];
        $sent = 0;

        foreach ($labels as $days => $label) {
            $date = now()->addDays($days)->toDateString();

            $trainings = LearningTraining::where('is_draft', false)
                ->whereNull('planned_month')
                ->whereDate('start_date', $date)
                ->with(['requests' => fn ($query) => $query
                    ->where('is_registration', true)
                    ->whereIn('status', [LearningRequest::STATUS_APPROVED, LearningRequest::STATUS_PRESENT])
                    ->where(fn ($query) => $query
                        ->whereNull('last_reminder_at')
                        ->orWhere('last_reminder_at', '<', now()->startOfDay()))])
                ->get();

            foreach ($trainings as $training) {
                foreach ($training->requests as $request) {
                    Notification::create([
                        'user_id' => $request->proposer_id,
                        'title' => "Pengingat Pelatihan {$label}",
                        'body' => "Pelatihan {$training->title} dimulai {$label} ({$training->start_date->format('d-m-Y')}).",
                        'url' => route('learning.show', $training),
                    ]);

                    $request->update(['last_reminder_at' => now()]);
                    $sent++;
                }
            }
        }

        $this->info("Pengingat terkirim: {$sent}");

        return self::SUCCESS;
    }
}
