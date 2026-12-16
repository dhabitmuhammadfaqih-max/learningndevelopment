<?php

namespace App\Support;

use App\Models\LearningEvaluation;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningEvaluationExcel
{
    private const GREEN = '315B4A';

    public static function download(LearningEvaluation $evaluation): StreamedResponse
    {
        $book = self::form($evaluation);
        $participant = $evaluation->participant;
        $training = $evaluation->training;
        $filename = 'evaluasi-pelatihan-' . ($participant->nik ?: $participant->id) . '-' . Str::slug($training->title) . '.xlsx';

        return response()->streamDownload(function () use ($book) {
            IOFactory::createWriter($book, 'Xlsx')->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public static function downloadSummary($evaluations): StreamedResponse
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Rekap Evaluasi');
        $headers = ['Nama', 'NIK', 'Dept.', 'Jabatan', 'Training', 'Tanggal', 'Batas Pengembalian', 'Atasan', 'Status', 'Dievaluasi oleh', 'Jumlah Rencana Kerja'];
        $sheet->fromArray([$headers], null, 'A1');
        $sheet->getStyle('A1:K1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:K1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::GREEN);

        $row = 2;
        foreach ($evaluations as $evaluation) {
            $values = [
                self::safe($evaluation->participant->name ?? ''),
                self::safe($evaluation->participant->nik ?? ''),
                self::safe($evaluation->participant->unit_kerja ?? ''),
                self::safe($evaluation->participant->jabatan ?? ''),
                self::safe($evaluation->training->title ?? ''),
                optional($evaluation->training->start_date)->format('d/m/Y'),
                optional($evaluation->dueDate())->format('d/m/Y'),
                self::safe($evaluation->supervisor?->name ?? ''),
                $evaluation->statusLabel(),
                self::safe(implode('; ', $evaluation->choiceLabels())),
                count($evaluation->workPlansArray()),
            ];
            self::writeRow($sheet, $row++, $values);
        }

        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($book) {
            IOFactory::createWriter($book, 'Xlsx')->save('php://output');
        }, 'rekap-evaluasi-pelatihan.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public static function form(LearningEvaluation $evaluation): Spreadsheet
    {
        // Pakai workbook asli sebagai template. Membuat ulang merge/style dari
        // nol menggeser posisi form dan menghilangkan border asli.
        $template = resource_path('templates/form-evaluasi-pelatihan.xls');
        if (! is_file($template)) {
            // Fallback: file acuan di root project (lihat daftar perintah setup).
            $template = base_path('Form Evaluasi Pelatihan.xls');
        }
        $book = IOFactory::createReader('Xls')->load($template);
        $sheet = $book->getActiveSheet();
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(1);

        $participant = $evaluation->participant;
        $training = $evaluation->training;
        $dueDate = $evaluation->dueDate();
        $date = fn ($value) => $value ? $value->format('d/m/Y') : '';

        // Posisi mengikuti template asli (lihat dump .xls): identitas row 7-8,
        // kotak tujuan A12:O14, tabel rencana row 18-26, keterangan row 29-38,
        // footer komentar row 39-49.
        self::setText($sheet, 'C7', self::safe($participant->name));
        self::setText($sheet, 'F7', self::safe($participant->unit_kerja));
        self::setText($sheet, 'I7', self::safe($training->title));
        self::setText($sheet, 'C8', self::safe($participant->jabatan));
        self::setText($sheet, 'F8', self::safe($participant->nik));
        self::setText($sheet, 'I8', $date($training->start_date));

        // Judul training panjang: beri satu area gabungan selebar mungkin dalam baris
        // identitas, wrap 2 baris, font 9pt, lalu naikkan tinggi baris 7. Tanpa ini
        // judul meluber menutupi kolom kanan form.
        $titleRange = 'I7:O7';
        $alreadyMerged = collect($sheet->getMergeCells())
            ->contains(fn ($range) => str_starts_with(strtoupper($range), 'I7'));
        if (! $alreadyMerged) {
            $sheet->mergeCells($titleRange);
        }
        $titleStyle = $sheet->getStyle($titleRange);
        $titleStyle->getAlignment()
            ->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $titleStyle->getFont()->setSize(9);
        if ($sheet->getRowDimension(7)->getRowHeight() < 32) {
            $sheet->getRowDimension(7)->setRowHeight(32);
        }

        self::setText($sheet, 'A12', self::safe($evaluation->training_goal));

        // Hanya baris yang benar-benar berisi rencana kerja yang dicetak: nomor,
        // rencana, target realisasi, dan realisasi. Baris kosong dibiarkan kosong
        // supaya kolom target tidak muncul tanpa rencana.
        $plans = collect($evaluation->workPlansArray())
            ->filter(fn ($row) => trim($row['plan']) !== '')
            ->take(LearningEvaluation::MAX_WORK_PLANS)
            ->values();

        foreach ($plans as $index => $plan) {
            $row = 18 + $index;
            if ($row > 26) {
                // Template berhenti di row 26; baris ke-10 memakai merge + style
                // baris terakhir supaya tabel tidak melebar keluar.
                $sheet->mergeCells("B{$row}:F{$row}")->mergeCells("G{$row}:H{$row}")->mergeCells("I{$row}:O{$row}");
                $sheet->duplicateStyle($sheet->getStyle('A26:O26'), "A{$row}:O{$row}");
            }
            self::setText($sheet, 'A' . $row, (string) ($index + 1));
            self::setText($sheet, 'B' . $row, self::safe($plan['plan']));
            self::setText($sheet, 'G' . $row, $date($dueDate));
            self::setText($sheet, 'I' . $row, self::safe($plan['realization']));
        }

        if ($sheet->getDrawingCollection()->count() === 0) {
            $logo = public_path('images/logo-dagsap.png');
            if (is_file($logo)) {
                $drawing = new Drawing();
                $drawing->setPath($logo)->setHeight(46)->setCoordinates('A1')->setWorksheet($sheet);
            }
        }

        self::setText($sheet, 'A34', 'Note : Evaluasi pelatihan ini harus dikembalikan ke HRD Dept.');
        self::setText($sheet, 'A35', 'setelah mendapat hasil evaluasi dari pimpinan masing-masing,');
        self::setText($sheet, 'A36', 'selambat-lambatnya tanggal : ' . $date($dueDate));
        self::setText($sheet, 'H30', self::safe($evaluation->creative_idea ?? ''));

        self::setText($sheet, 'A40', 'Tgl. Review : ' . $date($evaluation->review_date));

        // Teks lima pilihan sudah tercetak di template (B42:B46); isi glyph saja.
        $selected = $evaluation->evaluation_codes ?? [];
        foreach (array_keys(LearningEvaluation::CHOICES) as $index => $code) {
            self::setText($sheet, 'A' . (42 + $index), in_array($code, $selected, true) ? '☑' : '☐');
        }

        // Tanda tangan atasan mengganti contoh nama di template (G46:G47).
        self::setText($sheet, 'G46', self::safe($evaluation->supervisor?->name ?? ''));
        self::setText($sheet, 'G47', self::safe($evaluation->supervisor?->jabatan ?? ''));

        return $book;
    }

    private static function setText($sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
    }

    private static function writeRow(Worksheet $sheet, int $row, array $values): void
    {
        foreach (array_values($values) as $index => $value) {
            self::setText($sheet, chr(65 + $index) . $row, (string) $value);
        }
    }

    private static function safe(?string $value): string
    {
        $value = (string) ($value ?? '');
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }
}
