<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\ClassSubject;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Support\Collection;

class ReportCardCalculator
{
    /**
     * Calcule les moyennes selon les règles officielles du système éducatif malien :
     * - 1er cycle fondamental (1re–6e) : moyenne simple des matières (somme ÷ nb matières).
     * - 2e cycle fondamental (7e–9e / DEF) & Lycée (10e–12e) :
     *   M.G. matière = (MOY.CL + 2 × N.COMPO) / 3, puis Moyenne Générale = Σ(M.G. × K) / ΣK.
     *
     * @return array<string, mixed>
     */
    public function buildClassReport(School $school, SchoolClass $class, AcademicTerm $term): array
    {
        $cycle = $class->effectiveCycle();
        $usesCoefficients = $cycle !== SchoolClass::CYCLE_FIRST;
        $cycleLabel = $class->cycleLabel();
        $formulaLabel = $usesCoefficients
            ? 'M.G. = (m + 2n) / 3 · Moyenne = Σ(M.G. × K) / ΣK'
            : 'Moyenne = Somme des moyennes ÷ Nombre de matières';

        $classSubjects = $school->classSubjects()
            ->with(['subject', 'teacherAssignments.teacher'])
            ->where('class_id', $class->id)
            ->where('status', 'active')
            ->get()
            ->sortBy(fn (ClassSubject $cs) => $cs->subject?->name ?? '')
            ->values();

        $students = $school->students()
            ->where('class_id', $class->id)
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $assessments = $school->assessments()
            ->with('grades')
            ->where('academic_term_id', $term->id)
            ->where('class_id', $class->id)
            ->get()
            ->groupBy('class_subject_id');

        $remarks = $school->reportCardRemarks()
            ->where('academic_term_id', $term->id)
            ->where('class_id', $class->id)
            ->get()
            ->keyBy('student_id');

        $studentIds = $students->pluck('id')->all();
        $attendanceSummary = $this->loadAttendanceSummary($school, $studentIds, $term);

        // Sépare les notes de classe (m : homework, quiz, practical) et de composition (n : exam).
        $classWorkBuckets = [];
        $examBuckets = [];
        $allBuckets = [];

        foreach ($assessments as $classSubjectId => $subjectAssessments) {
            foreach ($subjectAssessments as $assessment) {
                $weight = (float) $assessment->weight;
                if ($weight <= 0) {
                    continue;
                }

                $isExam = $assessment->type === 'exam';

                foreach ($assessment->grades as $grade) {
                    if ($grade->is_absent || $grade->score === null) {
                        continue;
                    }

                    $grade->setRelation('assessment', $assessment);
                    $scoreOn20 = $grade->scoreOutOfTwenty();
                    if ($scoreOn20 === null) {
                        continue;
                    }

                    $item = [
                        'score' => $scoreOn20,
                        'weight' => $weight,
                    ];

                    $allBuckets[$classSubjectId][$grade->student_id][] = $item;

                    if ($isExam) {
                        $examBuckets[$classSubjectId][$grade->student_id][] = $item;
                    } else {
                        $classWorkBuckets[$classSubjectId][$grade->student_id][] = $item;
                    }
                }
            }
        }

        $subjectScoresBySubject = [];
        $studentSubjectRows = [];

        foreach ($students as $student) {
            foreach ($classSubjects as $cs) {
                $classEntries = $classWorkBuckets[$cs->id][$student->id] ?? [];
                $examEntries = $examBuckets[$cs->id][$student->id] ?? [];
                $allEntries = $allBuckets[$cs->id][$student->id] ?? [];

                $classAvgM = $this->weightedAverage($classEntries);
                $examScoreN = $this->weightedAverage($examEntries);

                if ($usesCoefficients) {
                    if ($classAvgM !== null && $examScoreN !== null) {
                        // Formule officielle malienne : (MOY.CL + 2 × N.COMPO) / 3
                        $avg = round(($classAvgM + (2 * $examScoreN)) / 3, 2);
                    } elseif ($examScoreN !== null) {
                        $avg = $examScoreN;
                    } elseif ($classAvgM !== null) {
                        $avg = $classAvgM;
                    } else {
                        $avg = null;
                    }
                } else {
                    // 1er cycle fondamental : moyenne simple des évaluations de la matière.
                    $avg = $this->weightedAverage($allEntries);
                }

                $coef = $usesCoefficients ? (float) $cs->coefficient : 1.0;
                $points = $avg !== null
                    ? ($usesCoefficients ? round($avg * $coef, 2) : $avg)
                    : null;

                if ($avg !== null) {
                    $subjectScoresBySubject[$cs->id][$student->id] = $avg;
                }

                $teacherNames = $cs->teacherAssignments
                    ->map(fn ($a) => $a->teacher?->full_name)
                    ->filter()
                    ->implode(', ');

                $studentSubjectRows[$student->id][$cs->id] = [
                    'class_subject' => $cs,
                    'subject_name' => $cs->subject?->name ?? 'Matière',
                    'teacher_names' => $teacherNames ?: '—',
                    'coefficient' => $usesCoefficients ? (float) $cs->coefficient : 1.0,
                    'class_average_m' => $classAvgM,
                    'exam_score_n' => $examScoreN,
                    'average' => $avg,
                    'points' => $points,
                    'assessments_count' => count($allEntries),
                    'rank' => null,
                    'rank_label' => '—',
                    'appreciation' => $this->subjectAppreciation($avg),
                ];
            }
        }

        // Statistiques et rangs par matière.
        $subjectStats = [];
        foreach ($classSubjects as $cs) {
            $scoresMap = $subjectScoresBySubject[$cs->id] ?? [];
            if (!empty($scoresMap)) {
                $values = array_values($scoresMap);
                $subjectStats[$cs->id] = [
                    'average' => round(array_sum($values) / count($values), 2),
                    'min' => round(min($values), 2),
                    'max' => round(max($values), 2),
                ];

                $ranks = $this->computeRanks($scoresMap);
                foreach ($ranks as $studentId => $rankInfo) {
                    $studentSubjectRows[$studentId][$cs->id]['rank'] = $rankInfo['rank'];
                    $studentSubjectRows[$studentId][$cs->id]['rank_label'] = $rankInfo['label'];
                }
            } else {
                $subjectStats[$cs->id] = [
                    'average' => null,
                    'min' => null,
                    'max' => null,
                ];
            }
        }

        // Moyennes générales par élève.
        $generalAveragesMap = [];
        $reports = collect();

        foreach ($students as $student) {
            $rows = collect($studentSubjectRows[$student->id] ?? []);
            $gradedRows = $rows->filter(fn ($row) => $row['average'] !== null);
            $gradedCount = $gradedRows->count();

            if ($usesCoefficients) {
                $totalPoints = round($gradedRows->sum('points'), 2);
                $totalCoefficients = round($gradedRows->sum('coefficient'), 2);
                $generalAverage = $totalCoefficients > 0
                    ? round($totalPoints / $totalCoefficients, 2)
                    : null;
            } else {
                // 1er cycle fondamental : tout additionner et diviser par le nombre de matières.
                $totalPoints = round($gradedRows->sum('average'), 2);
                $totalCoefficients = (float) $gradedCount;
                $generalAverage = $gradedCount > 0
                    ? round($totalPoints / $gradedCount, 2)
                    : null;
            }

            if ($generalAverage !== null) {
                $generalAveragesMap[$student->id] = $generalAverage;
            }

            $reports->put($student->id, [
                'student' => $student,
                'subjects' => $rows->values(),
                'graded_subjects_count' => $gradedCount,
                'total_points' => $totalPoints,
                'total_coefficients' => $totalCoefficients,
                'general_average' => $generalAverage,
                'rank' => null,
                'rank_label' => '—',
                'mention' => $this->mention($generalAverage),
                'attendance' => $attendanceSummary[$student->id] ?? [
                    'absent' => 0,
                    'excused' => 0,
                    'late' => 0,
                ],
                'remark' => $remarks->get($student->id),
            ]);
        }

        $generalRanks = $this->computeRanks($generalAveragesMap);
        $reports = $reports->map(function (array $report) use ($generalRanks) {
            $studentId = $report['student']->id;
            if (isset($generalRanks[$studentId])) {
                $report['rank'] = $generalRanks[$studentId]['rank'];
                $report['rank_label'] = $generalRanks[$studentId]['label'];
            }

            return $report;
        });

        $generalValues = array_values($generalAveragesMap);
        $classSummary = [
            'student_count' => $students->count(),
            'ranked_count' => count($generalValues),
            'class_average' => !empty($generalValues) ? round(array_sum($generalValues) / count($generalValues), 2) : null,
            'highest_average' => !empty($generalValues) ? round(max($generalValues), 2) : null,
            'lowest_average' => !empty($generalValues) ? round(min($generalValues), 2) : null,
        ];

        return [
            'class' => $class,
            'term' => $term,
            'cycle' => $cycle,
            'cycle_label' => $cycleLabel,
            'uses_coefficients' => $usesCoefficients,
            'formula_label' => $formulaLabel,
            'class_subjects' => $classSubjects,
            'reports' => $reports,
            'subject_stats' => $subjectStats,
            'class_summary' => $classSummary,
        ];
    }

