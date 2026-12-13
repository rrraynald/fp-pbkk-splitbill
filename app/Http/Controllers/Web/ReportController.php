<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function group(Request $request, Group $group)
    {
        [$from, $to] = $this->period($request);

        return $this->pdf('pdf.group', $this->reports->groupReport($group, $from, $to), Str::slug($group->name), $from, $to);
    }

    /** Daftar pengeluaran periode dalam CSV, siap dibuka di Excel atau Google Sheets. */
    public function groupCsv(Request $request, Group $group)
    {
        [$from, $to] = $this->period($request);
        $expenses = $this->reports->groupReport($group, $from, $to)['expenses'];

        return response()->streamDownload(function () use ($expenses) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Tanggal', 'Keterangan', 'Kategori', 'Pembayar', 'Jumlah (Rp)'], ',', '"', '');
            foreach ($expenses as $expense) {
                fputcsv($out, [
                    $expense->expense_date->toDateString(),
                    self::cell($expense->title),
                    self::cell($expense->category->name),
                    self::cell($expense->payer->name),
                    $expense->amount,
                ], ',', '"', '');
            }
            fclose($out);
        }, 'splitbill-'.Str::slug($group->name)."-{$from}-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function global(Request $request)
    {
        [$from, $to] = $this->period($request);

        return $this->pdf('pdf.global', $this->reports->globalReport($from, $to), 'global', $from, $to);
    }

    /** Teks yang diawali = + - @ dianggap rumus oleh Excel; beri tanda kutip agar tampil sebagai teks. */
    private static function cell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function period(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        return [$data['date_from'], $data['date_to']];
    }

    private function pdf(string $view, array $data, string $slug, string $from, string $to)
    {
        return Pdf::loadView($view, $data)->setPaper('a4', 'portrait')
            ->download("splitbill-{$slug}-{$from}-{$to}.pdf");
    }
}
