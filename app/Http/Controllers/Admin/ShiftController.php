<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shift;
use App\Models\ShiftTransaction;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();
        $openShift = $this->openShift();

        return view('admin.shifts.index', [
            'restaurant' => $restaurant,
            'shifts' => $restaurant->shifts()->with('user')->latest('id')->paginate(15),
            'openShift' => $openShift,
            'transactions' => $openShift ? $openShift->transactions()->latest('id')->get() : collect(),
        ]);
    }

    public function open(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        if ($this->openShift()) {
            $message = __('You already have an open shift.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'opening_float' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = $restaurant->shifts()->create([
            'branch_id' => $this->current->branch()?->id,
            'user_id' => $this->current->user()?->id,
            'opened_at' => now(),
            'opening_float_paise' => (int) round(((float) $validated['opening_float']) * 100),
            'status' => Shift::STATUS_OPEN,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLog::record('shift.opened', $shift, 'Shift opened', null, ['opening_float_paise' => $shift->opening_float_paise]);

        $message = __('Shift opened.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function close(Request $request): JsonResponse|RedirectResponse
    {
        $shift = $this->openShift();
        if (! $shift) {
            $message = __('No open shift to close.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'closing_counted' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $expected = $this->expectedCash($shift);
        $counted = (int) round(((float) $validated['closing_counted']) * 100);

        $shift->update([
            'closed_at' => now(),
            'closing_counted_paise' => $counted,
            'expected_cash_paise' => $expected,
            'difference_paise' => $counted - $expected,
            'status' => Shift::STATUS_CLOSED,
            'notes' => $validated['notes'] ?? $shift->notes,
        ]);

        AuditLog::record('shift.closed', $shift, 'Shift closed', null, [
            'expected_cash_paise' => $expected,
            'closing_counted_paise' => $counted,
            'difference_paise' => $counted - $expected,
        ]);

        $message = __('Shift closed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function transaction(Request $request, string $type): JsonResponse|RedirectResponse
    {
        abort_unless(in_array($type, [ShiftTransaction::TYPE_PAYOUT, ShiftTransaction::TYPE_PAYIN], true), 404);

        $shift = $this->openShift();
        if (! $shift) {
            $message = __('No open shift.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,upi,card'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        ShiftTransaction::query()->create([
            'shift_id' => $shift->id,
            'type' => $type,
            'amount_paise' => (int) round(((float) $validated['amount']) * 100),
            'method' => $validated['method'],
            'note' => $validated['note'] ?? null,
            'created_by' => $this->current->user()?->id,
        ]);

        AuditLog::record('shift.transaction', $shift, ucfirst($type).' recorded', null, $validated);

        $message = ucfirst($type).' recorded.';

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return back()->with('status', $message);
    }

    public function openShift(): ?Shift
    {
        return Shift::query()
            ->where('restaurant_id', $this->current->restaurant()->id)
            ->where('user_id', $this->current->user()?->id)
            ->where('status', Shift::STATUS_OPEN)
            ->latest('id')
            ->first();
    }

    private function expectedCash(Shift $shift): int
    {
        $cashSales = (int) $shift->transactions()->where('type', ShiftTransaction::TYPE_SALE)->where('method', 'cash')->sum('amount_paise');
        $cashPayouts = (int) $shift->transactions()->where('type', ShiftTransaction::TYPE_PAYOUT)->where('method', 'cash')->sum('amount_paise');
        $cashPayins = (int) $shift->transactions()->where('type', ShiftTransaction::TYPE_PAYIN)->where('method', 'cash')->sum('amount_paise');

        return (int) $shift->opening_float_paise + $cashSales + $cashPayins - $cashPayouts;
    }
}
