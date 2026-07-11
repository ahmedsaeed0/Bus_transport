<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentTripStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'driver_id' => ['nullable', 'integer', 'exists:drivers,id'],
        ]);

        $tripQuery = StudentTripStatus::query()
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('trip_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('trip_date', '<=', $date))
            ->when($filters['driver_id'] ?? null, fn ($query, $driverId) => $query->where('driver_id', $driverId));

        $studentQuery = Student::query()
            ->when($filters['driver_id'] ?? null, fn ($query, $driverId) => $query->where('driver_id', $driverId));

        $paymentQuery = Payment::query()
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('payment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('payment_date', '<=', $date))
            ->when($filters['driver_id'] ?? null, fn ($query, $driverId) => $query->whereHas('student', fn ($studentQuery) => $studentQuery->where('driver_id', $driverId)));

        return response()->json([
            'students_total' => (clone $studentQuery)->count(),
            'students_pending' => (clone $studentQuery)->where('application_status', 'pending')->count(),
            'students_approved' => (clone $studentQuery)->where('application_status', 'approved')->count(),
            'students_paid' => (clone $studentQuery)->where('payment_status', 'paid')->count(),
            'students_unpaid' => (clone $studentQuery)->where('payment_status', 'unpaid')->count(),
            'payments_total' => (clone $paymentQuery)->count(),
            'trip_statuses_total' => (clone $tripQuery)->count(),
            'trip_statuses_picked_up' => (clone $tripQuery)->where('status', 'picked_up')->count(),
            'trip_statuses_absent' => (clone $tripQuery)->where('status', 'absent')->count(),
            'trip_statuses_not_found' => (clone $tripQuery)->where('status', 'not_found')->count(),
            'trip_statuses_arrived_at_university' => (clone $tripQuery)->where('status', 'arrived_at_university')->count(),
            'trip_statuses_dropped_off_home' => (clone $tripQuery)->where('status', 'dropped_off_home')->count(),
        ]);
    }
}
