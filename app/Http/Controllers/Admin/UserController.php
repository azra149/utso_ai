<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public const ROLE_LABELS = [
        'super-admin' => 'Süper Yönetici',
        'yonetici'    => 'Yönetici',
        'uzman'       => 'Proje Uzmanı',
        'mali-idari'  => 'Mali / İdari',
        'birim'       => 'Birim Temsilcisi',
        'uye'         => 'UTSO Üyesi',
        'misafir'     => 'Misafir',
    ];

    // Süper yönetici rolünü sadece süper yönetici verebilir
    private function assignableRoles(): array
    {
        $roller = self::ROLE_LABELS;

        if (! request()->user()->hasRole('super-admin')) {
            unset($roller['super-admin']);
        }

        return $roller;
    }

    public function index()
    {
        // Onay bekleyenler (rolsüz) en üstte
        $users = User::with('roles')->get()
            ->sortBy(fn ($u) => [$u->roles->isNotEmpty() ? 1 : 0, mb_strtolower($u->name)])
            ->values();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request)
    {
        $roller = $this->assignableRoles();

        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users',
            'password' => ['required', Password::min(8)],
            'role'     => ['required', Rule::in(array_keys($roller))],
        ]);

        try {
            $user = DB::transaction(function () use ($data) {
                // Rol veritabanında yoksa (örn. veritabanı sıfırlandıysa) oluştur
                Role::findOrCreate($data['role'], 'web');

                $user = User::create([
                    'name'     => $data['name'],
                    'email'    => mb_strtolower($data['email']),
                    'password' => $data['password'],
                ]);
                $user->assignRole($data['role']);

                return $user;
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['user' => 'Kullanıcı eklenemedi: ' . mb_substr($e->getMessage(), 0, 200)]);
        }

        return redirect()->route('admin.users.index')->with('success', "{$user->name} eklendi.");
    }

    public function update(Request $request, User $user)
    {
        if ($user->hasRole('super-admin') && ! request()->user()->hasRole('super-admin')) {
            abort(403);
        }

        $roller = $this->assignableRoles();

        $data = $request->validate([
            'name'     => ['nullable', 'string', 'max:255'],
            'email'    => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role'     => ['nullable', Rule::in(array_keys($roller))],
            'password' => ['nullable', Password::min(8)],
        ]);

        // Kendi rolünü değiştirip kendini dışarıda bırakma
        if ($user->id === auth()->id()) {
            $data['role'] = $user->getRoleNames()->first();
        }

        try {
            if (! empty($data['role'])) {
                Role::findOrCreate($data['role'], 'web');
            }
            $user->syncRoles(! empty($data['role']) ? [$data['role']] : []);

            if (! empty($data['name'])) {
                $user->name = $data['name'];
            }
            if (! empty($data['email'])) {
                $user->email = mb_strtolower($data['email']);
            }
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            if ($user->isDirty()) {
                $user->save();
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['user' => 'Kullanıcı güncellenemedi: ' . mb_substr($e->getMessage(), 0, 200)]);
        }

        return redirect()->route('admin.users.index')->with('success', "{$user->name} güncellendi.");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Kendi hesabınızı silemezsiniz.']);
        }

        if ($user->hasRole('super-admin') && ! request()->user()->hasRole('super-admin')) {
            abort(403);
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Kullanıcı silindi.');
    }
}
