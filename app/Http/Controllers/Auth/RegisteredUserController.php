<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RestaurantRole;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'restaurant_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'accept_terms' => ['accepted'],
            'marketing_consent' => ['nullable', 'boolean'],
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'terms_accepted_at' => now(),
                'terms_version' => config('compliance.versions.terms'),
                'privacy_accepted_at' => now(),
                'privacy_version' => config('compliance.versions.privacy'),
                'marketing_consent_at' => $request->boolean('marketing_consent') ? now() : null,
                'marketing_opted_out_at' => $request->boolean('marketing_consent') ? null : now(),
            ]);

            $restaurant = Restaurant::create([
                'name' => $request->restaurant_name,
                'slug' => $this->uniqueSlug($request->restaurant_name),
                'timezone' => config('app.timezone'),
                'currency' => 'INR',
            ]);

            $restaurant->branches()->create([
                'name' => 'Main branch',
                'is_default' => true,
            ]);

            $restaurant->attachMember($user, RestaurantRole::Owner);

            app(BillingService::class)
                ->startTrial($restaurant, (int) config('billing.trial_days'));

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $restaurant = $user->restaurants()->first();
        $request->session()->put('current_restaurant_id', $restaurant?->id);
        $request->session()->put('current_branch_id', $restaurant?->defaultBranch()?->id);

        return redirect(route('billing.plans', absolute: false));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'restaurant';
        $slug = $base;
        $suffix = 1;

        while (Restaurant::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }
}
