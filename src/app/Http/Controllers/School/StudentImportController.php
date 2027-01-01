<?php

namespace App\Http\Controllers\School;

use App\Exports\StudentRosterTemplateExport;
use App\Imports\StudentRosterImport;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentImportController extends Controller
{
    private function sessionKey(School $school): string
    {
        return 'student_import_preview_'.$school->id;
    }

    public function create(School $school)
    {
        $classes = $school->classes()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('school.students.import', compact('school', 'classes'));
    }

    public function template()
    {
        return Excel::download(
            new StudentRosterTemplateExport(),
            'modele_importation_eleves.xlsx'
        );
    }

    public function preview(Request $request, School $school)
    {
        $request->validate([
            'class_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'class_id.required' => 'Veuillez choisir une classe.',
            'file.required' => 'Veuillez sélectionner un fichier Excel.',
            'file.mimes' => 'Le fichier doit être au format XLSX, XLS ou CSV.',
            'file.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
        ]);

        $class = $school->classes()
            ->where('status', 'active')
            ->findOrFail($request->integer('class_id'));

        try {
            $import = new StudentRosterImport();

            Excel::import($import, $request->file('file'));

            $rows = $import->rows;

            if ($rows->isEmpty()) {
                return back()->withErrors([
                    'file' => 'Le fichier ne contient aucun élève.',
                ]);
            }

            if ($rows->count() > 500) {
                return back()->withErrors([
                    'file' => 'Le fichier dépasse la limite de 500 élèves.',
                ]);
            }

            $previewRows = [];
            $seenNumbers = [];

            foreach ($rows as $index => $row) {
                $data = $row->toArray();

                $matricule = trim((string) ($data['matricule'] ?? ''));
                $prenom = trim((string) ($data['prenom'] ?? ''));
                $nom = trim((string) ($data['nom'] ?? ''));
                $sexe = trim((string) ($data['sexe'] ?? ''));

                $dateNaissance = $this->normaliseDate(
                    $data['date_naissance'] ?? null
                );

                $nomParent = trim((string) ($data['nom_parent'] ?? ''));
                $telephoneParent = trim(
                    (string) ($data['telephone_parent'] ?? '')
                );

                $errors = [];

                if ($prenom === '') {
                    $errors[] = 'Le prénom est obligatoire.';
                }

                if ($nom === '') {
                    $errors[] = 'Le nom est obligatoire.';
                }

                if (!empty($data['date_naissance']) && $dateNaissance === null) {
                    $errors[] = 'La date de naissance est invalide.';
                }

                if ($matricule !== '') {
                    if (isset($seenNumbers[$matricule])) {
                        $errors[] = 'Matricule présent plusieurs fois dans le fichier.';
                    } else {
                        $seenNumbers[$matricule] = true;
                    }

                    if (
                        $school->students()
                            ->withTrashed()
                            ->where('student_number', $matricule)
                            ->exists()
                    ) {
                        $errors[] = 'Ce matricule existe déjà dans cet établissement.';
                    }
                }

                if ($nomParent !== '' && $telephoneParent === '') {
                    $errors[] = 'Le téléphone du parent est obligatoire si son nom est renseigné.';
                }

                $previewRows[] = [
                    'line' => $index + 2,
                    'student_number' => $matricule,
                    'first_name' => $prenom,
                    'last_name' => $nom,
                    'gender' => $sexe,
                    'date_of_birth' => $dateNaissance,
                    'place_of_birth' => trim((string) ($data['lieu_naissance'] ?? '')),
                    'nationality' => trim((string) ($data['nationalite'] ?? '')) ?: 'Malienne',
                    'email' => trim((string) ($data['email'] ?? '')),
                    'phone' => trim((string) ($data['telephone'] ?? '')),
                    'address' => trim((string) ($data['adresse'] ?? '')),
                    'guardian_name' => $nomParent,
                    'guardian_relationship' => trim((string) ($data['lien_parente'] ?? '')),
                    'guardian_phone' => $telephoneParent,
                    'guardian_email' => trim((string) ($data['email_parent'] ?? '')),
                    'guardian_address' => trim((string) ($data['adresse_parent'] ?? '')),
                    'errors' => $errors,
                ];
            }

            $preview = [
                'class_id' => $class->id,
                'rows' => $previewRows,
            ];

            $request->session()->put($this->sessionKey($school), $preview);

            return view('school.students.preview', [
                'school' => $school,
                'class' => $class,
                'rows' => $previewRows,
                'validCount' => collect($previewRows)->where('errors', [])->count(),
                'errorCount' => collect($previewRows)->filter(
                    fn ($row) => count($row['errors']) > 0
                )->count(),
            ]);
        } catch (\Throwable $exception) {
            Log::error('Erreur importation élèves', [
                'school_id' => $school->id,
                'message' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'file' => 'Impossible de lire ce fichier. Vérifiez le modèle Excel et réessayez.',
            ]);
        }
    }

    public function confirm(Request $request, School $school)
    {
        $preview = $request->session()->get($this->sessionKey($school));

        if (!$preview || empty($preview['rows'])) {
            return redirect()
                ->route('school.students.import', $school->slug)
                ->withErrors(['file' => 'Aucun aperçu d’importation disponible. Veuillez recommencer.']);
        }

        $rows = collect($preview['rows']);

        $hasErrors = $rows->contains(
            fn ($row) => !empty($row['errors'])
        );

        if ($hasErrors) {
            return redirect()
                ->route('school.students.import', $school->slug)
                ->withErrors(['file' => 'Corrigez les erreurs du fichier avant de confirmer l’importation.']);
        }

        $class = $school->classes()
            ->where('status', 'active')
            ->find($preview['class_id']);

        if (!$class) {
            return redirect()
                ->route('school.students.import', $school->slug)
                ->withErrors(['file' => 'La classe sélectionnée n’est plus disponible.']);
        }

        try {
            DB::transaction(function () use ($school, $class, $rows) {
                $lockedSchool = School::whereKey($school->id)->lockForUpdate()->firstOrFail();
                $nextNumber = $lockedSchool->students()->withTrashed()->count() + 1;

                foreach ($rows as $row) {
                    $studentNumber = trim($row['student_number'] ?? '');

                    if ($studentNumber === '') {
                        [$studentNumber, $nextNumber] = $this->generateStudentNumber($lockedSchool, $nextNumber);
                    }

                    $student = Student::create([
                        'school_id' => $school->id,
                        'class_id' => $class->id,
                        'student_number' => $studentNumber,
                        'first_name' => $row['first_name'],
                        'last_name' => $row['last_name'],
                        'gender' => $row['gender'] ?: null,
                        'date_of_birth' => $row['date_of_birth'] ?: null,
                        'place_of_birth' => $row['place_of_birth'] ?: null,
                        'nationality' => $row['nationality'] ?: 'Malienne',
                        'email' => $row['email'] ?: null,
                        'phone' => $row['phone'] ?: null,
                        'address' => $row['address'] ?: null,
                        'enrollment_date' => now()->toDateString(),
                        'status' => 'active',
                    ]);

                    if ($row['guardian_name'] !== '') {
                        StudentGuardian::create([
                            'school_id' => $school->id,
                            'student_id' => $student->id,
                            'full_name' => $row['guardian_name'],
                            'relationship' => $row['guardian_relationship'] ?: null,
                            'phone' => $row['guardian_phone'],
                            'email' => $row['guardian_email'] ?: null,
                            'address' => $row['guardian_address'] ?: null,
                            'is_primary' => true,
                        ]);
                    }
                }
            });

            $count = $rows->count();

            $request->session()->forget($this->sessionKey($school));

            return redirect()
                ->route('school.students.index', $school->slug)
                ->with('success', $count.' élève(s) importé(s) avec succès.');
        } catch (\Throwable $exception) {
            Log::error('Confirmation importation élèves échouée', [
                'school_id' => $school->id,
                'message' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'file' => 'Une erreur est survenue pendant l’enregistrement. Aucun élève de cette importation n’a été conservé.',
            ]);
        }
    }

    private function normaliseDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject((float) $value)
                    ->format('Y-m-d');
            }

            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Génère le prochain matricule disponible sans repartir de zéro à chaque ligne.
     *
     * @return array{0: string, 1: int}
     */
    private function generateStudentNumber(School $school, int $startNumber): array
    {
        $number = $startNumber;

        do {
            $candidate = 'ELV-'.str_pad((string) $number, 5, '0', STR_PAD_LEFT);

            $exists = $school->students()
                ->withTrashed()
                ->where('student_number', $candidate)
                ->exists();

            $number++;
        } while ($exists);

        return [$candidate, $number];
    }
}
