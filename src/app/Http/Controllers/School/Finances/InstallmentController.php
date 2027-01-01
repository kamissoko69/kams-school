<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\FeeInstallment;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFeeContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InstallmentController extends Controller
{
    public function index(Request $request, School $school)
    {
        $query = FeeInstallment::where('school_id', $school->id)
            ->with(['student', 'studentFeeContract']);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $installments = $query->latest()->paginate(15)->withQueryString();

        $students = $school->students()->orderBy('last_name')->get();

        return view('school.finances.installments.index', compact(
            'school', 'installments', 'students'
        ));
    }

    public function create(School $school)
    {
        $contracts = StudentFeeContract::where('school_id', $school->id)
            ->where('status', 'active')
            ->with('student')
            ->orderBy('student_id')
            ->get();

        return view('school.finances.installments.create', compact('school', 'contracts'));
    }

    public function edit(School $school, FeeInstallment $installment)
    {
        $installment = FeeInstallment::whereKey($installment->id)
            ->where('school_id', $school->id)
            ->with('student')
            ->firstOrFail();

        return view('school.finances.installments.edit', compact('school', 'installment'));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'student_fee_contract_id' => ['required', Rule::exists('student_fee_contracts', 'id')->where('school_id', $school->id)],
            'installment_number' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date'],
            'amount_due' => ['required', 'numeric', 'min:0'],
        ]);

        $contract = StudentFeeContract::whereKey($validated['student_fee_contract_id'])
            ->where('school_id', $school->id)
            ->firstOrFail();

        DB::transaction(function () use ($school, $contract, $validated) {
            FeeInstallment::create([
                'school_id' => $school->id,
                'student_fee_contract_id' => $contract->id,
                'student_id' => $contract->student_id,
                'installment_number' => $validated['installment_number'],
                'due_date' => $validated['due_date'],
                'amount_due' => $validated['amount_due'],
                'amount_paid' => 0,
                'status' => 'pending',
            ]);
        });

        return redirect()
            ->route('school.finances.installments.index', $school->slug)
            ->with('success', 'Échéance créée avec succès.');
    }

    public function update(Request $request, School $school, FeeInstallment $installment)
    {
        $installment = FeeInstallment::whereKey($installment->id)
            ->where('school_id', $school->id)
            ->firstOrFail();

        $validated = $request->validate([
            'due_date' => ['required', 'date'],
            'amount_due' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['pending', 'partial', 'paid', 'overdue'])],
        ]);

        $installment->update($validated);

        return back()->with('success', 'Échéance mise à jour.');
    }

    public function destroy(School $school, FeeInstallment $installment)
    {
        $installment = FeeInstallment::whereKey($installment->id)
            ->where('school_id', $school->id)
            ->firstOrFail();

        if ($installment->payments()->whereNull('cancelled_at')->exists()) {
            return back()->withErrors([
                'Impossible de supprimer : des paiements sont liés à cette échéance.',
            ]);
        }

        $installment->delete();

        return back()->with('success', 'Échéance supprimée.');
    }
}