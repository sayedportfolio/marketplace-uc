<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RejectedProvidersPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds for Rejected Providers permissions
     */
    public function run()
    {
        echo "=== Rejected Providers Permission Seeder ===\n\n";
        
        // Define permissions
        $permissions = [
            'eProviders.rejected',  // View rejected providers list
            'eProviders.show',      // View provider details
        ];
        
        // Create permissions if they don't exist
        echo "Creating permissions...\n";
        foreach ($permissions as $permission) {
            $perm = Permission::firstOrCreate(
                ['name' => $permission],
                ['guard_name' => 'web']
            );
            echo "  ✓ {$permission}\n";
        }
        
        // Assign to admin role
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            echo "\nAssigning permissions to admin role...\n";
            foreach ($permissions as $permission) {
                if (!$adminRole->hasPermissionTo($permission)) {
                    $adminRole->givePermissionTo($permission);
                    echo "  ✓ {$permission} → admin\n";
                } else {
                    echo "  - {$permission} (already assigned)\n";
                }
            }
        } else {
            echo "\n⚠️  Admin role not found!\n";
        }
        
        // Assign to manager role (if exists)
        $managerRole = Role::where('name', 'manager')->first();
        if ($managerRole) {
            echo "\nAssigning permissions to manager role...\n";
            foreach ($permissions as $permission) {
                if (!$managerRole->hasPermissionTo($permission)) {
                    $managerRole->givePermissionTo($permission);
                    echo "  ✓ {$permission} → manager\n";
                } else {
                    echo "  - {$permission} (already assigned)\n";
                }
            }
        }
        
        echo "\n✅ Rejected Providers permissions seeded successfully!\n";
        echo "\n⚠️  IMPORTANT: Users must logout and login again to refresh permissions!\n";
    }
}
