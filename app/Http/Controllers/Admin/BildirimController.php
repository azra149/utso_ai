<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BildirimController extends Controller
{
    public function index(Request $request)
    {
        $bildirimler = $request->user()->notifications()->paginate(20);

        return view('admin.bildirimler.index', compact('bildirimler'));
    }

    public function okundu(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Tüm bildirimler okundu olarak işaretlendi.');
    }
}
