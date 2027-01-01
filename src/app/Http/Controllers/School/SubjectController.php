<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Subject;
use App\Models\ClassSubject;
use App\Models\SubjectTeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /**
     * Liste des matières de l'établissement.
     */
    public function index(Request $request, School $school)
    {
        $query = $school->subjects()
            ->with([
                'classSubjects.schoolClass',
                'classSubjects.teacherAssignments.teacher',
            ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $subjects = $query->latest()->paginate(12)->withQueryString();

        $totalSubjects = $school->subjects()->count();

        $activeSubjects = $school->subjects()
            ->where('status', 'active')
            ->count();

        $totalAssignments = $school->classSubjects()->count();

        return view('school.subjects.index', compact(
            'school',
            'subjects',
            'totalSubjects',
            'activeSubjects',
            'totalAssignments'
        ));
    }

    /**
     * Formulaire de création.
     */
    public function create(School $school)
    {
        return view('school.subjects.create', compact('school'));
    }

    /**
     * Enregistrer une nouvelle matière.
     */
    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('subjects', 'name')
                    ->where('school_id', $school->id)
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('subjects', 'code')
                    ->where('school_id', $school->id)
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $school->subjects()->create($validated);

        return redirect()
            ->route('school.subjects.index', $school->slug)
            ->with('success', 'La matière a été créée avec succès.');
    }

    /**
     * Formulaire de modification et gestion des affectations.
     */
    public function edit(School $school, Subject $subject)
    {
        $subject = $school->subjects()
            ->with([
                'classSubjects.schoolClass',
                'classSubjects.teacherAssignments.teacher',
            ])
            ->whereKey($subject->id)
            ->firstOrFail();

        $classes = $school->classes()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $teachers = $school->employees()
            ->where('employee_type', 'teacher')
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        return view('school.subjects.edit', compact(
            'school',
            'subject',
            'classes',
            'teachers'
        ));
    }

    /**
     * Modifier les informations générales d'une matière.
     */
    public function update(Request $request, School $school, Subject $subject)
    {
        $subject = $school->subjects()
            ->whereKey($subject->id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('subjects', 'name')
                    ->where('school_id', $school->id)
                    ->whereNull('deleted_at')
                    ->ignore($subject->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('subjects', 'code')
                    ->where('school_id', $school->id)
                    ->whereNull('deleted_at')
                    ->ignore($subject->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $subject->update($validated);

        return redirect()
            ->route('school.subjects.edit', [$school->slug, $subject->id])
            ->with('success', 'Les informations de la matière ont été modifiées.');
    }

    /**
     * Supprimer une matière si elle n'est affectée à aucune classe.
     */
    public function destroy(School $school, Subject $subject)
    {
        $subject = $school->subjects()
            ->whereKey($subject->id)
            ->firstOrFail();

        if ($subject->classSubjects()->exists()) {
            return back()->withErrors([
                'Cette matière est affectée à une ou plusieurs classes. Désactive-la ou retire ses affectations avant de la supprimer.',
            ]);
        }

        // Suppression définitive lorsqu'aucune affectation n'existe afin de libérer le nom unique.
        $subject->forceDelete();

        return redirect()
            ->route('school.subjects.index', $school->slug)
            ->with('success', 'La matière a été supprimée.');
    }

    /**
     * Affecter une matière à une classe.
     */
    public function storeClassAssignment(
        Request $request,
        School $school,
        Subject $subject
    ) {
        $subject = $school->subjects()
            ->whereKey($subject->id)
            ->firstOrFail();

        $validated = $request->validate([
            'class_id' => [
                'required',
                Rule::exists('school_classes', 'id')
                    ->where('school_id', $school->id)
                    ->where('status', 'active'),
            ],
            'coefficient' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'weekly_hours' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $alreadyAssigned = $school->classSubjects()
            ->where('subject_id', $subject->id)
            ->where('class_id', $validated['class_id'])
            ->exists();

        if ($alreadyAssigned) {
            return back()
                ->withErrors([
                    'class_id' => 'Cette matière est déjà affectée à cette classe.',
                ])
                ->withInput();
        }

        $school->classSubjects()->create([
            'subject_id' => $subject->id,
            'class_id' => $validated['class_id'],
            'coefficient' => $validated['coefficient'],
            'weekly_hours' => $validated['weekly_hours'],
            'status' => 'active',
        ]);

        return back()->with('success', 'La matière a été affectée à la classe.');
    }

    /**
     * Modifier une affectation à une classe.
     */
    public function updateClassAssignment(
        Request $request,
        School $school,
        ClassSubject $classSubject
    ) {
        $classSubject = $school->classSubjects()
            ->whereKey($classSubject->id)
            ->firstOrFail();

        $validated = $request->validate([
            'coefficient' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'weekly_hours' => ['required', 'integer', 'min:1', 'max:60'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $classSubject->update($validated);

        return back()->with('success', 'L’affectation a été mise à jour.');
    }

    /**
     * Retirer une matière d'une classe.
     */
    public function destroyClassAssignment(
        School $school,
        ClassSubject $classSubject
    ) {
        $classSubject = $school->classSubjects()
            ->whereKey($classSubject->id)
            ->firstOrFail();

        $classSubject->delete();

        return back()->with('success', 'La matière a été retirée de cette classe.');
    }

    /**
     * Affecter un enseignant à une matière dans une classe.
     */
    public function storeTeacherAssignment(
        Request $request,
        School $school,
        ClassSubject $classSubject
    ) {
        $classSubject = $school->classSubjects()
            ->whereKey($classSubject->id)
            ->firstOrFail();

        $validated = $request->validate([
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')
                    ->where('school_id', $school->id)
                    ->where('employee_type', 'teacher')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
        ]);

        $alreadyAssigned = $classSubject->teacherAssignments()
            ->where('employee_id', $validated['employee_id'])
            ->exists();

        if ($alreadyAssigned) {
            return back()
                ->withErrors([
                    'employee_id' => 'Cet enseignant est déjà affecté à cette matière.',
                ])
                ->withInput();
        }

        $school->subjectTeacherAssignments()->create([
            'class_subject_id' => $classSubject->id,
            'employee_id' => $validated['employee_id'],
        ]);

        return back()->with('success', 'L’enseignant a été affecté avec succès.');
    }

    /**
     * Remplacer un enseignant affecté.
     */
    public function updateTeacherAssignment(
        Request $request,
        School $school,
        SubjectTeacherAssignment $assignment
    ) {
        $assignment = $school->subjectTeacherAssignments()
            ->whereKey($assignment->id)
            ->firstOrFail();

        $validated = $request->validate([
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')
                    ->where('school_id', $school->id)
                    ->where('employee_type', 'teacher')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
        ]);

        $duplicate = $assignment->classSubject
            ->teacherAssignments()
            ->where('employee_id', $validated['employee_id'])
            ->where('id', '!=', $assignment->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors([
                    'employee_id' => 'Cet enseignant est déjà affecté à cette matière.',
                ])
                ->withInput();
        }

        $assignment->update([
            'employee_id' => $validated['employee_id'],
        ]);

        return back()->with('success', 'L’enseignant a été remplacé.');
    }

    /**
     * Retirer un enseignant d'une matière.
     */
    public function destroyTeacherAssignment(
        School $school,
        SubjectTeacherAssignment $assignment
    ) {
        $assignment = $school->subjectTeacherAssignments()
            ->whereKey($assignment->id)
            ->firstOrFail();

        $assignment->delete();

        return back()->with('success', 'L’enseignant a été retiré de cette matière.');
    }
}
