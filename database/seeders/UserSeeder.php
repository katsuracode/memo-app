<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 管理者ユーザー
        User::create([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        // 一般ユーザー
        User::create([
            'name' => '田中太郎',
            'email' => 'tanaka@example.com',
            'password' => 'password',
            'role' => 'user',
        ]);

        User::create([
            'name' => '佐藤花子',
            'email' => 'sato@example.com',
            'password' => 'password',
            'role' => 'user',
        ]);
    }
}
