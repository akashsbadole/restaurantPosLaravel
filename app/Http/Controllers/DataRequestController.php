<?php

namespace App\Http\Controllers;

use App\Models\DataRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class DataRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:export,deletion,restriction'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        $restaurantId = $user->restaurants()->value('restaurants.id');

        DataRequest::create([
            'user_id' => $user->id,
            'restaurant_id' => $restaurantId,
            'type' => $validated['type'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($validated['type'] === 'deletion') {
            $user->forceFill(['deletion_requested_at' => now()])->save();
        }
        if ($validated['type'] === 'restriction') {
            $user->forceFill(['data_processing_restricted_at' => now()])->save();
        }

        return back()->with('status', __('Your :type request has been recorded.', ['type' => $validated['type']]));
    }

    public function marketing(Request $request): RedirectResponse
    {
        $validated = $request->validate(['marketing_consent' => ['required', 'boolean']]);
        $user = $request->user();
        $user->forceFill([
            'marketing_consent_at' => $validated['marketing_consent'] ? now() : $user->marketing_consent_at,
            'marketing_opted_out_at' => $validated['marketing_consent'] ? null : now(),
        ])->save();

        return back()->with('status', __('Marketing preference updated.'));
    }

    public function export(Request $request)
    {
        $user = $request->user()->load(['restaurants', 'dataRequests']);
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'user' => $user->only(['id', 'name', 'email', 'created_at', 'terms_accepted_at', 'terms_version', 'privacy_accepted_at', 'privacy_version', 'marketing_consent_at', 'marketing_opted_out_at', 'data_processing_restricted_at', 'deletion_requested_at']),
            'restaurants' => $user->restaurants->map->only(['id', 'name', 'slug', 'status', 'created_at'])->values(),
            'data_requests' => $user->dataRequests->map->only(['id', 'type', 'status', 'notes', 'created_at', 'completed_at'])->values(),
        ];

        DataRequest::create([
            'user_id' => $user->id,
            'restaurant_id' => $user->restaurants()->value('restaurants.id'),
            'type' => 'export',
            'status' => 'completed',
            'completed_at' => now(),
            'meta' => ['format' => 'json'],
        ]);

        return Response::json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="appixen-data-export.json"',
        ]);
    }
}
