<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffAttendance;
use App\Support\CurrentRestaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffAttendanceController extends Controller
{
    public function __construct(private CurrentRestaurant $current) {}

    public function index(Request $request): View
    {
        $restaurant = $this->current->restaurant();
        $user = $request->user();
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $canManage = $user->canManage($restaurant) || $user->is_platform_admin;

        $members = $canManage
            ? $restaurant->members()->orderBy('name')->get()
            : $restaurant->members()->whereKey($user->id)->get();

        $attendances = StaffAttendance::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereDate('attendance_date', $date)
            ->when(! $canManage, fn ($q) => $q->where('user_id', $user->id))
            ->get()
            ->keyBy('user_id');

        return view('admin.staff.attendance', [
            'members' => $members,
            'attendances' => $attendances,
            'date' => $date,
            'canManage' => $canManage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $restaurant = $this->current->restaurant();
        $user = $request->user();
        $canManage = $user->canManage($restaurant) || $user->is_platform_admin;
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', 'in:present,absent,late,half_day'],
            'attendance.*.clock_in' => ['nullable', 'date_format:H:i'],
            'attendance.*.clock_out' => ['nullable', 'date_format:H:i'],
            'attendance.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($validated['attendance'] as $userId => $row) {
            if (! $canManage && (int) $userId !== (int) $user->id) {
                abort(403);
            }
            if (! $restaurant->members()->whereKey($userId)->exists()) {
                continue;
            }

            StaffAttendance::updateOrCreate(
                [
                    'restaurant_id' => $restaurant->id,
                    'user_id' => $userId,
                    'attendance_date' => $validated['date'],
                ],
                [
                    'status' => $row['status'],
                    'clock_in' => $row['clock_in'] ?? null,
                    'clock_out' => $row['clock_out'] ?? null,
                    'notes' => $row['notes'] ?? null,
                    'marked_by' => $request->user()->id,
                ]
            );
        }

        return redirect()->route('admin.staff.attendance', ['date' => $validated['date']])
            ->with('status', __('Attendance saved.'));
    }
}
