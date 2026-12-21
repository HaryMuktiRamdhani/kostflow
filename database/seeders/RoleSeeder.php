<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['super_admin', 'owner', 'staff', 'tenant'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // Ganti email ini sesuai akun yang tadi kamu buat di make:filament-user
        if ($admin = User::where('email', 'admin@kostflow.test')->first()) {
            $admin->assignRole('super_admin');
        }
    }
}