<?php

namespace App\Http\Middleware;

use App\Models\TbUser;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuth
{
    public function handle(Request $request, Closure $next): Response|RedirectResponse
    {
        $admin = TbUser::query()->find($request->session()->get('admin_id'));

        if (! $admin || $admin->role !== 'admin') {
            $request->session()->forget(['admin_id', 'admin_nama']);

            return redirect()->route('login');
        }

        $request->session()->put('admin_nama', $admin->nama);

        return $next($request);
    }
}
