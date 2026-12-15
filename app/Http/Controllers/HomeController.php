<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        $projects = Project::with('images')->orderBy('created_at', 'desc')->get();
        $skills = Skill::orderBy('category')->orderBy('name')->get();
        $certificates = Certificate::orderBy('id', 'desc')->get();
        $profile = Profile::query()->first();

        return Inertia::render('index', [
            'projects' => $projects,
            'skills' => $skills,
            'certificates' => $certificates,
            'profile' => $profile,
        ]);
    }
}
