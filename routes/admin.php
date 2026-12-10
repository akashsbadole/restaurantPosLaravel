<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\CustomerController;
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
use App\Http\Controllers\Admin\RawIngredientController;
use App\Http\Controllers\Admin\RecipeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\StaffAttendanceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\TableController;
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

        Route::get('/admin/customers', [CustomerController::class, 'index'])->name('admin.customers.index');
        Route::get('/admin/customers/export', [CustomerController::class, 'export'])->name('admin.customers.export');
        Route::post('/admin/customers/import', [CustomerController::class, 'import'])->name('admin.customers.import');
        Route::post('/admin/customers', [CustomerController::class, 'store'])->name('admin.customers.store');
        Route::put('/admin/customers/{customerId}', [CustomerController::class, 'update'])->name('admin.customers.update');
        Route::get('/admin/customers/{customerId}', [CustomerController::class, 'show'])->name('admin.customers.show');
        Route::post('/admin/customers/{customerId}/remind', [CustomerController::class, 'remind'])->name('admin.customers.remind');

        Route::get('/admin/tables', [DiningTableController::class, 'index'])->name('admin.tables.index');
        Route::get('/admin/tables/floor', [TableController::class, 'floor'])->name('admin.tables.floor');

        Route::get('/admin/reservations', [ReservationController::class, 'index'])->name('admin.reservations.index');
        Route::post('/admin/reservations', [ReservationController::class, 'store'])->name('admin.reservations.store');
        Route::post('/admin/reservations/{reservationId}/seat', [ReservationController::class, 'seat'])->name('admin.reservations.seat');
        Route::post('/admin/reservations/{reservationId}/cancel', [ReservationController::class, 'cancel'])->name('admin.reservations.cancel');
        Route::post('/admin/reservations/{reservationId}/complete', [ReservationController::class, 'complete'])->name('admin.reservations.complete');
        Route::post('/admin/tables', [DiningTableController::class, 'store'])->name('admin.tables.store');
        Route::put('/admin/tables/{table}', [DiningTableController::class, 'update'])->name('admin.tables.update');
        Route::delete('/admin/tables/{table}', [DiningTableController::class, 'destroy'])->name('admin.tables.destroy');

        Route::get('/admin/expenses', [ExpensePurchaseController::class, 'index'])->name('admin.expenses.index');
        Route::post('/admin/expenses', [ExpensePurchaseController::class, 'storeExpense'])->name('admin.expenses.store');
        Route::post('/admin/purchases', [ExpensePurchaseController::class, 'storePurchase'])->name('admin.purchases.store');
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');

        Route::get('/admin/backups', [BackupController::class, 'index'])->name('admin.backups.index');
        Route::post('/admin/backups', [BackupController::class, 'create'])->name('admin.backups.create');
        Route::get('/admin/backups/{filename}/download', [BackupController::class, 'download'])->name('admin.backups.download');

        Route::get('/admin/inventory/raw', [RawIngredientController::class, 'index'])->name('admin.raw.index');
        Route::post('/admin/inventory/raw', [RawIngredientController::class, 'store'])->name('admin.raw.store');
        Route::put('/admin/inventory/raw/{ingredientId}', [RawIngredientController::class, 'update'])->name('admin.raw.update');
        Route::delete('/admin/inventory/raw/{ingredientId}', [RawIngredientController::class, 'destroy'])->name('admin.raw.destroy');

        Route::get('/admin/recipes', [RecipeController::class, 'index'])->name('admin.recipes.index');
        Route::post('/admin/recipes', [RecipeController::class, 'store'])->name('admin.recipes.store');
        Route::delete('/admin/recipes/{recipeId}', [RecipeController::class, 'destroy'])->name('admin.recipes.destroy');

        Route::post('/admin/menu/categories', [MenuController::class, 'storeCategory'])->name('admin.menu.categories.store');
        Route::put('/admin/menu/categories/{categoryId}', [MenuController::class, 'updateCategory'])->name('admin.menu.categories.update');
        Route::delete('/admin/menu/categories/{categoryId}', [MenuController::class, 'destroyCategory'])->name('admin.menu.categories.destroy');

        Route::post('/admin/menu/items', [MenuController::class, 'storeItem'])
            ->middleware('plan-limit:menu_items')
            ->name('admin.menu.items.store');
        Route::get('/admin/menu/items/export', [MenuController::class, 'exportItems'])->name('admin.menu.items.export');
        Route::post('/admin/menu/items/import', [MenuController::class, 'importItems'])->name('admin.menu.items.import');
        Route::put('/admin/menu/items/{itemId}', [MenuController::class, 'updateItem'])->name('admin.menu.items.update');
        Route::delete('/admin/menu/items/{itemId}', [MenuController::class, 'destroyItem'])->name('admin.menu.items.destroy');
        Route::post('/admin/menu/items/{itemId}/toggle/{field}', [MenuController::class, 'toggleItem'])->name('admin.menu.items.toggle');

        Route::post('/admin/menu/modifier-groups', [MenuController::class, 'storeGroup'])->name('admin.menu.groups.store');
        Route::put('/admin/menu/modifier-groups/{groupId}', [MenuController::class, 'updateGroup'])->name('admin.menu.groups.update');
        Route::delete('/admin/menu/modifier-groups/{groupId}', [MenuController::class, 'destroyGroup'])->name('admin.menu.groups.destroy');
        Route::post('/admin/menu/modifier-groups/{groupId}/options', [MenuController::class, 'storeOption'])->name('admin.menu.options.store');
        Route::put('/admin/menu/modifier-options/{optionId}', [MenuController::class, 'updateOption'])->name('admin.menu.options.update');
        Route::delete('/admin/menu/modifier-options/{optionId}', [MenuController::class, 'destroyOption'])->name('admin.menu.options.destroy');
        Route::post('/admin/menu/items/{itemId}/modifier-groups', [MenuController::class, 'attachGroup'])->name('admin.menu.items.attach-group');
        Route::delete('/admin/menu/items/{itemId}/modifier-groups/{groupId}', [MenuController::class, 'detachGroup'])->name('admin.menu.items.detach-group');
    });

    Route::get('/admin/menu', [MenuController::class, 'index'])->name('admin.menu.index');

    Route::get('/admin/staff/attendance', [StaffAttendanceController::class, 'index'])->name('admin.staff.attendance');
    Route::post('/admin/staff/attendance', [StaffAttendanceController::class, 'store'])->name('admin.staff.attendance.store');

    Route::get('/admin/pos', [PosController::class, 'index'])->name('admin.pos.index');

    Route::get('/admin/shifts', [ShiftController::class, 'index'])->name('admin.shifts.index');
    Route::post('/admin/shifts/open', [ShiftController::class, 'open'])->name('admin.shifts.open');
    Route::post('/admin/shifts/close', [ShiftController::class, 'close'])->name('admin.shifts.close');
    Route::post('/admin/shifts/transactions/{type}', [ShiftController::class, 'transaction'])->name('admin.shifts.transaction');
    Route::post('/admin/pos/orders', [PosController::class, 'store'])->name('admin.pos.orders.store');

    Route::get('/admin/orders', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/admin/orders/{orderId}', [OrderController::class, 'show'])->name('admin.orders.show');
    Route::post('/admin/orders/{orderId}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.status');
    Route::post('/admin/orders/{orderId}/items', [OrderController::class, 'updateItems'])->name('admin.orders.items');
    Route::post('/admin/orders/{orderId}/settle', [OrderController::class, 'settle'])->name('admin.orders.settle');
    Route::post('/admin/orders/{orderId}/settle-split', [OrderController::class, 'settleSplit'])->name('admin.orders.settle-split');
    Route::post('/admin/orders/{orderId}/assign-split', [OrderController::class, 'assignSplit'])->name('admin.orders.assign-split');
    Route::post('/admin/orders/{orderId}/refund', [OrderController::class, 'refund'])->name('admin.orders.refund');
    Route::get('/admin/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('admin.orders.receipt');
    Route::get('/admin/orders/{order}/receipt/pdf', [OrderController::class, 'receiptPdf'])->name('admin.orders.receipt.pdf');
    Route::get('/admin/orders/{order}/kitchen-ticket', [OrderController::class, 'kitchenTicket'])->name('admin.orders.kitchen-ticket');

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
    Route::get('/admin/reports/gstr', [ReportController::class, 'gstrExport'])->name('admin.reports.gstr');

    Route::get('/admin/inventory', [InventoryController::class, 'index'])->name('admin.inventory.index');
    Route::put('/admin/inventory/{menuItem}', [InventoryController::class, 'update'])->name('admin.inventory.update');
});
