<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\SalesSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function dashboard(): View
    {
        $today = now()->toDateString();
        $todayRevenue = (float) Sale::whereDate('sold_at', $today)->sum('subtotal');
        $todayExpenses = (float) Expense::whereDate('expense_date', $today)->sum('amount');

        $chart = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = now()->subDays($daysAgo)->toDateString();

            return [
                'date' => $date,
                'label' => Carbon::parse($date)->isoFormat('ddd'),
                'revenue' => (float) Sale::whereDate('sold_at', $date)->sum('subtotal'),
            ];
        });

        $bestSeller = Sale::query()
            ->join('session_menus', 'sales.session_menu_id', '=', 'session_menus.id')
            ->leftJoin('order_items', 'sales.order_item_id', '=', 'order_items.id')
            ->selectRaw('COALESCE(order_items.menu_name, session_menus.menu_name) as menu_name')
            ->selectRaw('SUM(sales.quantity) as total_quantity')
            ->selectRaw('SUM(sales.subtotal) as total_revenue')
            ->groupByRaw('COALESCE(order_items.menu_name, session_menus.menu_name)')
            ->orderByDesc('total_quantity')
            ->first();

        return view('dashboard', [
            'todayRevenue' => $todayRevenue,
            'todayExpenses' => $todayExpenses,
            'remainingBalance' => $todayRevenue - $todayExpenses,
            'activeSession' => SalesSession::where('status', 'active')->latest('started_at')->first(),
            'transactionCount' => Sale::count(),
            'chart' => $chart,
            'bestSeller' => $bestSeller,
        ]);
    }

    public function index(Request $request): View
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $sales = Sale::with(['sessionMenu', 'orderItem', 'salesSession'])
            ->whereBetween('sold_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->latest('sold_at')
            ->paginate(12, ['*'], 'sales_page')
            ->withQueryString();

        $expenses = Expense::with(['category', 'salesSession'])
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->latest('expense_date')
            ->paginate(12, ['*'], 'expenses_page')
            ->withQueryString();

        $totalRevenue = (float) Sale::whereBetween('sold_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->sum('subtotal');
        $totalExpenses = (float) Expense::whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $bestSellingMenus = Sale::query()
            ->join('session_menus', 'sales.session_menu_id', '=', 'session_menus.id')
            ->leftJoin('order_items', 'sales.order_item_id', '=', 'order_items.id')
            ->whereBetween('sold_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->selectRaw('COALESCE(order_items.menu_name, session_menus.menu_name) as menu_name')
            ->selectRaw('SUM(sales.quantity) as total_quantity')
            ->selectRaw('SUM(sales.subtotal) as total_revenue')
            ->groupByRaw('COALESCE(order_items.menu_name, session_menus.menu_name)')
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        $dailyRevenue = Sale::query()
            ->whereBetween('sold_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->selectRaw('DATE(sold_at) as date')
            ->selectRaw('SUM(subtotal) as revenue')
            ->groupBy(DB::raw('DATE(sold_at)'))
            ->orderBy('date')
            ->get();

        return view('reports.index', compact(
            'sales',
            'expenses',
            'totalRevenue',
            'totalExpenses',
            'bestSellingMenus',
            'dailyRevenue',
            'startDate',
            'endDate'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $sales = Sale::with(['sessionMenu', 'orderItem', 'salesSession'])
            ->whereBetween('sold_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->latest('sold_at')
            ->get();
        $expenses = Expense::with(['category', 'salesSession'])
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->latest('expense_date')
            ->get();

        $totalRevenue = (float) $sales->sum('subtotal');
        $totalExpenses = (float) $expenses->sum('amount');
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Coffee Hotel')
            ->setTitle('Laporan Keuangan Coffee Hotel')
            ->setSubject('Laporan penjualan dan pengeluaran');

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan');
        $this->setText($summary, 'A1', 'Laporan Keuangan Coffee Hotel');
        $summary->mergeCells('A1:B1');
        $this->setText($summary, 'A2', 'Periode');
        $this->setText($summary, 'B2', $startDate->format('d/m/Y').' - '.$endDate->format('d/m/Y'));
        $this->setText($summary, 'A4', 'Metrik');
        $this->setText($summary, 'B4', 'Nilai');
        $this->setText($summary, 'A5', 'Total Pendapatan');
        $summary->setCellValue('B5', $totalRevenue);
        $this->setText($summary, 'A6', 'Total Pengeluaran');
        $summary->setCellValue('B6', $totalExpenses);
        $this->setText($summary, 'A7', 'Saldo Bersih');
        $summary->setCellValue('B7', $totalRevenue - $totalExpenses);
        $this->setText($summary, 'A8', 'Jumlah Transaksi');
        $summary->setCellValue('B8', $sales->count());
        $this->setText($summary, 'A9', 'Jumlah Pengeluaran');
        $summary->setCellValue('B9', $expenses->count());
        $summary->getColumnDimension('A')->setWidth(28);
        $summary->getColumnDimension('B')->setWidth(28);
        $summary->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '23543A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $summary->getRowDimension(1)->setRowHeight(30);
        $this->styleHeader($summary, 'A4:B4');
        $summary->getStyle('B5:B7')->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]-"Rp" #,##0.00');
        $summary->getStyle('A7:B7')->getFont()->setBold(true);

        $salesSheet = $spreadsheet->createSheet();
        $salesSheet->setTitle('Penjualan');
        $salesHeaders = ['Waktu', 'Kasir', 'Menu', 'Jumlah', 'Harga Satuan', 'Subtotal'];
        foreach ($salesHeaders as $index => $header) {
            $this->setText($salesSheet, Coordinate::stringFromColumnIndex($index + 1).'1', $header);
        }
        foreach ($sales as $index => $sale) {
            $row = $index + 2;
            $this->setText($salesSheet, 'A'.$row, $sale->sold_at->format('d/m/Y H:i'));
            $this->setText($salesSheet, 'B'.$row, $sale->salesSession?->attendant_name ?? '');
            $this->setText($salesSheet, 'C'.$row, $sale->orderItem?->menu_name ?? $sale->sessionMenu?->menu_name ?? '');
            $salesSheet->setCellValue('D'.$row, $sale->quantity);
            $salesSheet->setCellValue('E'.$row, (float) $sale->price);
            $salesSheet->setCellValue('F'.$row, (float) $sale->subtotal);
        }
        $this->styleDataSheet($salesSheet, count($salesHeaders), $sales->count() + 1);
        $salesSheet->getColumnDimension('A')->setWidth(20);
        $salesSheet->getColumnDimension('B')->setWidth(22);
        $salesSheet->getColumnDimension('C')->setWidth(30);
        $salesSheet->getColumnDimension('D')->setWidth(12);
        $salesSheet->getColumnDimension('E')->setWidth(18);
        $salesSheet->getColumnDimension('F')->setWidth(18);
        if ($sales->isNotEmpty()) {
            $salesSheet->getStyle('E2:F'.($sales->count() + 1))
                ->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]-"Rp" #,##0.00');
        }

        $expensesSheet = $spreadsheet->createSheet();
        $expensesSheet->setTitle('Pengeluaran');
        $expenseHeaders = ['Tanggal', 'Kasir', 'Deskripsi', 'Kategori', 'Jumlah'];
        foreach ($expenseHeaders as $index => $header) {
            $this->setText($expensesSheet, Coordinate::stringFromColumnIndex($index + 1).'1', $header);
        }
        foreach ($expenses as $index => $expense) {
            $row = $index + 2;
            $this->setText($expensesSheet, 'A'.$row, $expense->expense_date->format('d/m/Y'));
            $this->setText($expensesSheet, 'B'.$row, $expense->salesSession?->attendant_name ?? '');
            $this->setText($expensesSheet, 'C'.$row, $expense->description);
            $this->setText($expensesSheet, 'D'.$row, $expense->category?->name ?? '');
            $expensesSheet->setCellValue('E'.$row, (float) $expense->amount);
        }
        $this->styleDataSheet($expensesSheet, count($expenseHeaders), $expenses->count() + 1);
        $expensesSheet->getColumnDimension('A')->setWidth(16);
        $expensesSheet->getColumnDimension('B')->setWidth(22);
        $expensesSheet->getColumnDimension('C')->setWidth(36);
        $expensesSheet->getColumnDimension('D')->setWidth(24);
        $expensesSheet->getColumnDimension('E')->setWidth(18);
        if ($expenses->isNotEmpty()) {
            $expensesSheet->getStyle('E2:E'.($expenses->count() + 1))
                ->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]-"Rp" #,##0.00');
        }

        $filename = 'laporan-coffee-hotel-'.$startDate->toDateString().'-sd-'.$endDate->toDateString().'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function setText(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }

    private function styleHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '23543A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function styleDataSheet(Worksheet $sheet, int $columnCount, int $lastRow): void
    {
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
        $this->styleHeader($sheet, 'A1:'.$lastColumn.'1');
        $sheet->freezePane('A2');
        if ($lastRow > 1) {
            $sheet->setAutoFilter('A1:'.$lastColumn.$lastRow);
        }
    }

    private function resolveDateRange(Request $request): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:today,week,month,year,custom'],
        ]);
        $period = $validated['period'] ?? 'month';

        if ($period === 'custom') {
            $dates = $request->validate([
                'start_date' => ['required', 'date', 'before_or_equal:end_date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            ]);

            return [
                Carbon::parse($dates['start_date'])->startOfDay(),
                Carbon::parse($dates['end_date'])->endOfDay(),
            ];
        }

        return match ($period) {
            'today' => [now()->copy()->startOfDay(), now()->copy()->endOfDay()],
            'week' => [now()->copy()->startOfWeek(), now()->copy()->endOfWeek()],
            'year' => [now()->copy()->startOfYear(), now()->copy()->endOfYear()],
            'month' => [now()->copy()->startOfMonth(), now()->copy()->endOfMonth()],
        };
    }
}
