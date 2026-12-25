<?php

namespace App\Http\Controllers;

use App\Models\Faq;

class SssController extends Controller
{
    public function index()
    {
        \App\Support\SemaOnar::yeniTablolar();

        return view('sss', [
            'sss' => Faq::where('is_active', true)->orderBy('category')->orderBy('sort_order')->get()->groupBy('category'),
        ]);
    }
}
