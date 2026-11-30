<?php

namespace App\Domain\Finance;

final class MonthlyReportCsv
{
    /** Encode a monthly report as UTF-8 CSV without spreadsheet formula injection. */
    public function write($stream, array $report): void
    {
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['month', 'currency', 'income', 'expense', 'balance'], escape: '');
        fputcsv($stream, [
            substr($report['date'], 0, 7), $report['currency'],
            $report['income'], $report['expense'], $report['balance'],
        ], escape: '');
        fputcsv($stream, [], escape: '');
        fputcsv($stream, ['category', 'expense'], escape: '');
        foreach ($report['categories'] ?? [] as $category) {
            fputcsv($stream, [$this->safeCell($category['name']), $category['amount']], escape: '');
        }
    }

    private function safeCell(string $value): string
    {
        return preg_match('/^[\s\x00-\x1F]*[=+@-]|^[\t\r\n]/u', $value) ? "'".$value : $value;
    }
}
