<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Parser file "JADWAL TRAINING INTERNAL" (form HRD).
 *
 * Yang diambil hanya 3 kolom: MATERI TRAINING, PESERTA TRAINING, dan
 * OJT / MATERI DI RUANGAN. Kop, kolom NO, kolom bulan JAN-DES, warna,
 * dan baris tanda tangan diabaikan.
 */
class LearningScheduleExcel
{
    /** Batas baris data yang dibaca supaya file besar tidak membanjiri memori. */
    public const MAX_ROWS = 500;

    private const FOOTER_WORDS = ['TANDA TANGAN', 'DISETUJUI', 'MENGETAHUI', 'DIBUAT OLEH', 'DIPERIKSA'];

    /**
     * @return array{rows: array<int, array{row: int, title: string, participants: string, method: string}>, truncated: bool}
     */
    public static function parse(string $path, string $extension): array
    {
        $reader = IOFactory::createReader(match (strtolower($extension)) {
            'xlsx' => 'Xlsx',
            'xls' => 'Xls',
            default => throw new RuntimeException('Hanya file .xlsx atau .xls yang didukung.'),
        });

        // Baca nilai sel apa adanya; jangan menjalankan formula.
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();

        $cells = $sheet->toArray(null, false, true, true);
        $merges = self::mergeMap($sheet);

        [$columns, $lastHeaderRow] = self::findHeader($cells, $merges, min($sheet->getHighestRow(), 40));

        if (! $columns) {
            throw new RuntimeException('Header tidak ditemukan. Pastikan file punya kolom MATERI TRAINING, PESERTA TRAINING, dan OJT.');
        }

        $rows = [];
        $blankStreak = 0;
        $truncated = false;

        for ($row = $lastHeaderRow + 1; $row <= $sheet->getHighestRow(); $row++) {
            $title = self::oneLine(self::value($cells, $merges, $columns['material'], $row));
            $participants = self::multiLine(self::value($cells, $merges, $columns['participants'], $row));
            $method = self::oneLine(self::value($cells, $merges, $columns['method'], $row));

            if ($title === '' && $participants === '' && $method === '') {
                if (++$blankStreak >= 3) {
                    break;
                }

                continue;
            }
            $blankStreak = 0;

            if (self::isFooter($title, $participants, $method)) {
                break;
            }

            $rows[] = [
                'row' => $row,
                'title' => mb_substr($title, 0, 255),
                'participants' => mb_substr($participants, 0, 10000),
                'method' => mb_substr($method, 0, 10000),
            ];

            if (count($rows) >= self::MAX_ROWS) {
                $truncated = true;
                break;
            }
        }

        return ['rows' => $rows, 'truncated' => $truncated];
    }

    /** Template unduhan: 3 kolom + 1 baris contoh. */
    public static function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jadwal Training');

        $sheet->fromArray([
            ['Materi Training', 'Peserta Training', 'OJT / Materi di Ruangan'],
            ['Contoh: Keselamatan Kerja', "Operator\nSemua Karyawan", 'Materi di Ruangan'],
        ]);

        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        foreach (['A', 'B', 'C'] as $column) {
            $sheet->getColumnDimension($column)->setWidth(36);
        }

        return $spreadsheet;
    }

    // ------------------------------------------------------------------
    // Internal
    // ------------------------------------------------------------------

    /**
     * Cari baris header pertama yang menyebut MATERI / PESERTA / OJT dan
     * posisi kolomnya. Header boleh beberapa baris (sel digabung).
     *
     * @return array{0: array{material: string, participants: string, method: string}|null, 1: int}
     */
    private static function findHeader(array $cells, array $merges, int $scanUntil): array
    {
        $columns = [];
        $lastHeaderRow = 0;
        $inHeader = false;

        for ($row = 1; $row <= $scanUntil; $row++) {
            $hits = [];

            foreach (array_keys($cells[$row] ?? []) as $column) {
                $text = mb_strtoupper(self::oneLine(self::value($cells, $merges, $column, $row)));

                if ($text === '') {
                    continue;
                }

                if (! isset($columns['participants']) && ! isset($hits['participants']) && str_contains($text, 'PESERTA')) {
                    $hits['participants'] = $column;
                }
                if (! isset($columns['method']) && ! isset($hits['method']) && str_contains($text, 'OJT')) {
                    $hits['method'] = $column;
                }
                if (! isset($columns['material']) && ! isset($hits['material']) && str_contains($text, 'MATERI') && ! str_contains($text, 'RUANGAN')) {
                    $hits['material'] = $column;
                }
            }

            if ($hits !== []) {
                $columns = array_merge($columns, $hits);
                $lastHeaderRow = $row;
                $inHeader = true;

                if (isset($columns['material'], $columns['participants'], $columns['method'])) {
                    return [$columns, $lastHeaderRow];
                }
            } elseif ($inHeader) {
                break;
            }
        }

        return [null, $lastHeaderRow];
    }

    /**
     * Peta sel -> sel kiri-atas untuk semua rentang merge, supaya nilai
     * sel gabungan (mis. MATERI yang digabung ke beberapa baris) tetap terbaca.
     *
     * @return array<string, array{0: string, 1: int}>
     */
    private static function mergeMap(Worksheet $sheet): array
    {
        $map = [];

        foreach ($sheet->getMergeCells() as $range) {
            [$start, $end] = array_pad(explode(':', $range), 2, null);
            [$startColumn, $startRow] = Coordinate::coordinateFromString($start);
            [$endColumn, $endRow] = Coordinate::coordinateFromString($end ?? $start);

            $firstColumn = Coordinate::columnIndexFromString($startColumn);
            $lastColumn = Coordinate::columnIndexFromString($endColumn);

            for ($row = (int) $startRow; $row <= (int) $endRow; $row++) {
                for ($index = $firstColumn; $index <= $lastColumn; $index++) {
                    $map[Coordinate::stringFromColumnIndex($index) . ':' . $row] = [$startColumn, (int) $startRow];
                }
            }
        }

        return $map;
    }

    private static function value(array $cells, array $merges, string $column, int $row): mixed
    {
        $key = $column . ':' . $row;

        if (isset($merges[$key])) {
            [$mergedColumn, $mergedRow] = $merges[$key];

            return $cells[$mergedRow][$mergedColumn] ?? null;
        }

        return $cells[$row][$column] ?? null;
    }

    /** Rapikan jadi satu baris: trim, spasi ganda/baris baru jadi satu spasi. */
    private static function oneLine(mixed $value): string
    {
        $text = preg_replace('/\s+/u', ' ', (string) $value) ?? '';

        return trim($text);
    }

    /** Rapikan teks multi-baris: trim tiap baris, buang baris kosong. */
    private static function multiLine(mixed $value): string
    {
        $lines = preg_split('/\R/u', (string) $value) ?: [];
        $lines = array_filter(array_map('trim', $lines), fn (string $line) => $line !== '');

        return implode("\n", $lines);
    }

    private static function isFooter(string $title, string $participants, string $method): bool
    {
        $haystack = mb_strtoupper($title . ' ' . $participants . ' ' . $method);

        foreach (self::FOOTER_WORDS as $word) {
            if (str_contains($haystack, $word)) {
                return true;
            }
        }

        return false;
    }
}
