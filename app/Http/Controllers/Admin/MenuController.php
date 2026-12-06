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
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'modifierGroups' => $restaurant->modifierGroups()->with('options')->get(),
            'itemsWithGroups' => $restaurant->menuItems()->with('modifierGroups')->get(),
        ]);
    }

    public function exportItems(): StreamedResponse
    {
        $restaurant = $this->current->restaurant();
        $filename = 'menu-items-'.$restaurant->id.'-'.now()->format('Ymd-His').'.csv';

        $items = $restaurant->menuItems()->with('category')->latest('id')->get();
        $categories = $restaurant->menuCategories()->pluck('name', 'id');

        return response()->streamDownload(function () use ($items, $categories) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Description', 'Price', 'Category', 'Available', 'Sold Out']);
            foreach ($items as $item) {
                fputcsv($out, [
                    $item->name,
                    $item->description,
                    $item->price_paise / 100,
                    $item->category_id ? ($categories[$item->category_id] ?? '') : '',
                    $item->is_available ? '1' : '0',
                    $item->is_sold_out ? '1' : '0',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function importItems(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->with('error', __('Could not read the uploaded file.'));
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return back()->with('error', __('The uploaded file is empty.'));
        }

        $categoryMap = $restaurant->menuCategories()->pluck('id', 'name');
        $sortOrder = (int) $restaurant->menuItems()->max('sort_order');
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $name = trim((string) ($row[0] ?? ''));
            $price = trim((string) ($row[2] ?? ''));

            if ($name === '' || $price === '' || ! is_numeric($price)) {
                $skipped++;

                continue;
            }

            $categoryName = trim((string) ($row[3] ?? ''));
            $categoryId = $categoryName !== '' ? $categoryMap[$categoryName] ?? null : null;

            $restaurant->menuItems()->create([
                'name' => $name,
                'description' => trim((string) ($row[1] ?? '')) ?: null,
                'price_paise' => (int) round(((float) $price) * 100),
                'category_id' => $categoryId,
                'is_available' => ! in_array(trim((string) ($row[4] ?? '1')), ['0', 'false', 'no'], true),
                'is_sold_out' => in_array(trim((string) ($row[5] ?? '0')), ['1', 'true', 'yes'], true),
                'sort_order' => ++$sortOrder,
            ]);
            $imported++;
        }
        fclose($handle);

        $message = __(':count menu items imported, :skipped skipped.', ['count' => $imported, 'skipped' => $skipped]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $message, 'imported' => $imported, 'skipped' => $skipped]);
        }

        return back()->with('status', $message);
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

        if ($request->exists('modifier_groups')) {
            $ids = array_values(array_filter((array) $request->input('modifier_groups', [])));
            $valid = $restaurant->modifierGroups()->whereIn('id', $ids)->pluck('id')->all();
            $item->modifierGroups()->sync($valid);
        }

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

    public function storeGroup(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'min_select' => ['nullable', 'integer', 'min:0', 'max:20'],
            'max_select' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $restaurant->modifierGroups()->create([
            'name' => $validated['name'],
            'min_select' => $validated['min_select'] ?? 0,
            'max_select' => $validated['max_select'] ?? 1,
            'sort_order' => (int) $restaurant->modifierGroups()->max('sort_order') + 1,
        ]);

        $message = __('Modifier group added.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function updateGroup(Request $request, int $groupId): JsonResponse|RedirectResponse
    {
        $group = $this->current->restaurant()->modifierGroups()->findOrFail($groupId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'min_select' => ['nullable', 'integer', 'min:0', 'max:20'],
            'max_select' => ['nullable', 'integer', 'min:1', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $group->update([
            'name' => $validated['name'],
            'min_select' => $validated['min_select'] ?? 0,
            'max_select' => $validated['max_select'] ?? 1,
            'is_active' => $validated['is_active'] ?? $group->is_active,
        ]);

        $message = __('Modifier group updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function destroyGroup(Request $request, int $groupId): JsonResponse|RedirectResponse
    {
        $group = $this->current->restaurant()->modifierGroups()->findOrFail($groupId);
        $group->delete();

        $message = __('Modifier group removed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function storeOption(Request $request, int $groupId): JsonResponse|RedirectResponse
    {
        $group = $this->current->restaurant()->modifierGroups()->findOrFail($groupId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $group->options()->create([
            'name' => $validated['name'],
            'price_paise' => (int) round(((float) ($validated['price'] ?? 0)) * 100),
            'sort_order' => (int) $group->options()->max('sort_order') + 1,
        ]);

        $message = __('Modifier option added.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function updateOption(Request $request, int $optionId): JsonResponse|RedirectResponse
    {
        $option = $this->current->restaurant()->modifierGroups()
            ->with('options')
            ->get()
            ->flatMap->options
            ->firstWhere('id', $optionId);
        abort_unless($option, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $option->update([
            'name' => $validated['name'],
            'price_paise' => (int) round(((float) ($validated['price'] ?? 0)) * 100),
            'is_active' => $validated['is_active'] ?? $option->is_active,
        ]);

        $message = __('Modifier option updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function destroyOption(Request $request, int $optionId): JsonResponse|RedirectResponse
    {
        $option = $this->current->restaurant()->modifierGroups()
            ->with('options')
            ->get()
            ->flatMap->options
            ->firstWhere('id', $optionId);
        abort_unless($option, 404);
        $option->delete();

        $message = __('Modifier option removed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function attachGroup(Request $request, int $itemId): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $item = $restaurant->menuItems()->findOrFail($itemId);
        $validated = $request->validate([
            'modifier_group_id' => ['required', 'integer'],
        ]);

        if (! $restaurant->modifierGroups()->whereKey($validated['modifier_group_id'])->exists()) {
            throw ValidationException::withMessages([
                'modifier_group_id' => __('That modifier group does not exist.'),
            ]);
        }

        $item->modifierGroups()->syncWithoutDetaching([$validated['modifier_group_id']]);

        $message = __('Modifier group attached.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function detachGroup(Request $request, int $itemId, int $groupId): JsonResponse|RedirectResponse
    {
        $item = $this->current->restaurant()->menuItems()->findOrFail($itemId);
        $item->modifierGroups()->detach($groupId);

        $message = __('Modifier group detached.');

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
