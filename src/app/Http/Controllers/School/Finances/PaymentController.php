<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\FeeInstallment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAnnulation;
use App\Models\PaymentReceipt;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request, School $school)
    {
        $query = Payment::where('school_id', $school->id)
            ->with(['student', 'invoice', 'recordedBy', 'receipt'])
            ->whereNull('cancelled_at');

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        if ($request->filled('method')) {
            $query->where('method', $request->input('method'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->input('date_to'));
        }

        $total = (float) (clone $query)->sum('amount');
        $payments = $query->latest()->paginate(20)->withQueryString();
        $students = $school->students()->orderBy('last_name')->get();

        return view('school.finances.payments.index', compact(
            'school',
            'payments',
            'students',
            'total'
        ));
    }

    public function create(Request $request, School $school)
    {
        $students = $school->students()->where('status', 'active')->orderBy('last_name')->get();
        $invoices = Invoice::where('school_id', $school->id)
            ->where('status', '!=', 'paid')
            ->with('student')
            ->get();
        $installments = FeeInstallment::where('school_id', $school->id)
            ->where('status', '!=', 'paid')
            ->with('student')
            ->latest('due_date')
            ->get();

        $preselectedStudentId = $request->integer('student_id') ?: null;
        $preselectedInvoiceId = $request->integer('invoice_id') ?: null;

        if ($preselectedInvoiceId && !$preselectedStudentId) {
            $preselectedStudentId = $invoices->firstWhere('id', $preselectedInvoiceId)?->student_id;
        }

        return view('school.finances.payments.create', compact(
            'school',
            'students',
            'invoices',
            'installments',
            'preselectedStudentId',
            'preselectedInvoiceId'
        ));
    }

    public function store(Request $request, School $school)
    {
        $validated = $this->validatePayment($request, $school);

        DB::transaction(function () use ($school, $validated, $request) {
            $lockedSchool = School::whereKey($school->id)->lockForUpdate()->firstOrFail();

            $payment = Payment::create([
                'school_id' => $school->id,
                'student_id' => $validated['student_id'],
                'invoice_id' => $validated['invoice_id'] ?? null,
                'student_fee_contract_id' => $validated['student_fee_contract_id'] ?? null,
                'fee_installment_id' => $validated['fee_installment_id'] ?? null,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'recorded_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->recalculateInvoice($school, $validated['invoice_id'] ?? null);
            $this->recalculateInstallment($school, $validated['fee_installment_id'] ?? null);

            $receiptNumber = $this->generateReceiptNumber($lockedSchool);

            PaymentReceipt::create([
                'school_id' => $school->id,
                'payment_id' => $payment->id,
                'receipt_number' => $receiptNumber,
                'issued_at' => now(),
            ]);
        });

        return redirect()
            ->route('school.finances.payments.index', $school->slug)
            ->with('success', 'Paiement enregistré avec succès.');
    }

    public function edit(School $school, Payment $payment)
    {
        $payment = Payment::whereKey($payment->id)
            ->where('school_id', $school->id)
            ->whereNull('cancelled_at')
            ->with(['student', 'invoice', 'studentFeeContract', 'feeInstallment'])
            ->firstOrFail();

        $students = $school->students()->where('status', 'active')->orderBy('last_name')->get();
        $invoices = Invoice::where('school_id', $school->id)
            ->where(function ($q) use ($payment) {
                $q->where('status', '!=', 'paid');
                if ($payment->invoice_id) {
                    $q->orWhere('id', $payment->invoice_id);
                }
            })
            ->with('student')
            ->get();
        $installments = FeeInstallment::where('school_id', $school->id)
            ->where(function ($q) use ($payment) {
                $q->where('status', '!=', 'paid');
                if ($payment->fee_installment_id) {
                    $q->orWhere('id', $payment->fee_installment_id);
                }
            })
            ->with('student')
            ->latest('due_date')
            ->get();

        return view('school.finances.payments.edit', compact('school', 'payment', 'students', 'invoices', 'installments'));
    }

    public function update(Request $request, School $school, Payment $payment)
    {
        $payment = Payment::whereKey($payment->id)
            ->where('school_id', $school->id)
            ->whereNull('cancelled_at')
            ->firstOrFail();

        $validated = $this->validatePayment($request, $school);

        DB::transaction(function () use ($payment, $school, $validated) {
            $previousInvoiceId = $payment->invoice_id;
            $previousInstallmentId = $payment->fee_installment_id;

            $payment->update([
                'student_id' => $validated['student_id'],
                'invoice_id' => $validated['invoice_id'] ?? null,
                'student_fee_contract_id' => $validated['student_fee_contract_id'] ?? null,
                'fee_installment_id' => $validated['fee_installment_id'] ?? null,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->recalculateInvoice($school, $previousInvoiceId);
            if (($validated['invoice_id'] ?? null) !== $previousInvoiceId) {
                $this->recalculateInvoice($school, $validated['invoice_id'] ?? null);
            }

            $this->recalculateInstallment($school, $previousInstallmentId);
            if (($validated['fee_installment_id'] ?? null) !== $previousInstallmentId) {
                $this->recalculateInstallment($school, $validated['fee_installment_id'] ?? null);
            }
        });

        return redirect()
            ->route('school.finances.payments.index', $school->slug)
            ->with('success', 'Paiement mis à jour.');
    }

    public function cancel(Request $request, School $school, Payment $payment)
    {
        $payment = Payment::whereKey($payment->id)
            ->where('school_id', $school->id)
            ->whereNull('cancelled_at')
            ->firstOrFail();

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($school, $payment, $validated, $request) {
            $payment->update([
                'cancelled_at' => now(),
                'cancellation_reason' => $validated['cancellation_reason'],
                'cancelled_by' => $request->user()->id,
            ]);

            PaymentAnnulation::create([
                'school_id' => $payment->school_id,
                'payment_id' => $payment->id,
                'cancellation_reason' => $validated['cancellation_reason'],
                'cancelled_by' => $request->user()->id,
                'cancelled_at' => now(),
            ]);

            $this->recalculateInvoice($school, $payment->invoice_id);
            $this->recalculateInstallment($school, $payment->fee_installment_id);
        });

        return back()->with('success', 'Paiement annulé avec motif.');
    }

    public function receipt(School $school, Payment $payment)
    {
        $payment = Payment::whereKey($payment->id)
            ->where('school_id', $school->id)
            ->with(['student', 'receipt', 'recordedBy'])
            ->firstOrFail();

        if (!$payment->receipt) {
            abort(404, 'Aucun reçu associé à ce paiement.');
        }

        return view('school.finances.payments.receipt', compact('school', 'payment'));
    }

    private function validatePayment(Request $request, School $school): array
    {
        $studentId = $request->input('student_id');

        return $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('school_id', $school->id)],
            'student_fee_contract_id' => [
                'nullable',
                Rule::exists('student_fee_contracts', 'id')
                    ->where('school_id', $school->id)
                    ->where('student_id', $studentId),
            ],
            'fee_installment_id' => [
                'nullable',
                Rule::exists('fee_installments', 'id')
                    ->where('school_id', $school->id)
                    ->where('student_id', $studentId),
            ],
            'invoice_id' => [
                'nullable',
                Rule::exists('invoices', 'id')
                    ->where('school_id', $school->id)
                    ->where('student_id', $studentId),
            ],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'invoice_id.exists' => 'La facture sélectionnée ne correspond pas à cet élève.',
            'fee_installment_id.exists' => 'L’échéance sélectionnée ne correspond pas à cet élève.',
            'student_fee_contract_id.exists' => 'Le contrat sélectionné ne correspond pas à cet élève.',
        ]);
    }

    private function recalculateInvoice(School $school, ?int $invoiceId): void
    {
        if (!$invoiceId) {
            return;
        }

        $invoice = Invoice::where('school_id', $school->id)
            ->whereKey($invoiceId)
            ->first();

        if (!$invoice) {
            return;
        }

        $paid = bcadd((string) $invoice->payments()->whereNull('cancelled_at')->sum('amount'), '0', 2);
        $total = bcadd((string) $invoice->total_amount, '0', 2);
        $invoice->amount_paid = $paid;
        $invoice->status = bccomp($paid, $total, 2) >= 0
            ? 'paid'
            : (bccomp($paid, '0', 2) > 0 ? 'partially_paid' : 'draft');
        $invoice->save();
    }

    private function recalculateInstallment(School $school, ?int $installmentId): void
    {
        if (!$installmentId) {
            return;
        }

        $installment = FeeInstallment::where('school_id', $school->id)
            ->whereKey($installmentId)
            ->first();

        if (!$installment) {
            return;
        }

        $paid = bcadd((string) $installment->payments()->whereNull('cancelled_at')->sum('amount'), '0', 2);
        $due = bcadd((string) $installment->amount_due, '0', 2);
        $installment->amount_paid = $paid;
        $installment->status = bccomp($paid, $due, 2) >= 0
            ? 'paid'
            : (bccomp($paid, '0', 2) > 0 ? 'partial' : 'pending');
        $installment->paid_at = bccomp($paid, $due, 2) >= 0 ? now() : null;
        $installment->save();
    }

    private function generateReceiptNumber(School $school): string
    {
        $number = $school->paymentReceipts()->withTrashed()->count() + 1;
        $candidate = 'REC-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);

        while (
            $school->paymentReceipts()
                ->withTrashed()
                ->where('receipt_number', $candidate)
                ->exists()
        ) {
            $number++;
            $candidate = 'REC-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
