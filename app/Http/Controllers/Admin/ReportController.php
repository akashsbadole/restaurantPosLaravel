<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\CurrentRestaurant;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        $today = Carbon::today();
        $thisWeek = Carbon::now()->startOfWeek();
        $thisMonth = Carbon::now()->startOfMonth();

        $dailySales = Order::where('restaurant_id', $restaurant->id)
            ->whereDate('created_at', $today)
            ->with('items')
            ->get();

        $weeklySales = Order::where('restaurant_id', $restaurant->id)
            ->whereDate('created_at', '>=', $thisWeek)
            ->with('items')
            ->get();

        $monthlySales = Order::where('restaurant_id', $restaurant->id)
            ->whereDate('created_at', '>=', $thisMonth)
            ->with('items')
            ->get();

        // Top menu items by total sales revenue
        $topItems = OrderItem::whereHas('order', fn ($q) => $q->where('restaurant_id', $restaurant->id))
            ->with('menuItem.category')
            ->selectRaw('menu_item_id, sum(qty) as total_qty, sum(line_total_paise) as total_revenue')
            ->groupBy('menu_item_id')
            ->orderByDesc('total_revenue')
            ->take(10)
            ->get();

        // Revenue by category
        $revenueByCategory = MenuCategory::whereHas('items', fn ($q) => $q->where('restaurant_id', $restaurant->id))
            ->get()
            ->map(function ($category) {
                $items = $category->items->filter();
                $total = $items->sum(fn ($item) => $item->orders->sum(fn ($o) => $o->line_total_paise));

                return [
                    'name' => $category->name,
                    'revenue' => $total,
                    'item_count' => $items->count(),
                ];
            })
            ->values()
            ->toArray();

        return view('admin.reports.index', [
            'restaurant' => $restaurant,
            'dailySales' => $dailySales,
            'weeklySales' => $weeklySales,
            'monthlySales' => $monthlySales,
            'topItems' => $topItems,
            'revenueByCategory' => $revenueByCategory,
            'today' => $today,
            'thisWeek' => $thisWeek,
            'thisMonth' => $thisMonth,
        ]);
    }

    public function apiSalesChart(Request $request): JsonResponse
    {
        $restaurant = $this->current->restaurant();
        $type = $request->string('type', 'daily'); // daily, weekly, monthly

        $date = match ($type) {
            'weekly' => Carbon::now()->startOfWeek(),
            'monthly' => Carbon::now()->startOfMonth(),
            default => Carbon::today(),
        };

        $orders = Order::where('restaurant_id', $restaurant->id)
            ->whereDate('created_at', '>=', $date)
            ->get();

        $labels = [];
        $data = [];

        if ($type === 'daily') {
            for ($i = 0; $i < 7; $i++) {
                $day = Carbon::today()->subDays($i);
                $labels[] = $day->format('D');
                $data[] = $orders->whereDate('created_at', $day)->sum('total_paise') / 100;
            }
        } elseif ($type === 'weekly') {
            for ($i = 0; $i < 4; $i++) {
                $week = Carbon::now()->subWeeks($i)->startOfWeek();
                $labels[] = $week->format('M j');
                $data[] = Order::whereBetween('created_at', [$week, $week->copy()->endOfWeek()])
                    ->where('restaurant_id', $restaurant->id)
                    ->sum('total_paise') / 100;
            }
        } elseif ($type === 'monthly') {
            for ($i = 0; $i < 6; $i++) {
                $month = Carbon::now()->subMonths($i);
                $labels[] = $month->format('M');
                $data[] = Order::whereMonth('created_at', $month->month)
                    ->whereYear('created_at', $month->year)
                    ->where('restaurant_id', $restaurant->id)
                    ->sum('total_paise') / 100;
            }
        }

        return response()->json([
            'labels' => $labels,
            'data' => $data,
            'type' => $type,
        ]);
    }

    public function apiTopItems(Request $request): JsonResponse
    {
        $restaurant = $this->current->restaurant();
        $limit = (int) $request->integer('limit', 10);

        $topItems = OrderItem::whereHas('order', fn ($q) => $q->where('restaurant_id', $restaurant->id))
            ->with('menuItem.category')
            ->selectRaw('menu_item_id, sum(qty) as total_qty, sum(line_total_paise) as total_revenue')
            ->groupBy('menu_item_id')
            ->orderByDesc('total_revenue')
            ->take($limit)
            ->get();

        $formatted = $topItems->map(function ($item) {
            $menuItem = $item->menuItem;

            return [
                'name' => $menuItem->name,
                'category' => $menuItem->category?->name ?? '',
                'total_qty' => $item->total_qty,
                'total_revenue' => $item->total_revenue / 100,
            ];
        });

        return response()->json($formatted);
    }

    public function apiRevenueByCategory(Request $request): JsonResponse
    {
        $restaurant = $this->current->restaurant();

        $categories = MenuCategory::whereHas('items', fn ($q) => $q->where('restaurant_id', $restaurant->id))
            ->get()
            ->map(function ($category) {
                $items = $category->items->filter();
                $total = $items->sum(fn ($item) => $item->orders->sum(fn ($o) => $o->line_total_paise));

                return [
                    'name' => $category->name,
                    'revenue' => $total / 100,
                    'item_count' => $items->count(),
                ];
            })
            ->values()
            ->toArray();

        return response()->json($categories);
    }
}
