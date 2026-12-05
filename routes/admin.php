<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiningTableController;
use App\Http\Controllers\Admin\ExpensePurchaseController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\KitchenController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\QrMenuController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffAttendanceController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'restaurant.member', 'branch'])->group(function () {
    Route::get('/admin', DashboardController::class)->name('admin.dashboard');

    Route::middleware('role:owner,manager')->group(function () {
        Route::get('/admin/settings', [SettingsController::class, 'edit'])->name('admin.settings');
        Route::put('/admin/settings', [SettingsController::class, 'update'])->name('admin.settings.update');

        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::put('/admin/users/{userId}/role', [UserController::class, 'updateRole'])->name('admin.users.role');
        Route::delete('/admin/users/{userId}', [UserController::class, 'destroy'])->name('admin.users.destroy');

        Route::get('/admin/tables', [DiningTableController::class, 'index'])->name('admin.tables.index');
        Route::post('/admin/tables', [DiningTableController::class, 'store'])->name('admin.tables.store');
        Route::put('/admin/tables/{table}', [DiningTableController::class, 'update'])->name('admin.tables.update');
        Route::delete('/admin/tables/{table}', [DiningTableController::class, 'destroy'])->name('admin.tables.destroy');

        Route::get('/admin/expenses', [ExpensePurchaseController::class, 'index'])->name('admin.expenses.index');
        Route::post('/admin/expenses', [ExpensePurchaseController::class, 'storeExpense'])->name('admin.expenses.store');
        Route::post('/admin/purchases', [ExpensePurchaseController::class, 'storePurchase'])->name('admin.purchases.store');
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');

        Route::post('/admin/menu/categories', [MenuController::class, 'storeCategory'])->name('admin.menu.categories.store');
        Route::put('/admin/menu/categories/{categoryId}', [MenuController::class, 'updateCategory'])->name('admin.menu.categories.update');
        Route::delete('/admin/menu/categories/{categoryId}', [MenuController::class, 'destroyCategory'])->name('admin.menu.categories.destroy');

        Route::post('/admin/menu/items', [MenuController::class, 'storeItem'])
            ->middleware('plan-limit:menu_items')
            ->name('admin.menu.items.store');
        Route::put('/admin/menu/items/{itemId}', [MenuController::class, 'updateItem'])->name('admin.menu.items.update');
        Route::delete('/admin/menu/items/{itemId}', [MenuController::class, 'destroyItem'])->name('admin.menu.items.destroy');
        Route::post('/admin/menu/items/{itemId}/toggle/{field}', [MenuController::class, 'toggleItem'])->name('admin.menu.items.toggle');
    });

    Route::get('/admin/menu', [MenuController::class, 'index'])->name('admin.menu.index');

    Route::get('/admin/staff/attendance', [StaffAttendanceController::class, 'index'])->name('admin.staff.attendance');
    Route::post('/admin/staff/attendance', [StaffAttendanceController::class, 'store'])->name('admin.staff.attendance.store');

    Route::get('/admin/pos', [PosController::class, 'index'])->name('admin.pos.index');
    Route::post('/admin/pos/orders', [PosController::class, 'store'])->name('admin.pos.orders.store');

    Route::get('/admin/orders', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/admin/orders/{orderId}', [OrderController::class, 'show'])->name('admin.orders.show');
    Route::post('/admin/orders/{orderId}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.status');
    Route::post('/admin/orders/{orderId}/items', [OrderController::class, 'updateItems'])->name('admin.orders.items');
    Route::post('/admin/orders/{orderId}/settle', [OrderController::class, 'settle'])->name('admin.orders.settle');
    Route::post('/admin/orders/{orderId}/refund', [OrderController::class, 'refund'])->name('admin.orders.refund');
    Route::get('/admin/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('admin.orders.receipt');
    Route::get('/admin/orders/{order}/receipt/pdf', [OrderController::class, 'receiptPdf'])->name('admin.orders.receipt.pdf');

    Route::get('/admin/kitchen', [KitchenController::class, 'index'])->name('admin.kitchen.index');
    Route::get('/admin/kitchen/orders', [KitchenController::class, 'orders'])->name('admin.kitchen.orders');

    Route::post('/admin/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])->name('admin.notifications.read');
    Route::post('/admin/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('admin.notifications.readAll');
    Route::get('/admin/qr-menu', [QrMenuController::class, 'index'])->name('admin.qr-menu.index');
    Route::post('/admin/qr-menu/tables', [QrMenuController::class, 'updateTables'])->name('admin.qr-menu.tables');
    Route::get('/admin/qr-menu/pdf', [QrMenuController::class, 'pdf'])->name('admin.qr-menu.pdf');
    Route::get('/admin/qr-menu/qr/{table}', [QrMenuController::class, 'qr'])->name('admin.qr-menu.qr');
    Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/admin/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');

    Route::get('/admin/inventory', [InventoryController::class, 'index'])->name('admin.inventory.index');
    Route::put('/admin/inventory/{menuItem}', [InventoryController::class, 'update'])->name('admin.inventory.update');
});
