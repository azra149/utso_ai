<?php

namespace App\Http\Controllers;

use App\Models\ExternalCall;
use App\Services\AsistanServisi;
use App\Support\SemaOnar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AsistanController extends Controller
{
    public function sor(Request $request, AsistanServisi $asistan)
    {
        SemaOnar::yeniTablolar();
        $v = $request->validate([
            'soru'         => 'required|string|min:2|max:500',
            'onceki'       => 'nullable|string|max:1500',
            'cagrilar'     => 'nullable|array|max:5',
            'cagrilar.*'   => 'integer',
            'projeler'     => 'nullable|array|max:5',
            'projeler.*'   => 'integer',
        ]);

        return response()->json($asistan->cevapla(
            $v['soru'], (string) ($v['onceki'] ?? ''), $v['cagrilar'] ?? [], $v['projeler'] ?? []
        ));
    }

    // Takip et / takibi bırak
    public function takip(ExternalCall $externalCall)
    {
        SemaOnar::yeniTablolar();
        $anahtar = ['user_id' => auth()->id(), 'external_call_id' => $externalCall->id];
        $sorgu = DB::table('followed_calls')->where($anahtar);

        if ($sorgu->exists()) {
            $sorgu->delete();

            return response()->json(['takipte' => false]);
        }
        DB::table('followed_calls')->insert($anahtar + ['created_at' => now(), 'updated_at' => now()]);

        return response()->json(['takipte' => true]);
    }
}
