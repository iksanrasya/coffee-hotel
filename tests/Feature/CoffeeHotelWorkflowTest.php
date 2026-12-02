<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Menu;
use App\Models\Sale;
use App\Models\SalesSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class CoffeeHotelWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_complete_cashier_workflow_persists_and_calculates_results(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cashier = User::factory()->create(['role' => 'cashier', 'name' => 'Kasir Workflow']);
        $this->actingAs($admin);

        $menuCategory = Category::create([
            'name' => 'Kategori Workflow ' . uniqid(),
            'type' => 'menu',
        ]);
        $expenseCategory = Category::create([
            'name' => 'Pengeluaran Workflow ' . uniqid(),
            'type' => 'expense',
        ]);

        $this->post(route('menus.store'), [
            'name' => 'Menu Workflow ' . uniqid(),
            'category_id' => $menuCategory->id,
            'price' => 25000,
        ])->assertRedirect();

        $menu = Menu::where('category_id', $menuCategory->id)->latest('id')->firstOrFail();

        $this->actingAs($cashier);
        $this->get(route('sessions.index'))->assertOk()->assertSee('Sesi Jualan');
        $session = SalesSession::where('status', 'active')->latest('id')->first();
        if ($session) {
            $sessionMenu = $session->sessionMenus()->create([
                'menu_id' => $menu->id,
                'menu_name' => $menu->name,
                'price' => $menu->price,
                'initial_stock' => 10,
                'sold_quantity' => 0,
                'remaining_stock' => 10,
            ]);
        } else {
            $this->post(route('sessions.store'), [
                'attendant_name' => 'Kasir Workflow',
                'stocks' => [[
                    'menu_id' => $menu->id,
                    'quantity' => 10,
                ]],
            ])->assertRedirect();

            $session = SalesSession::where('status', 'active')->latest('id')->firstOrFail();
            $sessionMenu = $session->sessionMenus()->firstOrFail();
        }

        $this->post(route('sales.store'), [
            'sales_session_id' => $session->id,
            'items' => [[
                'session_menu_id' => $sessionMenu->id,
                'quantity' => 3,
            ]],
        ])->assertRedirect();

        $this->assertSame(3, $sessionMenu->fresh()->sold_quantity);
        $this->assertSame(7, $sessionMenu->fresh()->remaining_stock);
        $this->assertSame(
            '75000.00',
            Sale::where('session_menu_id', $sessionMenu->id)->value('subtotal')
        );

        $this->actingAs($cashier);
        $this->post(route('expenses.store'), [
            'category_id' => $expenseCategory->id,
            'sales_session_id' => $session->id,
            'description' => 'Pembelian workflow',
            'amount' => 15000,
            'expense_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertSame(
            '15000.00',
            Expense::where('sales_session_id', $session->id)
                ->where('description', 'Pembelian workflow')
                ->value('amount')
        );

        $expectedRevenue = (float) $session->sales()->sum('subtotal');
        $expectedExpenses = (float) $session->expenses()->sum('amount');

        $this->actingAs($cashier);
        $this->post(route('sessions.close', $session), [
            'actual_cash' => $expectedRevenue - $expectedExpenses + 2000,
        ])->assertRedirect();

        $closedSession = $session->fresh();
        $this->assertSame('closed', $closedSession->status);
        $this->assertSame(number_format($expectedRevenue, 2, '.', ''), $closedSession->system_revenue);
        $this->assertSame(number_format($expectedExpenses, 2, '.', ''), $closedSession->total_expense);
        $this->assertSame('2000.00', $closedSession->cash_difference);

        $this->actingAs($admin);
        $this->get(route('dashboard'))->assertOk()->assertSee('Coffee Hotel');
        $this->get(route('reports.index'))->assertOk()->assertSee('Laporan Keuangan');

        $export = $this->get(route('reports.export'))
            ->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $temporaryFile = tempnam(sys_get_temp_dir(), 'coffee-hotel-xlsx-');
        if ($temporaryFile === false) {
            $this->fail('Unable to create a temporary file for the Excel export test.');
        }

        file_put_contents($temporaryFile, $export->streamedContent());

        try {
            $workbook = IOFactory::load($temporaryFile);

            $this->assertSame(['Ringkasan', 'Penjualan', 'Pengeluaran'], $workbook->getSheetNames());

            $salesSheet = $workbook->getSheetByName('Penjualan');
            $saleRows = $salesSheet->toArray();
            $exportedSale = collect($saleRows)->first(fn (array $row): bool => ($row[2] ?? null) === $menu->name);
            $this->assertNotNull($exportedSale);
            $this->assertSame($session->attendant_name, $exportedSale[1]);

            $expensesSheet = $workbook->getSheetByName('Pengeluaran');
            $expenseRows = $expensesSheet->toArray();
            $exportedExpense = collect($expenseRows)->first(
                fn (array $row): bool => ($row[2] ?? null) === 'Pembelian workflow'
            );
            $this->assertNotNull($exportedExpense);

            $workbook->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }
}
