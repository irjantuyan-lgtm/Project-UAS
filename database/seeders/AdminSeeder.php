<?php

namespace Database\Seeders;

use App\Models\TbUser;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        TbUser::updateOrCreate(
            ['email' => 'admin@ecowaste.test'],
            ['nama' => 'Admin', 'password' => 'admin12345', 'role' => 'admin']
        );
    }
}
