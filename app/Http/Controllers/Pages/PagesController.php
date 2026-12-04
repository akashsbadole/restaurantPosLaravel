<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\View\View;

class PagesController extends Controller
{
    public function pricing(): View
    {
        $plans = Plan::query()->active()->get();
        if ($plans->isEmpty()) {
            $plans = collect([
                (object) [
                    'name' => 'Appixen Single',
                    'price_paise' => 25500,
                    'currency' => 'INR',
                    'interval' => 'monthly',
                    'code' => 'single',
                    'description' => 'All features included for one restaurant. No platform fees, no hidden charges.',
                    'limits' => ['members' => -1, 'menu_items' => -1],
                ],
            ]);
        }

        $features = [
            'POS billing, receipts & PDF receipts',
            'Menu, categories, orders & order status flow',
            'Kitchen display & kitchen ticket flow',
            'Inventory items, stock movements & low-stock tracking',
            'QR menu, table QR codes & guest ordering',
            'Reports & sales insights',
            'Staff users, roles & permissions',
            'Restaurant settings: GST/tax mode, GSTIN, UPI, receipt & WhatsApp settings',
        ];

        $comparison = [
            ['area' => 'Monthly price', 'appixen' => '₹255/month', 'others' => '₹999 - ₹3,000+/month'],
            ['area' => 'Platform/hidden fees', 'appixen' => 'No platform fees, no hidden charges', 'others' => 'Often setup, support, or add-on fees'],
            ['area' => 'POS + billing', 'appixen' => 'Included', 'others' => 'Usually included'],
            ['area' => 'Kitchen + inventory', 'appixen' => 'Included', 'others' => 'Often higher plan/add-on'],
            ['area' => 'QR menu + guest ordering', 'appixen' => 'Included', 'others' => 'Often add-on'],
            ['area' => 'Reports + staff roles', 'appixen' => 'Included', 'others' => 'Often higher plan'],
            ['area' => 'GST/UPI/receipt settings', 'appixen' => 'Included', 'others' => 'Varies by vendor'],
        ];

        return view('pages.pricing', ['plans' => $plans, 'features' => $features, 'comparison' => $comparison]);
    }
}
