<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\Billing\BillingService;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        return view('admin.menu.index', [
            'restaurant' => $restaurant,
            'categories' => $restaurant->menuCategories()->with('items')->get(),
            'uncategorized' => $restaurant->menuItems()->whereNull('category_id')->get(),
            'canManage' => $this->current->canManage(),
            'menuLimit' => $this->menuLimit($restaurant),
            'menuCount' => $restaurant->menuItems()->count(),
        ]);
    }

    public function storeCategory(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $restaurant->menuCategories()->create([
            'name' => $validated['name'],
            'sort_order' => (int) $restaurant->menuCategories()->max('sort_order') + 1,
        ]);

        $message = __('Category added.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function updateCategory(Request $request, int $categoryId): JsonResponse|RedirectResponse
    {
        $category = $this->current->restaurant()->menuCategories()->findOrFail($categoryId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $category->update(['name' => $validated['name']]);

        $message = __('Category updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function destroyCategory(Request $request, int $categoryId): JsonResponse|RedirectResponse
    {
        $category = $this->current->restaurant()->menuCategories()->findOrFail($categoryId);
        $category->delete();

        $message = __('Category removed. Its items are now uncategorized.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function storeItem(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        $validated = $this->validateItem($request, $restaurant->id);
        $validated['image_path'] = $this->storeImage($request, $restaurant->id);

        $restaurant->menuItems()->create([
            ...$validated,
            'sort_order' => (int) $restaurant->menuItems()->max('sort_order') + 1,
        ]);

        $message = __('Menu item added.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function updateItem(Request $request, int $itemId): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $item = $restaurant->menuItems()->findOrFail($itemId);

        $validated = $this->validateItem($request, $restaurant->id);
        $newImage = $this->storeImage($request, $restaurant->id);
        if ($newImage) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $validated['image_path'] = $newImage;
        }
        if ($request->boolean('remove_image') && $item->image_path && ! $newImage) {
            Storage::disk('public')->delete($item->image_path);
            $validated['image_path'] = null;
        }

        $item->update($validated);

        $message = __('Menu item updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function destroyItem(Request $request, int $itemId): JsonResponse|RedirectResponse
    {
        $item = $this->current->restaurant()->menuItems()->findOrFail($itemId);
        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }
        $item->delete();

        $message = __('Menu item deleted.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function toggleItem(Request $request, int $itemId, string $field): JsonResponse|RedirectResponse
    {
        abort_unless(in_array($field, ['is_available', 'is_sold_out'], true), 404);

        $item = $this->current->restaurant()->menuItems()->findOrFail($itemId);
        $item->forceFill([$field => ! $item->{$field}])->save();

        $message = __('Menu item updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateItem(Request $request, int $restaurantId): array
    {
        $restaurant = $this->current->restaurant();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'category_id' => ['nullable', 'integer'],
            'image' => ['nullable', 'image', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $categoryId = $validated['category_id'] ?? null;

        if ($categoryId !== null && ! $restaurant->menuCategories()->whereKey($categoryId)->exists()) {
            throw ValidationException::withMessages([
                'category_id' => __('That category does not exist.'),
            ]);
        }

        $validated['price_paise'] = (int) round(((float) $validated['price']) * 100);
        unset($validated['price']);
        $validated['category_id'] = $categoryId !== null ? (int) $categoryId : null;
        unset($validated['image'], $validated['remove_image']);

        return $validated;
    }

    private function storeImage(Request $request, int $restaurantId): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('menu-items/'.$restaurantId, 'public');
    }

    private function menuLimit(Restaurant $restaurant): ?int
    {
        if (config('billing.single_store')) {
            return null;
        }

        $plan = app(BillingService::class)->effectivePlan($restaurant);

        if ($plan->isUnlimited('menu_items')) {
            return null;
        }

        return $plan->limit('menu_items');
    }
}
