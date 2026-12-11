<?php

namespace App\Http\Controllers;

use App\Models\LearningTraining;
use App\Support\ActivePeriod;
use App\Support\AuditLogger;
use App\Support\LearningScheduleExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;

class LearningTrainingImportController extends Controller
{
    public function create()
    {
        $payload = $this->payload(session('learning_import.token'));

        return view('admin.learning.import', [
            'activeYear' => $payload['year'] ?? ActivePeriod::year(),
            'rows' => $payload['rows'] ?? [],
            'truncated' => (bool) ($payload['truncated'] ?? false),
        ]);
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'import_file' => ['required', 'file', 'max:2048'],
        ]);

        $file = $request->file('import_file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'xls'], true)) {
            return back()->withErrors(['import_file' => 'Gunakan file .xlsx atau .xls. File .xlsm ditolak.']);
        }

        if (! $file->isValid()) {
            return back()->withErrors(['import_file' => 'Upload file gagal.']);
        }

        $directory = storage_path('app/imports');
        if (! is_dir($directory) && ! mkdir($directory, 0777, true) && ! is_dir($directory)) {
            return back()->withErrors(['import_file' => 'Folder import tidak dapat dibuat.']);
        }

        $path = $directory . DIRECTORY_SEPARATOR . Str::uuid() . '.' . $extension;
        $source = null;

        try {
            $source = fopen($file->getPathname(), 'rb');
            if (! $source || file_put_contents($path, stream_get_contents($source)) === false) {
                throw new RuntimeException('File upload tidak dapat dibaca.');
            }

            $parsed = LearningScheduleExcel::parse($path, $extension);
        } catch (Throwable $exception) {
            return back()->withErrors(['import_file' => $exception->getMessage()]);
        } finally {
            if (is_resource($source)) {
                fclose($source);
            }
            @unlink($path);
        }

        if ($parsed['rows'] === []) {
            return back()->withErrors(['import_file' => 'Tidak ada baris training yang dapat diimport.']);
        }

        $existing = LearningTraining::query()
            ->where('type', 'internal')
            ->where('import_year', $data['year'])
            ->pluck('title')
            ->mapWithKeys(fn (string $title) => [mb_strtolower($title) => true]);
        $seen = [];
        $rows = [];
        foreach ($parsed['rows'] as $row) {
            $key = mb_strtolower($row['title']);
            $rows[] = $row + ['status' => isset($existing[$key]) || isset($seen[$key]) ? 'Duplikat' : 'Baru'];
            $seen[$key] = true;
        }

        $token = (string) Str::uuid();
        file_put_contents($this->payloadPath($token), json_encode([
            'year' => (int) $data['year'],
            'truncated' => $parsed['truncated'],
            'rows' => $rows,
        ]));
        session(['learning_import.token' => $token]);

        return redirect()->route('admin.learning.import');
    }

    public function store(Request $request)
    {
        $token = session('learning_import.token');
        $payload = $this->payload($token);

        if (! $payload) {
            return redirect()->route('admin.learning.import')
                ->withErrors(['import_file' => 'Pratinjau import sudah kedaluwarsa. Ulangi unggah file.']);
        }

        $duplicateAction = $request->validate([
            'duplicate_action' => ['required', 'in:skip,update'],
        ])['duplicate_action'];
        $year = (int) $payload['year'];
        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($payload, $year, $duplicateAction, &$created, &$updated, &$skipped) {
            foreach ($payload['rows'] as $row) {
                $training = LearningTraining::query()
                    ->where('type', 'internal')
                    ->where('import_year', $year)
                    ->whereRaw('LOWER(title) = ?', [mb_strtolower($row['title'])])
                    ->first();

                if ($training && $duplicateAction === 'skip') {
                    $skipped++;
                    continue;
                }

                $attributes = [
                    'type' => 'internal',
                    'title' => $row['title'],
                    'participants_text' => $row['participants'],
                    'training_material' => $row['method'],
                    'planned_year' => $year,
                    'planned_month' => null,
                    'import_year' => $year,
                    'is_draft' => false,
                    'visibility_type' => 'all',
                ];

                if ($training) {
                    $training->update($attributes);
                    $updated++;
                } else {
                    LearningTraining::create($attributes + ['created_by' => auth()->id()]);
                    $created++;
                }
            }
        });

        $this->forget($token);
        AuditLogger::log('imported', 'Import jadwal training internal', [
            'meta' => compact('year', 'created', 'updated', 'skipped'),
        ]);

        return redirect()->route('admin.learning.index')->with('success', "Import selesai. Baru: {$created}, diperbarui: {$updated}, dilewati: {$skipped}.");
    }

    public function cancel()
    {
        $this->forget(session('learning_import.token'));

        return redirect()->route('admin.learning.index');
    }

    public function template()
    {
        return response()->streamDownload(function () {
            (new Xlsx(LearningScheduleExcel::template()))->save('php://output');
        }, 'template-jadwal-training-internal.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function payloadPath(string $token): string
    {
        return storage_path('app/imports/import-' . $token . '.json');
    }

    private function payload(?string $token): ?array
    {
        if (! $token || ! preg_match('/^[0-9a-f-]{36}$/', $token)) {
            return null;
        }

        $path = $this->payloadPath($token);
        if (! is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) && isset($data['rows'], $data['year']) ? $data : null;
    }

    private function forget(?string $token): void
    {
        if ($token && preg_match('/^[0-9a-f-]{36}$/', $token)) {
            @unlink($this->payloadPath($token));
        }

        session()->forget('learning_import');
    }
}
