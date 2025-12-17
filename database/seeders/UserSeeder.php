<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /* to build the password
        ❯ php artisan tinker
        Psy Shell v0.9.12 (PHP 7.4.27 — cli) by Justin Hileman
        >>> echo Hash::make('123456');
        */

        $user = User::create([
            'name' => 'Test',
            'email' => 'test@' . env('ROUTE_DOMAIN'),
            'password' => '<replace with password hash>',
        ]);



    }
}
