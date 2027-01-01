<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SchoolAdminController extends Controller
{
    public function create(School $school)
    {
        return view('admin.schools.admin-create', compact('school'));
    }

    public function store(Request $request, School $school)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        DB::transaction(function () use ($data, $school) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'platform_role' => 'school_user',
            ]);

            $school->users()->attach($user->id, [
                'role' => 'school_admin',
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('admin.schools.show', $school)
            ->with('success', 'Administrateur de l’établissement créé avec succès.');
    }
}