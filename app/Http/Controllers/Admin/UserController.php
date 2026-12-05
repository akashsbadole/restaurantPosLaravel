<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RestaurantRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\InviteMemberRequest;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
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

    public function store(InviteMemberRequest $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return response()->json(['message' => $result['error']], 422);
            }

            return redirect()->route('admin.users.index')->with('error', $result['error']);
        }

        $status = $result['password'] !== null
            ? __('Member invited. Share this temporary password: :password', ['password' => $result['password']])
            : __('Member added.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $status]);
        }

        return redirect()->route('admin.users.index')->with('status', $status);
    }

    public function updateRole(Request $request, int $userId): JsonResponse|RedirectResponse
    {
        $request->validate(['role' => ['required', 'in:owner,manager,cashier,waiter,kitchen']]);

        $restaurant = $this->current->restaurant();
        $user = $restaurant->members()->findOrFail($userId);

        if ($user->id === $this->current->user()?->id && $request->role !== RestaurantRole::Owner->value) {
            $message = __('You cannot demote yourself.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('admin.users.index')->with('error', $message);
        }

        $restaurant->members()->updateExistingPivot($user->id, ['role' => $request->role]);

        $message = __('Role updated.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return redirect()->route('admin.users.index')->with('status', $message);
    }

    public function destroy(Request $request, int $userId): JsonResponse|RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $user = $restaurant->members()->findOrFail($userId);

        if ($user->id === $this->current->user()?->id) {
            $message = __('You cannot remove yourself.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('admin.users.index')->with('error', $message);
        }

        $restaurant->members()->detach($user->id);

        $message = __('Member removed.');

        if ($request->expectsJson()) {
            return response()->json(['status' => $message]);
        }

        return redirect()->route('admin.users.index')->with('status', $message);
    }
}
