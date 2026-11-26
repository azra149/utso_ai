<?php

namespace App\Http\Middleware;

use App\Support\SemaOnar;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UyeSemaOnar
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SemaOnar::demandsUserId()) {
            return response()->view('errors.uye-bakim', [], 503);
        }

        return $next($request);
    }
}
