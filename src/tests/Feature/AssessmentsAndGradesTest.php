<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\ClassSubject;
use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentsAndGradesTest extends TestCase
{
    use RefreshDatabase;

    private function createSchoolContext(string $name, string $slug, string $role = SchoolRole::ADMIN): array
    {
        $school = School::create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);

        $user = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($user->id, ['role' => $role, 'is_active' => true]);

        $year = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'starts_at' => '2026-10-01',
            'ends_at' => '2027-07-31',
            'is_current' => true,
        ]);

        $term = AcademicTerm::create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => '1er Trimestre',
            'sort_order' => 1,
            'starts_at' => '2026-10-01',
            'ends_at' => '2026-12-22',
            'is_current' => true,
        ]);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '6ème A',
            'academic_year' => '2026-2027',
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
            'weekly_hours' => 5,
            'status' => 'active',
        ]);

        return [$school, $user, $term, $class, $classSubject];
    }

    public function test_teacher_can_create_assessment_and_save_grades_out_of_twenty(): void
    {
        [$school, , $term, $class, $classSubject] = $this->createSchoolContext('Rosey Abantara', 'rosey-abantara');

        $teacher = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($teacher->id, ['role' => SchoolRole::TEACHER, 'is_active' => true]);

        $student1 = Student::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Aïssata',
            'last_name' => 'Diallo',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $student2 = Student::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'student_number' => 'ELV-00002',
            'first_name' => 'Moussa',
            'last_name' => 'Cissé',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $student3 = Student::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'student_number' => 'ELV-00003',
            'first_name' => 'Kadia',
            'last_name' => 'Traoré',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $this->actingAs($teacher);

        $this->post(route('school.assessments.store', $school->slug), [
            'academic_term_id' => $term->id,
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'title' => 'Devoir n°1',
            'type' => 'homework',
            'assessment_date' => '2026-11-15',
            'max_score' => 20,
            'weight' => 1,
        ])->assertRedirect();

        $assessment = Assessment::where('school_id', $school->id)->firstOrFail();

        // Note > 20 rejetée
        $this->post(route('school.assessments.grades.save', [$school->slug, $assessment->id]), [
            'scores' => [
                $student1->id => ['score' => 21],
            ],
        ])->assertSessionHasErrors('scores.' . $student1->id . '.score');

        // Saisie valide : 16.5/20, 0/20, et absent
        $this->post(route('school.assessments.grades.save', [$school->slug, $assessment->id]), [
            'scores' => [
                $student1->id => ['score' => 16.5, 'appreciation' => 'Très bien'],
                $student2->id => ['score' => 0, 'appreciation' => 'À reprendre'],
                $student3->id => ['is_absent' => '1', 'score' => 12, 'appreciation' => 'Absent excusé'],
            ],
        ])->assertRedirect(route('school.assessments.grades', [$school->slug, $assessment->id]));

        $this->assertDatabaseHas('grades', [
            'assessment_id' => $assessment->id,
            'student_id' => $student1->id,
            'score' => 16.50,
            'is_absent' => 0,
        ]);

        $this->assertDatabaseHas('grades', [
            'assessment_id' => $assessment->id,
            'student_id' => $student2->id,
            'score' => 0.00,
            'is_absent' => 0,
        ]);

        // Un élève absent doit avoir score = null même si une valeur traînait dans le formulaire
        $this->assertDatabaseHas('grades', [
            'assessment_id' => $assessment->id,
            'student_id' => $student3->id,
            'score' => null,
            'is_absent' => 1,
        ]);

        $this->get(route('school.assessments.grades', [$school->slug, $assessment->id]))
            ->assertOk()
            ->assertSee('8,25 / 20');
    }

    public function test_non_grade_roles_are_forbidden_and_term_with_assessments_cannot_be_deleted(): void
    {
        [$school, $admin, $term, $class, $classSubject] = $this->createSchoolContext('Rosey Abantara', 'rosey-abantara');

        foreach ([SchoolRole::ACCOUNTANT, SchoolRole::SUPERVISOR, SchoolRole::PARENT, SchoolRole::STUDENT] as $role) {
            $user = User::factory()->create(['platform_role' => 'school_user']);
            $school->users()->attach($user->id, ['role' => $role, 'is_active' => true]);

            $this->actingAs($user)
                ->get(route('school.assessments.index', $school->slug))
                ->assertForbidden();
        }

        Assessment::create([
            'school_id' => $school->id,
            'academic_term_id' => $term->id,
            'class_id' => $class->id,
            'class_subject_id' => $classSubject->id,
            'title' => 'Composition 1',
            'type' => 'exam',
            'assessment_date' => '2026-12-10',
            'max_score' => 20,
            'weight' => 2,
        ]);

        $this->actingAs($admin)
            ->delete(route('school.academic-terms.destroy', [$school->slug, $term->id]))
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('academic_terms', ['id' => $term->id]);
    }

    public function test_assessments_and_grades_enforce_multi_tenant_isolation(): void
    {
        [$schoolA, $adminA, $termA, $classA, $classSubjectA] = $this->createSchoolContext('Ecole A', 'ecole-a');
        [$schoolB, , $termB, $classB, $classSubjectB] = $this->createSchoolContext('Ecole B', 'ecole-b');

        $studentB = Student::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Bakary',
            'last_name' => 'Sidibé',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $assessmentB = Assessment::create([
            'school_id' => $schoolB->id,
            'academic_term_id' => $termB->id,
            'class_id' => $classB->id,
            'class_subject_id' => $classSubjectB->id,
            'title' => 'Devoir B',
            'type' => 'homework',
            'assessment_date' => '2026-11-20',
            'max_score' => 20,
            'weight' => 1,
        ]);

        $assessmentA = Assessment::create([
            'school_id' => $schoolA->id,
            'academic_term_id' => $termA->id,
            'class_id' => $classA->id,
            'class_subject_id' => $classSubjectA->id,
            'title' => 'Devoir A',
            'type' => 'homework',
            'assessment_date' => '2026-11-20',
            'max_score' => 20,
            'weight' => 1,
        ]);

        $this->actingAs($adminA);

        $this->get(route('school.assessments.grades', [$schoolA->slug, $assessmentB->id]))->assertNotFound();
        $this->delete(route('school.assessments.destroy', [$schoolA->slug, $assessmentB->id]))->assertNotFound();

        // Injection d'un élève de l'école B dans une évaluation de l'école A -> rejetée
        $this->post(route('school.assessments.grades.save', [$schoolA->slug, $assessmentA->id]), [
            'scores' => [
                $studentB->id => ['score' => 18],
            ],
        ])->assertSessionHasErrors('scores');

        $this->assertSame(0, Grade::where('student_id', $studentB->id)->count());
    }
}
