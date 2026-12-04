<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@vola.id')->first()
            ?? User::where('email', 'admin@vola.test')
                ->where('role', UserRole::Admin)
                ->first();

        if ($admin) {
            $admin->forceFill([
                'name' => 'Admin Vola',
                'email' => 'admin@vola.id',
                'email_verified_at' => $admin->email_verified_at ?? now(),
                'password' => Hash::make('password'),
                'phone' => $admin->phone ?? '081234567890',
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
            ])->save();

            return;
        }

        User::create([
            'name' => 'Admin Vola',
            'email' => 'admin@vola.id',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '081234567890',
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
    }
}
