<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NationalHoliday;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $year = $request->integer('year', Carbon::now()->year);

        $holidays = NationalHoliday::forYear($year)
            ->orderBy('date')
            ->get(['date', 'name', 'type', 'is_joint_leave']);

        return response()->json([
            'year' => $year,
            'holidays' => $holidays->map(function ($h) {
                return [
                    'date' => $h->date->format('Y-m-d'),
                    'name' => $h->name,
                    'type' => $h->type,
                    'is_joint_leave' => $h->is_joint_leave,
                ];
            }),
        ]);
    }

    public function dates(Request $request): JsonResponse
    {
        $year = $request->integer('year', Carbon::now()->year);

        $dates = NationalHoliday::forYear($year)
            ->pluck('date')
            ->map(fn ($d) => $d->format('Y-m-d'))
            ->toArray();

        return response()->json([
            'year' => $year,
            'dates' => $dates,
        ]);
    }

    public function check(Request $request): JsonResponse
    {
        $request->validate(['date' => 'required|date_format:Y-m-d']);

        $isHoliday = NationalHoliday::where('date', $request->date)->exists();

        return response()->json([
            'date' => $request->date,
            'is_holiday' => $isHoliday,
        ]);
    }

    public function calculateDueDate(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'business_days' => 'required|integer|min:0|max:365',
        ]);

        $dueDate = \App\Services\BusinessDayCalculator::addBusinessDays(
            Carbon::parse($request->start_date),
            $request->integer('business_days')
        );

        return response()->json([
            'start_date' => $request->start_date,
            'business_days' => $request->integer('business_days'),
            'due_date' => $dueDate->format('Y-m-d'),
            'due_date_formatted' => $dueDate->translatedFormat('d F Y'),
        ]);
    }

    public function topOptions(Request $request): JsonResponse
    {
        $request->validate(['start_date' => 'required|date_format:Y-m-d']);

        $options = \App\Services\BusinessDayCalculator::getTopOptions(
            Carbon::parse($request->start_date)
        );

        return response()->json([
            'start_date' => $request->start_date,
            'options' => $options,
        ]);
    }
}
