<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'email', 'password', 'platform_role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function schools(): BelongsToMany
    {
        return $this->belongsToMany(School::class)
            ->withPivot(['role', 'is_active'])
            ->withTimestamps();
    }

    public function isPlatformAdmin(): bool
    {
        return $this->platform_role === 'platform_admin';
    }

    /**
     * Retourne le rôle actif de l'utilisateur dans l'établissement donné.
     */
    public function roleInSchool(School $school): ?string
    {
        $membership = $this->schools()
            ->where('schools.id', $school->id)
            ->wherePivot('is_active', true)
            ->first();

        return $membership?->pivot?->role;
    }

    /**
     * Vérifie si l'utilisateur détient au moins un des rôles attendus dans l'école.
     */
    public function hasSchoolRole(School $school, string|array $roles): bool
    {
        $role = $this->roleInSchool($school);

        if (!$role) {
            return false;
        }

        return in_array($role, (array) $roles, true);
    }
}
