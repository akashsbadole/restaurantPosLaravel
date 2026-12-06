<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\Restaurant;
use App\Models\Shift;
use App\Notifications\NewOrderPlaced;
use App\Services\Ordering\OrderService;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        private CurrentRestaurant $current,
        private OrderService $orders,
    ) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        $categories = $restaurant->menuCategories()
            ->where('is_active', true)
            ->with(['items' => fn ($query) => $query->where('is_available', true)->with('modifierGroups.options')])
            ->get()
            ->filter(fn (MenuCategory $category) => $category->items->isNotEmpty());

        $looseItems = $restaurant->menuItems()
            ->whereNull('category_id')
            ->where('is_available', true)
            ->with('modifierGroups.options')
            ->get();

        $tables = DiningTable::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->with(['waiter:id,name', 'manager:id,name'])
            ->orderBy('name')
            ->get(['id', 'name', 'waiter_id', 'manager_id']);

        return view('admin.pos.index', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'looseItems' => $looseItems,
            'types' => OrderType::cases(),
            'tables' => $tables,
            'currency' => $restaurant->currency,
            'taxRate' => (float) ($restaurant->setting('tax_rate') ?? 0),
            'taxMode' => $restaurant->tax_mode,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        if ($restaurant->setting('require_shift') === '1') {
            $hasOpen = $this->current->user() && Shift::query()
                ->where('user_id', $this->current->user()->id)
                ->where('status', Shift::STATUS_OPEN)
                ->exists();
            if (! $hasOpen) {
                throw ValidationException::withMessages([
                    'shift' => __('Open a shift before taking orders.'),
                ]);
            }
        }

        $validated = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_column(OrderType::cases(), 'value'))],
            'dining_table_id' => ['nullable', 'integer', 'exists:dining_tables,id'],
            'table_number' => ['nullable', 'string', 'max:32'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount_paise' => ['nullable', 'integer', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'in:cash,upi,card'],
            'payment_status' => ['nullable', 'in:paid,unpaid,partial'],
            'paid_paise' => ['nullable', 'integer', 'min:0'],
            'redeem_points' => ['nullable', 'integer', 'min:0'],
            'client_uuid' => ['nullable', 'string', 'max:36'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'items.*.modifiers' => ['nullable', 'array'],
            'items.*.modifiers.*' => ['integer'],
        ]);

        $type = OrderType::from($validated['type']);
        if (! empty($validated['dining_table_id'])) {
            $table = DiningTable::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('is_active', true)
                ->firstWhere('id', $validated['dining_table_id']);
            if (! $table) {
                throw ValidationException::withMessages(['dining_table_id' => __('Selected table is invalid.')]);
            }
            $validated['table_number'] = $table->name;
        }

        if ($type === OrderType::DineIn && trim((string) ($validated['table_number'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'table_number' => __('Table number is required for dine-in orders.'),
            ]);
        }

        $order = $this->orders->create($restaurant, $validated['items'], [
            'type' => $type,
            'dining_table_id' => $validated['dining_table_id'] ?? null,
            'table_number' => $validated['table_number'] ?? null,
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'discount_paise' => $validated['discount_paise'] ?? 0,
            'discount_reason' => $validated['discount_reason'] ?? null,
            'payment_method' => $validated['payment_method'] ?? 'cash',
            'payment_status' => $validated['payment_status'] ?? 'unpaid',
            'paid_paise' => $validated['paid_paise'] ?? 0,
            'redeem_points' => $validated['redeem_points'] ?? 0,
            'client_uuid' => $validated['client_uuid'] ?? null,
            'branch_id' => $this->current->branch()?->id,
            'created_by' => $this->current->user()?->id,
            'shift_id' => $this->current->user()
                ? Shift::query()
                    ->where('user_id', $this->current->user()->id)
                    ->where('status', Shift::STATUS_OPEN)
                    ->value('id')
                : null,
        ]);

        $this->notifyMembers($restaurant, new NewOrderPlaced($order), $this->current->user()?->id);

        AuditLog::record('order.created', $order, 'POS order created', null, [
            'total_paise' => $order->total_paise,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'due_paise' => $order->due_paise,
            'table_number' => $order->table_number,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'order_id' => $order->id,
                'code' => $order->code,
                'redirect_url' => route('admin.orders.show', $order),
            ]);
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', __('Order :code created.', ['code' => $order->code]))
            ->with('order_created', true);
    }

    private function notifyMembers(Restaurant $restaurant, Notification $notification, ?int $exceptUserId): void
    {
        $restaurant->members()
            ->when($exceptUserId !== null, fn ($query) => $query->where('users.id', '!=', $exceptUserId))
            ->get()
            ->each(fn ($member) => $member->notify($notification));
    }
}
