<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolRole
{
    /**
     * Vérifie que l'utilisateur possède l'un des rôles autorisés dans l'école courante.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $school = $request->route('school');
        $user = $request->user();

        if (is_string($school)) {
            $school = School::where('slug', $school)->firstOrFail();
        }

        if (!$school instanceof School || !$user || $user->isPlatformAdmin()) {
            abort(403, 'Accès non autorisé.');
        }

        $role = $request->attributes->get('school_role');

        if (!is_string($role) || $role === '') {
            $role = $user->roleInSchool($school);
        }

        if (!$role || !in_array($role, $roles, true)) {
            abort(403, 'Vous n’avez pas les droits nécessaires pour accéder à cette section.');
        }

        return $next($request);
    }
}
