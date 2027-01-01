<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Support\SchoolRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createSchoolUserWithRole(School $school, string $role): User
    {
        $user = User::factory()->create([
            'platform_role' => 'school_user',
        ]);

        $school->users()->attach($user->id, [
            'role' => $role,
            'is_active' => true,
        ]);

        return $user;
    }

    public function test_management_roles_can_access_admin_modules(): void
    {
        $school = School::create([
            'name' => 'Rosey Abantara',
            'slug' => 'rosey-abantara',
            'status' => 'active',
        ]);

        foreach ([SchoolRole::ADMIN, SchoolRole::DIRECTOR] as $role) {
            $user = $this->createSchoolUserWithRole($school, $role);

            $this->actingAs($user)
                ->get(route('school.dashboard', $school->slug))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('school.classes.index', $school->slug))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('school.students.index', $school->slug))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('school.employees.index', $school->slug))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('school.subjects.index', $school->slug))
                ->assertOk();
        }
    }

    public function test_teacher_can_view_home_and_dashboard_but_cannot_access_management_routes(): void
    {
        $school = School::create([
            'name' => 'Rosey Abantara',
            'slug' => 'rosey-abantara',
            'status' => 'active',
        ]);

        $teacher = $this->createSchoolUserWithRole($school, SchoolRole::TEACHER);

        $this->actingAs($teacher)
            ->get(route('school.home', $school->slug))
            ->assertOk();

        $this->actingAs($teacher)
            ->get(route('school.dashboard', $school->slug))
            ->assertOk();

        $this->actingAs($teacher)
            ->get(route('school.students.index', $school->slug))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post(route('school.classes.store', $school->slug), [
                'name' => 'Pirate',
                'academic_year' => '2026-2027',
                'status' => 'active',
            ])
            ->assertForbidden();
    }

    public function test_student_and_parent_can_access_home_but_not_staff_dashboard_or_management(): void
    {
        $school = School::create([
            'name' => 'Rosey Abantara',
            'slug' => 'rosey-abantara',
            'status' => 'active',
        ]);

        foreach ([SchoolRole::STUDENT, SchoolRole::PARENT] as $role) {
            $user = $this->createSchoolUserWithRole($school, $role);

            $this->actingAs($user)
                ->get(route('school.home', $school->slug))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('school.dashboard', $school->slug))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('school.classes.index', $school->slug))
                ->assertForbidden();
        }
    }
}
