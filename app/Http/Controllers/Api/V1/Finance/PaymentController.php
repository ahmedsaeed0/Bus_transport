<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => PaymentResource::collection(Payment::query()->with(['student.user', 'receiver'])->latest()->get()),
        ]);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $payment = DB::transaction(function () use ($request) {
            $payment = Payment::create([
                ...$request->validated(),
                'received_by' => auth()->id(),
            ]);

            Student::query()
                ->whereKey($request->integer('student_id'))
                ->update(['payment_status' => PaymentStatus::Paid]);

            return $payment;
        });

        return response()->json([
            'data' => PaymentResource::make($payment->load(['student.user', 'receiver'])),
        ], 201);
    }
}
