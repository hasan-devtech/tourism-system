<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        $roles = [
            ['name' => 'Tour Company', 'type' => 'company'],
            ['name' => 'Airline Company', 'type' => 'company'],
            ['name' => 'Tours Admin', 'type' => 'admin'],
            ['name' => 'Airlines Admin', 'type' => 'admin'],
            ['name' => 'Super Admin', 'type' => 'super_admin']
        ];
        // Create roles
        foreach ($roles as $role) {
            Role::create($role);
        }
        Admin::create([
            'name' => 'hasan',
            'email' => 'hasan@gmail.com',
            'password' => 12345678, // Use Hash::make to hash the password
            'role_id' => Role::where('name', 'Super Admin')->first()->id
        ]);
         // Uncomment and update the following line if you want to create a company

        $this->call([
            CountriesCitiesAddressesSeeder::class,
            // RoleSeeder::class,
            // ServiceSeeder::class
        ]);
    }
}
