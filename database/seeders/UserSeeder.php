<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'finance@sillogroup.co.id'],
            [
                'name' => 'Finance Admin',
                'password' => 'finance123',
                'role' => 'finance-admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'it@sillogroup.co.id'],
            [
                'name' => 'IT Admin',
                'password' => 'itadmin123',
                'role' => 'it-admin',
            ]
        );
    }
}
