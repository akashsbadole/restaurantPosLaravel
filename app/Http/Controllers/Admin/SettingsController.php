<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Support\CurrentRestaurant;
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

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        $restaurant->forceFill([
            'name' => $request->validated('restaurant_name'),
            'timezone' => $request->validated('timezone'),
            'currency' => strtoupper($request->validated('currency')),
            'tax_mode' => $request->validated('tax_mode'),
        ])->save();

        $restaurant->setSetting('whatsapp_number', $request->validated('whatsapp_number') ?: null);
        $restaurant->setSetting('receipt_footer', $request->validated('receipt_footer') ?: null);
        $restaurant->setSetting('tax_rate', $request->validated('tax_rate') !== null
            ? (string) $request->validated('tax_rate')
            : null);

        return redirect()->route('admin.settings')->with('status', __('Settings saved.'));
    }
}
