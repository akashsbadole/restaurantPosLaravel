<?php

namespace App\Http\Controllers;

use App\Enums\OrderType;
use App\Models\Restaurant;
use App\Notifications\NewOrderPlaced;
use App\Services\Ordering\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OnlineOrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Restaurant $restaurant): View
    {
        abort_unless($restaurant->setting('online_ordering_enabled') === '1', 404);

        $categories = $restaurant->menuCategories()
            ->where('is_active', true)
            ->with(['items' => fn ($query) => $query->where('is_available', true)->where('is_sold_out', false)->with('modifierGroups.options')])
            ->get()
            ->filter(fn ($category) => $category->items->isNotEmpty());

        return view('online.index', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'deliveryFeePaise' => (int) $restaurant->setting('delivery_fee_paise', 0),
        ]);
    }

    public function store(Request $request, Restaurant $restaurant): RedirectResponse
    {
        abort_unless($restaurant->setting('online_ordering_enabled') === '1', 404);

        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $request->merge(['items' => json_decode($rawItems, true) ?: []]);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'type' => ['required', 'in:takeaway,delivery'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.modifiers' => ['nullable', 'array'],
            'items.*.modifiers.*' => ['integer'],
        ]);

        if ($validated['type'] === 'delivery' && trim((string) ($validated['address'] ?? '')) === '') {
            throw ValidationException::withMessages(['address' => __('Address is required for delivery.')]);
        }

        $deliveryFee = $validated['type'] === 'delivery' ? (int) $restaurant->setting('delivery_fee_paise', 0) : 0;

        $order = $this->orders->create($restaurant, $validated['items'], [
            'type' => OrderType::from($validated['type']),
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'notes' => $validated['notes'] ?? null,
            'extra_paise' => $deliveryFee,
            'guest_id' => $request->attributes->get('guest_id'),
            'branch_id' => $restaurant->defaultBranch()?->id,
        ]);

        $restaurant->members()->get()->each(
            fn ($member) => $member->notify(new NewOrderPlaced($order))
        );

        return redirect()->route('online.track', ['restaurant' => $restaurant, 'code' => $order->code])
            ->with('status', __('Order placed.'));
    }

    public function track(Request $request, Restaurant $restaurant): View|JsonResponse
    {
        abort_unless($restaurant->setting('online_ordering_enabled') === '1', 404);

        $code = (string) $request->query('code', '');
        $phone = (string) $request->query('phone', '');

        $order = null;
        if ($code !== '' && $phone !== '') {
            $order = $restaurant->orders()
                ->where('code', $code)
                ->where('customer_phone', $phone)
                ->with('items.modifiers')
                ->first();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'found' => $order !== null,
                'status' => $order?->status->value,
                'status_label' => $order?->status->label(),
            ]);
        }

        return view('online.track', [
            'restaurant' => $restaurant,
            'order' => $order,
            'code' => $code,
            'phone' => $phone,
        ]);
    }
}
