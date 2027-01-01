<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Employee;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function createSchoolWithUser(string $name, string $slug, string $role = SchoolRole::ADMIN): array
    {
        $school = School::create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);

        $user = User::factory()->create([
            'platform_role' => 'school_user',
        ]);

        $school->users()->attach($user->id, [
            'role' => $role,
            'is_active' => true,
        ]);

        return [$school, $user];
    }

    public function test_student_daily_and_slot_attendance_recording_update_and_justification(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara');
        $this->actingAs($admin);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '6ème A',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $student1 = Student::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Aminata',
            'last_name' => 'Koné',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $student2 = Student::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'student_number' => 'ELV-00002',
            'first_name' => 'Modibo',
            'last_name' => 'Keita',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $subject = Subject::create([
            'school_id' => $school->id,
            'name' => 'Mathématiques',
            'status' => 'active',
        ]);

        $classSubject = ClassSubject::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'coefficient' => 4,
            'weekly_hours' => 4,
            'status' => 'active',
        ]);

        $slot = TimetableEntry::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'day_of_week' => 1,
            'starts_at' => '08:00:00',
            'ends_at' => '10:00:00',
        ]);

        // 1. Appel journalier
        $this->post(route('school.attendance.students.store', $school->slug), [
            'class_id' => $class->id,
            'attendance_date' => '2026-12-07',
            'records' => [
                $student1->id => ['status' => 'present'],
                $student2->id => ['status' => 'absent', 'reason' => 'Non signalé'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('student_attendances', [
            'school_id' => $school->id,
            'student_id' => $student2->id,
            'session_key' => 'daily',
            'status' => 'absent',
        ]);

        // 2. Appel par créneau le même jour -> coexiste sans écraser l'appel journalier
        $this->post(route('school.attendance.students.store', $school->slug), [
            'class_id' => $class->id,
            'attendance_date' => '2026-12-07',
            'timetable_entry_id' => $slot->id,
            'records' => [
                $student1->id => ['status' => 'late', 'minutes_late' => 15],
                $student2->id => ['status' => 'present'],
            ],
        ])->assertRedirect();

        $this->assertSame(4, StudentAttendance::where('school_id', $school->id)->count());

        // 3. Justification d'une absence
        $absentRecord = StudentAttendance::where('student_id', $student2->id)
            ->where('session_key', 'daily')
            ->firstOrFail();

        $this->patch(route('school.attendance.students.justify', [$school->slug, $absentRecord->id]), [
            'reason' => 'Certificat médical déposé',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_attendances', [
            'id' => $absentRecord->id,
            'status' => 'excused',
            'reason' => 'Certificat médical déposé',
        ]);
    }

    public function test_employee_attendance_and_role_permissions(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara');

        $teacherUser = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($teacherUser->id, ['role' => SchoolRole::TEACHER, 'is_active' => true]);

        $supervisorUser = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($supervisorUser->id, ['role' => SchoolRole::SUPERVISOR, 'is_active' => true]);

        $parentUser = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($parentUser->id, ['role' => SchoolRole::PARENT, 'is_active' => true]);

        $employee = Employee::create([
            'school_id' => $school->id,
            'employee_number' => 'EMP-00001',
            'first_name' => 'Salif',
            'last_name' => 'Coulibaly',
            'employee_type' => 'teacher',
            'position' => 'Professeur',
            'status' => 'active',
        ]);

        // Un enseignant peut voir l'appel élèves mais pas gérer les présences du personnel
        $this->actingAs($teacherUser)
            ->get(route('school.attendance.students.index', $school->slug))
            ->assertOk();

        $this->actingAs($teacherUser)
            ->get(route('school.attendance.employees.index', $school->slug))
            ->assertForbidden();

        // Un parent est bloqué sur tout le module présences
        $this->actingAs($parentUser)
            ->get(route('school.attendance.students.index', $school->slug))
            ->assertForbidden();

        // Un surveillant peut pointer le personnel
        $this->actingAs($supervisorUser)
            ->post(route('school.attendance.employees.store', $school->slug), [
                'attendance_date' => '2026-12-07',
                'records' => [
                    $employee->id => [
                        'status' => 'late',
                        'check_in_at' => '08:20',
                        'notes' => 'Embouteillage',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('employee_attendances', [
            'school_id' => $school->id,
            'employee_id' => $employee->id,
            'status' => 'late',
            'check_in_at' => '08:20:00',
        ]);
    }

    public function test_attendance_enforces_strict_multi_tenant_isolation(): void
    {
        [$schoolA, $adminA] = $this->createSchoolWithUser('Ecole A', 'ecole-a');
        [$schoolB] = $this->createSchoolWithUser('Ecole B', 'ecole-b');

        $classA = SchoolClass::create([
            'school_id' => $schoolA->id,
            'name' => '7ème A',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $classB = SchoolClass::create([
            'school_id' => $schoolB->id,
            'name' => '7ème B',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $studentB = Student::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Oumou',
            'last_name' => 'Sissoko',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $employeeB = Employee::create([
            'school_id' => $schoolB->id,
            'employee_number' => 'EMP-00001',
            'first_name' => 'Bakary',
            'last_name' => 'Maïga',
            'employee_type' => 'teacher',
            'position' => 'Prof',
            'status' => 'active',
        ]);

        $attendanceB = StudentAttendance::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB->id,
            'student_id' => $studentB->id,
            'attendance_date' => '2026-12-07',
            'session_key' => 'daily',
            'status' => 'absent',
        ]);

        $this->actingAs($adminA);

        // Injection d'un élève de l'école B dans l'école A -> rejetée
        $this->post(route('school.attendance.students.store', $schoolA->slug), [
            'class_id' => $classA->id,
            'attendance_date' => '2026-12-07',
            'records' => [
                $studentB->id => ['status' => 'present'],
            ],
        ])->assertSessionHasErrors('records');

        // Injection d'un employé de l'école B dans l'école A -> rejetée
        $this->post(route('school.attendance.employees.store', $schoolA->slug), [
            'attendance_date' => '2026-12-07',
            'records' => [
                $employeeB->id => ['status' => 'present'],
            ],
        ])->assertSessionHasErrors('records');

        // Justification d'une absence de l'école B depuis l'école A -> 404
        $this->patch(route('school.attendance.students.justify', [$schoolA->slug, $attendanceB->id]), [
            'reason' => 'Test pirate',
        ])->assertNotFound();
    }
}
