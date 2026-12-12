<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'nom' => 'Super Admin',
            'email' => 'admin@ebov.mg',
            'role' => 'super_admin',
            'exploitation_id' => null,
        ]);
    }
}
