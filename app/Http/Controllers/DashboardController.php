<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $roles = $request->user()->roles;

        if ($roles->count() === 1) {
            // Pertahankan pesan sukses melewati redirect kedua.
            $request->session()->reflash();

            return redirect()->route('dashboard.'.$roles->first()->slug);
        }

        return view('dashboard.index', ['roles' => $roles]);
    }

    public function show(Request $request): View
    {
        $role = $request->route()->defaults['role'];
        $isSuperAdmin = $role === 'super-admin';

        return view('dashboard.role', [
            'user' => $request->user(),
            'roleName' => config("rumahkita.roles.$role"),
            'userCount' => $isSuperAdmin ? User::count() : null,
            'logs' => $isSuperAdmin ? ActivityLog::with('user')->latest('id')->limit(10)->get() : null,
        ]);
    }
}
