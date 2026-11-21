<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $items = KnowledgeBase::query()
            ->when($q !== '', function ($sorgu) use ($q) {
                $sorgu->where(function ($w) use ($q) {
                    $w->where('title', 'like', "%$q%")
                      ->orWhere('description', 'like', "%$q%")
                      ->orWhere('category', 'like', "%$q%")
                      ->orWhere('author', 'like', "%$q%");
                });
            })
            ->latest()
            ->get();

        return view('admin.knowledge.index', compact('items'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'document' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,zip,rar,png,jpg|max:10240', // Maks 10MB
        ]);

        $filePath = null;
        if ($request->hasFile('document')) {
            $filePath = $request->file('document')->store('knowledge_documents', 'public');
        }

        KnowledgeBase::create([
            'title' => $request->title,
            'category' => $request->category,
            'author' => $request->author,
            'description' => $request->description,
            'file_path' => $filePath,
        ]);

        return redirect()->route('admin.knowledge.index')->with('success', 'Kurumsal hafızaya yeni doküman eklendi.');
    }

    public function edit(KnowledgeBase $knowledge)
    {
        return view('admin.knowledge.edit', compact('knowledge'));
    }

    public function update(Request $request, KnowledgeBase $knowledge)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'document' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,zip,rar,png,jpg|max:10240',
        ]);

        $data = [
            'title' => $request->title,
            'category' => $request->category,
            'author' => $request->author,
            'description' => $request->description,
        ];

        if ($request->hasFile('document')) {
            // Eski dosyayı sil
            if ($knowledge->file_path && Storage::disk('public')->exists($knowledge->file_path)) {
                Storage::disk('public')->delete($knowledge->file_path);
            }
            // Yeni dosyayı kaydet
            $data['file_path'] = $request->file('document')->store('knowledge_documents', 'public');
        }

        $knowledge->update($data);

        return redirect()->route('admin.knowledge.index')->with('success', 'Doküman bilgileri güncellendi.');
    }

    public function destroy(KnowledgeBase $knowledge)
    {
        // Varsa yüklü dosyayı fiziksel olarak sil
        if ($knowledge->file_path && Storage::disk('public')->exists($knowledge->file_path)) {
            Storage::disk('public')->delete($knowledge->file_path);
        }

        $knowledge->delete();

        return redirect()->route('admin.knowledge.index')->with('success', 'Doküman ve bağlı dosyası silindi.');
    }
}