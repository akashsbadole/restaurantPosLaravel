<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\RawIngredient;
use App\Models\Restaurant;
use App\Notifications\LowStockDigest as LowStockDigestNotification;
use App\Support\WhatsApp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class LowStockDigest extends Command
{
    protected $signature = 'low-stock:digest';

    protected $description = 'Build a low-stock WhatsApp deep link for each opted-in restaurant and notify the owner.';

    public function handle(): int
    {
        $restaurants = Restaurant::query()
            ->where('status', '!=', 'suspended')
            ->get()
            ->filter(fn (Restaurant $r) => $r->setting('low_stock_whatsapp_digest') === '1' && $r->setting('whatsapp_number'));

        foreach ($restaurants as $restaurant) {
            $lowItems = Inventory::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereColumn('quantity', '<=', 'reorder_point')
                ->with('menuItem:id,name')
                ->get();

            $lowIngredients = RawIngredient::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereColumn('quantity', '<=', 'reorder_point')
                ->get();

            if ($lowItems->isEmpty() && $lowIngredients->isEmpty()) {
                continue;
            }

            $lines = ['*Low stock alert* — '.$restaurant->name];
            foreach ($lowItems as $item) {
                $lines[] = '• '.$item->menuItem?->name.': '.$item->quantity.' left';
            }
            foreach ($lowIngredients as $ingredient) {
                $lines[] = '• '.$ingredient->name.': '.$ingredient->quantity.' '.$ingredient->unit;
            }
            $message = implode("\n", $lines);

            $url = WhatsApp::link($restaurant->setting('whatsapp_number'), $message);

            Log::info('Low stock digest prepared', ['restaurant_id' => $restaurant->id, 'whatsapp_url' => $url]);

            $owner = $restaurant->members()->wherePivot('role', 'owner')->first();
            if ($owner) {
                $owner->notify(new LowStockDigestNotification($message, $url));
            }
        }

        $this->info('Low-stock digest processed.');

        return self::SUCCESS;
    }
}
