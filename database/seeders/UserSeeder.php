<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@studyplane.test'],
            [
                'name' => 'StudyPlane Admin',
                'username' => 'admin',
                'password' => Hash::make('TestAdmin123'),
                'role' => 'admin',
                'theme_preference' => 'light',
                'email_verified_at' => now(),
                'current_streak' => 12,
                'longest_streak' => 21,
                'last_studied_date' => now()->toDateString(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'member@studyplane.test'],
            [
                'name' => 'Test Member',
                'username' => 'member',
                'password' => Hash::make('TestUser123'),
                'role' => 'student',
                'theme_preference' => 'light',
                'email_verified_at' => now(),
                'current_streak' => 5,
                'longest_streak' => 9,
                'last_studied_date' => now()->toDateString(),
            ]
        );
    }
}