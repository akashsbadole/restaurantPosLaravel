<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Purchase;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpensePurchaseController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();
        $from = request('from', now()->startOfMonth()->toDateString());
        $to = request('to', now()->toDateString());

        $expenseQuery = Expense::query()->where('restaurant_id', $restaurant->id)
            ->whereBetween('expense_date', [$from, $to])->latest('expense_date')->latest('id');
        $purchaseQuery = Purchase::query()->where('restaurant_id', $restaurant->id)
            ->whereBetween('purchase_date', [$from, $to])->latest('purchase_date')->latest('id');

        $expenses = (clone $expenseQuery)->paginate(10, ['*'], 'expenses_page')->withQueryString();
        $purchases = (clone $purchaseQuery)->paginate(10, ['*'], 'purchases_page')->withQueryString();

        return view('admin.expenses.index', [
            'restaurant' => $restaurant,
            'expenses' => $expenses,
            'purchases' => $purchases,
            'from' => $from,
            'to' => $to,
            'totalExpenses' => (clone $expenseQuery)->sum('amount_paise'),
            'totalPurchases' => (clone $purchaseQuery)->sum('total_paise'),
        ]);
    }

    public function storeExpense(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $data = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'vendor_name' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,upi,card,bank'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $expense = Expense::query()->create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $this->current->branch()?->id,
            'created_by' => $request->user()?->id,
            'category' => $data['category'],
            'vendor_name' => $data['vendor_name'] ?? null,
            'amount_paise' => (int) round(((float) $data['amount']) * 100),
            'expense_date' => $data['expense_date'],
            'payment_method' => $data['payment_method'],
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLog::record('expense.created', $expense, 'Expense added', null, $expense->only(['category', 'amount_paise', 'expense_date', 'payment_method']));

        $message = __('Expense saved.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function storePurchase(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $data = $request->validate([
            'supplier_name' => ['nullable', 'string', 'max:120'],
            'item_name' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['nullable', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'purchase_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,upi,card,bank'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $purchase = Purchase::query()->create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $this->current->branch()?->id,
            'created_by' => $request->user()?->id,
            'supplier_name' => $data['supplier_name'] ?? null,
            'item_name' => $data['item_name'],
            'quantity' => $data['quantity'],
            'unit' => $data['unit'] ?? null,
            'total_paise' => (int) round(((float) $data['amount']) * 100),
            'purchase_date' => $data['purchase_date'],
            'payment_method' => $data['payment_method'],
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLog::record('purchase.created', $purchase, 'Purchase added', null, $purchase->only(['item_name', 'total_paise', 'purchase_date', 'payment_method']));

        $message = __('Purchase saved.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }
}
