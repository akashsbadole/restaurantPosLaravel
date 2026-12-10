<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Services\Ordering\DueReminderService;
use App\Support\CurrentRestaurant;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function __construct(
        private CurrentRestaurant $current,
        private DueReminderService $reminderService,
    ) {}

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

        $dueOrders = $customer->orders()
            ->where('status', '!=', 'cancelled')
            ->where('due_paise', '>', 0)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->latest('id')
            ->get();

        return view('admin.customers.show', [
            'restaurant' => $restaurant,
            'customer' => $customer,
            'dueOrders' => $dueOrders,
            'totalDuePaise' => (int) $dueOrders->sum('due_paise'),
        ]);
    }

    public function remind(Request $request, int $customerId): RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $customer = $restaurant->customers()->findOrFail($customerId);

        if ($customer->phone === null || $customer->phone === '') {
            return back()->with('error', __('Customer has no phone number.'));
        }

        if ($restaurant->setting('whatsapp_number') === null || $restaurant->setting('whatsapp_number') === '') {
            return back()->with('error', __('Restaurant WhatsApp number is not configured.'));
        }

        $dueOrders = $customer->orders()
            ->where('status', '!=', 'cancelled')
            ->where('due_paise', '>', 0)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->latest('id')
            ->get();

        if ($dueOrders->isEmpty()) {
            return back()->with('status', __('No due orders for :name.', ['name' => $customer->name]));
        }

        $language = $customer->language ?? 'en';
        $message = $this->reminderService->messageForCustomer($customer, $dueOrders, $language);
        $url = WhatsApp::link($customer->phone, $message);

        $dueOrderIds = $dueOrders->pluck('id')->all();
        Order::query()->whereIn('id', $dueOrderIds)->update(['whatsapp_reminded_at' => now()]);

        AuditLog::record('customer.reminded', $customer, 'WhatsApp due reminder sent', null, [
            'order_ids' => $dueOrderIds,
            'total_paise' => (int) $dueOrders->sum('due_paise'),
        ]);

        return redirect($url);
    }

    public function export(): StreamedResponse
    {
        $restaurant = $this->current->restaurant();
        $filename = 'customers-'.$restaurant->id.'-'.now()->format('Ymd-His').'.csv';

        $customers = $restaurant->customers()->latest('id')->get();

        return response()->streamDownload(function () use ($customers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Phone', 'Email', 'Address', 'Notes', 'Loyalty Points', 'Total Spent', 'Visits']);
            foreach ($customers as $customer) {
                fputcsv($out, [
                    $customer->name,
                    $customer->phone,
                    $customer->email,
                    $customer->address,
                    $customer->notes,
                    $customer->loyalty_points,
                    $customer->total_spent_paise / 100,
                    $customer->visits,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return back()->with('status', __('Could not read the uploaded file.'));
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return back()->with('status', __('The uploaded file is empty.'));
        }

        $imported = 0;
        $skipped = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $data = [
                'name' => trim((string) ($row[0] ?? '')),
                'phone' => trim((string) ($row[1] ?? '')) ?: null,
                'email' => trim((string) ($row[2] ?? '')) ?: null,
                'address' => trim((string) ($row[3] ?? '')) ?: null,
                'notes' => trim((string) ($row[4] ?? '')) ?: null,
            ];

            if ($data['name'] === '') {
                $skipped++;

                continue;
            }

            $restaurant->customers()->create($data + ['created_by' => $this->current->user()?->id]);
            $imported++;
        }
        fclose($handle);

        AuditLog::record('customer.imported', null, 'Customers imported', null, ['imported' => $imported, 'skipped' => $skipped]);

        $message = __(':count customers imported, :skipped skipped.', ['count' => $imported, 'skipped' => $skipped]);

        if ($request->expectsJson()) {
            return response()->json(['status' => $message, 'imported' => $imported, 'skipped' => $skipped]);
        }

        return back()->with('status', $message);
    }
}
