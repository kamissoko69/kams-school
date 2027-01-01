<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;

class DashboardController extends Controller
{
    /**
     * Accueil principal de l'établissement.
     */
    public function home(School $school)
    {
        return view('school.home', compact('school'));
    }

    /**
     * Vue d'ensemble et statistiques de l'établissement.
     */
    public function __invoke(School $school)
    {
        // Statistiques de l'établissement connecté uniquement.
        // Les élèves et employés supprimés logiquement ne sont pas comptés.
        $studentCount = $school->students()->count();
        $classCount = $school->classes()->count();
        $employeeCount = $school->employees()->count();

        // Derniers élèves inscrits.
        $recentStudents = $school->students()
            ->with('schoolClass')
            ->latest()
            ->take(5)
            ->get();

        // Effectifs par classe.
        $classesOverview = $school->classes()
            ->withCount('students')
            ->orderBy('name')
            ->take(6)
            ->get();

        return view('school.dashboard', compact(
            'school',
            'studentCount',
            'classCount',
            'employeeCount',
            'recentStudents',
            'classesOverview'
        ));
    }
}
