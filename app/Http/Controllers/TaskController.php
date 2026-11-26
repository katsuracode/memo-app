<?php

// app/Http/Controllers/TaskController.php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    /**
     * タスク一覧表示（ページネーション・検索付き）
     */
    public function index(Request $request)
    {
        $query = Task::query();

        // ログインユーザーのタスクのみ（管理者は全タスク表示）
        if (! $request->user()->isAdmin()) {
            $query->where('user_id', Auth::id());
        } else {
            // 管理者の場合はユーザー情報も一緒に取得
            $query->with('user');
        }

        // ステータスフィルタ
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 優先度フィルタ
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        // キーワード検索
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%'.$request->search.'%')
                    ->orWhere('description', 'like', '%'.$request->search.'%');
            });
        }

        // 並び順（期限が近い順）
        $query->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderBy('due_date', 'asc')
            ->orderBy('created_at', 'desc');

        $tasks = $query->paginate(10)->withQueryString();

        return view('tasks.index', compact('tasks'));
    }

    /**
     * 📝 補足説明
     *
     * Task::query()とは？
     * - クエリビルダーのインスタンスを取得するメソッド
     * - 条件分岐で動的にクエリを組み立てる時に使う
     *
     * 例：
     * $query = Task::query();  // クエリビルダー取得
     * if ($status) {
     *     $query->where('status', $status);  // 条件があれば追加
     * }
     * $tasks = $query->get();
     *
     * ----------------------------------------
     *
     * サブクエリ（where内の無名関数）とは？
     * - OR条件をグループ化して、他の検索条件と組み合わせるために使う
     *
     * 例：
     * $query->where(function($q) use ($request) {
     *     $q->where('title', 'like', '%' . $request->search . '%')
     *       ->orWhere('description', 'like', '%' . $request->search . '%');
     * });
     *
     * これにより生成されるSQL:
     * WHERE (title LIKE '%keyword%' OR description LIKE '%keyword%') AND 他の条件
     *
     * もしwhere()を使わずにorWhere()だけ書くと：
     * WHERE title LIKE '%keyword%' OR description LIKE '%keyword%' OR 他の条件
     * → 意図しない結果になる！
     *
     * ----------------------------------------
     *
     * orderByRaw()とCASE文
     * - orderByRaw(): 生のSQL文で並び替え
     * - CASE文: SQLの条件分岐（if文のようなもの）
     *
     * 例：
     * $query->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
     *
     * 意味：
     * - status = 'completed'（完了）なら「1」を返す
     * - それ以外（未完了）なら「0」を返す
     * - 0 < 1 なので、未完了が先、完了が後に並ぶ
     *
     * 複数のorderBy()の優先順位：
     * ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")  // ①完了を後ろに
     * ->orderBy('due_date', 'asc')      // ②期限が近い順
     * ->orderBy('created_at', 'desc');  // ③期限が同じ場合は新しい順
     *
     * 結果：
     * 未完了タスク（期限が近い順）
     *   ├ 2025-01-05 締切
     *   └ 2025-01-10 締切
     * 完了済みタスク（期限が近い順）
     *   └ 2025-01-01 締切
     *
     * ----------------------------------------
     *
     * withQueryString()とは？
     * - ページネーションリンクに現在のクエリパラメータを保持するメソッド
     * - 検索条件やフィルタがある場合、ページ移動しても条件が消えない
     *
     * 例：
     * URL: /tasks?status=completed&search=Laravel&page=2
     *
     * withQueryString()なし：
     * → 次ページのリンク: /tasks?page=3（検索条件が消える！）
     *
     * withQueryString()あり：
     * → 次ページのリンク: /tasks?status=completed&search=Laravel&page=3（条件保持！）
     */

    /**
     * タスク作成フォーム表示
     */
    public function create()
    {
        return view('tasks.create');
    }

    /**
     * タスク保存
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date|after_or_equal:today',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // 画像アップロード処理
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('tasks', 'public');
        }

        $request->user()->tasks()->create($validated);

        return redirect()->route('tasks.index')
            ->with('success', 'タスクを作成しました！');
    }

    /**
     * タスク詳細表示
     */
    public function show(Task $task)
    {
        // 自分のタスクまたは管理者のみ閲覧可能
        if ($task->user_id !== Auth::id() && ! auth()->user()->isAdmin()) {
            abort(403, 'このタスクを閲覧する権限がありません。');
        }

        return view('tasks.show', compact('task'));
    }

    /**
     * タスク編集フォーム表示
     */
    public function edit(Task $task)
    {
        // 自分のタスクのみ編集可能
        if ($task->user_id !== Auth::id()) {
            abort(403, 'このタスクを編集する権限がありません。');
        }

        return view('tasks.edit', compact('task'));
    }

    /**
     * タスク更新
     */
    public function update(Request $request, Task $task)
    {
        // 自分のタスクのみ更新可能
        if ($task->user_id !== Auth::id()) {
            abort(403, 'このタスクを更新する権限がありません。');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // 画像アップロード処理
        if ($request->hasFile('image')) {
            // 古い画像を削除
            if ($task->image) {
                Storage::disk('public')->delete($task->image);
            }
            $validated['image'] = $request->file('image')->store('tasks', 'public');
        }

        // ステータスが完了に変わった場合、completed_atを設定
        if ($validated['status'] === 'completed' && $task->status !== 'completed') {
            $validated['completed_at'] = now();
        } elseif ($validated['status'] !== 'completed') {
            $validated['completed_at'] = null;
        }

        $task->update($validated);

        return redirect()->route('tasks.index')
            ->with('success', 'タスクを更新しました！');
    }

    /**
     * タスク削除
     */
    public function destroy(Task $task)
    {
        // 自分のタスクまたは管理者のみ削除可能
        if ($task->user_id !== Auth::id() && ! auth()->user()->isAdmin()) {
            abort(403, 'このタスクを削除する権限がありません。');
        }

        // 画像も削除
        if ($task->image) {
            Storage::disk('public')->delete($task->image);
        }

        $task->delete();

        return redirect()->route('tasks.index')
            ->with('success', 'タスクを削除しました。');
    }

    /**
     * タスクを完了にする
     */
    public function complete(Task $task)
    {
        // 自分のタスクのみ完了可能
        if ($task->user_id !== Auth::id()) {
            abort(403, 'このタスクを完了する権限がありません。');
        }

        $task->markAsCompleted();

        return back()->with('success', 'タスクを完了しました！');
    }

    /**
     * 画像を削除
     */
    public function deleteImage(Task $task)
    {
        // 自分のタスクのみ画像削除可能
        if ($task->user_id !== Auth::id()) {
            abort(403, 'このタスクの画像を削除する権限がありません。');
        }

        if ($task->image) {
            Storage::disk('public')->delete($task->image);
            $task->update(['image' => null]);
        }

        return back()->with('success', '画像を削除しました。');
    }
}
