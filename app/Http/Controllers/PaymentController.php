<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Borrowing;
use App\Models\Payment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function store(Request $request, $borrowingId)
    {
        // التحقق من صورة الإيصال
        $request->validate([
            'receipt_image' => 'required|image|max:2048',
        ]);

        // جلب طلب الاستعارة مع الكتب وأسعارها
        $borrowing = Borrowing::with('items.book')
            ->findOrFail($borrowingId);

        // التأكد أن الطلب يخص المستعير الحالي
        if (
            $request->user()->role !== 'borrower' ||
            $borrowing->user_id != $request->user()->id
        ) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        // التأكد أن الطلب لم يُدفع سابقاً
        if ($borrowing->payment_status === 'paid') {
            return response()->json([
                'message' => 'This borrowing is already paid'
            ], 400);
        }

        // منع إرسال إيصال جديد إذا كان هناك دفع قيد المراجعة
        $existingPayment = $borrowing->payments()
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($existingPayment) {
            return response()->json([
                'message' => 'Payment is already pending or confirmed'
            ], 400);
        }

        // حساب المبلغ من أسعار الكتب وكمياتها
        $amount = $borrowing->items->sum(function ($item) {
            return $item->book->price * $item->quantity;
        });

        // حفظ صورة الإيصال
        $path = $request->file('receipt_image')
            ->store('payment_receipts', 'public');

        // إنشاء عملية دفع جديدة
        $payment = Payment::create([
            'borrowing_id' => $borrowing->id,
            'amount' => $amount,
            'receipt_image' => $path,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Receipt uploaded successfully. Waiting for owner approval.',
            'payment' => $payment,
            'amount' => $amount,
        ], 201);
    }
    // عرض عمليات الدفع لصاحب المكتبة
public function index(Request $request)
{
    if ($request->user()->role !== 'owner') {
        return response()->json([
            'message' => 'Unauthorized'
        ], 403);
    }

    $payments = Payment::with('borrowing.user')
        ->latest()
        ->get();

    return response()->json([
        'payments' => $payments
    ]);
}


// قبول أو رفض عملية الدفع
public function review(Request $request, $paymentId)
{
    if ($request->user()->role !== 'owner') {
        return response()->json([
            'message' => 'Unauthorized'
        ], 403);
    }

    $request->validate([
        'status' => 'required|in:confirmed,rejected',
    ]);

    $payment = Payment::findOrFail($paymentId);

    if ($payment->status !== 'pending') {
        return response()->json([
            'message' => 'This payment has already been reviewed'
        ], 400);
    }

    DB::transaction(function () use ($payment, $request) {

        $payment->status = $request->status;
        $payment->reviewed_by = $request->user()->id;
        $payment->reviewed_at = now();
        $payment->save();

        if ($request->status === 'confirmed') {
            $payment->borrowing->update([
                'payment_status' => 'paid'
            ]);
        }
    });

    return response()->json([
        'message' => 'Payment reviewed successfully',
        'payment' => $payment->fresh()
    ]);
}
}