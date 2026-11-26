<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Yönetici henüz rol vermediyse içeri alma
                        if (! $request->user()->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim', 'uye'])) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                                        'email' => 'Hesabınız henüz yönetici tarafından onaylanmadı veya erişiminiz kapalı.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            // Üye (personel olmayan) kullanıcılar kendi paneline gider
            if (! $request->user()->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim'])) {
                return redirect()->route('uye.panel')->with('success', 'Hoş geldiniz!');
            }

            return redirect()->intended(route('admin.radar.index'))->with('success', 'Hoş geldiniz!');
        }

        return back()->withErrors([
            'email' => 'Girdiğiniz e-posta veya şifre hatalı.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    // Üye kaydı: onay gerekmez; hesap "Üye" rolüyle açılır ve kullanıcı doğrudan Üye Paneline girer
    public function register(Request $request)
    {
        // Gizli "website" alanını yalnızca botlar doldurur: sessizce geri gönder
        if ($request->filled('website')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $kayit = \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            \Spatie\Permission\Models\Role::findOrCreate('uye', 'web');

            $yeni = User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'], // User modelindeki 'hashed' ayarı şifreler
            ]);
            $yeni->assignRole('uye');

            return $yeni;
        });

        // Yöneticilere bilgi ver (başarısız olsa bile kayıt tamamlanır)
        try {
            \Illuminate\Support\Facades\Notification::send(
                User::role(['super-admin', 'yonetici'])->get(),
                new \App\Notifications\YeniKayitTalebi($kayit->name, $kayit->email)
            );
        } catch (\Throwable $e) {
            report($e);
        }

        Auth::login($kayit);
        $request->session()->regenerate();

        return redirect()->route('uye.panel')->with('success', 'Hesabınız oluşturuldu. Hoş geldiniz!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Başarıyla çıkış yapıldı.');
    }
}