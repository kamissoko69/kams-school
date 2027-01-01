<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolSettingsController extends Controller
{
    public function index(School $school)
    {
        $this->ensureDefaults($school);

        $settings = $school->schoolSettings()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $groupedSettings = $settings->groupBy('group');

        return view('school.settings.index', [
            'school' => $school,
            'groupedSettings' => $groupedSettings,
            'groups' => SchoolSetting::GROUPS,
        ]);
    }

    public function update(Request $request, School $school)
    {
        $this->ensureDefaults($school);

        $validated = $request->validate([
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.key' => ['required', 'string', 'max:100'],
            'settings.*.value' => ['nullable', 'string', 'max:1000'],
            'settings.*.type' => ['nullable', 'string', 'max:30'],
        ]);

        $schoolSettings = $school->schoolSettings()
            ->get()
            ->keyBy('key');

        $allowedDefaultKeys = collect(SchoolSetting::defaultsForSchool($school))
            ->pluck('key')
            ->all();

        $errors = [];

        foreach ($validated['settings'] as $index => $entry) {
            $key = trim((string) $entry['key']);

            if (!$schoolSettings->has($key) || !in_array($key, $allowedDefaultKeys, true)) {
                $errors['settings'] = 'Un ou plusieurs paramètres ne sont pas autorisés pour cet établissement.';
                continue;
            }

            $setting = $schoolSettings->get($key);
            $rawValue = $entry['value'] ?? null;

            if ($setting->type === 'color' && $rawValue !== null && trim($rawValue) !== '') {
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', trim($rawValue))) {
                    $errors["settings.{$index}.value"] = 'La couleur « ' . $setting->label . ' » doit être au format hexadécimal (#RRGGBB).';
                }
            }

            if ($setting->type === 'integer' && $rawValue !== null && trim($rawValue) !== '') {
                if (!preg_match('/^-?\d+$/', trim($rawValue))) {
                    $errors["settings.{$index}.value"] = 'La valeur « ' . $setting->label . ' » doit être un nombre entier.';
                }
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($validated, $schoolSettings) {
            foreach ($validated['settings'] as $entry) {
                $key = trim((string) $entry['key']);
                $setting = $schoolSettings->get($key);

                if (!$setting) {
                    continue;
                }

                $rawValue = $entry['value'] ?? null;

                $normalised = match ($setting->type) {
                    'boolean' => in_array((string) $rawValue, ['1', 'true', 'on'], true) ? '1' : '0',
                    'integer' => ($rawValue !== null && trim($rawValue) !== '') ? (string) (int) trim($rawValue) : null,
                    'color' => ($rawValue !== null && trim($rawValue) !== '') ? strtolower(trim($rawValue)) : null,
                    default => ($rawValue !== null && trim($rawValue) !== '') ? trim($rawValue) : null,
                };

                $setting->update(['value' => $normalised]);
            }
        });

        return redirect()
            ->route('school.settings.index', $school->slug)
            ->with('success', 'Paramètres de l’établissement enregistrés avec succès.');
    }

    private function ensureDefaults(School $school): void
    {
        $existingKeys = $school->schoolSettings()
            ->pluck('key')
            ->all();

        foreach (SchoolSetting::defaultsForSchool($school) as $default) {
            if (!in_array($default['key'], $existingKeys, true)) {
                SchoolSetting::create(array_merge($default, [
                    'school_id' => $school->id,
                ]));
            }
        }
    }
}
