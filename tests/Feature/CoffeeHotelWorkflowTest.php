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
            'name' => 'Kategori Workflow '.uniqid(),
            'type' => 'menu',
        ]);
        $expenseCategory = Category::create([
            'name' => 'Pengeluaran Workflow '.uniqid(),
            'type' => 'expense',
        ]);

        $this->post(route('menus.store'), [
            'name' => 'Menu Workflow '.uniqid(),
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
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Coffee Hotel')
            ->assertSee(now()->locale('id')->isoFormat('dddd, D MMMM YYYY'));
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

    public function test_menu_and_expense_categories_must_match_their_resource_type(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $menuCategory = Category::create([
            'name' => 'Kategori Menu '.uniqid(),
            'type' => 'menu',
        ]);
        $expenseCategory = Category::create([
            'name' => 'Kategori Biaya '.uniqid(),
            'type' => 'expense',
        ]);
        $menuName = 'Menu Kategori Invalid '.uniqid();
        $expenseDescription = 'Biaya Kategori Invalid '.uniqid();

        $this->actingAs($admin)->post(route('menus.store'), [
            'name' => $menuName,
            'category_id' => $expenseCategory->id,
            'price' => 5000,
        ])->assertSessionHasErrors([
            'category_id' => 'Pilih kategori menu yang valid.',
        ]);

        $this->assertDatabaseMissing('menus', ['name' => $menuName]);

        $this->actingAs($cashier)->post(route('expenses.store'), [
            'category_id' => $menuCategory->id,
            'description' => $expenseDescription,
            'amount' => 1000,
            'expense_date' => now()->toDateString(),
        ])->assertSessionHasErrors([
            'category_id' => 'Pilih kategori pengeluaran yang valid.',
        ]);

        $this->assertDatabaseMissing('expenses', ['description' => $expenseDescription]);
    }

    public function test_category_type_cannot_change_after_a_menu_or_expense_uses_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $menuCategory = Category::create([
            'name' => 'Kategori Menu Terpakai '.uniqid(),
            'type' => 'menu',
        ]);
        $expenseCategory = Category::create([
            'name' => 'Kategori Biaya Terpakai '.uniqid(),
            'type' => 'expense',
        ]);
        Menu::create([
            'category_id' => $menuCategory->id,
            'name' => 'Menu Terpakai '.uniqid(),
            'price' => 5000,
            'is_active' => true,
        ]);
        Expense::create([
            'category_id' => $expenseCategory->id,
            'description' => 'Biaya Terpakai '.uniqid(),
            'amount' => 1000,
            'expense_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)->put(route('categories.update', $menuCategory), [
            'name' => $menuCategory->name,
            'type' => 'expense',
        ])->assertSessionHasErrors([
            'type' => 'Jenis kategori tidak dapat diubah karena kategori sudah digunakan.',
        ]);

        $this->assertSame('menu', $menuCategory->fresh()->type);

        $this->put(route('categories.update', $expenseCategory), [
            'name' => $expenseCategory->name,
            'type' => 'menu',
        ])->assertSessionHasErrors([
            'type' => 'Jenis kategori tidak dapat diubah karena kategori sudah digunakan.',
        ]);

        $this->assertSame('expense', $expenseCategory->fresh()->type);
    }

    public function test_cashier_cannot_start_a_session_without_active_menu_stock(): void
    {
        SalesSession::where('status', 'active')->update(['status' => 'closed']);

        $cashier = User::factory()->create(['role' => 'cashier']);
        $category = Category::create([
            'name' => 'Kategori Sesi '.uniqid(),
            'type' => 'menu',
        ]);
        $activeMenu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Menu Stok Aktif '.uniqid(),
            'price' => 5000,
            'is_active' => true,
        ]);
        $inactiveMenu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Menu Stok Nonaktif '.uniqid(),
            'price' => 5000,
            'is_active' => false,
        ]);

        $this->actingAs($cashier)->withSession(['_token' => str_repeat('a', 40)])
            ->post(route('sessions.store'), [
                '_token' => str_repeat('a', 40),
                'attendant_name' => 'Kasir Uji',
                'stocks' => [[
                    'menu_id' => $activeMenu->id,
                    'quantity' => 0,
                ]],
            ])->assertSessionHasErrors([
                'stocks' => 'Masukkan stok lebih dari 0 untuk setidaknya satu menu.',
            ]);

        $this->assertDatabaseMissing('sales_sessions', ['user_id' => $cashier->id]);

        $this->withSession(['_token' => str_repeat('a', 40)])
            ->post(route('sessions.store'), [
                '_token' => str_repeat('a', 40),
                'attendant_name' => 'Kasir Uji',
                'stocks' => [[
                    'menu_id' => $inactiveMenu->id,
                    'quantity' => 2,
                ]],
            ])->assertSessionHasErrors([
                'stocks.0.menu_id' => 'Pilih menu yang masih aktif.',
            ]);

        $this->assertDatabaseMissing('sales_sessions', ['user_id' => $cashier->id]);

        $this->withSession(['_token' => str_repeat('a', 40)])
            ->post(route('sessions.store'), [
                '_token' => str_repeat('a', 40),
                'attendant_name' => 'Kasir Uji',
                'stocks' => [[
                    'menu_id' => $activeMenu->id,
                    'quantity' => 3,
                ]],
            ])->assertRedirect(route('sessions.index'));

        $session = SalesSession::where('user_id', $cashier->id)->firstOrFail();
        $this->assertSame(3, $session->sessionMenus()->firstOrFail()->initial_stock);
    }

    public function test_cashier_can_provide_the_attendant_name_when_starting_a_session(): void
    {
        SalesSession::where('status', 'active')->update(['status' => 'closed']);

        $cashier = User::factory()->create(['role' => 'cashier', 'name' => 'penjaga']);
        $category = Category::create([
            'name' => 'Kategori Kasir '.uniqid(),
            'type' => 'menu',
        ]);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Menu Kasir '.uniqid(),
            'price' => 5000,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)
            ->get(route('sessions.index'))
            ->assertOk()
            ->assertSee('Nama penjaga kasir');

        $this->withSession(['_token' => str_repeat('a', 40)])
            ->post(route('sessions.store'), [
                '_token' => str_repeat('a', 40),
                'attendant_name' => 'Iksan',
                'stocks' => [[
                    'menu_id' => $menu->id,
                    'quantity' => 2,
                ]],
            ])->assertRedirect(route('sessions.index'));

        $this->assertDatabaseHas('sales_sessions', [
            'attendant_name' => 'Iksan',
            'user_id' => $cashier->id,
            'status' => 'active',
        ]);
    }

    public function test_cashier_must_provide_an_attendant_name_to_start_a_session(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $category = Category::create([
            'name' => 'Kategori Nama Kasir '.uniqid(),
            'type' => 'menu',
        ]);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Menu Nama Kasir '.uniqid(),
            'price' => 5000,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)->withSession(['_token' => str_repeat('a', 40)])
            ->post(route('sessions.store'), [
                '_token' => str_repeat('a', 40),
                'stocks' => [[
                    'menu_id' => $menu->id,
                    'quantity' => 2,
                ]],
            ])->assertSessionHasErrors([
                'attendant_name' => 'Nama penjaga kasir wajib diisi.',
            ]);

        $this->assertDatabaseMissing('sales_sessions', ['user_id' => $cashier->id]);
    }

    public function test_report_period_and_custom_date_range_filters_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $today = now()->toDateString();
        $todayLabel = now()->locale('id')->isoFormat('D MMM YYYY');
        $customStart = now()->subDays(7);
        $customEnd = now()->subDays(2);

        $this->actingAs($admin)
            ->get(route('reports.index', [
                'period' => 'today',
                'start_date' => '2020-01-01',
                'end_date' => '2020-01-31',
            ]))
            ->assertOk()
            ->assertSee($todayLabel.' - '.$todayLabel)
            ->assertSee('value="'.$today.'"', false)
            ->assertSee('Rentang khusus');

        $this->get(route('reports.index', [
            'period' => 'custom',
            'start_date' => $customStart->toDateString(),
            'end_date' => $customEnd->toDateString(),
        ]))
            ->assertOk()
            ->assertSee(
                $customStart->locale('id')->isoFormat('D MMM YYYY').' - '.$customEnd->locale('id')->isoFormat('D MMM YYYY')
            );

        $this->get(route('reports.index', [
            'period' => 'custom',
            'start_date' => $customEnd->toDateString(),
            'end_date' => $customStart->toDateString(),
        ]))->assertSessionHasErrors(['start_date', 'end_date']);
    }
}
