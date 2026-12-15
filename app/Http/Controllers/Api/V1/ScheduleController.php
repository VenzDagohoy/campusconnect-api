<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // IDOR Protection: Always filter by the authenticated user's ID
        $query = Schedule::where('user_id', $user->id)->currentSemester();

        // Optional day filter
        if ($request->has('day')) {
            $query->forDay(ucfirst(strtolower($request->query('day'))));
        }

        // Order by days of the week sequentially (PostgreSQL & MySQL compatible)
        $schedules = $query
            ->orderByRaw("
                CASE day
                    WHEN 'Monday' THEN 1
                    WHEN 'Tuesday' THEN 2
                    WHEN 'Wednesday' THEN 3
                    WHEN 'Thursday' THEN 4
                    WHEN 'Friday' THEN 5
                    WHEN 'Saturday' THEN 6
                    WHEN 'Sunday' THEN 7
                    ELSE 8
                END
            ")
            ->orderBy('time_start')
            ->get();

        $grouped = $schedules->groupBy('day');
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        // Build a clean, multi-day structured array for the Flutter frontend
        $weekly = collect($days)->map(fn($d) => [
            'day' => $d,
            'classes' => $grouped->get($d, collect())->values()
        ]);

        $unique = $schedules->unique('subject_code');

        return $this->successResponse([
            'student' => [
                'id' => $user->id,
                'name' => $user->name,
                'student_id' => $user->student_id ?? null // Use null coalescing in case student_id is empty
            ],
            'weekly_schedule' => $weekly,
            'summary' => [
                'total_subjects' => $unique->count(),
                'total_units' => $unique->sum('units'),
                'school_year' => '2025-2026',
                'semester' => '1st'
            ]
        ], 'Schedule retrieved.');
    }
}