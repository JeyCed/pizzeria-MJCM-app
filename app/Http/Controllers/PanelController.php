<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    /** "/panel" manda a cada persona a su pantalla según su rol. */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $role = Role::tryFrom($user->role);
        abort_if($role === null, 403, 'Tu usuario no tiene un rol válido.');

        return redirect()->route($role->homeRoute());
    }
}
