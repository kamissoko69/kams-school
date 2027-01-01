<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAttendance;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeAttendanceController extends Controller
{
    public function index(Request $request, School $school)
    {
        $date = $request->input('date', now()->toDateString());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            $date = now()->toDateString();
        }

        $employeesQuery = $school->employees()
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name');

        if ($request->filled('employee_type')) {
            $employeesQuery->where('employee_type', $request->input('employee_type'));
        }

        $employees = $employeesQuery->get();

        $existingRecords = $school->employeeAttendances()
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('employee_id');

        $dailyStats = $school->employeeAttendances()
            ->whereDate('attendance_date', $date)
            ->selectRaw("
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count
            ")
            ->first();

        return view('school.attendance.employees.index', [
            'school' => $school,
            'date' => $date,
            'employees' => $employees,
            'existingRecords' => $existingRecords,
            'statuses' => EmployeeAttendance::STATUSES,
            'dailyStats' => $dailyStats,
        ]);
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.status' => ['required', Rule::in(array_keys(EmployeeAttendance::STATUSES))],
            'records.*.check_in_at' => ['nullable', 'date_format:H:i'],
            'records.*.check_out_at' => ['nullable', 'date_format:H:i'],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $employeeIds = array_map('intval', array_keys($validated['records']));

        $validCount = $school->employees()
            ->whereIn('id', $employeeIds)
            ->count();

        if ($validCount !== count(array_unique($employeeIds))) {
            throw ValidationException::withMessages([
                'records' => 'Un ou plusieurs employés ne font pas partie de cet établissement.',
            ]);
        }

        $userId = $request->user()->id;

        DB::transaction(function () use ($school, $validated, $userId) {
            foreach ($validated['records'] as $employeeId => $entry) {
                EmployeeAttendance::updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'employee_id' => (int) $employeeId,
                        'attendance_date' => $validated['attendance_date'],
                    ],
                    [
                        'status' => $entry['status'],
                        'check_in_at' => !empty($entry['check_in_at']) ? $entry['check_in_at'] . ':00' : null,
                        'check_out_at' => !empty($entry['check_out_at']) ? $entry['check_out_at'] . ':00' : null,
                        'notes' => isset($entry['notes']) ? trim((string) $entry['notes']) ?: null : null,
                        'recorded_by' => $userId,
                    ]
                );
            }
        });

        return redirect()
            ->route('school.attendance.employees.index', [
                'school' => $school->slug,
                'date' => $validated['attendance_date'],
            ])
            ->with('success', 'Présences du personnel enregistrées (' . count($validated['records']) . ').');
    }
}
