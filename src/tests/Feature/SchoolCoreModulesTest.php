<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\ClassSubject;
use App\Models\Employee;
use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolCoreModulesTest extends TestCase
{
    use RefreshDatabase;

    private function createSchoolWithUser(string $name, string $slug, string $email, string $role = SchoolRole::ADMIN): array
    {
        $school = School::create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);

        $user = User::factory()->create([
            'email' => $email,
            'platform_role' => 'school_user',
        ]);

        $school->users()->attach($user->id, [
            'role' => $role,
            'is_active' => true,
        ]);

        return [$school, $user];
    }

    private function createCoreFixtures(School $school): array
    {
        $year = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'starts_at' => '2026-10-01',
            'ends_at' => '2027-07-31',
            'is_current' => true,
            'status' => 'active',
        ]);

        $term = AcademicTerm::create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => '1er trimestre',
            'sort_order' => 1,
            'starts_at' => '2026-10-01',
            'ends_at' => '2026-12-20',
            'is_current' => true,
        ]);

        $schoolClass = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '6ème A',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $subject = Subject::create([
            'school_id' => $school->id,
            'name' => 'Mathématiques',
            'code' => 'MATH',
            'status' => 'active',
        ]);

        $classSubject = ClassSubject::create([
            'school_id' => $school->id,
            'class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'coefficient' => 4,
            'weekly_hours' => 5,
            'status' => 'active',
        ]);

        $employee = Employee::create([
            'school_id' => $school->id,
            'employee_number' => 'EMP-00001',
            'first_name' => 'Moussa',
            'last_name' => 'Traore',
            'employee_type' => 'teacher',
            'position' => 'Professeur',
            'status' => 'active',
        ]);

        $student = Student::create([
            'school_id' => $school->id,
            'class_id' => $schoolClass->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'gender' => 'Féminin',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        return [$school, $year, $term, $schoolClass, $subject, $classSubject, $employee, $student];
    }

    public function test_class_students_page_renders_enrolled_students_and_is_isolated(): void
    {
        [$schoolA, $adminA] = $this->createSchoolWithUser('École A', 'ecole-a', 'admin-a@core.local');
        [$schoolB] = $this->createSchoolWithUser('École B', 'ecole-b', 'admin-b@core.local');

        [, , , $classA, , , , $studentA] = $this->createCoreFixtures($schoolA);
        [, , , $classB] = $this->createCoreFixtures($schoolB);

        $this->actingAs($adminA)
            ->get(route('school.classes.students', [$schoolA->slug, $classA->id]))
            ->assertOk()
            ->assertSee($studentA->student_number)
            ->assertSee($studentA->last_name);

        $this->actingAs($adminA)
            ->get(route('school.classes.students', [$schoolA->slug, $classB->id]))
            ->assertNotFound();
    }

    public function test_core_modules_workflow_from_assessment_to_report_card(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('École Core', 'ecole-core', 'admin@core.local');
        [, , $term, $class, , $classSubject, $employee, $student] = $this->createCoreFixtures($school);

        $this->actingAs($admin)
            ->post(route('school.timetable.store', $school->slug), [
                'class_id' => $class->id,
                'class_subject_id' => $classSubject->id,
                'employee_id' => $employee->id,
                'day_of_week' => 1,
                'starts_at' => '08:00',
                'ends_at' => '10:00',
                'room' => 'Salle 1',
            ])
            ->assertRedirect();

        $assessment = Assessment::create([
            'school_id' => $school->id,
            'academic_term_id' => $term->id,
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'title' => 'Devoir 1',
            'type' => 'homework',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
        ]);

        Grade::create([
            'school_id' => $school->id,
            'assessment_id' => $assessment->id,
            'student_id' => $student->id,
            'score' => 16,
            'is_absent' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('school.report-cards.show', [
                'school' => $school->slug,
                'student' => $student->id,
                'academic_term_id' => $term->id,
            ]))
            ->assertOk()
            ->assertSee('16,00')
            ->assertSee('Très bien');
    }

    public function test_core_modules_block_unauthorized_roles_and_other_school(): void
    {
        [$schoolA] = $this->createSchoolWithUser('École Alpha', 'ecole-alpha', 'admin-alpha@core.local');
        [$schoolB, $adminB] = $this->createSchoolWithUser('École Beta', 'ecole-beta', 'admin-beta@core.local');

        $parentA = User::factory()->create([
            'email' => 'parent-alpha@core.local',
            'platform_role' => 'school_user',
        ]);
        $schoolA->users()->attach($parentA->id, [
            'role' => SchoolRole::PARENT,
            'is_active' => true,
        ]);

        [, , , $classA] = $this->createCoreFixtures($schoolA);

        $this->actingAs($parentA)
            ->get(route('school.classes.students', [$schoolA->slug, $classA->id]))
            ->assertForbidden();

        $this->actingAs($adminB)
            ->get(route('school.classes.students', [$schoolA->slug, $classA->id]))
            ->assertForbidden();
    }
}
