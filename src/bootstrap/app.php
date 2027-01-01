<?php

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSchoolMember;
use App\Http\Middleware\EnsureSchoolRole;
use App\Models\School;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'platform.admin' => EnsurePlatformAdmin::class,
            'school.member' => EnsureSchoolMember::class,
            'school.role' => EnsureSchoolRole::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('ecole/*')) {
                $school = $request->route('school');
                if ($school instanceof School) {
                    return route('school.login', $school->slug);
                }
                if (is_string($school) && School::where('slug', $school)->exists()) {
                    return route('school.login', $school);
                }
                abort(404, 'Établissement introuvable.');
            }

            return route('admin.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