    /**
     * @param  array<int, array{score: float, weight: float}>  $entries
     */
    private function weightedAverage(array $entries): ?float
    {
        if (empty($entries)) {
            return null;
        }

        $weightedSum = 0.0;
        $weightTotal = 0.0;

        foreach ($entries as $entry) {
            $weightedSum += $entry['score'] * $entry['weight'];
            $weightTotal += $entry['weight'];
        }

        if ($weightTotal <= 0) {
            return null;
        }

        return round($weightedSum / $weightTotal, 2);
    }

    /**
     * Attribue les rangs en ordre décroissant avec gestion des ex æquo.
     *
     * @param  array<int, float>  $scoresByStudentId
     * @return array<int, array{rank: int, label: string}>
     */
    private function computeRanks(array $scoresByStudentId): array
    {
        if (empty($scoresByStudentId)) {
            return [];
        }

        arsort($scoresByStudentId, SORT_NUMERIC);

        $valueCounts = [];
        foreach ($scoresByStudentId as $score) {
            $key = number_format((float) $score, 2, '.', '');
            $valueCounts[$key] = ($valueCounts[$key] ?? 0) + 1;
        }

        $ranks = [];
        $position = 0;
        $currentRank = 0;
        $lastScoreKey = null;

        foreach ($scoresByStudentId as $studentId => $score) {
            $position++;
            $scoreKey = number_format((float) $score, 2, '.', '');

            if ($scoreKey !== $lastScoreKey) {
                $currentRank = $position;
                $lastScoreKey = $scoreKey;
            }

            $isTied = ($valueCounts[$scoreKey] ?? 1) > 1;
            $suffix = $currentRank === 1 ? 'er' : 'e';
            $label = $currentRank . $suffix . ($isTied ? ' ex' : '');

            $ranks[$studentId] = [
                'rank' => $currentRank,
                'label' => $label,
            ];
        }

        return $ranks;
    }

