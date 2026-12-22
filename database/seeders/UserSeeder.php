<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed one demo user per SprintLab role.
     */
    public function run(): void
    {
        $demoUsers = [
            [
                'name' => 'Demo Admin',
                'email' => 'admin@sprintlab.test',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Demo PM',
                'email' => 'pm@sprintlab.test',
                'role' => UserRole::PM,
            ],
            [
                'name' => 'Demo Product Owner',
                'email' => 'po@sprintlab.test',
                'role' => UserRole::ProductOwner,
            ],
            [
                'name' => 'Demo Developer',
                'email' => 'dev@sprintlab.test',
                'role' => UserRole::Developer,
            ],
            [
                'name' => 'Demo QA',
                'email' => 'qa@sprintlab.test',
                'role' => UserRole::QA,
            ],
        ];

        $passwordHash = Hash::make('password');

        foreach ($demoUsers as $attributes) {
            $user = User::query()->firstOrNew(['email' => $attributes['email']]);
            $user->forceFill([
                'name' => $attributes['name'],
                'password' => $passwordHash,
                'role' => $attributes['role'],
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }
    }
}
