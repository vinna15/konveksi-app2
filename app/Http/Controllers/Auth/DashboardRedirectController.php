<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Route "dashboard" (dipakai Breeze) mengarahkan pengguna ke dashboard sesuai role. */
class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        return redirect()->route(match (true) {
            $user->isOwner() => 'owner.dashboard',
            $user->isAdmin() => 'admin.dashboard',
            default => 'customer.dashboard',
        });
    }
}