<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SchoolModulesCrudTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveSchoolWithAdmin(): array
    {
        $school = School::create([
            'name' => 'Rosey Abantara',
            'slug' => 'rosey-abantara',
            'status' => 'active',
        ]);

        $admin = User::factory()->create([
            'platform_role' => 'school_user',
        ]);

        $school->users()->attach($admin->id, [
            'role' => SchoolRole::ADMIN,
            'is_active' => true,
        ]);

        return [$school, $admin];
    }

    public function test_platform_admin_can_create_school_and_school_admin_and_login(): void
    {
        $platformAdmin = User::factory()->create([
            'platform_role' => 'platform_admin',
        ]);

        $this->actingAs($platformAdmin)
            ->post(route('admin.schools.store'), [
                'name' => 'Lycée Bamako',
                'email' => 'contact@lyceebamako.ml',
                'country' => 'Mali',
                'primary_color' => '#2563eb',
                'status' => 'active',
                'plan' => 'standard',
                'subscription_status' => 'active',
                'amount' => 50000,
                'billing_cycle' => 'monthly',
            ])
            ->assertRedirect(route('admin.schools.index'));

        $school = School::where('slug', 'lycee-bamako')->firstOrFail();

        $this->actingAs($platformAdmin)
            ->post(route('admin.schools.admin.store', $school), [
                'name' => 'Directeur Bamako',
                'email' => 'directeur@lyceebamako.ml',
                'password' => 'MotDePasseTresLong123!',
                'password_confirmation' => 'MotDePasseTresLong123!',
            ])
            ->assertRedirect(route('admin.schools.show', $school));

        auth()->logout();

        $this->post(route('school.login.store', $school->slug), [
            'email' => 'directeur@lyceebamako.ml',
            'password' => 'MotDePasseTresLong123!',
        ])->assertRedirect(route('school.home', $school->slug));
    }

    public function test_classes_students_and_employees_crud_and_matricule_generation(): void
    {
        [$school, $admin] = $this->createActiveSchoolWithAdmin();
        $this->actingAs($admin);

        // 1. Classe
        $this->post(route('school.classes.store', $school->slug), [
            'name' => '7ème A',
            'level' => 'Second cycle',
            'academic_year' => '2026-2027',
            'capacity' => 45,
            'status' => 'active',
        ])->assertRedirect();

        $class = SchoolClass::where('school_id', $school->id)->firstOrFail();

        // 2. Élève + tuteur + matricule auto
        $this->post(route('school.students.store', $school->slug), [
            'first_name' => 'Fatoumata',
            'last_name' => 'Coulibaly',
            'gender' => 'Féminin',
            'class_id' => $class->id,
            'enrollment_date' => '2026-10-01',
            'guardian_name' => 'Sékou Coulibaly',
            'guardian_phone' => '76000001',
        ])->assertRedirect(route('school.students.index', $school->slug));

        $student = Student::where('school_id', $school->id)->firstOrFail();
        $this->assertSame('ELV-00001', $student->student_number);
        $this->assertDatabaseHas('student_guardians', [
            'school_id' => $school->id,
            'student_id' => $student->id,
            'full_name' => 'Sékou Coulibaly',
        ]);

        // Impossible de supprimer une classe contenant des élèves
        $this->delete(route('school.classes.destroy', [$school->slug, $class->id]))
            ->assertSessionHasErrors();
        $this->assertDatabaseHas('school_classes', ['id' => $class->id]);

        // 3. Employé + matricule unique même si un employé avec matricule personnalisé existe
        Employee::create([
            'school_id' => $school->id,
            'employee_number' => 'CUSTOM-01',
            'first_name' => 'Ancien',
            'last_name' => 'Agent',
            'employee_type' => 'administrative',
            'position' => 'Secrétaire',
            'status' => 'active',
        ]);

        $this->post(route('school.employees.store', $school->slug), [
            'first_name' => 'Boubacar',
            'last_name' => 'Sidibé',
            'employee_type' => 'teacher',
            'position' => 'Professeur de maths',
        ])->assertRedirect(route('school.employees.index', $school));

        $this->assertDatabaseHas('employees', [
            'school_id' => $school->id,
            'first_name' => 'Boubacar',
            'employee_number' => 'EMP-00002',
        ]);
    }

    public function test_subject_deletion_protects_assignments_and_allows_recreation_when_unused(): void
    {
        [$school, $admin] = $this->createActiveSchoolWithAdmin();
        $this->actingAs($admin);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '8ème A',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $teacher = Employee::create([
            'school_id' => $school->id,
            'employee_number' => 'EMP-00001',
            'first_name' => 'Adama',
            'last_name' => 'Koné',
            'employee_type' => 'teacher',
            'position' => 'Enseignant',
            'status' => 'active',
        ]);

        $this->post(route('school.subjects.store', $school->slug), [
            'name' => 'Physique-Chimie',
            'code' => 'PC',
            'status' => 'active',
        ])->assertRedirect(route('school.subjects.index', $school->slug));

        $subject = Subject::where('school_id', $school->id)->firstOrFail();

        $this->post(route('school.subjects.classes.store', [$school->slug, $subject->id]), [
            'class_id' => $class->id,
            'coefficient' => 3,
            'weekly_hours' => 4,
        ])->assertSessionHasNoErrors();

        $classSubject = $subject->classSubjects()->firstOrFail();

        $this->post(route('school.class-subjects.teachers.store', [$school->slug, $classSubject->id]), [
            'employee_id' => $teacher->id,
        ])->assertSessionHasNoErrors();

        // Suppression bloquée tant que la matière est affectée à une classe
        $this->delete(route('school.subjects.destroy', [$school->slug, $subject->id]))
            ->assertSessionHasErrors();
        $this->assertDatabaseHas('subjects', ['id' => $subject->id, 'deleted_at' => null]);

        // Retrait de l'affectation puis suppression et recréation possible avec le même nom
        $this->delete(route('school.class-subjects.destroy', [$school->slug, $classSubject->id]))
            ->assertSessionHasNoErrors();

        $this->delete(route('school.subjects.destroy', [$school->slug, $subject->id]))
            ->assertRedirect(route('school.subjects.index', $school->slug));

        $this->post(route('school.subjects.store', $school->slug), [
            'name' => 'Physique-Chimie',
            'code' => 'PC',
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('subjects', [
            'school_id' => $school->id,
            'name' => 'Physique-Chimie',
        ]);
    }

    public function test_student_csv_import_preview_and_confirm(): void
    {
        [$school, $admin] = $this->createActiveSchoolWithAdmin();
        $this->actingAs($admin);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '9ème A',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);

        $csv = implode("\n", [
            'matricule,prenom,nom,sexe,date_naissance,lieu_naissance,nationalite,email,telephone,adresse,nom_parent,lien_parente,telephone_parent,email_parent,adresse_parent',
            ',Mariam,Sangaré,Féminin,2012-05-14,Bamako,Malienne,,,,Mamadou Sangaré,Père,76000010,,',
            'ELV-CUSTOM,Seydou,Ballo,Masculin,2012-09-02,Sikasso,Malienne,,,,Awa Ballo,Mère,76000011,,',
        ]);

        $file = UploadedFile::fake()->createWithContent('eleves.csv', $csv);

        $this->post(route('school.students.import.preview', $school->slug), [
            'class_id' => $class->id,
            'file' => $file,
        ])->assertOk();

        $this->post(route('school.students.import.confirm', $school->slug))
            ->assertRedirect(route('school.students.index', $school->slug));

        $this->assertDatabaseHas('students', [
            'school_id' => $school->id,
            'class_id' => $class->id,
            'first_name' => 'Mariam',
            'student_number' => 'ELV-00001',
        ]);

        $this->assertDatabaseHas('students', [
            'school_id' => $school->id,
            'class_id' => $class->id,
            'first_name' => 'Seydou',
            'student_number' => 'ELV-CUSTOM',
        ]);
    }
}
