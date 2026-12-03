<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Sale;
use App\Models\SalesSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RoleBasedPickupOrderTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login_and_public_registration_only_creates_buyers(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->post(route('register.store'), [
            'name' => 'Pembeli Uji',
            'email' => 'buyer-'.uniqid().'@example.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
            'role' => 'admin',
        ])->assertRedirect(route('orders.index'));

        $buyer = User::where('name', 'Pembeli Uji')->latest('id')->firstOrFail();
        $this->assertSame('buyer', $buyer->role);

        $this->get(route('menus.index'))->assertForbidden();
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pesan Menu')
            ->assertSee('Istirahat pertama')
            ->assertSee('Istirahat kedua')
            ->assertDontSee('datetime-local');
    }

    public function test_login_redirects_cashier_to_cashier_dashboard_and_admin_can_create_staff(): void
    {
        $cashier = User::factory()->create([
            'name' => 'Kasir Akun',
            'email' => 'cashier-'.uniqid().'@example.test',
            'password' => 'secure-pass-123',
            'role' => 'cashier',
        ]);

        $this->post(route('login.store'), [
            'email' => $cashier->email,
            'password' => 'secure-pass-123',
        ])->assertRedirect(route('sessions.index'));
        $this->assertAuthenticatedAs($cashier);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('staff.store'), [
            'name' => 'Kasir Baru',
            'email' => 'new-cashier-'.uniqid().'@example.test',
            'password' => 'secure-pass-456',
            'password_confirmation' => 'secure-pass-456',
        ])->assertRedirect();

        $newCashier = User::where('name', 'Kasir Baru')->latest('id')->firstOrFail();
        $this->assertSame('cashier', $newCashier->role);
        $this->actingAs($newCashier)->get(route('sessions.index'))->assertOk();
        $this->actingAs($newCashier)->get(route('expenses.index'))->assertOk()->assertSee('Pengeluaran');
        $this->actingAs($newCashier)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('staff.index'))->assertOk()->assertSee('Akun Staf');
    }

    public function test_pickup_order_reserves_stock_only_after_confirmation_and_records_sale_on_pickup(): void
    {
        [$menu, $session, $cashier] = $this->createMenuAndActiveSession(5);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [[
                'menu_id' => $menu->id,
                'quantity' => 2,
            ]],
        ])->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame('50000.00', $order->total);
        $this->assertSame('Istirahat pertama', $order->pickupSlotLabel());
        $this->assertSame(5, $session->sessionMenus()->value('remaining_stock'));
        $this->get(route('orders.show', $order))->assertOk()->assertSee($menu->name);

        $this->actingAs($cashier)->get(route('cashier.orders.index'))
            ->assertOk()
            ->assertSee('Istirahat pertama');
        $this->post(route('cashier.orders.confirm', $order))
            ->assertRedirect(route('cashier.orders.show', $order));
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(3, $session->sessionMenus()->value('remaining_stock'));

        $this->post(route('sessions.close', $session), ['actual_cash' => 0])
            ->assertSessionHasErrors('orders');

        $this->post(route('cashier.orders.ready', $order))->assertRedirect();
        $this->post(route('cashier.orders.pickup', $order))->assertRedirect();

        $this->assertSame('picked_up', $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(2, $session->sessionMenus()->value('sold_quantity'));
        $this->assertSame(
            '50000.00',
            Sale::where('order_item_id', $order->items()->value('id'))->value('subtotal')
        );

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('reports.index'))->assertOk()->assertSee($menu->name);
    }

    public function test_cashier_cancellation_releases_reserved_stock_and_buyer_cannot_view_another_users_order(): void
    {
        [$menu, $session, $cashier] = $this->createMenuAndActiveSession(4);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'second_break',
            'items' => [['menu_id' => $menu->id, 'quantity' => 3]],
        ])->assertRedirect(route('orders.index'));
        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();

        $this->actingAs($otherBuyer)->get(route('orders.show', $order))->assertNotFound();

        $this->actingAs($cashier)->post(route('cashier.orders.confirm', $order))->assertRedirect();
        $this->assertSame(1, $session->sessionMenus()->value('remaining_stock'));

        $this->post(route('cashier.orders.cancel', $order))->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(4, $session->sessionMenus()->value('remaining_stock'));
    }

    public function test_cashier_cannot_confirm_an_order_that_exceeds_session_stock(): void
    {
        [$menu, $session, $cashier] = $this->createMenuAndActiveSession(1);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertRedirect(route('orders.index'));
        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();

        $this->actingAs($cashier)->post(route('cashier.orders.confirm', $order))
            ->assertSessionHasErrors('stock');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(1, $session->sessionMenus()->value('remaining_stock'));
    }

    public function test_buyer_can_choose_a_hot_or_cold_drink_and_the_choice_is_saved_with_the_order(): void
    {
        $category = Category::create(['name' => 'Minuman', 'type' => 'menu']);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Matcha',
            'price' => 18000,
            'is_active' => true,
        ]);
        $coldDrink = Menu::create([
            'category_id' => $category->id,
            'name' => 'Coklat',
            'price' => 16000,
            'is_active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pilih suhu')
            ->assertSee('Dingin')
            ->assertSee('Panas');

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [
                $menu->id => [
                    'menu_id' => $menu->id,
                    'quantity' => 1,
                    'variant' => 'panas',
                ],
                $coldDrink->id => [
                    'menu_id' => $coldDrink->id,
                    'quantity' => 1,
                    'variant' => 'dingin',
                ],
            ],
        ])->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertSame(
            ['Matcha (Panas)', 'Coklat (Dingin)'],
            $order->items()->orderBy('id')->pluck('menu_name')->all()
        );
    }

    public function test_buyer_can_submit_a_whole_number_quantity_with_decimal_format(): void
    {
        $category = Category::create(['name' => 'Makanan', 'type' => 'menu']);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Risol Mayo',
            'price' => 10000,
            'is_active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [
                $menu->id => [
                    'menu_id' => $menu->id,
                    'quantity' => '2.0',
                ],
            ],
        ])->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertSame(2, $order->items()->value('quantity'));
    }

    public function test_buyer_receives_a_clear_error_for_fractional_menu_quantity(): void
    {
        $category = Category::create(['name' => 'Makanan', 'type' => 'menu']);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Risol Mayo',
            'price' => 10000,
            'is_active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [
                $menu->id => [
                    'menu_id' => $menu->id,
                    'quantity' => '1.5',
                ],
            ],
        ])->assertSessionHasErrors([
            "items.{$menu->id}.quantity" => 'Jumlah menu harus berupa bilangan bulat.',
        ]);

        $this->assertDatabaseMissing('orders', ['user_id' => $buyer->id]);
    }

    public function test_buyer_must_choose_a_temperature_when_ordering_a_drink(): void
    {
        $category = Category::create(['name' => 'Minuman', 'type' => 'menu']);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Kopi',
            'price' => 15000,
            'is_active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [
                $menu->id => [
                    'menu_id' => $menu->id,
                    'quantity' => 1,
                ],
            ],
        ])->assertSessionHasErrors("items.{$menu->id}.variant");

        $this->assertDatabaseMissing('orders', ['user_id' => $buyer->id]);
    }

    public function test_buyer_cannot_submit_an_unsupported_drink_temperature(): void
    {
        $category = Category::create(['name' => 'Minuman', 'type' => 'menu']);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Matcha',
            'price' => 18000,
            'is_active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [
                $menu->id => [
                    'menu_id' => $menu->id,
                    'quantity' => 1,
                    'variant' => 'hangat',
                ],
            ],
        ])->assertSessionHasErrors([
            "items.{$menu->id}.variant" => 'Pilih suhu minuman yang tersedia: panas atau dingin.',
        ]);

        $this->assertDatabaseMissing('orders', ['user_id' => $buyer->id]);
    }

    public function test_buyer_cannot_select_a_drink_temperature_for_food(): void
    {
        $category = Category::create(['name' => 'Makanan', 'type' => 'menu']);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Risol Mayo',
            'price' => 10000,
            'is_active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'first_break',
            'items' => [
                $menu->id => [
                    'menu_id' => $menu->id,
                    'quantity' => 1,
                    'variant' => 'panas',
                ],
            ],
        ])->assertSessionHasErrors("items.{$menu->id}.variant");

        $this->assertDatabaseMissing('orders', ['user_id' => $buyer->id]);
    }

    public function test_cashier_order_page_escapes_buyer_names_and_order_notes(): void
    {
        [$menu, , $cashier] = $this->createMenuAndActiveSession(3);
        $buyer = User::factory()->create([
            'name' => 'Pembeli <script>alert(1)</script>',
            'role' => 'buyer',
        ]);
        $this->actingAs($buyer)->post(route('orders.store'), [
            'pickup_slot' => 'second_break',
            'notes' => '<script>alert("catatan")</script>',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertRedirect(route('orders.index'));
        $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();

        $this->actingAs($cashier)->get(route('cashier.orders.show', $order))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert', false);
    }

    /**
     * @return array{Menu, SalesSession, User}
     */
    private function createMenuAndActiveSession(int $stock): array
    {
        $cashier = User::factory()->create(['role' => 'cashier', 'name' => 'Kasir Uji']);
        $category = Category::create([
            'name' => 'Kategori Uji '.uniqid(),
            'type' => 'menu',
        ]);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Kopi Uji '.uniqid(),
            'price' => 25000,
            'is_active' => true,
        ]);
        $session = SalesSession::create([
            'attendant_name' => $cashier->name,
            'user_id' => $cashier->id,
            'started_at' => now(),
            'status' => 'active',
            'system_revenue' => 0,
            'total_expense' => 0,
        ]);
        $session->sessionMenus()->create([
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'price' => $menu->price,
            'initial_stock' => $stock,
            'sold_quantity' => 0,
            'remaining_stock' => $stock,
        ]);

        return [$menu, $session, $cashier];
    }
}
