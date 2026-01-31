<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         Role::insert([
            ['name' => 'admin', 'created_by' => 1, 'updated_by' => 1],
            ['name' => 'employee', 'created_by' => 1, 'updated_by' => 1],
        ]);
    }
}
