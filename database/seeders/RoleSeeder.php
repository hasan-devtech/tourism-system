<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Company;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Role::create(['name' => 'Hotel Company', 'type' => 'company']);
        Role::create(['name' => 'Tour Company', 'type' => 'company']);
        Role::create(['name' => 'Airline Company', 'type' => 'company']);
        // Role::create(['name' => 'Restaurant Company', 'type' => 'company']);

        // Role::create(['name' => 'Hotels Admin', 'type' => 'admin']);
        // Role::create(['name' => 'Restaurantsc Admin', 'type' => 'admin']);
        Role::create(['name' => 'Tours Admin', 'type' => 'admin']);
        Role::create(['name' => 'Airlines Admin', 'type' => 'admin']);

        Role::create(['name' => 'Super Admin', 'type' => 'super_admin']);
        Admin::create(["name"=>"hasan","email"=>"hasan@gmail.com","password"=>12345678,"role_id"=>5]);
        // Company::create(["name"=>"company1","email"=>"company1@gmail.com","phone_number"=>0999999999,"password"=>87654321,"commercial_register_file"=>".pdf","role_id"=>2]);
    }
}
