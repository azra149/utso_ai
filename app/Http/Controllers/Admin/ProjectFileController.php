<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase;
use App\Models\Project;
use App\Models\Task;
use App\Support\ProjectFolders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Standart Proje Dosyası: her projenin belgeleri 15 klasörde toplanır.
 * Belgeler Kurumsal Hafıza tablosunda tutulur (proje, faaliyet, klasör ve tarih bilgisiyle).
 */
class ProjectFileController extends Controller
{
    public function index(Project $project)
    {
        $belgeler = KnowledgeBase::with('task.workPackage')
            ->where('project_id', $project->id)
            ->orderByDesc('doc_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy('folder');

        $klasorler = ProjectFolders::KLASORLER;
        $gorevler = Task::with('workPackage:id,code')->where('project_id', $project->id)->orderBy('title')->get(['id', 'title', 'work_package_id']);
        $dolu = collect(array_keys($klasorler))->filter(fn ($kod) => $belgeler->has($kod))->count();

        return view('admin.projects.file', compact('project', 'belgeler', 'klasorler', 'gorevler', 'dolu'));
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate([
            'folder'      => ['required', Rule::in(array_keys(ProjectFolders::KLASORLER))],
            'title'       => ['required', 'string', 'max:255'],
            'doc_date'    => ['nullable', 'date'],
            'task_id'     => ['nullable', Rule::exists('tasks', 'id')->where('project_id', $project->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'document'    => ['required', 'file', 'max:10240', 'extensions:' . implode(',', ProjectFolders::UZANTILAR)],
        ], [
            'title.required'      => 'Belge adını yazın.',
            'document.required'   => 'Bir dosya seçin.',
            'document.max'        => 'Dosya en fazla 10 MB olabilir.',
            'document.extensions' => 'Desteklenen dosya türleri: ' . implode(', ', ProjectFolders::UZANTILAR),
            'document.uploaded'   => 'Dosya yüklenemedi. Boyutu sunucu sınırını aşmış olabilir.',
        ]);

        $yol = $request->file('document')->store('project_files/' . $project->id . '/' . $data['folder'], 'public');

        KnowledgeBase::create([
            'title'       => $data['title'],
            'category'    => 'Proje Dosyası',
            'author'      => optional(auth()->user())->name ?: 'Sistem',
            'file_path'   => $yol,
            'description' => $data['description'] ?? null,
            'project_id'  => $project->id,
            'task_id'     => $data['task_id'] ?? null,
            'folder'      => $data['folder'],
            'doc_date'    => $data['doc_date'] ?? now()->toDateString(),
        ]);

        return redirect(route('admin.projects.file', $project->id) . '#k' . $data['folder'])
            ->with('success', 'Belge ' . $data['folder'] . ' numaralı klasöre eklendi.');
    }

    public function destroy(Project $project, KnowledgeBase $belge)
    {
        abort_unless((int) $belge->project_id === (int) $project->id, 404);

        if ($belge->file_path && Storage::disk('public')->exists($belge->file_path)) {
            Storage::disk('public')->delete($belge->file_path);
        }

        $klasor = $belge->folder;
        $belge->delete();

        return redirect(route('admin.projects.file', $project->id) . '#k' . $klasor)
            ->with('success', 'Belge silindi.');
    }
}