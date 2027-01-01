<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    public function index(School $school)
    {
        $classes = $school->classes()
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $totalClasses = $classes->count();
        $totalStudents = $school->students()->count();
        $activeClasses = $classes->where('status', 'active')->count();

        return view('school.classes.index', compact(
            'school',
            'classes',
            'totalClasses',
            'totalStudents',
            'activeClasses'
        ));
    }

    public function create(School $school)
    {
        $currentAcademicYear = $school->academicYears()
            ->where('is_current', true)
            ->value('name');

        return view('school.classes.create', compact('school', 'currentAcademicYear'));
    }

    public function store(Request $request, School $school)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('school_classes', 'name')
                    ->where('school_id', $school->id)
                    ->where('academic_year', $request->input('academic_year')),
            ],
            'level' => ['nullable', 'string', 'max:100'],
            'cycle' => ['nullable', Rule::in(array_keys(SchoolClass::CYCLES))],
            'academic_year' => ['required', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.unique' => 'Cette classe existe déjà pour cette année scolaire.',
        ]);

        $class = $school->classes()->create($data);

        return redirect()
            ->route('school.classes.show', [
                'school' => $school->slug,
                'schoolClass' => $class->id,
            ])
            ->with(
                'success',
                'Classe créée avec succès. Vous pouvez maintenant importer les élèves.'
            );
    }

    public function show(School $school, SchoolClass $schoolClass)
    {
        $schoolClass = $school->classes()
            ->withCount('students')
            ->findOrFail($schoolClass->id);

        $students = $schoolClass->students()
            ->latest()
            ->take(8)
            ->get();

        $girls = $schoolClass->students()
            ->where('gender', 'Féminin')
            ->count();

        $boys = $schoolClass->students()
            ->where('gender', 'Masculin')
            ->count();

        return view('school.classes.show', compact(
            'school',
            'schoolClass',
            'students',
            'girls',
            'boys'
        ));
    }

    public function students(School $school, SchoolClass $schoolClass)
    {
        $schoolClass = $school->classes()
            ->findOrFail($schoolClass->id);

        $students = $schoolClass->students()
            ->latest()
            ->paginate(20);

        return view('school.classes.students', compact(
            'school',
            'schoolClass',
            'students'
        ));
    }

    public function edit(School $school, SchoolClass $schoolClass)
    {
        $schoolClass = $school->classes()
            ->findOrFail($schoolClass->id);

        return view('school.classes.edit', compact(
            'school',
            'schoolClass'
        ));
    }

    public function update(
        Request $request,
        School $school,
        SchoolClass $schoolClass
    ) {
        $schoolClass = $school->classes()
            ->findOrFail($schoolClass->id);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('school_classes', 'name')
                    ->where('school_id', $school->id)
                    ->where('academic_year', $request->input('academic_year'))
                    ->ignore($schoolClass->id),
            ],
            'level' => ['nullable', 'string', 'max:100'],
            'cycle' => ['nullable', Rule::in(array_keys(SchoolClass::CYCLES))],
            'academic_year' => ['required', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.unique' => 'Une autre classe porte déjà ce nom pour cette année scolaire.',
        ]);

        $schoolClass->update($data);

        return redirect()
            ->route('school.classes.show', [
                'school' => $school->slug,
                'schoolClass' => $schoolClass->id,
            ])
            ->with('success', 'Classe modifiée avec succès.');
    }

    public function destroy(School $school, SchoolClass $schoolClass)
    {
        $schoolClass = $school->classes()
            ->findOrFail($schoolClass->id);

        if ($schoolClass->students()->exists()) {
            return back()->withErrors([
                'Cette classe contient des élèves. Désactive-la plutôt que de la supprimer.'
            ]);
        }

        $schoolClass->delete();

        return redirect()
            ->route('school.classes.index', $school->slug)
            ->with('success', 'Classe supprimée.');
    }
}
