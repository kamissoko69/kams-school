<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'totalSchools' => School::count(),
            'activeSchools' => School::where('status', 'active')->count(),
            'pendingSchools' => School::where('status', 'pending')->count(),
            'totalUsers' => User::count(),
            'recentSchools' => School::latest()->limit(6)->get(),
        ]);
    }
}
