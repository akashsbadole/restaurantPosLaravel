<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PagesController extends Controller
{
    public function pricing(Request $request)
    {
        $currency = $request->query('currency', 'INR');
        $plan = $request->query('plan', 'monthly');

        // Plan definitions with limits
        $plans = [
            'free' => [
                'name' => 'Free',
                'price' => 0,
                'price_label' => '₹0',
                'billing' => 'monthly',
                'features' => [
                    'branches' => 1,
                    'menu_items' => 30,
                    'users' => 1,
                    'qr_menu' => true,
                    'reports' => 'basic',
                    'support' => 'community',
                ],
                'limits' => [
                    'branches' => '1 branch',
                    'menu_items' => '30 menu items',
                    'users' => '1 user',
                    'qr_menu' => 'QR menu',
                    'reports' => 'basic reports',
                    'support' => 'community support',
                ],
            ],
            'pro' => [
                'name' => 'Pro',
                'price' => 1499,
                'price_label' => '₹1,499',
                'billing' => 'monthly',
                'features' => [
                    'branches' => 1,
                    'menu_items' => 'unlimited',
                    'users' => 5,
                    'qr_menu' => true,
                    'reports' => 'all',
                    'support' => 'email',
                    'whatsapp_orders' => true,
                    'csv_export' => true,
                ],
                'limits' => [
                    'branches' => '1 branch',
                    'menu_items' => 'unlimited',
                    'users' => '5 users',
                    'qr_menu' => 'QR menu',
                    'reports' => 'all reports',
                    'support' => 'email support',
                    'whatsapp_orders' => 'WhatsApp orders',
                    'csv_export' => 'CSV export',
                ],
            ],
            'business' => [
                'name' => 'Business',
                'price' => 3999,
                'price_label' => '₹3,999',
                'billing' => 'monthly',
                'features' => [
                    'branches' => 5,
                    'menu_items' => 'unlimited',
                    'users' => 'unlimited',
                    'qr_menu' => true,
                    'reports' => 'all',
                    'support' => 'priority',
                    'ai_analyst' => true,
                    'onboarding_call' => true,
                ],
                'limits' => [
                    'branches' => '5 branches included (₹399 each extra)',
                    'menu_items' => 'unlimited',
                    'users' => 'unlimited',
                    'qr_menu' => 'QR menu',
                    'reports' => 'all reports',
                    'support' => 'priority support',
                    'ai_analyst' => 'AI analyst',
                    'onboarding_call' => 'Onboarding call',
                ],
            ],
        ];

        $showAnnual = $plan === 'annual';

        // Annual pricing (2 months free)
        if ($showAnnual) {
            $plans['pro']['price'] = 1499 * 10 / 12; // ~1199.17 effective monthly
            $plans['pro']['price_label'] = '₹1,199';
            $plans['business']['price'] = 3999 * 10 / 12; // ~3332.50 effective monthly
            $plans['business']['price_label'] = '₹3,333';
        }

        return view('pages.pricing', [
            'plans' => $plans,
            'currency' => $currency,
            'showAnnual' => $showAnnual,
            'currentPlan' => $plan,
        ]);
    }
}
