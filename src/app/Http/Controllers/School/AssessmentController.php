<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Grade;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssessmentController extends Controller
{
    public function index(Request $request, School $school)
    {
        $terms = $school->academicTerms()
            ->with('academicYear')
            ->orderByDesc('is_current')
            ->orderBy('sort_order')
            ->get();

        $classes = $school->classes()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $query = $school->assessments()
            ->with(['academicTerm.academicYear', 'schoolClass', 'classSubject.subject'])
            ->withCount('grades');

        if ($request->filled('academic_term_id')) {
            $query->where('academic_term_id', $request->integer('academic_term_id'));
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->integer('class_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $assessments = $query->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalAssessments = $school->assessments()->count();
        $totalGrades = $school->grades()->count();
        $activeTerm = $terms->firstWhere('is_current', true);

        return view('school.assessments.index', [
            'school' => $school,
            'assessments' => $assessments,
            'terms' => $terms,
            'classes' => $classes,
            'types' => Assessment::TYPES,
            'totalAssessments' => $totalAssessments,
            'totalGrades' => $totalGrades,
            'activeTerm' => $activeTerm,
        ]);
    }

    public function create(Request $request, School $school)
    {
        $terms = $school->academicTerms()
            ->with('academicYear')
            ->orderByDesc('is_current')
            ->orderBy('sort_order')
            ->get();

        $classes = $school->classes()
            ->where('status', 'active')
            ->with(['classSubjects' => fn ($q) => $q->where('status', 'active')->with('subject')])
            ->orderBy('name')
            ->get();

        $selectedClassId = $request->integer('class_id') ?: $classes->first()?->id;

        return view('school.assessments.create', [
            'school' => $school,
            'terms' => $terms,
            'classes' => $classes,
            'selectedClassId' => $selectedClassId,
            'types' => Assessment::TYPES,
        ]);
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'academic_term_id' => [
                'required',
                Rule::exists('academic_terms', 'id')->where('school_id', $school->id),
            ],
            'class_id' => [
                'required',
                Rule::exists('school_classes', 'id')
                    ->where('school_id', $school->id)
                    ->where('status', 'active'),
            ],
            'class_subject_id' => [
                'required',
                Rule::exists('class_subjects', 'id')
                    ->where('school_id', $school->id)
                    ->where('status', 'active'),
            ],
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(Assessment::TYPES))],
            'assessment_date' => ['required', 'date'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $classSubject = $school->classSubjects()
            ->whereKey($validated['class_subject_id'])
            ->where('class_id', $validated['class_id'])
            ->where('status', 'active')
            ->first();

        if (!$classSubject) {
            throw ValidationException::withMessages([
                'class_subject_id' => 'La matière sélectionnée n’appartient pas à cette classe.',
            ]);
        }

        $assessment = $school->assessments()->create([
            'academic_term_id' => $validated['academic_term_id'],
            'class_id' => $validated['class_id'],
            'class_subject_id' => $classSubject->id,
            'title' => trim($validated['title']),
            'type' => $validated['type'],
            'assessment_date' => $validated['assessment_date'],
            'max_score' => $validated['max_score'],
            'weight' => $validated['weight'],
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) ?: null : null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('school.assessments.grades', [$school->slug, $assessment->id])
            ->with('success', 'Évaluation créée. Vous pouvez maintenant saisir les notes.');
    }

    public function grades(School $school, Assessment $assessment)
    {
        $assessment = $school->assessments()
            ->with(['academicTerm.academicYear', 'schoolClass', 'classSubject.subject'])
            ->whereKey($assessment->id)
            ->firstOrFail();

        $students = $school->students()
            ->where('class_id', $assessment->class_id)
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $existingGrades = $assessment->grades()
            ->where('school_id', $school->id)
            ->get()
            ->keyBy('student_id');

        $numericScores = $existingGrades
            ->filter(fn (Grade $g) => !$g->is_absent && $g->score !== null)
            ->map(fn (Grade $g) => (float) $g->score);

        $averageRaw = $numericScores->isNotEmpty()
            ? round($numericScores->avg(), 2)
            : null;

        $absentCount = $existingGrades->where('is_absent', true)->count();

        return view('school.assessments.grades', [
            'school' => $school,
            'assessment' => $assessment,
            'students' => $students,
            'existingGrades' => $existingGrades,
            'gradedCount' => $numericScores->count(),
            'absentCount' => $absentCount,
            'averageRaw' => $averageRaw,
        ]);
    }

    public function saveGrades(Request $request, School $school, Assessment $assessment)
    {
        $assessment = $school->assessments()
            ->whereKey($assessment->id)
            ->firstOrFail();

        $maxScore = (float) $assessment->max_score;

        $validated = $request->validate([
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.is_absent' => ['nullable', 'boolean'],
            'scores.*.score' => ['nullable', 'numeric', 'min:0', 'max:' . $maxScore],
            'scores.*.appreciation' => ['nullable', 'string', 'max:255'],
        ], [
            'scores.*.score.max' => "La note ne peut pas dépasser {$maxScore}.",
            'scores.*.score.min' => 'La note doit être positive ou nulle.',
        ]);

        $studentIds = array_map('intval', array_keys($validated['scores']));

        $validCount = $school->students()
            ->where('class_id', $assessment->class_id)
            ->whereIn('id', $studentIds)
            ->count();

        if ($validCount !== count(array_unique($studentIds))) {
            throw ValidationException::withMessages([
                'scores' => 'Un ou plusieurs élèves ne appartiennent pas à la classe de cette évaluation.',
            ]);
        }

        $userId = $request->user()->id;
        $savedCount = 0;

        DB::transaction(function () use ($school, $assessment, $validated, $userId, &$savedCount) {
            foreach ($validated['scores'] as $studentId => $row) {
                $isAbsent = !empty($row['is_absent']);
                $rawScore = $row['score'] ?? null;
                $hasScore = $rawScore !== null && $rawScore !== '';
                $appreciation = isset($row['appreciation']) ? trim((string) $row['appreciation']) ?: null : null;

                if (!$isAbsent && !$hasScore && $appreciation === null) {
                    $assessment->grades()
                        ->where('school_id', $school->id)
                        ->where('student_id', (int) $studentId)
                        ->delete();
                    continue;
                }

                Grade::updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'assessment_id' => $assessment->id,
                        'student_id' => (int) $studentId,
                    ],
                    [
                        'score' => $isAbsent ? null : ($hasScore ? (float) $rawScore : null),
                        'is_absent' => $isAbsent,
                        'appreciation' => $appreciation,
                        'graded_by' => $userId,
                    ]
                );

                $savedCount++;
            }
        });

        return redirect()
            ->route('school.assessments.grades', [$school->slug, $assessment->id])
            ->with('success', "Notes enregistrées avec succès ({$savedCount} dossier(s) mis à jour).");
    }

    public function destroy(School $school, Assessment $assessment)
    {
        $assessment = $school->assessments()
            ->whereKey($assessment->id)
            ->firstOrFail();

        $assessment->delete();

        return redirect()
            ->route('school.assessments.index', $school->slug)
            ->with('success', 'Évaluation et notes associées supprimées.');
    }
}
