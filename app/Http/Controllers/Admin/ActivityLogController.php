<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $tur = $request->query('tur');
        $islem = $request->query('islem');
        $kullanici = trim((string) $request->query('kullanici', ''));

        $kayitlar = ActivityLog::query()
            ->when($tur, fn ($q) => $q->where('model_type', $tur))
            ->when($islem, fn ($q) => $q->where('action', $islem))
            ->when($kullanici !== '', fn ($q) => $q->where('user_name', 'like', '%' . $kullanici . '%'))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        $turler = ActivityLog::query()->select('model_type')->distinct()->orderBy('model_type')->pluck('model_type');

        return view('admin.activity_logs.index', compact('kayitlar', 'turler', 'tur', 'islem', 'kullanici'));
    }
}
