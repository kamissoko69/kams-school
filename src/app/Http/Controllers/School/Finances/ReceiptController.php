<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\PaymentReceipt;
use App\Models\School;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function show(School $school, PaymentReceipt $receipt)
    {
        $receipt = PaymentReceipt::whereKey($receipt->id)
            ->where('school_id', $school->id)
            ->with(['payment.student', 'payment.recordedBy'])
            ->firstOrFail();

        return view('school.finances.receipts.show', compact('school', 'receipt'));
    }

    public function print(School $school, PaymentReceipt $receipt)
    {
        $receipt = PaymentReceipt::whereKey($receipt->id)
            ->where('school_id', $school->id)
            ->with(['payment.student', 'payment.recordedBy'])
            ->firstOrFail();

        return view('school.finances.receipts.print', compact('school', 'receipt'));
    }
}