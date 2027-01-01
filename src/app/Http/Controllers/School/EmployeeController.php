<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request, School $school)
    {
        $query = $school->employees();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('employee_type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $employees = $query->latest()->paginate(12)->withQueryString();

        $totalEmployees = $school->employees()->count();
        $activeEmployees = $school->employees()->where('status', 'active')->count();
        $teachers = $school->employees()->where('employee_type', 'teacher')->count();

        return view('school.employees.index', compact(
            'school',
            'employees',
            'totalEmployees',
            'activeEmployees',
            'teachers'
        ));
    }

    public function create(School $school)
    {
        return view('school.employees.create', compact('school'));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['Masculin', 'Féminin', 'Autre'])],
            'date_of_birth' => ['nullable', 'date'],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'employee_type' => ['required', Rule::in(['teacher', 'administrative', 'supervisor', 'other'])],
            'position' => ['required', 'string', 'max:150'],
            'specialty' => ['nullable', 'string', 'max:150'],
            'hire_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        DB::transaction(function () use ($validated, $request, $school) {
            $lockedSchool = School::whereKey($school->id)->lockForUpdate()->firstOrFail();

            $number = $lockedSchool->employees()
                ->withTrashed()
                ->count() + 1;

            $employeeNumber = 'EMP-' . str_pad((string) $number, 5, '0', STR_PAD_LEFT);

            while (
                $lockedSchool->employees()
                    ->withTrashed()
                    ->where('employee_number', $employeeNumber)
                    ->exists()
            ) {
                $number++;
                $employeeNumber = 'EMP-' . str_pad((string) $number, 5, '0', STR_PAD_LEFT);
            }

            $validated['employee_number'] = $employeeNumber;

            if ($request->hasFile('photo')) {
                $validated['photo'] = $request->file('photo')->store('employees/' . $school->id, 'public');
            }

            $school->employees()->create($validated);
        });

        return redirect()
            ->route('school.employees.index', $school)
            ->with('success', 'Le membre du personnel a été ajouté avec succès.');
    }

    public function edit(School $school, Employee $employee)
    {
        $employee = $school->employees()->whereKey($employee->id)->firstOrFail();

        return view('school.employees.edit', compact('school', 'employee'));
    }

    public function update(Request $request, School $school, Employee $employee)
    {
        $employee = $school->employees()->whereKey($employee->id)->firstOrFail();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['Masculin', 'Féminin', 'Autre'])],
            'date_of_birth' => ['nullable', 'date'],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'employee_type' => ['required', Rule::in(['teacher', 'administrative', 'supervisor', 'other'])],
            'position' => ['required', 'string', 'max:150'],
            'specialty' => ['nullable', 'string', 'max:150'],
            'hire_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }

            $validated['photo'] = $request->file('photo')->store('employees/' . $school->id, 'public');
        }

        $employee->update($validated);

        return redirect()
            ->route('school.employees.index', $school)
            ->with('success', 'Les informations ont été mises à jour.');
    }

    public function destroy(School $school, Employee $employee)
    {
        // Vérifier que le membre du personnel appartient à cet établissement.
        $employee = $school->employees()
            ->whereKey($employee->id)
            ->firstOrFail();

        // Suppression logique : les données et la photo restent conservées.
        $employee->delete();

        return redirect()
            ->route('school.employees.index', $school->slug)
            ->with('success', 'Le membre du personnel a été supprimé.');
    }

}
