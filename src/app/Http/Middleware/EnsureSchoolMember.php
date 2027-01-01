<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = $request->route('school');
        $user = $request->user();

        // Résoudre le slug avant le remplacement automatique des bindings Laravel.
        if (is_string($school)) {
            $school = School::where('slug', $school)->firstOrFail();
        }

        if (!$school || !$user || $user->isPlatformAdmin()) {
            abort(403, 'Accès non autorisé.');
        }

        if ($school->status !== 'active') {
            abort(403, 'Cet établissement n’est pas actif.');
        }

        $membership = $school->users()
            ->where('users.id', $user->id)
            ->wherePivot('is_active', true)
            ->first();

        if (!$membership) {
            abort(403, 'Vous ne disposez pas d’un accès à cet établissement.');
        }

        $request->attributes->set('school_role', $membership->pivot->role);

        return $next($request);
    }
}
