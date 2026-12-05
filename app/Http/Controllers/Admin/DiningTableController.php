<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiningTableController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();
        $tables = DiningTable::query()
            ->where('restaurant_id', $restaurant->id)
            ->with(['waiter:id,name', 'manager:id,name'])
            ->orderBy('name')
            ->get();

        $staff = $restaurant->members()->orderBy('name')->get(['users.id', 'users.name']);
        $waiters = $restaurant->members()->wherePivot('role', 'waiter')->orderBy('name')->get(['users.id', 'users.name']);
        $managers = $restaurant->members()->wherePivotIn('role', ['owner', 'manager'])->orderBy('name')->get(['users.id', 'users.name']);

        return view('admin.tables.index', [
            'tables' => $tables,
            'waiters' => $waiters,
            'managers' => $managers,
            'staff' => $staff,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'waiter_id' => ['nullable', 'integer', 'exists:users,id'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $this->assertMemberBelongs($restaurant, $validated['waiter_id'] ?? null, ['waiter']);
        $this->assertMemberBelongs($restaurant, $validated['manager_id'] ?? null, ['owner', 'manager']);

        DiningTable::updateOrCreate(
            ['restaurant_id' => $restaurant->id, 'name' => trim($validated['name'])],
            [
                'waiter_id' => $validated['waiter_id'] ?? null,
                'manager_id' => $validated['manager_id'] ?? null,
                'is_active' => true,
            ]
        );

        $message = __('Table saved.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function update(Request $request, DiningTable $table): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        abort_unless($table->restaurant_id === $restaurant->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'waiter_id' => ['nullable', 'integer', 'exists:users,id'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->assertMemberBelongs($restaurant, $validated['waiter_id'] ?? null, ['waiter']);
        $this->assertMemberBelongs($restaurant, $validated['manager_id'] ?? null, ['owner', 'manager']);

        $table->update([
            'name' => trim($validated['name']),
            'waiter_id' => $validated['waiter_id'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $message = __('Table updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Request $request, DiningTable $table): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        abort_unless($table->restaurant_id === $restaurant->id, 404);
        $table->delete();

        $message = __('Table removed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    private function assertMemberBelongs($restaurant, $userId, array $roles): void
    {
        if (! $userId) {
            return;
        }
        $ok = $restaurant->members()->whereKey($userId)->wherePivotIn('role', $roles)->exists();
        abort_unless($ok, 422, 'Selected staff member is not valid for this role.');
    }
}
