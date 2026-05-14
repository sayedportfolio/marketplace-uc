<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class Milestone02PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds for Milestone 02 permissions
     * Ensures all required permissions exist and are assigned to admin and manager roles
     */
    public function run()
    {
        echo "=== Milestone 02 Permission Seeder ===\n\n";
        
        // Define all Milestone 02 permissions
        $permissions = [
            // Service Questions (Requirements 4.1-4.9)
            'eServices.questions',
            'eServices.questions.store',
            'eServices.questions.update',
            'eServices.questions.destroy',
            'eServices.questions.reorder',
            
            // Pincodes (Requirements 10.1-10.14)
            'pincodes.index',
            'pincodes.create',
            'pincodes.store',
            'pincodes.edit',
            'pincodes.update',
            'pincodes.destroy',
            'pincodes.import',
            'pincodes.import.process',
            'pincodes.sample',
            'pincodes.coverage',
            'pincodes.coverage.export.excel',
            'pincodes.coverage.export.pdf',
            'pincodes.toggle',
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
                    echo "  ✓ {$permission}\n";
                }
            }
        }
        
        // Assign to manager role (if exists)
        $managerRole = Role::where('name', 'manager')->first();
        if ($managerRole) {
            echo "\nAssigning permissions to manager role...\n";
            foreach ($permissions as $permission) {
                if (!$managerRole->hasPermissionTo($permission)) {
                    $managerRole->givePermissionTo($permission);
                    echo "  ✓ {$permission}\n";
                }
            }
        }
        
        echo "\n✅ Milestone 02 permissions seeded successfully!\n";
        echo "\n⚠️  IMPORTANT: Users must logout and login again to refresh permissions!\n";
    }
}
