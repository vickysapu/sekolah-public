<?php

namespace App\Services\MasterData;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use RuntimeException;

/** Baca/tulis CSV dan XLSX untuk import/export data master. */
class SpreadsheetService
{
    public const MAX_ROWS = 1000;

    /**
     * Baca file (csv|txt|xlsx|xls) menjadi array of assoc rows dengan header di-snake-case.
     * Baris kosong dilewati. Formula injection dinetralisir saat tulis, bukan saat baca.
     */
    public function read(\Illuminate\Http\UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        return in_array($ext, ['xlsx', 'xls']) ? $this->readSpreadsheet($file) : $this->readCsv($file);
    }

    private function readCsv(\Illuminate\Http\UploadedFile $file): array
    {
        $h = fopen($file->getRealPath(), 'r');
        if (! $h) {
            throw new RuntimeException('File tidak dapat dibaca.');
        }

        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($h));
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $head = array_map(fn ($c) => $this->headerKey($c), str_getcsv($first, $sep));

        $rows = [];
        while (($line = fgetcsv($h, 0, $sep)) !== false) {
            if (! array_filter(array_map('trim', $line))) {
                continue;
            }
            $rows[] = array_combine($head, array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_slice(array_pad($line, count($head), ''), 0, count($head))));
            if (count($rows) > self::MAX_ROWS) {
                fclose($h);
                throw new RuntimeException('Maksimal '.self::MAX_ROWS.' baris.');
            }
        }
        fclose($h);

        return [$head, $rows];
    }

    private function readSpreadsheet(\Illuminate\Http\UploadedFile $file): array
    {
        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        $grid = $sheet->toArray(null, true, false, false);
        $head = array_map(fn ($c) => $this->headerKey((string) $c), array_shift($grid) ?? []);

        $rows = [];
        foreach ($grid as $line) {
            $line = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $line);
            if (! array_filter($line)) {
                continue;
            }
            $rows[] = array_combine($head, array_slice(array_pad($line, count($head), ''), 0, count($head)));
            if (count($rows) > self::MAX_ROWS) {
                throw new RuntimeException('Maksimal '.self::MAX_ROWS.' baris.');
            }
        }

        return [$head, $rows];
    }

    private function headerKey(string $header): string
    {
        return \Illuminate\Support\Str::snake(\Illuminate\Support\Str::lower(trim(preg_replace('/[^\p{L}\p{N}_\-\. ]/u', '', $header) ?? '')));
    }

    /** Tulis array of assoc rows menjadi stream download CSV atau XLSX. */
    public function download(string $filename, array $rows, bool $xlsx = false)
    {
        $head = $rows ? array_keys($rows[0]) : [];

        if ($xlsx) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $colCount = count($head);
            if ($colCount) {
                $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
                $sheet->fromArray([$head, ...array_map(fn ($r) => array_values(array_map([self::class, 'neutralize'], $r)), $rows)], null, 'A1');
                $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
            }
            $path = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
            (new XlsxWriter($spreadsheet))->save($path);

            return response()->download($path, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend();
        }

        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, $head);
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'neutralize'], array_values($row)));
            }
            fclose($out);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah formula injection di Excel. */
    public static function neutralize($v)
    {
        $v = (string) $v;

        return preg_match('/^[=+@]/', $v) || (preg_match('/^-[\d.]/', $v) === 0 && str_starts_with($v, '-')) ? "'".$v : $v;
    }
}
