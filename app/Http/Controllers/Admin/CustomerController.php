<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(Request $request): View
    {
        $restaurant = $this->current->restaurant();

        $query = $restaurant->customers()->withCount('orders')->latest('id');
        if ($request->filled('q')) {
            $term = (string) $request->string('q');
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', '%'.$term.'%')
                    ->orWhere('phone', 'like', '%'.$term.'%');
            });
        }

        return view('admin.customers.index', [
            'restaurant' => $restaurant,
            'customers' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = $restaurant->customers()->create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $this->current->user()?->id,
        ]);

        AuditLog::record('customer.created', $customer, 'Customer added', null, $customer->only(['name', 'phone']));

        $message = __('Customer saved.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function update(Request $request, int $customerId): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $customer = $restaurant->customers()->findOrFail($customerId);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer->update($data);

        AuditLog::record('customer.updated', $customer, 'Customer updated', null, $customer->only(['name', 'phone']));

        $message = __('Customer updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function show(int $customerId): View
    {
        $restaurant = $this->current->restaurant();
        $customer = $restaurant->customers()
            ->with(['orders' => fn ($q) => $q->latest('id')->limit(20), 'loyaltyTransactions' => fn ($q) => $q->latest('id')->limit(20)])
            ->findOrFail($customerId);

        return view('admin.customers.show', [
            'restaurant' => $restaurant,
            'customer' => $customer,
        ]);
    }
}
