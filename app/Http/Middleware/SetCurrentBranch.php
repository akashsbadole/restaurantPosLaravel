<?php

namespace App\Http\Middleware;

use App\Support\CurrentRestaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentBranch
{
    public function __construct(private CurrentRestaurant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $this->current->restaurant();
        $branchId = $request->session()->get('current_branch_id');

        $branch = $branchId !== null
            ? $restaurant->branches()->find($branchId)
            : null;

        if ($branch === null) {
            $branch = $restaurant->defaultBranch();
            $request->session()->put('current_branch_id', $branch?->id);
        }

        $this->current->setBranch($branch);

        return $next($request);
    }
}
