<?php
namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School as SchoolModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function create(SchoolModel $school)
    {
        if ($school->status !== 'active') {
            abort(403, 'Cet établissement n’est pas actif.');
        }

        return view('school.auth.login', compact('school'));
    }

    public function store(Request $request, SchoolModel $school)
    {
        if ($school->status !== 'active') {
            return back()->withErrors([
                'email' => 'Cet établissement n’est pas actif.',
            ]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Identifiants incorrects.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        $isMember = !$user->isPlatformAdmin()
            && $school->users()
                ->where('users.id', $user->id)
                ->wherePivot('is_active', true)
                ->exists();

        if (!$isMember) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Vous ne possédez pas de compte actif dans cet établissement.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route('school.home', $school->slug);
    }

    public function destroy(Request $request)
    {
        $school = $request->route('school');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('school.login', [
            'school' => $school->slug,
        ]);
    }
}