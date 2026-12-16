<?php

use App\Models\LearningEvaluation;
use App\Models\LearningRequest;
use App\Models\LearningTraining;
use App\Models\User;
use App\Support\LearningEvaluationExcel;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

function evalTraining(array $overrides = []): LearningTraining
{
    $hrd = User::factory()->create(['role' => 'hrd']);

    return LearningTraining::create(array_merge([
        'created_by' => $hrd->id,
        'type' => 'internal',
        'title' => 'Pelatihan Keselamatan Kerja',
        'start_date' => now()->subMonth()->toDateString(),
        'location' => 'Ruang Meeting',
        'quota' => 20,
    ], $overrides));
}

function evalParticipant(LearningTraining $training, ?User $supervisor = null, array $userOverrides = []): array
{
    $participant = User::factory()->create(array_merge([
        'role' => 'pegawai',
        'nik' => '320101',
        'unit_kerja' => 'Produksi',
        'jabatan' => 'Operator',
        'supervisor_id' => $supervisor?->id,
    ], $userOverrides));

    $registration = LearningRequest::create([
        'training_id' => $training->id,
        'type' => 'internal',
        'is_registration' => true,
        'candidate_name' => $participant->name,
        'proposer_id' => $participant->id,
        'proposer_nik' => $participant->nik,
        'training_title' => $training->title,
        'proposed_start_date' => $training->start_date->toDateString(),
        'unit_kerja' => $participant->unit_kerja,
        'status' => LearningRequest::STATUS_APPROVED,
    ]);

    return [$participant, $registration];
}

function evalPayload(array $overrides = []): array
{
    return array_merge([
        'training_goal' => 'Menerapkan prosedur keselamatan kerja di area produksi.',
        'creative_idea' => 'Membuat kartu pengingat APD di setiap lini.',
        'work_plans' => [
            ['plan' => 'Memeriksa APD sebelum bekerja', 'target_date' => '2026-08-31'],
            ['plan' => 'Melaporkan potensi bahaya ke atasan', 'target_date' => '2026-08-31'],
        ],
    ], $overrides);
}

it('menghitung batas pengembalian 6 bulan tanpa overflow akhir bulan', function () {
    $training = evalTraining(['start_date' => '2026-08-31']);

    expect(LearningEvaluation::dueDateFor($training)->toDateString())->toBe('2027-02-28');

    $training->update(['start_date' => '2026-08-15']);

    expect(LearningEvaluation::dueDateFor($training->fresh())->toDateString())->toBe('2027-02-15');
});

it('menyimpan beberapa kode evaluasi atasan sekaligus', function () {
    $supervisor = User::factory()->create(['role' => 'pejabat', 'jabatan' => 'Manager Produksi']);
    $training = evalTraining(['start_date' => '2026-08-31']);
    [$participant] = evalParticipant($training, $supervisor);

    $this->actingAs($participant)
        ->post(route('learning.evaluations.store', $training), evalPayload())
        ->assertRedirect(route('learning.evaluations.index'));

    $evaluation = LearningEvaluation::firstOrFail();

    $this->actingAs($supervisor)
        ->post(route('learning.evaluations.supervisor.store', $evaluation), [
            'realizations' => ['Sudah rutin dilakukan', 'Belum konsisten'],
            'review_date' => '2026-09-10',
            'evaluation_codes' => ['tanpa_pantauan_ketat', 'memberi_training'],
            'supervisor_comment' => 'Perlu pendampingan satu bulan.',
        ])
        ->assertRedirect(route('learning.evaluations.index'));

    $evaluation = $evaluation->fresh();

    expect($evaluation->evaluation_codes)->toBe(['tanpa_pantauan_ketat', 'memberi_training'])
        ->and($evaluation->isDone())->toBeTrue()
        ->and($evaluation->work_plans[0]['realization'])->toBe('Sudah rutin dilakukan')
        ->and($evaluation->dueDate()->toDateString())->toBe('2027-02-28');
});

it('mengisi atasan otomatis dari supervisor_id peserta', function () {
    $supervisor = User::factory()->create(['role' => 'pejabat']);
    $training = evalTraining();
    [$participant] = evalParticipant($training, $supervisor);

    $this->actingAs($participant)->post(route('learning.evaluations.store', $training), evalPayload());

    expect(LearningEvaluation::firstOrFail()->supervisor_id)->toBe($supervisor->id);
});

