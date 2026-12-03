<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CurrentRestaurant;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        return view('admin.reports.index', [
            'restaurant' => $this->current->restaurant(),
        ]);
    }
}
