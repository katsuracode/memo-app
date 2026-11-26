<?php

// app/Http/Controllers/TaskController.php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    /**
     * コンストラクタで一括認可
     * index → viewAny / show → view / create・store → create
     * edit・update → update / destroy → delete
     */
    public function __construct()
    {
        $this->authorizeResource(Task::class, 'task');
    }

    public function index(Request $request)
    {
        $query = Task::query();

        if (! $request->user()->isAdmin()) {
            $query->where('user_id', Auth::id());
        } else {
            $query->with('user');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%'.$request->search.'%')
                    ->orWhere('description', 'like', '%'.$request->search.'%');
            });
        }

        $query->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderBy('due_date', 'asc')
            ->orderBy('created_at', 'desc');

        $tasks = $query->paginate(10)->withQueryString();

        return view('tasks.index', compact('tasks'));
    }

    public function create()
    {
        return view('tasks.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date|after_or_equal:today',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('tasks', 'public');
        }

        $request->user()->tasks()->create($validated);

        return redirect()->route('tasks.index')->with('success', 'タスクを作成しました！');
    }

    public function show(Task $task)
    {
        // authorizeResource により view が自動適用済み → ガード不要
        return view('tasks.show', compact('task'));
    }

    public function edit(Task $task)
    {
        // update ポリシーが適用済み
        return view('tasks.edit', compact('task'));
    }

    public function update(Request $request, Task $task)
    {
        // update ポリシーが適用済み
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('image')) {
            if ($task->image) {
                Storage::disk('public')->delete($task->image);
            }
            $validated['image'] = $request->file('image')->store('tasks', 'public');
        }

        if ($validated['status'] === 'completed' && $task->status !== 'completed') {
            $validated['completed_at'] = now();
        } elseif ($validated['status'] !== 'completed') {
            $validated['completed_at'] = null;
        }

        $task->update($validated);

        return redirect()->route('tasks.index')->with('success', 'タスクを更新しました！');
    }

    public function destroy(Task $task)
    {
        // delete ポリシーが適用済み
        if ($task->image) {
            Storage::disk('public')->delete($task->image);
        }
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'タスクを削除しました。');
    }

    /**
     * タスクを完了にする（カスタムアクション）
     */
    public function complete(Task $task)
    {
        Gate::authorize('complete', $task); // ← 追加

        $task->markAsCompleted();

        return back()->with('success', 'タスクを完了しました！');
    }

    /**
     * 画像を削除（カスタムアクション）
     */
    public function deleteImage(Task $task)
    {
        Gate::authorize('deleteImage', $task); // ← 追加

        if ($task->image) {
            Storage::disk('public')->delete($task->image);
            $task->update(['image' => null]);
        }

        return back()->with('success', '画像を削除しました。');
    }
}
