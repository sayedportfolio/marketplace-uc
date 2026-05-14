<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PincodePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create pincode permissions if they don't exist
        $permissions = [
            'pincodes.index',
            'pincodes.create',
            'pincodes.edit',
            'pincodes.destroy',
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
            echo "Pincode permissions assigned to admin role\n";
        }

        // Assign permissions to manager role if exists
        $managerRole = Role::where('name', 'manager')->first();
        if ($managerRole) {
            $managerRole->givePermissionTo($permissions);
            echo "Pincode permissions assigned to manager role\n";
        }

        echo "Pincode permissions seeded successfully!\n";
    }
}
