<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $totalUsers = User::count();
        $totalTasks = Task::count();
        $completedTasks = Task::where('status', 'completed')->count();
        $pendingTasks = Task::where('status', 'pending')->count();

        return view('admin.dashboard', compact('totalUsers', 'totalTasks', 'completedTasks', 'pendingTasks'));
    }

    public function users()
    {
        $users = User::withCount('tasks')->latest()->get();

        return view('admin.users', compact('users'));
    }
}
