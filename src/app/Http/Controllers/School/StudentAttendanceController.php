<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentAttendanceController extends Controller
{
    public function index(Request $request, School $school)
    {
        $date = $request->input('date', now()->toDateString());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            $date = now()->toDateString();
        }

        $classes = $school->classes()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $classId = $request->integer('class_id') ?: $classes->first()?->id;
        $selectedClass = $classes->firstWhere('id', $classId);

        $timetableSlots = collect();
        $selectedSlot = null;
        $students = collect();
        $existingRecords = collect();

        if ($selectedClass) {
            $dayOfWeek = Carbon::parse($date)->dayOfWeekIso;

            if ($dayOfWeek <= 6) {
                $timetableSlots = $school->timetableEntries()
                    ->with(['classSubject.subject', 'teacher'])
                    ->where('class_id', $selectedClass->id)
                    ->where('day_of_week', $dayOfWeek)
                    ->where('status', 'active')
                    ->orderBy('starts_at')
                    ->get();
            }

            if ($request->filled('timetable_entry_id')) {
                $selectedSlot = $timetableSlots->firstWhere('id', $request->integer('timetable_entry_id'));
            }

            $sessionKey = $selectedSlot ? 'slot-' . $selectedSlot->id : 'daily';

            $students = $selectedClass->students()
                ->where('status', 'active')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();

            $existingRecords = $school->studentAttendances()
                ->where('class_id', $selectedClass->id)
                ->whereDate('attendance_date', $date)
                ->where('session_key', $sessionKey)
                ->get()
                ->keyBy('student_id');
        }

        $dailyStats = $school->studentAttendances()
            ->whereDate('attendance_date', $date)
            ->selectRaw("
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count
            ")
            ->first();

        return view('school.attendance.students.index', [
            'school' => $school,
            'date' => $date,
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'timetableSlots' => $timetableSlots,
            'selectedSlot' => $selectedSlot,
            'students' => $students,
            'existingRecords' => $existingRecords,
            'statuses' => StudentAttendance::STATUSES,
            'dailyStats' => $dailyStats,
        ]);
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'class_id' => [
                'required',
                Rule::exists('school_classes', 'id')
                    ->where('school_id', $school->id)
                    ->where('status', 'active'),
            ],
            'attendance_date' => ['required', 'date'],
            'timetable_entry_id' => ['nullable', 'integer'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.status' => ['required', Rule::in(array_keys(StudentAttendance::STATUSES))],
            'records.*.minutes_late' => ['nullable', 'integer', 'min:1', 'max:600'],
            'records.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        $class = $school->classes()
            ->where('status', 'active')
            ->findOrFail($validated['class_id']);

        $timetableEntryId = null;
        $sessionKey = 'daily';

        if (!empty($validated['timetable_entry_id'])) {
            $slot = $school->timetableEntries()
                ->where('class_id', $class->id)
                ->whereKey($validated['timetable_entry_id'])
                ->first();

            if (!$slot) {
                throw ValidationException::withMessages([
                    'timetable_entry_id' => 'Le créneau sélectionné ne correspond pas à cette classe.',
                ]);
            }

            $timetableEntryId = $slot->id;
            $sessionKey = 'slot-' . $slot->id;
        }

        $studentIds = array_map('intval', array_keys($validated['records']));

        $validCount = $school->students()
            ->where('class_id', $class->id)
            ->whereIn('id', $studentIds)
            ->count();

        if ($validCount !== count(array_unique($studentIds))) {
            throw ValidationException::withMessages([
                'records' => 'Un ou plusieurs élèves ne appartiennent pas à cette classe dans cet établissement.',
            ]);
        }

        $userId = $request->user()->id;

        DB::transaction(function () use (
            $school,
            $class,
            $validated,
            $timetableEntryId,
            $sessionKey,
            $userId
        ) {
            foreach ($validated['records'] as $studentId => $entry) {
                $status = $entry['status'];

                StudentAttendance::updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'student_id' => (int) $studentId,
                        'attendance_date' => $validated['attendance_date'],
                        'session_key' => $sessionKey,
                    ],
                    [
                        'class_id' => $class->id,
                        'timetable_entry_id' => $timetableEntryId,
                        'status' => $status,
                        'minutes_late' => $status === 'late' ? ($entry['minutes_late'] ?? null) : null,
                        'reason' => isset($entry['reason']) ? trim((string) $entry['reason']) ?: null : null,
                        'recorded_by' => $userId,
                    ]
                );
            }
        });

        return redirect()
            ->route('school.attendance.students.index', [
                'school' => $school->slug,
                'class_id' => $class->id,
                'date' => $validated['attendance_date'],
                'timetable_entry_id' => $timetableEntryId,
            ])
            ->with('success', 'Appel enregistré pour ' . count($validated['records']) . ' élève(s).');
    }

    public function history(Request $request, School $school)
    {
        $query = $school->studentAttendances()
            ->with(['student', 'schoolClass', 'timetableEntry.classSubject.subject']);

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->integer('class_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('attendance_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('attendance_date', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('student_number', 'like', "%{$search}%");
            });
        }

        $attendances = $query->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $classes = $school->classes()->orderBy('name')->get();

        return view('school.attendance.students.history', [
            'school' => $school,
            'attendances' => $attendances,
            'classes' => $classes,
            'statuses' => StudentAttendance::STATUSES,
        ]);
    }

    public function justify(Request $request, School $school, StudentAttendance $studentAttendance)
    {
        $studentAttendance = $school->studentAttendances()
            ->whereKey($studentAttendance->id)
            ->firstOrFail();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $studentAttendance->update([
            'status' => 'excused',
            'reason' => trim($validated['reason']),
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Absence justifiée avec succès.');
    }
}
