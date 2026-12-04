<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\AdminCheck;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => AdminCheck::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Rolü sonradan alınan veya kapatılan kullanıcıyı giriş sayfasına gönder
        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, \Illuminate\Http\Request $request) {
            $user = $request->user();

            // Üyeler ve misafirler giriş yapmış kalır, yetkisiz alanlarda standart 403 sayfasını görür
            if ($user && $user->hasAnyRole(['uye', 'misafir'])) {
                return null;
            }

            if ($user && ! $user->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim'])) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Hesabınız henüz onaylanmadı veya erişiminiz kapatıldı. Lütfen yönetici ile iletişime geçin.',
                ]);
            }
        });
    })->create();