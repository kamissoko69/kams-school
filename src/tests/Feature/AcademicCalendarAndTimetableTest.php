<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Employee;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\SubjectTeacherAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicCalendarAndTimetableTest extends TestCase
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

    public function test_academic_year_and_terms_lifecycle_and_validation(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara');
        $this->actingAs($admin);

        // Création première année -> activée automatiquement
        $this->post(route('school.academic-years.store', $school->slug), [
            'name' => '2026-2027',
            'starts_at' => '2026-10-01',
            'ends_at' => '2027-07-31',
            'is_current' => '0',
        ])->assertRedirect(route('school.academic-years.index', $school->slug));

        $year1 = AcademicYear::where('school_id', $school->id)->where('name', '2026-2027')->firstOrFail();
        $this->assertTrue($year1->is_current);

        // Création deuxième année activée -> désactive la première
        $this->post(route('school.academic-years.store', $school->slug), [
            'name' => '2027-2028',
            'starts_at' => '2027-10-01',
            'ends_at' => '2028-07-31',
            'is_current' => '1',
        ])->assertRedirect();

        $year1->refresh();
        $year2 = AcademicYear::where('school_id', $school->id)->where('name', '2027-2028')->firstOrFail();
        $this->assertFalse($year1->is_current);
        $this->assertTrue($year2->is_current);

        // Période hors bornes de l'année -> rejetée
        $this->post(route('school.academic-terms.store', [$school->slug, $year2->id]), [
            'name' => '1er Trimestre',
            'sort_order' => 1,
            'starts_at' => '2027-09-01',
            'ends_at' => '2027-12-20',
        ])->assertSessionHasErrors('starts_at');

        // Période valide
        $this->post(route('school.academic-terms.store', [$school->slug, $year2->id]), [
            'name' => '1er Trimestre',
            'sort_order' => 1,
            'starts_at' => '2027-10-01',
            'ends_at' => '2027-12-22',
            'is_current' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('academic_terms', [
            'school_id' => $school->id,
            'academic_year_id' => $year2->id,
            'name' => '1er Trimestre',
            'is_current' => 1,
        ]);

        // Suppression de l'année active refusée
        $this->delete(route('school.academic-years.destroy', [$school->slug, $year2->id]))
            ->assertSessionHasErrors();

        // Suppression de l'année inactive sans périodes autorisée
        $this->delete(route('school.academic-years.destroy', [$school->slug, $year1->id]))
            ->assertRedirect();
        $this->assertDatabaseMissing('academic_years', ['id' => $year1->id]);
    }

    public function test_timetable_prevents_class_teacher_and_room_conflicts_and_allows_adjacent_slots(): void
    {
        [$school, $admin] = $this->createSchoolWithUser('Rosey Abantara', 'rosey-abantara');
        $this->actingAs($admin);

        $classA = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '6ème A',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $classB = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '6ème B',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $teacher1 = Employee::create([
            'school_id' => $school->id,
            'employee_number' => 'EMP-00001',
            'first_name' => 'Amadou',
            'last_name' => 'Diarra',
            'employee_type' => 'teacher',
            'position' => 'Professeur',
            'status' => 'active',
        ]);

        $teacher2 = Employee::create([
            'school_id' => $school->id,
            'employee_number' => 'EMP-00002',
            'first_name' => 'Kadiatou',
            'last_name' => 'Touré',
            'employee_type' => 'teacher',
            'position' => 'Professeure',
            'status' => 'active',
        ]);

        $math = Subject::create([
            'school_id' => $school->id,
            'name' => 'Mathématiques',
            'status' => 'active',
        ]);

        $french = Subject::create([
            'school_id' => $school->id,
            'name' => 'Français',
            'status' => 'active',
        ]);

        $csMathA = ClassSubject::create([
            'school_id' => $school->id,
            'class_id' => $classA->id,
            'subject_id' => $math->id,
            'coefficient' => 4,
            'weekly_hours' => 4,
            'status' => 'active',
        ]);

        SubjectTeacherAssignment::create([
            'school_id' => $school->id,
            'class_subject_id' => $csMathA->id,
            'employee_id' => $teacher1->id,
        ]);

        $csFrenchA = ClassSubject::create([
            'school_id' => $school->id,
            'class_id' => $classA->id,
            'subject_id' => $french->id,
            'coefficient' => 3,
            'weekly_hours' => 4,
            'status' => 'active',
        ]);

        $csMathB = ClassSubject::create([
            'school_id' => $school->id,
            'class_id' => $classB->id,
            'subject_id' => $math->id,
            'coefficient' => 4,
            'weekly_hours' => 4,
            'status' => 'active',
        ]);

        // 1. Créneau initial : Lundi 08:00 - 10:00 en 6ème A (prof auto-assigné = teacher1)
        $this->post(route('school.timetable.store', $school->slug), [
            'class_id' => $classA->id,
            'class_subject_id' => $csMathA->id,
            'day_of_week' => 1,
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'room' => 'Salle 4',
        ])->assertRedirect();

        $entry = TimetableEntry::where('school_id', $school->id)->firstOrFail();
        $this->assertSame($teacher1->id, $entry->employee_id);

        // 2. Conflit de classe (09:00 - 11:00 en 6ème A le lundi)
        $this->post(route('school.timetable.store', $school->slug), [
            'class_id' => $classA->id,
            'class_subject_id' => $csFrenchA->id,
            'employee_id' => $teacher2->id,
            'day_of_week' => 1,
            'starts_at' => '09:00',
            'ends_at' => '11:00',
            'room' => 'Salle 5',
        ])->assertSessionHasErrors();

        // 3. Conflit d'enseignant (teacher1 en 6ème B à 08:30 - 09:30 le lundi)
        $this->post(route('school.timetable.store', $school->slug), [
            'class_id' => $classB->id,
            'class_subject_id' => $csMathB->id,
            'employee_id' => $teacher1->id,
            'day_of_week' => 1,
            'starts_at' => '08:30',
            'ends_at' => '09:30',
            'room' => 'Salle 8',
        ])->assertSessionHasErrors();

        // 4. Conflit de salle insensible à la casse (" salle 4 " en 6ème B à 08:00 - 09:00)
        $this->post(route('school.timetable.store', $school->slug), [
            'class_id' => $classB->id,
            'class_subject_id' => $csMathB->id,
            'employee_id' => $teacher2->id,
            'day_of_week' => 1,
            'starts_at' => '08:00',
            'ends_at' => '09:00',
            'room' => ' salle 4 ',
        ])->assertSessionHasErrors();

        // 5. Créneau adjacent exact (10:00 - 12:00 en 6ème A) -> autorisé !
        $this->post(route('school.timetable.store', $school->slug), [
            'class_id' => $classA->id,
            'class_subject_id' => $csFrenchA->id,
            'employee_id' => $teacher2->id,
            'day_of_week' => 1,
            'starts_at' => '10:00',
            'ends_at' => '12:00',
            'room' => 'Salle 4',
        ])->assertSessionHasNoErrors();

        // 6. Modification du premier créneau (vérifie qu'il ne bloque pas sur lui-même)
        $this->put(route('school.timetable.update', [$school->slug, $entry->id]), [
            'class_subject_id' => $csMathA->id,
            'employee_id' => $teacher1->id,
            'day_of_week' => 1,
            'starts_at' => '08:00',
            'ends_at' => '09:45',
            'room' => 'Salle 4',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, TimetableEntry::where('school_id', $school->id)->count());
    }

    public function test_teacher_can_read_timetable_but_cannot_mutate_or_access_other_school_timetable(): void
    {
        [$schoolA, $adminA] = $this->createSchoolWithUser('Ecole A', 'ecole-a', SchoolRole::ADMIN);
        [$schoolB] = $this->createSchoolWithUser('Ecole B', 'ecole-b', SchoolRole::ADMIN);

        $teacherA = User::factory()->create(['platform_role' => 'school_user']);
        $schoolA->users()->attach($teacherA->id, ['role' => SchoolRole::TEACHER, 'is_active' => true]);

        // Enseignant peut consulter l'emploi du temps de son école
        $this->actingAs($teacherA)
            ->get(route('school.timetable.index', $schoolA->slug))
            ->assertOk();

        // Enseignant bloqué sur la création / années scolaires
        $this->actingAs($teacherA)
            ->post(route('school.timetable.store', $schoolA->slug), [])
            ->assertForbidden();

        $this->actingAs($teacherA)
            ->get(route('school.academic-years.index', $schoolA->slug))
            ->assertForbidden();

        // Isolation multi-tenant sur AcademicYear, AcademicTerm et TimetableEntry
        $yearB = AcademicYear::create([
            'school_id' => $schoolB->id,
            'name' => '2026-2027',
            'starts_at' => '2026-10-01',
            'ends_at' => '2027-07-31',
            'is_current' => false,
        ]);

        $termB = AcademicTerm::create([
            'school_id' => $schoolB->id,
            'academic_year_id' => $yearB->id,
            'name' => 'T1',
            'sort_order' => 1,
            'starts_at' => '2026-10-01',
            'ends_at' => '2026-12-20',
        ]);

        $classB = SchoolClass::create([
            'school_id' => $schoolB->id,
            'name' => 'Terminale B',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $subjectB = Subject::create([
            'school_id' => $schoolB->id,
            'name' => 'Histoire',
            'status' => 'active',
        ]);

        $csB = ClassSubject::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB->id,
            'subject_id' => $subjectB->id,
            'coefficient' => 2,
            'weekly_hours' => 2,
            'status' => 'active',
        ]);

        $entryB = TimetableEntry::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB->id,
            'class_subject_id' => $csB->id,
            'day_of_week' => 2,
            'starts_at' => '08:00:00',
            'ends_at' => '10:00:00',
        ]);

        $this->actingAs($adminA);

        $this->delete(route('school.academic-years.destroy', [$schoolA->slug, $yearB->id]))->assertNotFound();
        $this->delete(route('school.academic-terms.destroy', [$schoolA->slug, $termB->id]))->assertNotFound();
        $this->get(route('school.timetable.edit', [$schoolA->slug, $entryB->id]))->assertNotFound();
        $this->delete(route('school.timetable.destroy', [$schoolA->slug, $entryB->id]))->assertNotFound();
    }
}
