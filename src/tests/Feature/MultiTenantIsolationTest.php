<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Employee;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectTeacherAssignment;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveSchoolWithAdmin(string $name, string $slug, string $email): array
    {
        $school = School::create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);

        $admin = User::factory()->create([
            'email' => $email,
            'platform_role' => 'school_user',
        ]);

        $school->users()->attach($admin->id, [
            'role' => SchoolRole::ADMIN,
            'is_active' => true,
        ]);

        return [$school, $admin];
    }

    public function test_platform_admin_cannot_access_school_space_and_school_user_cannot_access_platform_admin(): void
    {
        [$schoolA, $adminA] = $this->createActiveSchoolWithAdmin('Rosey Abantara', 'rosey-abantara', 'admin-a@test.local');

        $platformAdmin = User::factory()->create([
            'platform_role' => 'platform_admin',
        ]);

        $this->actingAs($platformAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($platformAdmin)
            ->get(route('school.home', $schoolA->slug))
            ->assertForbidden();

        $this->actingAs($adminA)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_school_admin_cannot_access_another_schools_routes(): void
    {
        [$schoolA, $adminA] = $this->createActiveSchoolWithAdmin('Ecole A', 'ecole-a', 'a@test.local');
        [$schoolB] = $this->createActiveSchoolWithAdmin('Ecole B', 'ecole-b', 'b@test.local');

        $this->actingAs($adminA)
            ->get(route('school.home', $schoolA->slug))
            ->assertOk();

        $this->actingAs($adminA)
            ->get(route('school.home', $schoolB->slug))
            ->assertForbidden();

        $this->actingAs($adminA)
            ->get(route('school.students.index', $schoolB->slug))
            ->assertForbidden();

        $this->actingAs($adminA)
            ->get(route('school.classes.index', $schoolB->slug))
            ->assertForbidden();
    }

    public function test_inactive_school_or_inactive_membership_is_blocked(): void
    {
        $suspendedSchool = School::create([
            'name' => 'Suspendue',
            'slug' => 'suspendue',
            'status' => 'suspended',
        ]);

        $user = User::factory()->create([
            'platform_role' => 'school_user',
        ]);

        $suspendedSchool->users()->attach($user->id, [
            'role' => SchoolRole::ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('school.home', $suspendedSchool->slug))
            ->assertForbidden();

        $activeSchool = School::create([
            'name' => 'Active',
            'slug' => 'active-school',
            'status' => 'active',
        ]);

        $activeSchool->users()->attach($user->id, [
            'role' => SchoolRole::ADMIN,
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('school.home', $activeSchool->slug))
            ->assertForbidden();
    }

    public function test_school_a_admin_cannot_read_modify_or_delete_school_b_records_by_id(): void
    {
        [$schoolA, $adminA] = $this->createActiveSchoolWithAdmin('Ecole A', 'ecole-a', 'a@test.local');
        [$schoolB] = $this->createActiveSchoolWithAdmin('Ecole B', 'ecole-b', 'b@test.local');

        $classB = SchoolClass::create([
            'school_id' => $schoolB->id,
            'name' => '6eme B',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $studentB = Student::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $employeeB = Employee::create([
            'school_id' => $schoolB->id,
            'employee_number' => 'EMP-00001',
            'first_name' => 'Moussa',
            'last_name' => 'Traore',
            'employee_type' => 'teacher',
            'position' => 'Professeur',
            'status' => 'active',
        ]);

        $subjectB = Subject::create([
            'school_id' => $schoolB->id,
            'name' => 'Mathematiques',
            'code' => 'MATH',
            'status' => 'active',
        ]);

        $classSubjectB = ClassSubject::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB->id,
            'subject_id' => $subjectB->id,
            'coefficient' => 4,
            'weekly_hours' => 5,
            'status' => 'active',
        ]);

        $assignmentB = SubjectTeacherAssignment::create([
            'school_id' => $schoolB->id,
            'class_subject_id' => $classSubjectB->id,
            'employee_id' => $employeeB->id,
        ]);

        $this->actingAs($adminA);

        $this->get(route('school.classes.show', [$schoolA->slug, $classB->id]))->assertNotFound();
        $this->delete(route('school.classes.destroy', [$schoolA->slug, $classB->id]))->assertNotFound();

        $this->get(route('school.students.edit', [$schoolA->slug, $studentB->id]))->assertNotFound();
        $this->delete(route('school.students.destroy', [$schoolA->slug, $studentB->id]))->assertNotFound();

        $this->get(route('school.employees.edit', [$schoolA->slug, $employeeB->id]))->assertNotFound();
        $this->delete(route('school.employees.destroy', [$schoolA->slug, $employeeB->id]))->assertNotFound();

        $this->get(route('school.subjects.edit', [$schoolA->slug, $subjectB->id]))->assertNotFound();
        $this->delete(route('school.subjects.destroy', [$schoolA->slug, $subjectB->id]))->assertNotFound();
        $this->delete(route('school.class-subjects.destroy', [$schoolA->slug, $classSubjectB->id]))->assertNotFound();
        $this->delete(route('school.subject-teacher-assignments.destroy', [$schoolA->slug, $assignmentB->id]))->assertNotFound();

        // Validation cross-tenant : impossible de lier une classe ou un enseignant de l'école B dans l'école A
        $this->post(route('school.students.store', $schoolA->slug), [
            'first_name' => 'Ibrahim',
            'last_name' => 'Keita',
            'class_id' => $classB->id,
            'enrollment_date' => '2026-10-01',
            'guardian_name' => 'Oumar Keita',
            'guardian_phone' => '70000000',
        ])->assertSessionHasErrors('class_id');

        $this->assertDatabaseHas('students', ['id' => $studentB->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('employees', ['id' => $employeeB->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('subjects', ['id' => $subjectB->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('school_classes', ['id' => $classB->id]);
    }
}
