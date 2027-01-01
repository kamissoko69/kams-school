<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\School;
use App\Models\StudentFeeContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index(Request $request, School $school)
    {
        $query = Invoice::where('school_id', $school->id)
            ->with(['student', 'studentFeeContract']);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $invoices = $query->latest()->paginate(15)->withQueryString();
        $students = $school->students()->orderBy('last_name')->get();

        return view('school.finances.invoices.index', compact(
            'school',
            'invoices',
            'students'
        ));
    }

    public function create(School $school)
    {
        $students = $school->students()->where('status', 'active')->orderBy('last_name')->get();
        $contracts = StudentFeeContract::where('school_id', $school->id)
            ->where('status', 'active')
            ->with('student')
            ->get();

        return view('school.finances.invoices.create', compact('school', 'students', 'contracts'));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('school_id', $school->id)],
            'student_fee_contract_id' => [
                'nullable',
                Rule::exists('student_fee_contracts', 'id')
                    ->where('school_id', $school->id)
                    ->where('student_id', $request->input('student_id')),
            ],
            'invoice_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('invoices', 'invoice_number')->where('school_id', $school->id),
            ],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'total_amount' => ['required', 'numeric', 'min:0'],
        ], [
            'student_fee_contract_id.exists' => 'Le contrat sélectionné n’appartient pas à cet élève.',
        ]);

        DB::transaction(function () use ($school, $validated) {
            Invoice::create([
                'school_id' => $school->id,
                'student_id' => $validated['student_id'],
                'student_fee_contract_id' => $validated['student_fee_contract_id'] ?? null,
                'invoice_number' => $validated['invoice_number'],
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'],
                'total_amount' => $validated['total_amount'],
                'amount_paid' => 0,
                'status' => 'draft',
            ]);
        });

        return redirect()
            ->route('school.finances.invoices.index', $school->slug)
            ->with('success', 'Facture créée avec succès.');
    }

    public function show(School $school, Invoice $invoice)
    {
        $invoice = Invoice::whereKey($invoice->id)
            ->where('school_id', $school->id)
            ->with(['student', 'payments' => fn ($q) => $q->whereNull('cancelled_at')->latest(), 'receipts'])
            ->firstOrFail();

        return view('school.finances.invoices.show', compact('school', 'invoice'));
    }

    public function destroy(School $school, Invoice $invoice)
    {
        $invoice = Invoice::whereKey($invoice->id)
            ->where('school_id', $school->id)
            ->firstOrFail();

        if ($invoice->payments()->whereNull('cancelled_at')->exists()) {
            return back()->withErrors([
                'Impossible de supprimer : des paiements sont liés à cette facture.',
            ]);
        }

        $invoice->delete();

        return redirect()
            ->route('school.finances.invoices.index', $school->slug)
            ->with('success', 'Facture supprimée.');
    }
}
