<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class DocumentPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds for Document Management permissions
     */
    public function run()
    {
        echo "=== Document Permission Seeder ===\n\n";
        
        // Define all document-related permissions
        $permissions = [
            'admin.documents.view',      // View documents
            'admin.documents.download',  // Download documents
        ];
        
        // Create permissions if they don't exist
        echo "Creating document permissions...\n";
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
        
        echo "\n✅ Document permissions seeded successfully!\n";
        echo "\n⚠️  IMPORTANT: Users must logout and login again to refresh permissions!\n";
    }
}
