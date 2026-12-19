<?php

namespace App\Http\Controllers;

use App\Models\ProjectSector;
use App\Services\ProjectSectorLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectSectorController extends Controller
{
    public function index()
    {
        $sectors = ProjectSector::query()->withCount('products')->ordered()->get();

        return view('backend.project-sectors.index', compact('sectors'));
    }

    public function create()
    {
        return view('backend.project-sectors.create', [
            'sector' => new ProjectSector([
                'icon' => array_key_first(ProjectSector::ICONS),
                'sort_order' => (int) ProjectSector::query()->max('sort_order') + 1,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateSector($request);

        ProjectSector::query()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        app(ProjectSectorLinks::class)->relinkAll();

        return redirect()->route('project-sectors.index')->with('success', 'Bidang proyek berhasil ditambahkan.');
    }

    public function edit(ProjectSector $projectSector)
    {
        return view('backend.project-sectors.edit', [
            'sector' => $projectSector,
        ]);
    }

    public function update(Request $request, ProjectSector $projectSector)
    {
        $validated = $this->validateSector($request, $projectSector);

        $projectSector->update([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name'], $projectSector),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        app(ProjectSectorLinks::class)->relinkAll();

        return redirect()->route('project-sectors.index')->with('success', 'Bidang proyek berhasil diperbarui.');
    }

    public function destroy(ProjectSector $projectSector)
    {
        $projectSector->delete();

        return redirect()->route('project-sectors.index')->with('success', 'Bidang proyek berhasil dihapus.');
    }

    private function validateSector(Request $request, ?ProjectSector $projectSector = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('project_sectors', 'name')->ignore($projectSector?->id)],
            'name_en' => ['nullable', 'string', 'max:100'],
            'icon' => ['required', 'string', Rule::in(array_keys(ProjectSector::ICONS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.unique' => 'Nama bidang proyek sudah digunakan.',
            'icon.in' => 'Pilih ikon dari daftar yang tersedia.',
        ]);
    }

    private function uniqueSlug(string $name, ?ProjectSector $ignore = null): string
    {
        $base = Str::slug($name) ?: 'bidang-proyek';
        $slug = $base;
        $suffix = 2;

        while (ProjectSector::query()
            ->where('slug', $slug)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
