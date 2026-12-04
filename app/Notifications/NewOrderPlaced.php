<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderPlaced extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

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
        $table = $this->order->table_number ? __(' · Table :table', ['table' => $this->order->table_number]) : '';

        return [
            'title' => __('New order :code', ['code' => $this->order->code]),
            'body' => __(':type order for :items item(s).:table', [
                'type' => $this->order->type->label(),
                'items' => $this->order->items()->sum('qty'),
                'table' => $table,
            ]),
            'url' => route('admin.orders.show', $this->order),
            'order_id' => $this->order->id,
        ];
    }
}
