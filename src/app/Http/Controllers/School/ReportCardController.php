<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ReportCardRemark;
use App\Models\School;
use App\Models\Student;
use App\Services\ReportCardCalculator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportCardController extends Controller
{
    public function index(Request $request, School $school, ReportCardCalculator $calculator)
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

        $termId = $request->integer('academic_term_id')
            ?: ($terms->firstWhere('is_current', true)?->id ?? $terms->first()?->id);
        $selectedTerm = $terms->firstWhere('id', $termId);

        $classId = $request->integer('class_id') ?: $classes->first()?->id;
        $selectedClass = $classes->firstWhere('id', $classId);

        $reportData = null;
        $sortedReports = collect();

        if ($selectedTerm && $selectedClass) {
            $reportData = $calculator->buildClassReport($school, $selectedClass, $selectedTerm);

            $sortedReports = $reportData['reports']
                ->sortBy(fn (array $item) => [
                    $item['rank'] ?? 999999,
                    mb_strtolower($item['student']->last_name . ' ' . $item['student']->first_name),
                ])
                ->values();
        }

        return view('school.report-cards.index', [
            'school' => $school,
            'terms' => $terms,
            'classes' => $classes,
            'selectedTerm' => $selectedTerm,
            'selectedClass' => $selectedClass,
            'reportData' => $reportData,
            'sortedReports' => $sortedReports,
        ]);
    }

    public function show(
        Request $request,
        School $school,
        Student $student,
        ReportCardCalculator $calculator
    ) {
        $student = $school->students()
            ->with('schoolClass')
            ->whereKey($student->id)
            ->firstOrFail();

        if (!$student->schoolClass) {
            return redirect()
                ->route('school.report-cards.index', $school->slug)
                ->withErrors(['Cet élève n’est affecté à aucune classe.']);
        }

        $terms = $school->academicTerms()
            ->with('academicYear')
            ->orderByDesc('is_current')
            ->orderBy('sort_order')
            ->get();

        $termId = $request->integer('academic_term_id')
            ?: ($terms->firstWhere('is_current', true)?->id ?? $terms->first()?->id);
        $term = $terms->firstWhere('id', $termId);

        if (!$term) {
            return redirect()
                ->route('school.academic-years.index', $school->slug)
                ->withErrors(['Veuillez configurer une période scolaire avant de consulter un bulletin.']);
        }

        $classReport = $calculator->buildClassReport($school, $student->schoolClass, $term);
        $studentReport = $classReport['reports']->get($student->id);

        if (!$studentReport) {
            abort(404);
        }

        return view('school.report-cards.show', [
            'school' => $school,
            'student' => $student,
            'term' => $term,
            'terms' => $terms,
            'classReport' => $classReport,
            'report' => $studentReport,
            'schoolSettings' => $this->loadSchoolSettings($school),
        ]);
    }

    public function printClass(
        Request $request,
        School $school,
        ReportCardCalculator $calculator
    ) {
        $validated = $request->validate([
            'class_id' => [
                'required',
                Rule::exists('school_classes', 'id')->where('school_id', $school->id),
            ],
            'academic_term_id' => [
                'required',
                Rule::exists('academic_terms', 'id')->where('school_id', $school->id),
            ],
        ]);

        $class = $school->classes()->findOrFail($validated['class_id']);
        $term = $school->academicTerms()->with('academicYear')->findOrFail($validated['academic_term_id']);

        $classReport = $calculator->buildClassReport($school, $class, $term);

        return view('school.report-cards.print-class', [
            'school' => $school,
            'class' => $class,
            'term' => $term,
            'classReport' => $classReport,
            'schoolSettings' => $this->loadSchoolSettings($school),
        ]);
    }

    public function printOne(
        Request $request,
        School $school,
        Student $student,
        ReportCardCalculator $calculator
    ) {
        $student = $school->students()
            ->with('schoolClass')
            ->whereKey($student->id)
            ->firstOrFail();

        if (!$student->schoolClass) {
            return redirect()
                ->route('school.report-cards.index', $school->slug)
                ->withErrors(['Cet élève n’est affecté à aucune classe.']);
        }

        $termId = $request->integer('academic_term_id')
            ?: ($school->academicTerms()->where('is_current', true)->value('id')
                ?? $school->academicTerms()->orderBy('sort_order')->value('id'));

        if (!$termId) {
            return redirect()
                ->route('school.academic-years.index', $school->slug)
                ->withErrors(['Veuillez configurer une période scolaire avant d’imprimer un bulletin.']);
        }

        $term = $school->academicTerms()->with('academicYear')->findOrFail($termId);

        $classReport = $calculator->buildClassReport($school, $student->schoolClass, $term);
        $report = $classReport['reports']->get($student->id);

        if (!$report) {
            abort(404);
        }

        return view('school.report-cards.print-one', [
            'school' => $school,
            'student' => $student,
            'term' => $term,
            'classReport' => $classReport,
            'report' => $report,
            'schoolSettings' => $this->loadSchoolSettings($school),
        ]);
    }

    /**
     * @return array<string, ?string>
     */
    private function loadSchoolSettings(School $school): array
    {
        return $school->schoolSettings()
            ->pluck('value', 'key')
            ->all();
    }

    public function saveRemark(Request $request, School $school, Student $student)
    {
        $student = $school->students()
            ->whereKey($student->id)
            ->firstOrFail();

        $validated = $request->validate([
            'academic_term_id' => [
                'required',
                Rule::exists('academic_terms', 'id')->where('school_id', $school->id),
            ],
            'conduct' => ['nullable', 'string', 'max:80'],
            'decision' => ['nullable', 'string', 'max:120'],
            'general_appreciation' => ['nullable', 'string', 'max:500'],
        ]);

        if (!$student->class_id) {
            return back()->withErrors(['Impossible d’enregistrer une appréciation sans classe associée.']);
        }

        ReportCardRemark::updateOrCreate(
            [
                'school_id' => $school->id,
                'academic_term_id' => $validated['academic_term_id'],
                'student_id' => $student->id,
            ],
            [
                'class_id' => $student->class_id,
                'conduct' => isset($validated['conduct']) ? trim((string) $validated['conduct']) ?: null : null,
                'decision' => isset($validated['decision']) ? trim((string) $validated['decision']) ?: null : null,
                'general_appreciation' => isset($validated['general_appreciation']) ? trim((string) $validated['general_appreciation']) ?: null : null,
                'updated_by' => $request->user()->id,
            ]
        );

        return redirect()
            ->route('school.report-cards.show', [
                'school' => $school->slug,
                'student' => $student->id,
                'academic_term_id' => $validated['academic_term_id'],
            ])
            ->with('success', 'Appréciation du bulletin enregistrée.');
    }
}
