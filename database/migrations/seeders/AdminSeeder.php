<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            User::updateOrCreate(
                ['email' => 'admin@ecowaste.test'],
                [
                    'name' => 'Superadmin EcoWaste',
                    'password' => 'admin12345',
                    'role' => 'superadmin',
                    'is_verified' => true,
                ],
            );
        }
    }
}
