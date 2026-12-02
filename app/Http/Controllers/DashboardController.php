<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'notifications' => $user->isAdmin() ? $user->notifications()->latest()->limit(10)->get() : collect(),
            'hasUnread' => $user->isAdmin() && $user->unreadNotifications()->exists(),
        ]);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return to_route('dashboard')->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
