<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request, School $school)
    {
        $query = $school->students()
            ->with(['schoolClass', 'guardians']);

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('student_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $students = $query->latest()
            ->paginate(12)
            ->withQueryString();

        $classes = $school->classes()
            ->orderBy('name')
            ->get();

        $totalStudents = $school->students()->count();

        $activeStudents = $school->students()
            ->where('status', 'active')
            ->count();

        $newStudents = $school->students()
            ->whereYear('enrollment_date', now()->year)
            ->count();

        return view('school.students.index', compact(
            'school',
            'students',
            'classes',
            'totalStudents',
            'activeStudents',
            'newStudents'
        ));
    }

    public function create(School $school)
    {
        $classes = $school->classes()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('school.students.create', compact(
            'school',
            'classes'
        ));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['Masculin', 'Féminin'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],

            'class_id' => [
                'nullable',
                Rule::exists('school_classes', 'id')
                    ->where(fn ($query) => $query
                        ->where('school_id', $school->id)
                        ->where('status', 'active')),
            ],

            'enrollment_date' => ['required', 'date'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_address' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = DB::transaction(function () use (
            $request,
            $school,
            $validated
        ) {
            $lockedSchool = School::whereKey($school->id)
                ->lockForUpdate()
                ->firstOrFail();

            $number = $lockedSchool->students()
                ->withTrashed()
                ->count() + 1;

            $studentNumber = 'ELV-' . str_pad(
                (string) $number,
                5,
                '0',
                STR_PAD_LEFT
            );

            while (
                $lockedSchool->students()
                    ->withTrashed()
                    ->where('student_number', $studentNumber)
                    ->exists()
            ) {
                $number++;

                $studentNumber = 'ELV-' . str_pad(
                    (string) $number,
                    5,
                    '0',
                    STR_PAD_LEFT
                );
            }

            $photoPath = null;

            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')
                    ->store('students/' . $school->id, 'public');
            }

            $student = Student::create([
                'school_id' => $school->id,
                'class_id' => $validated['class_id'] ?? null,
                'student_number' => $studentNumber,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'place_of_birth' => $validated['place_of_birth'] ?? null,
                'nationality' => $validated['nationality'] ?? 'Malienne',
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'photo' => $photoPath,
                'enrollment_date' => $validated['enrollment_date'],
                'status' => 'active',
            ]);

            StudentGuardian::create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'full_name' => $validated['guardian_name'],
                'relationship' => $validated['guardian_relationship'] ?? null,
                'phone' => $validated['guardian_phone'],
                'email' => $validated['guardian_email'] ?? null,
                'address' => $validated['guardian_address'] ?? null,
                'is_primary' => true,
            ]);

            return $student;
        });

        return redirect()
            ->route('school.students.index', $school->slug)
            ->with(
                'success',
                'Élève inscrit avec succès. Matricule : ' . $student->student_number
            );
    }

    public function edit(School $school, Student $student)
    {
        abort_unless((int) $student->school_id === (int) $school->id, 404);

        $classes = $school->classes()
            ->where(function ($query) use ($student) {
                $query->where('status', 'active');

                if ($student->class_id) {
                    $query->orWhere('id', $student->class_id);
                }
            })
            ->orderBy('name')
            ->get();

        $guardian = $student->guardians()
            ->where('school_id', $school->id)
            ->where('is_primary', true)
            ->first();

        return view('school.students.edit', compact(
            'school',
            'student',
            'classes',
            'guardian'
        ));
    }

    public function update(Request $request, School $school, Student $student)
    {
        abort_unless((int) $student->school_id === (int) $school->id, 404);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['Masculin', 'Féminin'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],

            'class_id' => [
                'nullable',
                Rule::exists('school_classes', 'id')
                    ->where(fn ($query) => $query
                        ->where('school_id', $school->id)
                        ->where(function ($query) use ($student) {
                            $query->where('status', 'active')
                                ->orWhere('id', $student->class_id);
                        })),
            ],

            'enrollment_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'photo' => ['nullable', 'image', 'max:2048'],

            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_address' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldPhotoPath = $student->photo;
        $newPhotoPath = null;

        if ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')
                ->store('students/' . $school->id, 'public');
        }

        DB::transaction(function () use (
            $school,
            $student,
            $validated,
            $newPhotoPath
        ) {
            $student->update([
                'class_id' => $validated['class_id'] ?? null,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'place_of_birth' => $validated['place_of_birth'] ?? null,
                'nationality' => $validated['nationality'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'enrollment_date' => $validated['enrollment_date'],
                'status' => $validated['status'],
                'photo' => $newPhotoPath ?? $student->photo,
            ]);

            $guardian = $student->guardians()
                ->where('school_id', $school->id)
                ->where('is_primary', true)
                ->first();

            $guardianData = [
                'school_id' => $school->id,
                'full_name' => $validated['guardian_name'],
                'relationship' => $validated['guardian_relationship'] ?? null,
                'phone' => $validated['guardian_phone'],
                'email' => $validated['guardian_email'] ?? null,
                'address' => $validated['guardian_address'] ?? null,
                'is_primary' => true,
            ];

            if ($guardian) {
                $guardian->update($guardianData);
            } else {
                $student->guardians()->create($guardianData);
            }
        });

        if ($newPhotoPath && $oldPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()
            ->route('school.students.index', $school->slug)
            ->with('success', 'Le dossier de l’élève a été modifié avec succès.');
    }

    public function destroy(School $school, Student $student)
    {
        // Vérifier que l'élève appartient bien à cet établissement.
        $student = $school->students()
            ->whereKey($student->id)
            ->firstOrFail();

        // Suppression logique : le dossier reste récupérable en base.
        $student->delete();

        return redirect()
            ->route('school.students.index', $school->slug)
            ->with('success', 'Le dossier de l’élève a été supprimé.');
    }

}
