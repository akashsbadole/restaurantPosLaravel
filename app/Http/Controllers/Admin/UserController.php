<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RestaurantRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\InviteMemberRequest;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        return view('admin.users.index', [
            'members' => $restaurant->members()->get(),
            'roles' => RestaurantRole::cases(),
        ]);
    }

    public function store(InviteMemberRequest $request): RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $role = RestaurantRole::from($request->validated('role'));
        $email = $request->validated('email');

        $result = DB::transaction(function () use ($restaurant, $role, $email) {
            $user = User::where('email', $email)->first();
            $generatedPassword = null;

            if ($user === null) {
                $generatedPassword = Str::password(16);
                $user = User::create([
                    'name' => Str::before($email, '@'),
                    'email' => $email,
                    'password' => Hash::make($generatedPassword),
                ]);
            }

            if ($restaurant->members()->whereKey($user->id)->exists()) {
                return ['error' => __('That user is already a member.')];
            }

            $restaurant->attachMember($user, $role);

            return ['password' => $generatedPassword];
        });

        if (isset($result['error'])) {
            return redirect()->route('admin.users.index')->with('error', $result['error']);
        }

        $status = $result['password'] !== null
            ? __('Member invited. Share this temporary password: :password', ['password' => $result['password']])
            : __('Member added.');

        return redirect()->route('admin.users.index')->with('status', $status);
    }

    public function updateRole(Request $request, int $userId): RedirectResponse
    {
        $request->validate(['role' => ['required', 'in:owner,manager,cashier,waiter,kitchen']]);

        $restaurant = $this->current->restaurant();
        $user = $restaurant->members()->findOrFail($userId);

        if ($user->id === $this->current->user()?->id && $request->role !== RestaurantRole::Owner->value) {
            return redirect()->route('admin.users.index')
                ->with('error', __('You cannot demote yourself.'));
        }

        $restaurant->members()->updateExistingPivot($user->id, ['role' => $request->role]);

        return redirect()->route('admin.users.index')->with('status', __('Role updated.'));
    }

    public function destroy(int $userId): RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $user = $restaurant->members()->findOrFail($userId);

        if ($user->id === $this->current->user()?->id) {
            return redirect()->route('admin.users.index')
                ->with('error', __('You cannot remove yourself.'));
        }

        $restaurant->members()->detach($user->id);

        return redirect()->route('admin.users.index')->with('status', __('Member removed.'));
    }
}
