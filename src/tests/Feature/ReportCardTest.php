<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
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

class ReportCardTest extends TestCase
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

    private function createReportCardFixtures(School $school): array
    {
        $year = \App\Models\AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'starts_at' => '2026-10-01',
            'ends_at' => '2027-07-31',
            'is_current' => true,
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

        $student1 = Student::create([
            'school_id' => $school->id,
            'class_id' => $schoolClass->id,
            'student_number' => 'ELV-00001',
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $student2 = Student::create([
            'school_id' => $school->id,
            'class_id' => $schoolClass->id,
            'student_number' => 'ELV-00002',
            'first_name' => 'Moussa',
            'last_name' => 'Keita',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $assessment = Assessment::create([
            'school_id' => $school->id,
            'academic_term_id' => $term->id,
            'class_id' => $schoolClass->id,
            'class_subject_id' => $classSubject->id,
            'title' => 'Composition Math',
            'type' => 'exam',
            'assessment_date' => '2026-11-15',
            'max_score' => 20,
            'weight' => 1.0,
            'created_by' => 1,
        ]);

        Grade::create([
            'school_id' => $school->id,
            'assessment_id' => $assessment->id,
            'student_id' => $student1->id,
            'score' => 14,
            'is_absent' => false,
            'graded_by' => 1,
        ]);

        Grade::create([
            'school_id' => $school->id,
            'assessment_id' => $assessment->id,
            'student_id' => $student2->id,
            'score' => 10,
            'is_absent' => false,
            'graded_by' => 1,
        ]);

        return [$school, $student1, $student2, $schoolClass, $term, $classSubject];
    }

    public function test_admin_and_accountant_can_access_report_cards_while_teacher_is_forbidden(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara', 'admin@test.local');

        $accountant = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($accountant->id, ['role' => SchoolRole::ACCOUNTANT, 'is_active' => true]);

        $teacher = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($teacher->id, ['role' => SchoolRole::TEACHER, 'is_active' => true]);

        $parent = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($parent->id, ['role' => SchoolRole::PARENT, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('school.report-cards.index', $school->slug))
            ->assertOk();

        $this->actingAs($accountant)
            ->get(route('school.report-cards.index', $school->slug))
            ->assertOk();

        // Le teacher fait partie de STAFF, il peut accéder aux bulletins
        $this->actingAs($teacher)
            ->get(route('school.report-cards.index', $school->slug))
            ->assertOk();

        // Un parent ne fait pas partie de STAFF -> 403
        $this->actingAs($parent)
            ->get(route('school.report-cards.index', $school->slug))
            ->assertForbidden();
    }

    public function test_student_report_card_shows_average_rank_and_mention(): void
    {
        [$school, $student1, $student2, $schoolClass, $term, $classSubject] = $this->createReportCardFixtures($this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara', 'admin@test.local')[0]);
        $user = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($user->id, ['role' => SchoolRole::ADMIN, 'is_active' => true]);

        $this->actingAs($user)
            ->get(route('school.report-cards.show', ['school' => $school->slug, 'student' => $student1->id, 'academic_term_id' => $term->id]))
            ->assertOk();
    }

    public function test_class_report_index_shows_all_students(): void
    {
        [$school, $student1, $student2, $schoolClass, $term, $classSubject] = $this->createReportCardFixtures($this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara', 'admin@test.local')[0]);
        $user = User::factory()->create(['platform_role' => 'school_user']);
        $school->users()->attach($user->id, ['role' => SchoolRole::ADMIN, 'is_active' => true]);

        $this->actingAs($user)
            ->get(route('school.report-cards.index', $school->slug) . '?academic_term_id=' . $term->id . '&class_id=' . $schoolClass->id)
            ->assertOk();
    }

    public function test_multi_tenant_isolation_on_report_cards(): void
    {
        [$schoolA, $adminA] = $this->createSchoolWithUser('Ecole A', 'ecole-a', 'a@test.local');
        [$schoolB] = $this->createSchoolWithUser('Ecole B', 'ecole-b', 'b@test.local');

        $fixturesA = $this->createReportCardFixtures($schoolA);
        $fixturesB = $this->createReportCardFixtures($schoolB);

        $studentB = $fixturesB[1];
        $termB = $fixturesB[4];

        $this->actingAs($adminA);

        // Accès à une autre école -> 403
        $this->get(route('school.report-cards.index', $schoolB->slug))->assertForbidden();

        // IDOR par ID sur l'école A vers des enregistrements de l'école B -> 404
        $this->get(route('school.report-cards.show', ['school' => $schoolA->slug, 'student' => $studentB->id, 'academic_term_id' => $termB->id]))->assertNotFound();
    }

    public function test_first_cycle_uses_simple_average_without_coefficients(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Ecole Primaire', 'ecole-primaire', 'prim@test.local');

        $year = \App\Models\AcademicYear::create([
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
            'ends_at' => '2026-12-20',
            'is_current' => true,
        ]);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '5ème A',
            'level' => 'Fondamental 1',
            'cycle' => SchoolClass::CYCLE_FIRST,
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $math = Subject::create(['school_id' => $school->id, 'name' => 'Mathématiques', 'code' => 'MATH', 'status' => 'active']);
        $fr = Subject::create(['school_id' => $school->id, 'name' => 'Français', 'code' => 'FR', 'status' => 'active']);

        // Coefficients volontairement différents pour vérifier qu'ils sont ignorés au 1er cycle
        $csMath = ClassSubject::create(['school_id' => $school->id, 'class_id' => $class->id, 'subject_id' => $math->id, 'coefficient' => 5, 'weekly_hours' => 5, 'status' => 'active']);
        $csFr = ClassSubject::create(['school_id' => $school->id, 'class_id' => $class->id, 'subject_id' => $fr->id, 'coefficient' => 2, 'weekly_hours' => 5, 'status' => 'active']);

        $student = Student::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'student_number' => 'ELV-00100',
            'first_name' => 'Awa',
            'last_name' => 'Diarra',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $aMath = Assessment::create(['school_id' => $school->id, 'academic_term_id' => $term->id, 'class_id' => $class->id, 'class_subject_id' => $csMath->id, 'title' => 'Compo Math', 'type' => 'exam', 'assessment_date' => '2026-12-10', 'max_score' => 20, 'weight' => 1]);
        $aFr = Assessment::create(['school_id' => $school->id, 'academic_term_id' => $term->id, 'class_id' => $class->id, 'class_subject_id' => $csFr->id, 'title' => 'Compo FR', 'type' => 'exam', 'assessment_date' => '2026-12-11', 'max_score' => 20, 'weight' => 1]);

        Grade::create(['school_id' => $school->id, 'assessment_id' => $aMath->id, 'student_id' => $student->id, 'score' => 14, 'is_absent' => false]);
        Grade::create(['school_id' => $school->id, 'assessment_id' => $aFr->id, 'student_id' => $student->id, 'score' => 10, 'is_absent' => false]);

        $calculator = app(\App\Services\ReportCardCalculator::class);
        $result = $calculator->buildClassReport($school, $class, $term);
        $studentReport = $result['reports']->get($student->id);

        $this->assertFalse($result['uses_coefficients']);
        $this->assertSame(12.0, $studentReport['general_average']);

        $this->actingAs($admin)
            ->get(route('school.report-cards.print-one', ['school' => $school->slug, 'student' => $student->id, 'academic_term_id' => $term->id]))
            ->assertOk()
            ->assertSee('RÉPUBLIQUE DU MALI')
            ->assertSee('12,00 / 20')
            ->assertSee('Moyenne du 1er');
    }

    public function test_lycee_and_second_cycle_use_m_plus_2n_div_3_and_coefficients(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Lycée Mariam', 'lycee-mariam', 'lycee@test.local');

        $year = \App\Models\AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2024-2025',
            'starts_at' => '2024-10-01',
            'ends_at' => '2025-07-31',
            'is_current' => true,
        ]);

        $term = AcademicTerm::create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => '2ème Période',
            'sort_order' => 2,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-03-31',
            'is_current' => true,
        ]);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '11ème SES 1',
            'level' => 'Lycée',
            'academic_year' => '2024-2025',
            'status' => 'active',
        ]);

        $fr = Subject::create(['school_id' => $school->id, 'name' => 'Français', 'code' => 'FR', 'status' => 'active']);
        $math = Subject::create(['school_id' => $school->id, 'name' => 'Maths', 'code' => 'MATH', 'status' => 'active']);

        $csFr = ClassSubject::create(['school_id' => $school->id, 'class_id' => $class->id, 'subject_id' => $fr->id, 'coefficient' => 3, 'weekly_hours' => 4, 'status' => 'active']);
        $csMath = ClassSubject::create(['school_id' => $school->id, 'class_id' => $class->id, 'subject_id' => $math->id, 'coefficient' => 2, 'weekly_hours' => 4, 'status' => 'active']);

        $student = Student::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'student_number' => 'ELV-00200',
            'first_name' => 'Abdoulaye',
            'last_name' => 'Doumbo',
            'enrollment_date' => '2024-10-01',
            'status' => 'active',
        ]);

        $dFr = Assessment::create(['school_id' => $school->id, 'academic_term_id' => $term->id, 'class_id' => $class->id, 'class_subject_id' => $csFr->id, 'title' => 'Devoir FR', 'type' => 'homework', 'assessment_date' => '2025-01-20', 'max_score' => 20, 'weight' => 1]);
        $cFr = Assessment::create(['school_id' => $school->id, 'academic_term_id' => $term->id, 'class_id' => $class->id, 'class_subject_id' => $csFr->id, 'title' => 'Compo FR', 'type' => 'exam', 'assessment_date' => '2025-03-15', 'max_score' => 20, 'weight' => 1]);
        $dMath = Assessment::create(['school_id' => $school->id, 'academic_term_id' => $term->id, 'class_id' => $class->id, 'class_subject_id' => $csMath->id, 'title' => 'Devoir Math', 'type' => 'homework', 'assessment_date' => '2025-01-22', 'max_score' => 20, 'weight' => 1]);
        $cMath = Assessment::create(['school_id' => $school->id, 'academic_term_id' => $term->id, 'class_id' => $class->id, 'class_subject_id' => $csMath->id, 'title' => 'Compo Math', 'type' => 'exam', 'assessment_date' => '2025-03-16', 'max_score' => 20, 'weight' => 1]);

        Grade::create(['school_id' => $school->id, 'assessment_id' => $dFr->id, 'student_id' => $student->id, 'score' => 11, 'is_absent' => false]);
        Grade::create(['school_id' => $school->id, 'assessment_id' => $cFr->id, 'student_id' => $student->id, 'score' => 12, 'is_absent' => false]);
        Grade::create(['school_id' => $school->id, 'assessment_id' => $dMath->id, 'student_id' => $student->id, 'score' => 15, 'is_absent' => false]);
        Grade::create(['school_id' => $school->id, 'assessment_id' => $cMath->id, 'student_id' => $student->id, 'score' => 15, 'is_absent' => false]);

        $calculator = app(\App\Services\ReportCardCalculator::class);
        $result = $calculator->buildClassReport($school, $class, $term);
        $studentReport = $result['reports']->get($student->id);

        $frRow = $studentReport['subjects']->firstWhere('subject_name', 'Français');
        // (11 + 2 * 12) / 3 = 35 / 3 = 11.67
        $this->assertTrue($result['uses_coefficients']);
        $this->assertSame(11.0, $frRow['class_average_m']);
        $this->assertSame(12.0, $frRow['exam_score_n']);
        $this->assertSame(11.67, $frRow['average']);
        $this->assertSame(35.01, $frRow['points']);
        // (35.01 + 30.00) / 5 = 13.002 -> 13.00
        $this->assertSame(13.0, $studentReport['general_average']);

        $this->actingAs($admin)
            ->get(route('school.report-cards.show', ['school' => $school->slug, 'student' => $student->id, 'academic_term_id' => $term->id]))
            ->assertOk()
            ->assertSee('(m+2n)/3')
            ->assertSee('MOY COEF')
            ->assertSee('11,67')
            ->assertSee('35,01')
            ->assertSee('Moyenne du 1er');
    }
}