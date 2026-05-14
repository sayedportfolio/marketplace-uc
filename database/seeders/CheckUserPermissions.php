<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class CheckUserPermissions extends Seeder
{
    public function run()
    {
        echo "=== Checking User Permissions ===\n\n";
        
        // Get first user (usually admin)
        $user = User::first();
        
        if (!$user) {
            echo "No users found!\n";
            return;
        }
        
        echo "User: {$user->email}\n";
        echo "Roles: " . $user->roles->pluck('name')->implode(', ') . "\n";
        echo "Has eServices.edit permission: " . ($user->can('eServices.edit') ? 'YES' : 'NO') . "\n\n";
        
        // Check admin role permissions
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            echo "=== Admin Role Permissions ===\n";
            $eServicePerms = $adminRole->permissions()
                ->where('name', 'like', 'eServices.%')
                ->pluck('name');
            
            if ($eServicePerms->isEmpty()) {
                echo "No eServices permissions found for admin role!\n";
                echo "Assigning eServices permissions to admin role...\n";
                
                $permissions = ['eServices.index', 'eServices.create', 'eServices.edit', 'eServices.store', 'eServices.update', 'eServices.destroy'];
                foreach ($permissions as $perm) {
                    $permission = Permission::where('name', $perm)->first();
                    if ($permission) {
                        $adminRole->givePermissionTo($permission);
                        echo "  ✓ Assigned: {$perm}\n";
                    }
                }
                
                echo "\nPermissions assigned! Please logout and login again.\n";
            } else {
                echo "eServices permissions:\n";
                foreach ($eServicePerms as $perm) {
                    echo "  ✓ {$perm}\n";
                }
            }
        }
    }
}
