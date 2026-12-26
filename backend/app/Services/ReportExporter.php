<?php

namespace App\Services;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

class ReportExporter
{
    /** PDF layout is slow and memory-hungry, so long reports go to Excel. */
    public const PDF_ROW_LIMIT = 300;

    /**
     * @param  array<string, mixed>  $report
     */
    public function pdf(array $report, User $user, string $filename): Response
    {
        abort_if($report['rows']->count() > self::PDF_ROW_LIMIT, 422,
            'This report is too long for PDF (over '.self::PDF_ROW_LIMIT.' rows). Add a filter or use Excel.');

        return Pdf::loadView('reports.table', [...$report, 'user' => $user])
            ->setPaper('a4', 'landscape')->setOption('isFontSubsettingEnabled', true)->download("{$filename}.pdf");
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function excel(array $report, User $user, string $filename): Response
    {
        $path = tempnam(sys_get_temp_dir(), 'sms');
        $writer = new Writer;
        $writer->openToFile($path);
        $this->addRow($writer, [$report['title']]);
        $this->addRow($writer, ['Generated', now()->format('Y-m-d H:i'), 'By', $user->name]);
        foreach ($report['filters'] as $label => $value) {
            $this->addRow($writer, [$label, $value]);
        }
        $this->addRow($writer, []);
        $this->addRow($writer, $report['columns']);
        foreach ($report['rows'] as $row) {
            $this->addRow($writer, $row);
        }
        $writer->close();

        return response()->download($path, "{$filename}.xlsx")->deleteFileAfterSend();
    }

    /**
     * Text is always written as text: a name starting with "=" must never run as a formula.
     *
     * @param  array<int, string|int>  $values
     */
    private function addRow(Writer $writer, array $values): void
    {
        $writer->addRow(new Row(array_map(
            fn (string|int $value): Cell => is_int($value) || preg_match('/^\d{1,9}\.\d{1,2}$/', $value)
                ? new NumericCell($value + 0, null) : new StringCell($value, null),
            $values,
        )));
    }
}
