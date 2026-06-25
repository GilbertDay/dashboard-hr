<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\HrUser;
use Illuminate\Http\Request;

class AktivitasController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = ActivityLog::with('user')->orderBy('created_at', 'desc');

        if ($user->role === 'admin') {
            if ($request->filled('user_id')) {
                $query->where('hr_user_id', $request->user_id);
            }
            $users = HrUser::orderBy('name')->get(['id', 'name', 'role']);
        } else {
            $query->where('hr_user_id', $user->id);
            $users = collect();
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('pages.aktivitas', compact('logs', 'users'));
    }
}
