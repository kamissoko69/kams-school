<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\FeeInstallment;
use App\Models\School;
use App\Models\StudentFeeContract;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentFeeContractController extends Controller
{
    public function index(Request $request, School $school)
    {
        $query = $school->studentFeeContracts()
            ->with(['student', 'educationalLevel', 'academicYear']);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->integer('academic_year_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $contracts = $query->latest()->paginate(15)->withQueryString();
        $years = $school->academicYears()->orderByDesc('is_current')->get();

        return view('school.finances.contracts.index', compact('school', 'contracts', 'years'));
    }

    public function create(School $school)
    {
        $students = $school->students()->where('status', 'active')->orderBy('last_name')->get();
        $levels = $school->educationalLevels()->where('is_active', true)->orderBy('order')->get();
        $years = $school->academicYears()->orderByDesc('is_current')->get();
        $fees = $school->schoolFees()->where('is_active', true)->get();

        return view('school.finances.contracts.create', compact('school', 'students', 'levels', 'years', 'fees'));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'student_id' => [
                'required',
                Rule::exists('students', 'id')->where('school_id', $school->id),
                Rule::unique('student_fee_contracts', 'student_id')
                    ->where('school_id', $school->id)
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->whereNull('deleted_at'),
            ],
            'educational_level_id' => ['required', Rule::exists('educational_levels', 'id')->where('school_id', $school->id)],
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'base_amount' => ['required', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['percentage', 'fixed'])],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'additional_fees_total' => ['nullable', 'numeric', 'min:0'],
            'installments_count' => ['nullable', 'integer', 'min:0', 'max:12'],
            'first_due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'student_id.unique' => 'Cet élève dispose déjà d’un contrat pour cette année scolaire.',
        ]);

        $baseAmount = bcadd((string) $validated['base_amount'], '0', 2);
        $discountType = $validated['discount_type'] ?? null;
        $rawDiscount = bcadd((string) ($validated['discount_amount'] ?? '0'), '0', 2);
        $additional = bcadd((string) ($validated['additional_fees_total'] ?? '0'), '0', 2);

        $discountValue = '0.00';
        if ($discountType === 'percentage' && bccomp($rawDiscount, '0', 2) > 0) {
            $percent = bccomp($rawDiscount, '100', 2) > 0 ? '100.00' : $rawDiscount;
            $discountValue = bcdiv(bcmul($baseAmount, $percent, 4), '100', 2);
        } elseif ($discountType === 'fixed' && bccomp($rawDiscount, '0', 2) > 0) {
            $discountValue = bccomp($rawDiscount, $baseAmount, 2) > 0 ? $baseAmount : $rawDiscount;
        }

        $afterDiscount = bcsub($baseAmount, $discountValue, 2);
        $totalAmount = bcadd($afterDiscount, $additional, 2);
        if (bccomp($totalAmount, '0', 2) < 0) {
            $totalAmount = '0.00';
        }

        $contract = DB::transaction(function () use ($school, $validated, $baseAmount, $discountType, $rawDiscount, $additional, $totalAmount) {
            $contract = StudentFeeContract::create([
                'school_id' => $school->id,
                'student_id' => $validated['student_id'],
                'educational_level_id' => $validated['educational_level_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'base_amount' => $baseAmount,
                'discount_type' => $discountType,
                'discount_amount' => $rawDiscount,
                'custom_amount' => null,
                'additional_fees_total' => $additional,
                'total_amount' => $totalAmount,
                'status' => 'active',
                'notes' => $validated['notes'] ?? null,
            ]);

            $count = (int) ($validated['installments_count'] ?? 0);
            if ($count > 0 && bccomp($totalAmount, '0', 2) > 0) {
                $firstDate = !empty($validated['first_due_date'])
                    ? Carbon::parse($validated['first_due_date'])
                    : now()->startOfMonth()->addMonth();

                $perInstallment = bcdiv($totalAmount, (string) $count, 2);
                $remainder = bcsub($totalAmount, bcmul($perInstallment, (string) $count, 2), 2);

                for ($i = 1; $i <= $count; $i++) {
                    $amount = $i === $count ? bcadd($perInstallment, $remainder, 2) : $perInstallment;

                    FeeInstallment::create([
                        'school_id' => $school->id,
                        'student_fee_contract_id' => $contract->id,
                        'student_id' => $contract->student_id,
                        'installment_number' => $i,
                        'due_date' => $firstDate->copy()->addMonths($i - 1)->toDateString(),
                        'amount_due' => $amount,
                        'amount_paid' => 0,
                        'status' => 'pending',
                    ]);
                }
            }

            return $contract;
        });

        return redirect()
            ->route('school.finances.contracts.show', [$school->slug, $contract->id])
            ->with('success', 'Contrat financier créé avec succès.');
    }

    public function show(School $school, StudentFeeContract $contract)
    {
        $contract = $school->studentFeeContracts()
            ->with(['student', 'educationalLevel', 'academicYear', 'installments', 'payments' => fn ($q) => $q->whereNull('cancelled_at')->latest()])
            ->whereKey($contract->id)
            ->firstOrFail();

        return view('school.finances.contracts.show', compact('school', 'contract'));
    }

    public function destroy(School $school, StudentFeeContract $contract)
    {
        $contract = $school->studentFeeContracts()
            ->whereKey($contract->id)
            ->firstOrFail();

        if ($contract->payments()->whereNull('cancelled_at')->exists()) {
            return back()->withErrors([
                'Impossible de supprimer ce contrat : des paiements actifs y sont liés.',
            ]);
        }

        $contract->delete();

        return redirect()
            ->route('school.finances.contracts.index', $school->slug)
            ->with('success', 'Contrat supprimé.');
    }
}
