<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use App\Notifications\DuePaymentReminder;
use App\Services\Ordering\DueReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class DueRemind extends Command
{
    protected $signature = 'due:remind';

    protected $description = 'Send WhatsApp due-payment reminders to customers with unpaid orders.';

    public function __construct(private DueReminderService $reminderService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $restaurants = Restaurant::query()
            ->where('status', '!=', 'suspended')
            ->get()
            ->filter(fn (Restaurant $r) => (string) $r->setting('whatsapp_number') !== '');

        $reminded = 0;

        foreach ($restaurants as $restaurant) {
            $due = $this->reminderService->dueCustomers($restaurant);
            if ($due === []) {
                continue;
            }

            $owner = $restaurant->members()->wherePivot('role', 'owner')->first();
            if ($owner === null) {
                continue;
            }

            $orderCount = array_reduce(
                $due,
                fn (int $carry, array $reminder): int => $carry + count($reminder['orders']),
                0,
            );

            Notification::send($owner, new DuePaymentReminder($due, $restaurant->name));

            foreach ($due as $reminder) {
                $this->reminderService->markReminded($reminder['orders']);
            }

            $this->line(sprintf(
                'Reminded %d order(s) for %d customer(s) at %s.',
                $orderCount,
                count($due),
                $restaurant->name,
            ));
        }

        $this->info("Due reminders processed ({$reminded} order(s)).");

        return self::SUCCESS;
    }
}
