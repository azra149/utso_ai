<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalContent;
use App\Support\SemaOnar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PortalContentController extends Controller
{
    public function index(Request $request)
    {
        SemaOnar::yeniTablolar();
        $tur = array_key_exists($request->query('tur'), PortalContent::TURLER) ? $request->query('tur') : null;

        return view('admin.portal.index', [
            'tur'      => $tur,
            'kayitlar' => PortalContent::when($tur, fn ($q) => $q->where('type', $tur))->latest('id')->paginate(20)->withQueryString(),
            'duzenle'  => PortalContent::find($request->query('duzenle')),
        ]);
    }

    public function store(Request $request)
    {
        PortalContent::create($this->veri($request));

        return redirect()->route('admin.portal.index')->with('success', 'İçerik kaydedildi.');
    }

    public function update(Request $request, PortalContent $portal)
    {
        $portal->update($this->veri($request, $portal));

        return redirect()->route('admin.portal.index')->with('success', 'İçerik güncellendi.');
    }

    public function destroy(PortalContent $portal)
    {
        $portal->delete();

        return back()->with('success', 'İçerik silindi.');
    }

    private function veri(Request $request, ?PortalContent $eski = null): array
    {
        $v = $request->validate([
            'type'         => ['required', Rule::in(array_keys(PortalContent::TURLER))],
            'title'        => 'required|string|max:200',
            'summary'      => 'nullable|string|max:500',
            'content'      => 'nullable|string|max:10000',
            'partner_type' => ['nullable', Rule::in(PortalContent::PARTNER_TURLERI), 'required_if:type,partner'],
            'partners'     => 'nullable|string|max:500',
            'location'     => 'nullable|string|max:200',
            'start_date'   => 'nullable|date',
            'end_date'     => 'nullable|date|after_or_equal:start_date',
            // Partner ve faaliyet, kaynağı olmadan yayımlanamaz
            'source_url'   => ['nullable', 'url:http,https', 'max:500', Rule::requiredIf(fn () => $request->input('status') === 'yayinda' && in_array($request->input('type'), ['partner', 'faaliyet'], true))],
            'status'       => ['required', Rule::in(array_keys(PortalContent::DURUMLAR))],
            'sort_order'   => 'nullable|integer|min:0|max:9999',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'source_url.required'      => 'Partner ve faaliyet yayımlamak için kaynak adresi gerekli.',
            'partner_type.required_if' => 'Partner türünü seçin.',
        ]);
        unset($v['image']);
        if ($dosya = $request->file('image')) {
            $ad = \Illuminate\Support\Str::random(24) . '.' . $dosya->extension();
            $dosya->move(public_path('uploads/portal'), $ad);
            $v['image_path'] = 'uploads/portal/' . $ad;
        }
        $v['sort_order'] = $v['sort_order'] ?? 0;
        $v['updated_by'] = $request->user()->name;
        $v['checked_at'] = today();
        $v['approved_at'] = $v['status'] === 'yayinda' ? ($eski?->approved_at ?? now()) : null;

        return $v;
    }
}
