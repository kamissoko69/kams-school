<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\School;
use App\Models\User;
use App\Support\SchoolRole;

/**
 * Restreint l'accès d'un utilisateur ayant le rôle « teacher » aux classes et matières
 * qui lui sont réellement affectées lorsqu'il est rattaché à un dossier Employee.
 */
class TeacherScopeService
{
    public function resolveEmployee(School $school, ?User $user): ?Employee
    {
        if (!$user) {
            return null;
        }

        $byUserId = $school->employees()
            ->where('user_id', $user->id)
            ->first();

        if ($byUserId) {
            return $byUserId;
        }

        if (!empty($user->email)) {
            return $school->employees()
                ->where('employee_type', 'teacher')
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($user->email))])
                ->first();
        }

        return null;
    }

    public function isScopedTeacher(School $school, ?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $role = app()->bound('request')
            ? (request()->attributes->get('school_role') ?? $user->roleInSchool($school))
            : $user->roleInSchool($school);

        if ($role !== SchoolRole::TEACHER) {
            return false;
        }

        return $this->resolveEmployee($school, $user) !== null;
    }

    /**
     * Retourne les IDs de class_subjects autorisés, ou null si l'utilisateur a un accès complet.
     *
     * @return array<int, int>|null
     */
    public function allowedClassSubjectIds(School $school, ?User $user): ?array
    {
        if (!$this->isScopedTeacher($school, $user)) {
            return null;
        }

        $employee = $this->resolveEmployee($school, $user);

        if (!$employee) {
            return [];
        }

        return $school->subjectTeacherAssignments()
            ->where('employee_id', $employee->id)
            ->pluck('class_subject_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Retourne les IDs de classes autorisées, ou null si l'utilisateur a un accès complet.
     *
     * @return array<int, int>|null
     */
    public function allowedClassIds(School $school, ?User $user): ?array
    {
        $classSubjectIds = $this->allowedClassSubjectIds($school, $user);

        if ($classSubjectIds === null) {
            return null;
        }

        if (empty($classSubjectIds)) {
            return [];
        }

        return $school->classSubjects()
            ->whereIn('id', $classSubjectIds)
            ->pluck('class_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function canAccessClassSubject(School $school, ?User $user, int $classSubjectId): bool
    {
        $allowed = $this->allowedClassSubjectIds($school, $user);

        return $allowed === null || in_array($classSubjectId, $allowed, true);
    }

    public function canAccessClass(School $school, ?User $user, int $classId): bool
    {
        $allowed = $this->allowedClassIds($school, $user);

        return $allowed === null || in_array($classId, $allowed, true);
    }
}
