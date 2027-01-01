<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolFee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FeeController extends Controller
{
    public function index(Request $request, School $school)
    {
        $levels = $school->educationalLevels()->orderBy('order')->get();
        $years = $school->academicYears()->orderByDesc('is_current')->get();

        $query = $school->schoolFees()->with(['educationalLevel', 'academicYear']);

        if ($request->filled('educational_level_id')) {
            $query->where('educational_level_id', $request->integer('educational_level_id'));
        }

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->integer('academic_year_id'));
        }

        $fees = $query->latest()->paginate(12)->withQueryString();

        return view('school.finances.fees.index', compact(
            'school',
            'fees',
            'levels',
            'years'
        ));
    }

    public function create(School $school)
    {
        $levels = $school->educationalLevels()->where('is_active', true)->orderBy('order')->get();
        $years = $school->academicYears()->orderByDesc('is_current')->get();

        return view('school.finances.fees.create', compact('school', 'levels', 'years'));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'educational_level_id' => [
                'required',
                Rule::exists('educational_levels', 'id')->where('school_id', $school->id),
                Rule::unique('school_fees', 'educational_level_id')
                    ->where('school_id', $school->id)
                    ->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where('school_id', $school->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'base_amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'billing_frequency' => ['required', Rule::in(['annual', 'termly', 'monthly'])],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'educational_level_id.unique' => 'Des frais existent déjà pour ce niveau et cette année scolaire.',
        ]);

        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($school, $validated, $isActive) {
            $school->schoolFees()->create([
                'educational_level_id' => $validated['educational_level_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'label' => $validated['label'],
                'base_amount' => $validated['base_amount'],
                'currency' => strtoupper($validated['currency']),
                'billing_frequency' => $validated['billing_frequency'],
                'is_active' => $isActive,
            ]);
        });

        return redirect()
            ->route('school.finances.fees.index', $school->slug)
            ->with('success', 'Frais scolaires créés avec succès.');
    }

    public function show(School $school, SchoolFee $fee)
    {
        $fee = $school->schoolFees()
            ->with(['educationalLevel', 'academicYear'])
            ->whereKey($fee->id)
            ->firstOrFail();

        $contracts = $school->studentFeeContracts()
            ->where('educational_level_id', $fee->educational_level_id)
            ->where('academic_year_id', $fee->academic_year_id)
            ->with('student')
            ->latest()
            ->paginate(15);

        return view('school.finances.fees.show', compact('school', 'fee', 'contracts'));
    }

    public function edit(School $school, SchoolFee $fee)
    {
        $fee = $school->schoolFees()
            ->whereKey($fee->id)
            ->firstOrFail();

        $levels = $school->educationalLevels()->where('is_active', true)->orderBy('order')->get();
        $years = $school->academicYears()->orderByDesc('is_current')->get();

        return view('school.finances.fees.edit', compact('school', 'fee', 'levels', 'years'));
    }

    public function update(Request $request, School $school, SchoolFee $fee)
    {
        $fee = $school->schoolFees()
            ->whereKey($fee->id)
            ->firstOrFail();

        $validated = $request->validate([
            'educational_level_id' => [
                'required',
                Rule::exists('educational_levels', 'id')->where('school_id', $school->id),
                Rule::unique('school_fees', 'educational_level_id')
                    ->where('school_id', $school->id)
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->ignore($fee->id),
            ],
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where('school_id', $school->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'base_amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'billing_frequency' => ['required', Rule::in(['annual', 'termly', 'monthly'])],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'educational_level_id.unique' => 'Des frais existent déjà pour ce niveau et cette année scolaire.',
        ]);

        $fee->update([
            'educational_level_id' => $validated['educational_level_id'],
            'academic_year_id' => $validated['academic_year_id'],
            'label' => $validated['label'],
            'base_amount' => $validated['base_amount'],
            'currency' => strtoupper($validated['currency']),
            'billing_frequency' => $validated['billing_frequency'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('school.finances.fees.show', [$school->slug, $fee->id])
            ->with('success', 'Frais scolaires mis à jour.');
    }

    public function destroy(School $school, SchoolFee $fee)
    {
        $fee = $school->schoolFees()
            ->whereKey($fee->id)
            ->firstOrFail();

        $hasContracts = $school->studentFeeContracts()
            ->where('educational_level_id', $fee->educational_level_id)
            ->where('academic_year_id', $fee->academic_year_id)
            ->exists();

        if ($hasContracts) {
            return back()->withErrors([
                'Impossible de supprimer ces frais : des contrats élèves y sont liés.',
            ]);
        }

        $fee->delete();

        return redirect()
            ->route('school.finances.fees.index', $school->slug)
            ->with('success', 'Frais scolaires supprimés.');
    }
}
