<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'       => 'Administrator',
                'email'      => 'admin@webmagang.test',
                'no_telepon' => '081200000000',
                'role'       => User::ROLE_ADMIN,
                'password'   => Hash::make('admin12345'),
            ]
        );
    }
}