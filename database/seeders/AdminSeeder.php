<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        $admin=Admin::first();
        if($admin){
            return;
        }
        
        Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin@zapcash.com',
            'password' => bcrypt("Admin@123"),
        ]);
    }
}