it('menolak peserta yang mengisi sebelum tanggal pelatihan', function () {
    $training = evalTraining(['start_date' => now()->addDays(3)->toDateString()]);
    [$participant] = evalParticipant($training);

    $this->actingAs($participant)
        ->post(route('learning.evaluations.store', $training), evalPayload())
        ->assertForbidden();

    expect(LearningEvaluation::count())->toBe(0);
});

it('menolak peserta untuk pelatihan yang bukan miliknya', function () {
    $training = evalTraining();
    [, $registration] = evalParticipant($training);
    $other = User::factory()->create(['role' => 'pegawai']);

    $this->actingAs($other)
        ->get(route('learning.evaluations.form', $training))
        ->assertForbidden();

    $this->actingAs($other)
        ->post(route('learning.evaluations.store', $training), evalPayload())
        ->assertForbidden();

    expect($registration->id)->toBeInt();
});

it('menolak atasan lain mengisi bagian atasan', function () {
    $supervisor = User::factory()->create(['role' => 'pejabat']);
    $otherSupervisor = User::factory()->create(['role' => 'pejabat']);
    $training = evalTraining();
    [$participant] = evalParticipant($training, $supervisor);

    $this->actingAs($participant)->post(route('learning.evaluations.store', $training), evalPayload());
    $evaluation = LearningEvaluation::firstOrFail();

    $this->actingAs($otherSupervisor)
        ->get(route('learning.evaluations.supervisor', $evaluation))
        ->assertForbidden();

    $this->actingAs($otherSupervisor)
        ->post(route('learning.evaluations.supervisor.store', $evaluation), [
            'review_date' => '2026-09-10',
            'evaluation_codes' => ['belum_sesuai_materi'],
        ])
        ->assertForbidden();
});

it('hanya hrd yang bisa mengunduh excel evaluasi', function () {
    $supervisor = User::factory()->create(['role' => 'pejabat']);
    $training = evalTraining();
    [$participant] = evalParticipant($training, $supervisor);

    $this->actingAs($participant)->post(route('learning.evaluations.store', $training), evalPayload());
    $evaluation = LearningEvaluation::firstOrFail();

    $this->actingAs($participant)
        ->get(route('admin.learning.evaluations.export', $evaluation))
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->get(route('admin.learning.evaluations.export', $evaluation))
        ->assertForbidden();
});

it('tidak menulis teks berawalan sama dengan sebagai formula excel', function () {
    $supervisor = User::factory()->create(['role' => 'pejabat']);
    $training = evalTraining();
    [$participant] = evalParticipant($training, $supervisor);

    $this->actingAs($participant)->post(route('learning.evaluations.store', $training), evalPayload([
        'training_goal' => '=HYPERLINK("http://evil.test","klik")',
        'work_plans' => [['plan' => '+SUM(1,2)', 'target_date' => '2026-08-31']],
    ]));

    $evaluation = LearningEvaluation::with(['training', 'participant', 'supervisor'])->firstOrFail();
    $worksheet = LearningEvaluationExcel::form($evaluation)->getActiveSheet();
    $formulaCells = 0;

    foreach ($worksheet->getCellCollection()->getCoordinates() as $coordinate) {
        $cell = $worksheet->getCell($coordinate);
        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
            $formulaCells++;
        }
        if (is_string($cell->getValue()) && str_contains($cell->getValue(), 'HYPERLINK')) {
            expect($cell->getValue())->toStartWith("'=");
        }
        if (is_string($cell->getValue()) && str_contains($cell->getValue(), 'SUM(1,2)')) {
            expect($cell->getValue())->toStartWith("'+");
        }
    }

    expect($formulaCells)->toBe(0);
});

it('menulis file excel yang bisa dibaca ulang tanpa formula', function () {
    $supervisor = User::factory()->create(['role' => 'pejabat']);
    $training = evalTraining();
    [$participant] = evalParticipant($training, $supervisor);

    $this->actingAs($participant)->post(route('learning.evaluations.store', $training), evalPayload([
        'training_goal' => '=1+1',
    ]));

    $evaluation = LearningEvaluation::with(['training', 'participant', 'supervisor'])->firstOrFail();
    $path = tempnam(sys_get_temp_dir(), 'eval') . '.xlsx';
    IOFactory::createWriter(LearningEvaluationExcel::form($evaluation), 'Xlsx')->save($path);

    $sheet = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet();
    $formulas = 0;

    foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
        if ($sheet->getCell($coordinate)->getDataType() === DataType::TYPE_FORMULA) {
            $formulas++;
        }
    }

    unlink($path);

    expect($formulas)->toBe(0);
});
