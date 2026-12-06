<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function edit(): View
    {
        $restaurant = $this->current->restaurant();

        return view('admin.settings', [
            'restaurant' => $restaurant,
            'timezones' => \DateTimeZone::listIdentifiers(),
            'taxModes' => ['inclusive' => __('Tax inclusive'), 'exclusive' => __('Tax exclusive')],
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        $restaurant->forceFill([
            'name' => $request->validated('restaurant_name'),
            'timezone' => $request->validated('timezone'),
            'currency' => strtoupper($request->validated('currency')),
            'tax_mode' => $request->validated('tax_mode'),
        ])->save();

        $restaurant->setSetting('tax_regime', $request->validated('tax_regime'));
        $restaurant->setSetting('whatsapp_number', $request->validated('whatsapp_number') ?: null);
        $restaurant->setSetting('receipt_footer', $request->validated('receipt_footer') ?: null);
        $restaurant->setSetting('tax_rate', $request->validated('tax_rate') !== null
            ? (string) $request->validated('tax_rate')
            : null);
        $restaurant->setSetting('gstin', $request->validated('gstin') ?: null);
        $restaurant->setSetting('upi_id', $request->validated('upi_id') ?: null);
        $restaurant->setSetting('upi_name', $request->validated('upi_name') ?: null);
        $restaurant->setSetting('receipt_address', $request->validated('receipt_address') ?: null);
        $restaurant->setSetting('receipt_phone', $request->validated('receipt_phone') ?: null);

        // Feature toggles
        $restaurant->setSetting('online_ordering_enabled', $request->boolean('online_ordering_enabled') ? '1' : '0');
        $restaurant->setSetting('require_shift', $request->boolean('require_shift') ? '1' : '0');
        $restaurant->setSetting('recipe_deduction_enabled', $request->boolean('recipe_deduction_enabled') ? '1' : '0');
        $restaurant->setSetting('low_stock_whatsapp_digest', $request->boolean('low_stock_whatsapp_digest') ? '1' : '0');
        $restaurant->setSetting('delivery_fee_paise', (string) (int) round(((float) $request->input('delivery_fee', 0)) * 100));
        $restaurant->setSetting('loyalty_points_per_100_paise', (string) (int) $request->input('loyalty_points_per_100_paise', 1));
        $restaurant->setSetting('loyalty_redeem_rate_paise', (string) (int) $request->input('loyalty_redeem_rate_paise', 10));

        $message = __('Settings saved.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return redirect()->route('admin.settings')->with('status', $message);
    }
}
