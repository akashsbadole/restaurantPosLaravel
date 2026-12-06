<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DiningTable;
use App\Models\Reservation;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        return view('admin.reservations.index', [
            'restaurant' => $restaurant,
            'upcoming' => $restaurant->reservations()
                ->with(['diningTable:id,name', 'customer:id,name,phone'])
                ->whereIn('status', [Reservation::STATUS_BOOKED, Reservation::STATUS_SEATED])
                ->orderBy('reserved_at')
                ->get(),
            'past' => $restaurant->reservations()
                ->with(['diningTable:id,name'])
                ->whereNotIn('status', [Reservation::STATUS_BOOKED, Reservation::STATUS_SEATED])
                ->latest('reserved_at')
                ->limit(50)
                ->get(),
            'tables' => DiningTable::query()->where('restaurant_id', $restaurant->id)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'dining_table_id' => ['nullable', 'integer', 'exists:dining_tables,id'],
            'reserved_at' => ['required', 'date'],
            'party_size' => ['required', 'integer', 'min:1', 'max:99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tableId = $validated['dining_table_id'] ?? null;
        if ($tableId !== null && ! $restaurant->diningTables()->whereKey($tableId)->exists()) {
            $validated['dining_table_id'] = null;
        }

        $customer = null;
        if (! empty($validated['phone'])) {
            $customer = $restaurant->customers()->firstOrCreate(
                ['phone' => $validated['phone']],
                ['name' => $validated['customer_name'], 'created_by' => $this->current->user()?->id],
            );
        }

        $reservation = $restaurant->reservations()->create([
            'branch_id' => $this->current->branch()?->id,
            'dining_table_id' => $validated['dining_table_id'] ?? null,
            'customer_id' => $customer?->id,
            'customer_name' => $validated['customer_name'],
            'phone' => $validated['phone'] ?? null,
            'reserved_at' => $validated['reserved_at'],
            'party_size' => $validated['party_size'],
            'status' => Reservation::STATUS_BOOKED,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLog::record('reservation.created', $reservation, 'Reservation created', null, $reservation->only(['customer_name', 'reserved_at', 'party_size']));

        $message = __('Reservation saved.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function seat(Request $request, int $reservationId): JsonResponse|RedirectResponse
    {
        $reservation = $this->current->restaurant()->reservations()->findOrFail($reservationId);
        $reservation->update(['status' => Reservation::STATUS_SEATED]);

        AuditLog::record('reservation.seated', $reservation, 'Reservation seated');

        $message = __('Guest seated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function cancel(Request $request, int $reservationId): JsonResponse|RedirectResponse
    {
        $reservation = $this->current->restaurant()->reservations()->findOrFail($reservationId);
        $reservation->update(['status' => Reservation::STATUS_CANCELLED]);

        AuditLog::record('reservation.cancelled', $reservation, 'Reservation cancelled');

        $message = __('Reservation cancelled.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function complete(Request $request, int $reservationId): JsonResponse|RedirectResponse
    {
        $reservation = $this->current->restaurant()->reservations()->findOrFail($reservationId);
        $reservation->update(['status' => Reservation::STATUS_COMPLETED]);

        AuditLog::record('reservation.completed', $reservation, 'Reservation completed');

        $message = __('Reservation completed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }
}
