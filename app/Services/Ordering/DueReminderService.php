<?php

namespace App\Services\Ordering;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Restaurant;
use App\Support\WhatsApp;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

class DueReminderService
{
    public const COOLDOWN_SETTING = 'due_remind_every_days';

    public const DEFAULT_COOLDOWN_DAYS = 7;

    /**
     * Find customers who have due orders eligible for a WhatsApp reminder.
     *
     * @return list<array{customer: Customer, orders: list<Order>, total_paise: int, message: string, url: string}>
     */
    public function dueCustomers(Restaurant $restaurant): array
    {
        $whatsappNumber = $restaurant->setting('whatsapp_number');
        if ($whatsappNumber === null || $whatsappNumber === '') {
            return [];
        }

        $customers = Customer::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereNotNull('phone')
            ->whereNotNull('language')
            ->get();

        $cooldownDays = (int) ($restaurant->setting(self::COOLDOWN_SETTING) ?: self::DEFAULT_COOLDOWN_DAYS);
        $cutoff = now()->subDays($cooldownDays);

        $result = [];
        foreach ($customers as $customer) {
            $orders = $this->dueOrders($customer, $restaurant->id, $cutoff);
            if ($orders->isEmpty()) {
                continue;
            }

            $totalPaise = (int) $orders->sum('due_paise');
            $language = $customer->language ?? 'en';
            $message = $this->messageForCustomer($customer, $orders, $language);
            $url = WhatsApp::link($customer->phone, $message);

            $result[] = [
                'customer' => $customer,
                'orders' => $orders->values()->all(),
                'total_paise' => $totalPaise,
                'message' => $message,
                'url' => $url,
            ];
        }

        usort($result, fn (array $a, array $b) => $b['total_paise'] <=> $a['total_paise']);

        return $result;
    }

    /**
     * Mark the given orders as reminded (sets whatsapp_reminded_at = now).
     */
    public function markReminded(array $orders): void
    {
        if ($orders === []) {
            return;
        }

        $orderIds = Arr::pluck($orders, 'id');
        Order::query()->whereIn('id', $orderIds)->update(['whatsapp_reminded_at' => now()]);
    }

    /**
     * Build the WhatsApp message for one customer in their language.
     */
    public function messageForCustomer(Customer $customer, Collection $orders, string $language): string
    {
        $totalPaise = (int) $orders->sum('due_paise');
        $orderList = $orders->map(fn (Order $order): string => $order->code.' ('.number_format($order->due_paise / 100, 2).')')->implode(', ');
        $total = number_format($totalPaise / 100, 2);

        $key = 'due_payment_reminder';
        $template = Lang::get($key, [], $language);

        return Str::of($template)
            ->replace(':name', $customer->name)
            ->replace(':orders', $orderList)
            ->replace(':total', $total)
            ->replace(':restaurant', $customer->restaurant->name)
            ->toString();
    }

    /**
     * Due orders for a customer that are outside the cooldown window.
     */
    private function dueOrders(Customer $customer, int $restaurantId, CarbonInterface $cutoff): Collection
    {
        return $customer->orders()
            ->where('restaurant_id', $restaurantId)
            ->where('status', '!=', 'cancelled')
            ->where('due_paise', '>', 0)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('whatsapp_reminded_at')
                    ->orWhere('whatsapp_reminded_at', '<', $cutoff->format('Y-m-d H:i:s'));
            })
            ->latest('id')
            ->get();
    }
}
