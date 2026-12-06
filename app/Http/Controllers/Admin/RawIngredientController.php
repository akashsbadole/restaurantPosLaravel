<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RawIngredientController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        return view('admin.inventory.raw', [
            'restaurant' => $restaurant,
            'ingredients' => $restaurant->rawIngredients()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:30'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'reorder_point' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $ingredient = $restaurant->rawIngredients()->create([
            'name' => $validated['name'],
            'unit' => $validated['unit'] ?? null,
            'quantity' => (float) $validated['quantity'],
            'reorder_point' => (float) $validated['reorder_point'],
            'cost_paise' => (int) round(((float) ($validated['cost'] ?? 0)) * 100),
        ]);

        AuditLog::record('ingredient.created', $ingredient, 'Raw ingredient added', null, $ingredient->only(['name', 'quantity']));

        $message = __('Ingredient saved.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function update(Request $request, int $ingredientId): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $ingredient = $restaurant->rawIngredients()->findOrFail($ingredientId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:30'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'reorder_point' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $ingredient->update([
            'name' => $validated['name'],
            'unit' => $validated['unit'] ?? null,
            'quantity' => (float) $validated['quantity'],
            'reorder_point' => (float) $validated['reorder_point'],
            'cost_paise' => (int) round(((float) ($validated['cost'] ?? 0)) * 100),
        ]);

        AuditLog::record('ingredient.updated', $ingredient, 'Raw ingredient updated', null, $ingredient->only(['name', 'quantity']));

        $message = __('Ingredient updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Request $request, int $ingredientId): JsonResponse|RedirectResponse
    {
        $ingredient = $this->current->restaurant()->rawIngredients()->findOrFail($ingredientId);
        $ingredient->delete();

        $message = __('Ingredient removed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }
}
