<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/projects/index', [
            'projects' => Project::with('images')->orderBy('id', 'desc')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('admin/projects/create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateProject($request);

        Project::create($validated);
        session()->flash('success', 'Project created.');
        session()->save();
        return redirect('/admin/projects');
    }

    public function edit(Project $project)
    {
        return Inertia::render('admin/projects/edit', [
            'project' => $project->load('images'),
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $validated = $this->validateProject($request, isUpdate: true);

        $project->update($validated);
        session()->flash('success', 'Project updated.');
        session()->save();
        return redirect('/admin/projects');
    }

    public function destroy(Project $project)
    {
        $project->delete();
        session()->flash('success', 'Project deleted.');
        session()->save();
        return redirect('/admin/projects');
    }

    private function validateProject(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'title' => $isUpdate ? ['sometimes', 'required', 'string', 'max:255'] : ['required', 'string', 'max:255'],
            'description' => $isUpdate ? ['sometimes', 'required', 'string'] : ['required', 'string'],
            'tools' => ['nullable', 'array', 'max:50'],
            'tools.*' => ['required', 'string', 'max:100'],
            'datastack' => ['nullable', 'string', 'max:255'],
            'repo_link' => ['nullable', 'url:http,https', 'max:255'],
            'demo_link' => ['nullable', 'url:http,https', 'max:255'],
            'icon' => ['nullable', 'string', 'max:100'],
            'highlights' => ['nullable', 'array'],
        ]);
    }
}
