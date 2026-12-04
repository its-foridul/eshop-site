<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * First admin login. Change the password in Admin → Settings after the first login.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@shop.local'],
            ['name' => 'Admin', 'password' => 'password', 'role' => 'owner'],
        );
    }
}
