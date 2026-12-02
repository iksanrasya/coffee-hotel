<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierOrderController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalesSessionController;
use App\Http\Controllers\StaffController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1')->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/', function (Request $request, ReportController $reports): View|RedirectResponse {
    return match ($request->user()->role) {
        'admin' => $reports->dashboard(),
        'cashier' => redirect()->route('sessions.index'),
        default => redirect()->route('orders.index'),
    };
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
    Route::resource('menus', MenuController::class)->except(['create', 'show', 'edit']);
    Route::patch('menus/{menu}/toggle', [MenuController::class, 'toggle'])->name('menus.toggle');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
});

Route::middleware(['auth', 'role:cashier'])->group(function () {
    Route::resource('expenses', ExpenseController::class)->except(['create', 'show', 'edit']);

    Route::get('sessions', [SalesSessionController::class, 'index'])->name('sessions.index');
    Route::post('sessions', [SalesSessionController::class, 'store'])->name('sessions.store');
    Route::get('sessions/{salesSession}', [SalesSessionController::class, 'show'])->name('sessions.show');
    Route::post('sessions/{salesSession}/close', [SalesSessionController::class, 'close'])->name('sessions.close');
    Route::post('sales', [SaleController::class, 'store'])->name('sales.store');

    Route::get('cashier/orders', [CashierOrderController::class, 'index'])->name('cashier.orders.index');
    Route::get('cashier/orders/{order}', [CashierOrderController::class, 'show'])->name('cashier.orders.show');
    Route::post('cashier/orders/{order}/confirm', [CashierOrderController::class, 'confirm'])->name('cashier.orders.confirm');
    Route::post('cashier/orders/{order}/ready', [CashierOrderController::class, 'markReady'])->name('cashier.orders.ready');
    Route::post('cashier/orders/{order}/pickup', [CashierOrderController::class, 'pickup'])->name('cashier.orders.pickup');
    Route::post('cashier/orders/{order}/cancel', [CashierOrderController::class, 'cancel'])->name('cashier.orders.cancel');
});

Route::middleware(['auth', 'role:buyer'])->group(function () {
    Route::get('orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::post('orders', [CustomerOrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->name('orders.cancel');
});
