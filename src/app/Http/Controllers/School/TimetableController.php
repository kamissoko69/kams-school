<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\School;
use App\Models\TimetableEntry;
use App\Services\TimetableConflictChecker;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimetableController extends Controller
{
    public function index(Request $request, School $school)
    {
        $viewMode = $request->input('view') === 'teacher' ? 'teacher' : 'class';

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

        $selectedClass = null;
        $selectedTeacher = null;
        $classSubjects = collect();
        $entries = collect();

        if ($viewMode === 'teacher') {
            $teacherId = $request->integer('employee_id') ?: $teachers->first()?->id;
            $selectedTeacher = $teachers->firstWhere('id', $teacherId);

            if ($selectedTeacher) {
                $entries = $school->timetableEntries()
                    ->with(['schoolClass', 'classSubject.subject', 'teacher'])
                    ->where('employee_id', $selectedTeacher->id)
                    ->where('status', 'active')
                    ->orderBy('day_of_week')
                    ->orderBy('starts_at')
                    ->get();
            }
        } else {
            $classId = $request->integer('class_id') ?: $classes->first()?->id;
            $selectedClass = $classes->firstWhere('id', $classId);

            if ($selectedClass) {
                $classSubjects = $school->classSubjects()
                    ->with(['subject', 'teacherAssignments.teacher'])
                    ->where('class_id', $selectedClass->id)
                    ->where('status', 'active')
                    ->get()
                    ->sortBy(fn (ClassSubject $cs) => $cs->subject?->name ?? '')
                    ->values();

                $entries = $school->timetableEntries()
                    ->with(['schoolClass', 'classSubject.subject', 'teacher'])
                    ->where('class_id', $selectedClass->id)
                    ->where('status', 'active')
                    ->orderBy('day_of_week')
                    ->orderBy('starts_at')
                    ->get();
            }
        }

        $entriesByDay = [];
        foreach (TimetableEntry::DAYS as $dayNumber => $dayLabel) {
            $entriesByDay[$dayNumber] = $entries->where('day_of_week', $dayNumber)->values();
        }

        $totalSlots = $entries->count();
        $totalMinutes = $entries->sum(function (TimetableEntry $entry) {
            $start = strtotime((string) $entry->starts_at);
            $end = strtotime((string) $entry->ends_at);

            return ($start !== false && $end !== false && $end > $start)
                ? (int) (($end - $start) / 60)
                : 0;
        });

        return view('school.timetable.index', [
            'school' => $school,
            'viewMode' => $viewMode,
            'classes' => $classes,
            'teachers' => $teachers,
            'selectedClass' => $selectedClass,
            'selectedTeacher' => $selectedTeacher,
            'classSubjects' => $classSubjects,
            'entriesByDay' => $entriesByDay,
            'days' => TimetableEntry::DAYS,
            'totalSlots' => $totalSlots,
            'totalHoursFormatted' => $this->formatMinutes($totalMinutes),
        ]);
    }

    public function store(
        Request $request,
        School $school,
        TimetableConflictChecker $checker
    ) {
        $validated = $this->validateEntry($request, $school);

        $classSubject = $school->classSubjects()
            ->with('teacherAssignments')
            ->where('id', $validated['class_subject_id'])
            ->where('class_id', $validated['class_id'])
            ->where('status', 'active')
            ->first();

        if (!$classSubject) {
            return back()
                ->withErrors(['class_subject_id' => 'Cette matière n’est pas affectée activement à la classe choisie.'])
                ->withInput();
        }

        $employeeId = isset($validated['employee_id']) && $validated['employee_id'] !== ''
            ? (int) $validated['employee_id']
            : null;

        if ($employeeId === null && $classSubject->teacherAssignments->count() === 1) {
            $employeeId = (int) $classSubject->teacherAssignments->first()->employee_id;
        }

        $conflicts = $checker->findConflicts(
            $school,
            (int) $validated['class_id'],
            $employeeId,
            (int) $validated['day_of_week'],
            $validated['starts_at'],
            $validated['ends_at'],
            $validated['room'] ?? null
        );

        if (!empty($conflicts)) {
            return back()->withErrors($conflicts)->withInput();
        }

        $school->timetableEntries()->create([
            'class_id' => $validated['class_id'],
            'class_subject_id' => $classSubject->id,
            'employee_id' => $employeeId,
            'day_of_week' => $validated['day_of_week'],
            'starts_at' => $checker->normaliseTime($validated['starts_at']),
            'ends_at' => $checker->normaliseTime($validated['ends_at']),
            'room' => isset($validated['room']) ? trim($validated['room']) ?: null : null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) ?: null : null,
            'status' => 'active',
        ]);

        return redirect()
            ->route('school.timetable.index', [
                'school' => $school->slug,
                'class_id' => $validated['class_id'],
            ])
            ->with('success', 'Créneau ajouté à l’emploi du temps.');
    }

    public function edit(School $school, TimetableEntry $timetableEntry)
    {
        $timetableEntry = $school->timetableEntries()
            ->with(['schoolClass', 'classSubject.subject', 'teacher'])
            ->whereKey($timetableEntry->id)
            ->firstOrFail();

        $classSubjects = $school->classSubjects()
            ->with(['subject', 'teacherAssignments.teacher'])
            ->where('class_id', $timetableEntry->class_id)
            ->where('status', 'active')
            ->get();

        $teachers = $school->employees()
            ->where('employee_type', 'teacher')
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        return view('school.timetable.edit', [
            'school' => $school,
            'entry' => $timetableEntry,
            'classSubjects' => $classSubjects,
            'teachers' => $teachers,
            'days' => TimetableEntry::DAYS,
        ]);
    }

    public function update(
        Request $request,
        School $school,
        TimetableEntry $timetableEntry,
        TimetableConflictChecker $checker
    ) {
        $timetableEntry = $school->timetableEntries()
            ->whereKey($timetableEntry->id)
            ->firstOrFail();

        $request->merge(['class_id' => $timetableEntry->class_id]);
        $validated = $this->validateEntry($request, $school);

        $classSubject = $school->classSubjects()
            ->where('id', $validated['class_subject_id'])
            ->where('class_id', $timetableEntry->class_id)
            ->first();

        if (!$classSubject) {
            return back()
                ->withErrors(['class_subject_id' => 'Cette matière n’appartient pas à la classe de ce créneau.'])
                ->withInput();
        }

        $employeeId = isset($validated['employee_id']) && $validated['employee_id'] !== ''
            ? (int) $validated['employee_id']
            : null;

        $conflicts = $checker->findConflicts(
            $school,
            $timetableEntry->class_id,
            $employeeId,
            (int) $validated['day_of_week'],
            $validated['starts_at'],
            $validated['ends_at'],
            $validated['room'] ?? null,
            $timetableEntry->id
        );

        if (!empty($conflicts)) {
            return back()->withErrors($conflicts)->withInput();
        }

        $timetableEntry->update([
            'class_subject_id' => $classSubject->id,
            'employee_id' => $employeeId,
            'day_of_week' => $validated['day_of_week'],
            'starts_at' => $checker->normaliseTime($validated['starts_at']),
            'ends_at' => $checker->normaliseTime($validated['ends_at']),
            'room' => isset($validated['room']) ? trim($validated['room']) ?: null : null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) ?: null : null,
        ]);

        return redirect()
            ->route('school.timetable.index', [
                'school' => $school->slug,
                'class_id' => $timetableEntry->class_id,
            ])
            ->with('success', 'Créneau mis à jour avec succès.');
    }

    public function destroy(School $school, TimetableEntry $timetableEntry)
    {
        $timetableEntry = $school->timetableEntries()
            ->whereKey($timetableEntry->id)
            ->firstOrFail();

        $classId = $timetableEntry->class_id;
        $timetableEntry->delete();

        return redirect()
            ->route('school.timetable.index', [
                'school' => $school->slug,
                'class_id' => $classId,
            ])
            ->with('success', 'Créneau retiré de l’emploi du temps.');
    }

    private function validateEntry(Request $request, School $school): array
    {
        return $request->validate([
            'class_id' => [
                'required',
                Rule::exists('school_classes', 'id')
                    ->where('school_id', $school->id)
                    ->where('status', 'active'),
            ],
            'class_subject_id' => [
                'required',
                Rule::exists('class_subjects', 'id')
                    ->where('school_id', $school->id),
            ],
            'employee_id' => [
                'nullable',
                Rule::exists('employees', 'id')
                    ->where('school_id', $school->id)
                    ->where('employee_type', 'teacher')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'day_of_week' => ['required', 'integer', Rule::in(array_keys(TimetableEntry::DAYS))],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'ends_at.after' => 'L’heure de fin doit être postérieure à l’heure de début.',
        ]);
    }

    private function formatMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($remaining === 0) {
            return $hours . 'h';
        }

        return sprintf('%dh%02d', $hours, $remaining);
    }
}
