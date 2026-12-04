<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\CurrentRestaurant;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();
        $logs = AuditLog::query()
            ->where('restaurant_id', $restaurant->id)
            ->with('user:id,name')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'restaurant' => $restaurant,
            'logs' => $logs,
        ]);
    }
}
