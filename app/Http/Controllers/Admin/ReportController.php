<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Purchase;
use App\Support\CurrentRestaurant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(Request $request): View
    {
        $restaurant = $this->current->restaurant();
        $from = $request->date('from') ? Carbon::parse($request->date('from'))->startOfDay() : Carbon::today();
        $to = $request->date('to') ? Carbon::parse($request->date('to'))->endOfDay() : Carbon::today()->endOfDay();

        $base = Order::query()->where('restaurant_id', $restaurant->id)->whereBetween('created_at', [$from, $to]);
        $sales = (clone $base)->where('status', '!=', 'cancelled');
        $orders = (clone $base)->latest('id')->limit(20)->get(['id', 'code', 'total_paise', 'paid_paise', 'due_paise', 'payment_method', 'payment_status', 'status', 'created_at']);

        $summary = [
            'orders' => (clone $base)->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
            'cancelled' => (clone $base)->where('status', 'cancelled')->count(),
            'gross_sales' => (int) (clone $sales)->sum('total_paise'),
            'discounts' => (int) (clone $sales)->sum('discount_paise'),
            'tax' => (int) (clone $sales)->sum('tax_paise'),
            'collected' => (int) (clone $sales)->sum('paid_paise'),
            'due' => (int) (clone $sales)->sum('due_paise'),
            'cash' => (int) (clone $sales)->where('payment_method', 'cash')->sum('paid_paise'),
            'upi' => (int) (clone $sales)->where('payment_method', 'upi')->sum('paid_paise'),
            'card' => (int) (clone $sales)->where('payment_method', 'card')->sum('paid_paise'),
            'refunds' => (int) (clone $sales)->sum('refund_paise'),
        ];
        $summary['avg_ticket'] = $summary['orders'] > 0 ? (int) round($summary['gross_sales'] / max(1, $summary['orders'] - $summary['cancelled'])) : 0;
        $summary['expenses'] = (int) Expense::query()->where('restaurant_id', $restaurant->id)->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->sum('amount_paise');
        $summary['purchases'] = (int) Purchase::query()->where('restaurant_id', $restaurant->id)->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()])->sum('total_paise');
        $summary['profit'] = (int) $summary['gross_sales'] - (int) $summary['discounts'] - (int) $summary['refunds'] - (int) $summary['expenses'] - (int) $summary['purchases'];

        $topItems = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('restaurant_id', $restaurant->id)->whereBetween('created_at', [$from, $to])->where('status', '!=', 'cancelled'))
            ->selectRaw('name, sum(qty) as total_qty, sum(line_total_paise) as total_revenue')
            ->groupBy('name')->orderByDesc('total_revenue')->limit(10)->get();

        $categoryRevenue = MenuCategory::query()
            ->where('restaurant_id', $restaurant->id)
            ->with(['items' => fn ($q) => $q->select('id', 'category_id')])
            ->get()
            ->map(function ($category) use ($restaurant, $from, $to) {
                $itemIds = $category->items->pluck('id');
                $revenue = $itemIds->isEmpty() ? 0 : OrderItem::query()
                    ->whereIn('menu_item_id', $itemIds)
                    ->whereHas('order', fn ($q) => $q->where('restaurant_id', $restaurant->id)->whereBetween('created_at', [$from, $to])->where('status', '!=', 'cancelled'))
                    ->sum('line_total_paise');

                return ['name' => $category->name, 'revenue' => $revenue];
            })->filter(fn ($r) => $r['revenue'] > 0)->values();

        // Hourly heatmap (0-23) and staff performance, computed in PHP for DB portability.
        $heatmap = array_fill(0, 24, 0);
        $staffTotals = [];
        $statOrders = (clone $sales)->get(['created_at', 'total_paise', 'created_by']);
        foreach ($statOrders as $o) {
            $hour = (int) $o->created_at->format('G');
            $heatmap[$hour] = ($heatmap[$hour] ?? 0) + 1;
            if ($o->created_by) {
                $staffTotals[$o->created_by] = ($staffTotals[$o->created_by] ?? 0) + (int) $o->total_paise;
            }
        }
        $staffNames = $restaurant->members()->get(['users.id', 'users.name'])->pluck('name', 'id');
        $staffPerformance = collect($staffTotals)
            ->map(fn ($revenue, $userId) => ['name' => $staffNames[$userId] ?? __('Unknown'), 'revenue' => $revenue])
            ->sortByDesc('revenue')->values();

        return view('admin.reports.index', [
            'restaurant' => $restaurant,
            'summary' => $summary,
            'topItems' => $topItems,
            'categoryRevenue' => $categoryRevenue,
            'recentOrders' => $orders,
            'heatmap' => $heatmap,
            'staffPerformance' => $staffPerformance,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }

    public function gstrExport(Request $request): StreamedResponse
    {
        $restaurant = $this->current->restaurant();
        $from = $request->date('from') ? Carbon::parse($request->date('from'))->startOfDay() : Carbon::today()->startOfMonth();
        $to = $request->date('to') ? Carbon::parse($request->date('to'))->endOfDay() : Carbon::today()->endOfDay();
        $filename = 'gstr1-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        $orders = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereBetween('created_at', [$from, $to])
            ->where('status', '!=', 'cancelled')
            ->where('total_paise', '>', 0)
            ->latest('id')
            ->get();

        return response()->streamDownload(function () use ($orders, $restaurant) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['GSTIN', 'Invoice No', 'Date', 'Place of Supply', 'Taxable', 'CGST', 'SGST', 'IGST', 'Invoice Total']);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $restaurant->setting('gstin') ?? '',
                    $o->invoice_no,
                    $o->created_at?->format('Y-m-d'),
                    $o->place_of_supply ?? '',
                    ($o->subtotal_paise - $o->discount_paise) / 100,
                    $o->cgst_paise / 100,
                    $o->sgst_paise / 100,
                    $o->igst_paise / 100,
                    $o->total_paise / 100,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function export(Request $request): StreamedResponse
    {
        $restaurant = $this->current->restaurant();
        $from = $request->date('from') ? Carbon::parse($request->date('from'))->startOfDay() : Carbon::today();
        $to = $request->date('to') ? Carbon::parse($request->date('to'))->endOfDay() : Carbon::today()->endOfDay();
        $filename = 'sales-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        $orders = Order::query()->where('restaurant_id', $restaurant->id)->whereBetween('created_at', [$from, $to])->latest('id')->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'Date', 'Type', 'Status', 'Payment Method', 'Payment Status', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Due', 'Refund', 'Table', 'Customer']);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->code, $o->created_at?->format('Y-m-d H:i'), $o->type?->value ?? $o->type, $o->status?->value ?? $o->status,
                    $o->payment_method, $o->payment_status,
                    $o->subtotal_paise / 100, $o->discount_paise / 100, $o->tax_paise / 100, $o->total_paise / 100, ($o->paid_paise ?? 0) / 100, ($o->due_paise ?? 0) / 100, ($o->refund_paise ?? 0) / 100,
                    $o->table_number, $o->customer_name,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
