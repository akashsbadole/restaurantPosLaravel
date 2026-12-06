<?php

namespace App\Http\Controllers;

use App\Enums\OrderType;
use App\Models\Order;
use App\Models\Restaurant;
use App\Notifications\NewOrderPlaced;
use App\Services\Ordering\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GuestOrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request, Restaurant $restaurant, string $table): View
    {
        abort_unless($restaurant->isActive(), 404);

        $categories = $restaurant->menuCategories()
            ->where('is_active', true)
            ->with(['items' => fn ($query) => $query->where('is_available', true)->where('is_sold_out', false)->with('modifierGroups.options')])
            ->get()
            ->filter(fn ($category) => $category->items->isNotEmpty());

        $guestId = $request->attributes->get('guest_id');
        $lastOrder = $guestId
            ? $restaurant->orders()->where('guest_id', $guestId)->latest('id')->first()
            : null;

        return view('guest.order', [
            'restaurant' => $restaurant,
            'table' => $table,
            'categories' => $categories,
            'guestId' => $guestId,
            'lastOrder' => $lastOrder,
        ]);
    }

    public function store(Request $request, Restaurant $restaurant, string $table): JsonResponse|RedirectResponse
    {
        abort_unless($restaurant->isActive(), 404);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:0', 'max:99'],
            'items.*.modifiers' => ['nullable', 'array'],
            'items.*.modifiers.*' => ['integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $selected = array_values(array_filter(
            $validated['items'],
            fn (array $line) => (int) $line['qty'] > 0,
        ));

        if ($selected === []) {
            throw ValidationException::withMessages([
                'items' => __('Please choose at least one item.'),
            ]);
        }

        $order = $this->orders->create($restaurant, $selected, [
            'type' => OrderType::DineIn,
            'table_number' => $table,
            'customer_name' => $validated['customer_name'],
            'notes' => $validated['notes'] ?? null,
            'guest_id' => $request->attributes->get('guest_id'),
            'branch_id' => $restaurant->defaultBranch()?->id,
        ]);

        $restaurant->members()->get()->each(
            fn ($member) => $member->notify(new NewOrderPlaced($order))
        );

        $redirectUrl = route('guest.order.confirmation', [
            'restaurant' => $restaurant,
            'table' => $table,
            'order' => $order->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'code' => $order->code,
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect()->away($redirectUrl);
    }

    public function status(Restaurant $restaurant, string $table, int $order): JsonResponse
    {
        $orderRecord = Order::where('restaurant_id', $restaurant->id)->where('id', $order)->firstOrFail();

        return response()->json([
            'status' => $orderRecord->status->value,
            'status_label' => $orderRecord->status->label(),
        ]);
    }

    public function confirmation(Restaurant $restaurant, string $table, int $order): View
    {
        $orderRecord = Order::where('restaurant_id', $restaurant->id)
            ->where('id', $order)
            ->firstOrFail();

        return view('guest.confirmation', [
            'restaurant' => $restaurant,
            'table' => $table,
            'order' => $orderRecord,
        ]);
    }
}
