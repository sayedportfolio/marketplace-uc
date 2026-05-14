<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class GeographyPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create geography permissions if they don't exist
        $permissions = [
            // States
            'states.index',
            'states.create',
            'states.store',
            'states.show',
            'states.edit',
            'states.update',
            'states.destroy',
            // Districts
            'districts.index',
            'districts.create',
            'districts.store',
            'districts.show',
            'districts.edit',
            'districts.update',
            'districts.destroy',
            // Cities
            'cities.index',
            'cities.create',
            'cities.store',
            'cities.show',
            'cities.edit',
            'cities.update',
            'cities.destroy',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web'
            ]);
        }

        // Assign permissions to admin role
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($permissions);
            echo "Geography permissions assigned to admin role\n";
        }

        // Assign permissions to manager role if exists
        $managerRole = Role::where('name', 'manager')->first();
        if ($managerRole) {
            $managerRole->givePermissionTo($permissions);
            echo "Geography permissions assigned to manager role\n";
        }

        echo "Geography permissions seeded successfully!\n";
    }
}
