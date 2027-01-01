<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\EducationalLevel;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EducationalLevelController extends Controller
{
    public function index(School $school)
    {
        $levels = $school->educationalLevels()
            ->withCount(['schoolFees', 'studentFeeContracts'])
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        return view('school.finances.levels.index', compact('school', 'levels'));
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('educational_levels', 'name')->where('school_id', $school->id),
            ],
            'order' => ['required', 'integer', 'min:1', 'max:99'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Ce niveau existe déjà dans votre établissement.',
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'niveau';
        $slug = $baseSlug;
        $counter = 1;
        while ($school->educationalLevels()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $school->educationalLevels()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'order' => $validated['order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('school.finances.levels.index', $school->slug)
            ->with('success', 'Niveau d’enseignement ajouté.');
    }

    public function destroy(School $school, EducationalLevel $level)
    {
        $level = $school->educationalLevels()->whereKey($level->id)->firstOrFail();

        if ($level->schoolFees()->exists() || $level->studentFeeContracts()->exists()) {
            return back()->withErrors([
                'Impossible de supprimer ce niveau : des frais ou contrats y sont rattachés.',
            ]);
        }

        $level->delete();

        return redirect()
            ->route('school.finances.levels.index', $school->slug)
            ->with('success', 'Niveau supprimé.');
    }
}
