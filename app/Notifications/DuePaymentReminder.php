<?php

namespace App\Notifications;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DuePaymentReminder extends Notification
{
    use Queueable;

    /**
     * @param  list<array{customer: Customer, orders: list<Order>, total_paise: int, message: string, url: string}>  $reminders
     */
    public function __construct(
        public array $reminders,
        public string $restaurant,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $count = count($this->reminders);
        $total = array_sum(array_column($this->reminders, 'total_paise'));
        $orderCount = array_reduce(
            $this->reminders,
            fn (int $carry, array $reminder): int => $carry + count($reminder['orders']),
            0,
        );

        return [
            'title' => __('Due payment reminder(s) for :count customer(s)', [
                'count' => $count,
            ]),
            'body' => __('₹:total pending across :count due order(s).', [
                'total' => number_format($total / 100, 2),
                'count' => $orderCount,
            ]),
            'url' => route('admin.orders.index', ['payment_status' => 'partial']),
            'restaurant' => $this->restaurant,
            'reminders' => $this->reminders,
        ];
    }
}