    private function loadAttendanceSummary(School $school, array $studentIds, AcademicTerm $term): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $rows = $school->studentAttendances()
            ->whereIn('student_id', $studentIds)
            ->whereDate('attendance_date', '>=', $term->starts_at->toDateString())
            ->whereDate('attendance_date', '<=', $term->ends_at->toDateString())
            ->whereIn('status', ['absent', 'excused', 'late'])
            ->selectRaw("
                student_id,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count
            ")
            ->groupBy('student_id')
            ->get();

        $summary = [];
        foreach ($rows as $row) {
            $summary[$row->student_id] = [
                'absent' => (int) $row->absent_count,
                'excused' => (int) $row->excused_count,
                'late' => (int) $row->late_count,
            ];
        }

        return $summary;
    }

    public function mention(?float $average): string
    {
        if ($average === null) {
            return 'Non évalué';
        }

        return match (true) {
            $average >= 16 => 'Très bien',
            $average >= 14 => 'Bien',
            $average >= 12 => 'Assez bien',
            $average >= 10 => 'Passable',
            default => 'Insuffisant',
        };
    }

    private function subjectAppreciation(?float $average): string
    {
        if ($average === null) {
            return 'Aucune note';
        }

        return match (true) {
            $average >= 16 => 'T-bien',
            $average >= 14 => 'Bien',
            $average >= 12 => 'A-bien',
            $average >= 10 => 'Passable',
            default => 'Insuffisant',
        };
    }
}
