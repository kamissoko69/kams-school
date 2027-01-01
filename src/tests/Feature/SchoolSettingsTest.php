<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createSchoolWithUser(string $role = SchoolRole::ADMIN, string $slug = 'ecole-test', string $email = 'user@example.com'): array
    {
        $school = School::create([
            'name' => 'Ecole Test',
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

    public function test_management_roles_can_access_settings_page(): void
    {
        [$school, $admin] = $this->createSchoolWithUser(SchoolRole::ADMIN, 'ecole-admin', 'admin@example.com');
        $director = User::factory()->create(['email' => 'director@example.com', 'platform_role' => 'school_user']);
        $school->users()->attach($director->id, ['role' => SchoolRole::DIRECTOR, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('school.settings.index', $school->slug))
            ->assertOk()
            ->assertSee("Paramètres de l'établissement", false);

        $this->actingAs($director)
            ->get(route('school.settings.index', $school->slug))
            ->assertOk();
    }

    public function test_non_management_roles_cannot_access_settings_page(): void
    {
        [$school] = $this->createSchoolWithUser(SchoolRole::ADMIN);

        foreach ([SchoolRole::TEACHER, SchoolRole::ACCOUNTANT, SchoolRole::SUPERVISOR, SchoolRole::PARENT, SchoolRole::STUDENT] as $role) {
            $user = User::factory()->create([
                'email' => $role . '@example.com',
                'platform_role' => 'school_user',
            ]);
            $school->users()->attach($user->id, ['role' => $role, 'is_active' => true]);

            $this->actingAs($user)
                ->get(route('school.settings.index', $school->slug))
                ->assertForbidden();
        }
    }

    public function test_default_settings_are_initialized_and_updatable(): void
    {
        [$school, $admin] = $this->createSchoolWithUser(SchoolRole::ADMIN);

        $this->assertFalse($school->schoolSettings()->exists());

        $this->actingAs($admin)
            ->get(route('school.settings.index', $school->slug))
            ->assertOk();

        $this->assertTrue($school->fresh()->schoolSettings()->exists());
        $this->assertNotNull($school->schoolSettings()->where('key', 'school_short_name')->first());
        $this->assertNotNull($school->schoolSettings()->where('key', 'secondary_color')->first());
        $this->assertNotNull($school->schoolSettings()->where('key', 'report_show_rank')->first());
        $this->assertNotNull($school->schoolSettings()->where('key', 'regional_currency')->first());

        $this->actingAs($admin)
            ->put(route('school.settings.update', $school->slug), [
                'settings' => [
                    ['key' => 'school_slogan', 'value' => 'Excellence et rigueur', 'type' => 'string'],
                    ['key' => 'secondary_color', 'value' => '#1D4ED8', 'type' => 'color'],
                    ['key' => 'report_show_rank', 'value' => '0', 'type' => 'boolean'],
                ],
            ])
            ->assertRedirect(route('school.settings.index', $school->slug));

        $this->assertSame('Excellence et rigueur', $school->schoolSettings()->where('key', 'school_slogan')->value('value'));
        $this->assertSame('#1d4ed8', $school->schoolSettings()->where('key', 'secondary_color')->value('value'));
        $this->assertSame('0', $school->schoolSettings()->where('key', 'report_show_rank')->value('value'));
    }

    public function test_invalid_color_and_cross_tenant_keys_are_rejected(): void
    {
        [$schoolA, $adminA] = $this->createSchoolWithUser(SchoolRole::ADMIN, 'ecole-a', 'a@example.com');
        $schoolB = School::create(['name' => 'Ecole B', 'slug' => 'ecole-b', 'status' => 'active']);

        $settingB = $schoolB->schoolSettings()->create([
            'key' => 'cross_tenant_secret',
            'label' => 'Clé privée',
            'group' => 'general',
            'type' => 'string',
            'sort_order' => 999,
            'value' => 'Valeur B',
        ]);

        $this->actingAs($adminA)
            ->get(route('school.settings.index', $schoolA->slug))
            ->assertOk();

        $this->actingAs($adminA)
            ->put(route('school.settings.update', $schoolA->slug), [
                'settings' => [
                    ['key' => 'secondary_color', 'value' => 'not-a-color', 'type' => 'color'],
                ],
            ])
            ->assertSessionHasErrors('settings.0.value');

        $this->actingAs($adminA)
            ->put(route('school.settings.update', $schoolA->slug), [
                'settings' => [
                    ['key' => $settingB->key, 'value' => 'Piratage', 'type' => 'string'],
                ],
            ])
            ->assertSessionHasErrors('settings');

        $this->assertSame('Valeur B', $settingB->fresh()->value);

        $this->actingAs($adminA)
            ->get(route('school.settings.index', $schoolB->slug))
            ->assertForbidden();
    }

    public function test_print_one_report_card_works_and_handles_missing_class_or_term(): void
    {
        [$school, $admin] = $this->createSchoolWithUser(SchoolRole::ADMIN, 'ecole-print', 'print@example.com');

        $studentWithoutClass = Student::create([
            'school_id' => $school->id,
            'class_id' => null,
            'student_number' => 'ELV-00010',
            'first_name' => 'Moussa',
            'last_name' => 'Keita',
            'enrollment_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('school.report-cards.print-one', [$school->slug, $studentWithoutClass->id]))
            ->assertRedirect(route('school.report-cards.index', $school->slug));

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'name' => '5ème A',
            'academic_year' => '2026-2027',
            'status' => 'active',
        ]);
        $studentWithoutClass->update(['class_id' => $class->id]);

        $this->actingAs($admin)
            ->get(route('school.report-cards.print-one', [$school->slug, $studentWithoutClass->id]))
            ->assertRedirect(route('school.academic-years.index', $school->slug));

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

        $this->actingAs($admin)
            ->get(route('school.report-cards.print-one', [
                'school' => $school->slug,
                'student' => $studentWithoutClass->id,
                'academic_term_id' => $term->id,
            ]))
            ->assertOk()
            ->assertSee('Moussa Keita');
    }
}
