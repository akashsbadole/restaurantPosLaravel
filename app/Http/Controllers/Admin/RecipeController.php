<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RecipeItem;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        return view('admin.recipes.index', [
            'restaurant' => $restaurant,
            'menuItems' => $restaurant->menuItems()->with('recipeItems.rawIngredient')->orderBy('name')->get(),
            'ingredients' => $restaurant->rawIngredients()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $validated = $request->validate([
            'menu_item_id' => ['required', 'integer'],
            'raw_ingredient_id' => ['required', 'integer'],
            'qty' => ['required', 'numeric', 'min:0.001'],
        ]);

        if (! $restaurant->menuItems()->whereKey($validated['menu_item_id'])->exists()) {
            throw ValidationException::withMessages(['menu_item_id' => __('Invalid menu item.')]);
        }
        if (! $restaurant->rawIngredients()->whereKey($validated['raw_ingredient_id'])->exists()) {
            throw ValidationException::withMessages(['raw_ingredient_id' => __('Invalid ingredient.')]);
        }

        RecipeItem::query()->updateOrCreate(
            [
                'menu_item_id' => $validated['menu_item_id'],
                'raw_ingredient_id' => $validated['raw_ingredient_id'],
            ],
            ['qty' => (float) $validated['qty']],
        );

        AuditLog::record('recipe.attached', null, 'Recipe ingredient attached', null, $validated);

        $message = __('Recipe updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Request $request, int $recipeId): JsonResponse|RedirectResponse
    {
        $recipe = RecipeItem::query()->findOrFail($recipeId);
        abort_unless($recipe->rawIngredient?->restaurant_id === $this->current->restaurant()->id, 404);
        $recipe->delete();

        $message = __('Recipe ingredient removed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }
}
