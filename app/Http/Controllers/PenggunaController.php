<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\HrUser;
use Carbon\Carbon;

class PenggunaController extends Controller
{
    public function __invoke()
    {
        $users = HrUser::orderBy('name')->get()->map(fn ($u) => [
            'name'       => $u->name,
            'email'      => $u->email,
            'role'       => $u->role === 'admin' ? 'HR Admin' : 'HR Staff',
            'initials'   => collect(explode(' ', $u->name))->map(fn ($w) => strtoupper($w[0]))->take(2)->implode(''),
            'lastActive' => $u->created_at ? Carbon::parse($u->created_at)->diffForHumans() : '-',
        ])->all();

        $recentLogs = ActivityLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('pages.pengguna', compact('users', 'recentLogs'));
    }
}
