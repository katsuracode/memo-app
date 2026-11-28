<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['user_id', 'title', 'description', 'status', 'priority', 'due_date', 'image', 'completed_at'])]

class Task extends Model
{
    use HasFactory;

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    /**
     * タスクの所有者
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 完了済みかどうか
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * 期限切れかどうか
     */
    public function isOverdue(): bool
    {
        if (! $this->due_date || $this->isCompleted()) {
            return false;
        }

        return $this->due_date->lt(today());
    }

    /**
     * タスクを完了にする
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * 画像のURLを取得
     */
    public function getImageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return Storage::disk('public')->url($this->image);
    }

    /**
     * 優先度の色を取得（Tailwind CSS用）
     */
    public function getPriorityColor(): string
    {
        return match ($this->priority) {
            'low' => 'green',
            'medium' => 'yellow',
            'high' => 'red',
            default => 'gray',
        };
    }

    /**
     * ステータスの色を取得
     */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            'pending' => 'gray',
            'in_progress' => 'blue',
            'completed' => 'green',
            default => 'gray',
        };
    }

    /**
     * 優先度の日本語名を取得
     */
    public function getPriorityLabel(): string
    {
        return match ($this->priority) {
            'low' => '低',
            'medium' => '中',
            'high' => '高',
            default => '不明',
        };
    }

    /**
     * ステータスの日本語名を取得
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => '未着手',
            'in_progress' => '進行中',
            'completed' => '完了',
            default => '不明',
        };
    }
}
