<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function index()
    {
        \App\Support\SemaOnar::yeniTablolar();

        return view('admin.faqs.index', ['faqs' => Faq::orderBy('category')->orderBy('sort_order')->get()]);
    }

    public function store(Request $request)
    {
        Faq::create($this->veri($request));

        return back()->with('success', 'Soru eklendi.');
    }

    public function update(Request $request, Faq $faq)
    {
        $faq->update($this->veri($request));

        return back()->with('success', 'Soru güncellendi.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return back()->with('success', 'Soru silindi.');
    }

    private function veri(Request $request): array
    {
        $v = $request->validate([
            'category'   => 'required|string|max:80',
            'question'   => 'required|string|max:255',
            'answer'     => 'required|string|max:5000',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);
        $v['sort_order'] = $v['sort_order'] ?? 0;
        $v['is_active'] = $request->boolean('is_active');
        $v['is_public'] = $request->boolean('is_public');
        $v['updated_by'] = $request->user()->name;

        return $v;
    }
}
