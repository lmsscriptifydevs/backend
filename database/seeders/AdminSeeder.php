<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Foundation\Auth\User;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        User::create([
            'fname'=>'admin',
            'lname'=>'admin',
            'email' => 'admin@grape-task.com',
            'password' => bcrypt('adminpassword'),
            'role' => 'isAdmin',
        ]);
    }
}
