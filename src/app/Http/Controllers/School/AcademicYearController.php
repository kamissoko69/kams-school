<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function index(School $school)
    {
        $academicYears = $school->academicYears()
            ->with('terms')
            ->orderByDesc('is_current')
            ->orderByDesc('starts_at')
            ->get();

        $currentYear = $academicYears->firstWhere('is_current', true);
        $totalTerms = $academicYears->sum(fn (AcademicYear $year) => $year->terms->count());

        return view('school.academic-years.index', compact(
            'school',
            'academicYears',
            'currentYear',
            'totalTerms'
        ));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:20',
                Rule::unique('academic_years', 'name')
                    ->where('school_id', $school->id),
            ],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_current' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Cette année scolaire existe déjà dans votre établissement.',
            'ends_at.after' => 'La date de fin doit être postérieure à la date de début.',
        ]);

        $shouldBeCurrent = $request->boolean('is_current') || !$school->academicYears()->exists();

        DB::transaction(function () use ($school, $validated, $shouldBeCurrent) {
            if ($shouldBeCurrent) {
                $school->academicYears()->update(['is_current' => false]);
            }

            $school->academicYears()->create([
                'name' => $validated['name'],
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'is_current' => $shouldBeCurrent,
                'status' => 'active',
            ]);
        });

        return redirect()
            ->route('school.academic-years.index', $school->slug)
            ->with('success', 'Année scolaire créée avec succès.');
    }

    public function update(Request $request, School $school, AcademicYear $academicYear)
    {
        $academicYear = $school->academicYears()->whereKey($academicYear->id)->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:20',
                Rule::unique('academic_years', 'name')
                    ->where('school_id', $school->id)
                    ->ignore($academicYear->id),
            ],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['required', Rule::in(['active', 'archived'])],
        ]);

        $academicYear->update($validated);

        return redirect()
            ->route('school.academic-years.index', $school->slug)
            ->with('success', 'Année scolaire mise à jour.');
    }

    public function setCurrent(School $school, AcademicYear $academicYear)
    {
        $academicYear = $school->academicYears()->whereKey($academicYear->id)->firstOrFail();

        DB::transaction(function () use ($school, $academicYear) {
            $school->academicYears()->update(['is_current' => false]);

            $academicYear->update([
                'is_current' => true,
                'status' => 'active',
            ]);
        });

        return redirect()
            ->route('school.academic-years.index', $school->slug)
            ->with('success', $academicYear->name . ' est maintenant l’année scolaire active.');
    }

    public function destroy(School $school, AcademicYear $academicYear)
    {
        $academicYear = $school->academicYears()->whereKey($academicYear->id)->firstOrFail();

        if ($academicYear->is_current) {
            return back()->withErrors([
                'Impossible de supprimer l’année scolaire en cours. Activez d’abord une autre année.',
            ]);
        }

        if ($academicYear->terms()->exists()) {
            return back()->withErrors([
                'Cette année scolaire contient des périodes. Supprimez d’abord ses périodes ou archivez-la.',
            ]);
        }

        $academicYear->delete();

        return redirect()
            ->route('school.academic-years.index', $school->slug)
            ->with('success', 'Année scolaire supprimée.');
    }

    public function storeTerm(Request $request, School $school, AcademicYear $academicYear)
    {
        $academicYear = $school->academicYears()->whereKey($academicYear->id)->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('academic_terms', 'name')
                    ->where('school_id', $school->id)
                    ->where('academic_year_id', $academicYear->id),
            ],
            'sort_order' => ['required', 'integer', 'min:1', 'max:20'],
            'starts_at' => [
                'required',
                'date',
                'after_or_equal:' . $academicYear->starts_at->toDateString(),
                'before_or_equal:' . $academicYear->ends_at->toDateString(),
            ],
            'ends_at' => [
                'required',
                'date',
                'after:starts_at',
                'before_or_equal:' . $academicYear->ends_at->toDateString(),
            ],
            'is_current' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Cette période existe déjà pour cette année scolaire.',
            'starts_at.after_or_equal' => 'La période doit commencer dans les bornes de l’année scolaire.',
            'ends_at.before_or_equal' => 'La période doit se terminer dans les bornes de l’année scolaire.',
        ]);

        $shouldBeCurrent = $request->boolean('is_current');

        DB::transaction(function () use ($school, $academicYear, $validated, $shouldBeCurrent) {
            if ($shouldBeCurrent) {
                $school->academicTerms()->update(['is_current' => false]);
            }

            $academicYear->terms()->create([
                'school_id' => $school->id,
                'name' => $validated['name'],
                'sort_order' => $validated['sort_order'],
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'is_current' => $shouldBeCurrent,
            ]);
        });

        return redirect()
            ->route('school.academic-years.index', $school->slug)
            ->with('success', 'Période ajoutée à ' . $academicYear->name . '.');
    }

    public function setCurrentTerm(School $school, AcademicTerm $academicTerm)
    {
        $academicTerm = $school->academicTerms()->whereKey($academicTerm->id)->firstOrFail();

        DB::transaction(function () use ($school, $academicTerm) {
            $school->academicTerms()->update(['is_current' => false]);
            $academicTerm->update(['is_current' => true]);
        });

        return redirect()
            ->route('school.academic-years.index', $school->slug)
            ->with('success', $academicTerm->name . ' est maintenant la période en cours.');
    }

    public function destroyTerm(School $school, AcademicTerm $academicTerm)
    {
        $academicTerm = $school->academicTerms()->whereKey($academicTerm->id)->firstOrFail();

        if ($academicTerm->assessments()->exists()) {
            return back()->withErrors([
                'Impossible de supprimer cette période car des évaluations y sont déjà rattachées.',
            ]);
        }

        $academicTerm->delete();

        return redirect()
            ->route('school.academic-years.index', $school->slug)
            ->with('success', 'Période supprimée.');
    }
}
