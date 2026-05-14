<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class DiagnosePermissions extends Seeder
{
    public function run()
    {
        echo "=== Permission Diagnosis ===\n\n";
        
        // Get first user (usually admin)
        $user = User::first();
        
        if (!$user) {
            echo "No users found!\n";
            return;
        }
        
        echo "User: {$user->email}\n";
        echo "Roles: " . $user->roles->pluck('name')->implode(', ') . "\n\n";
        
        // Check specific permissions
        $permissionsToCheck = [
            'eServices.edit',
            'eServices.questions',
            'pincodes.index',
            'pincodes.create',
            'pincodes.edit',
            'pincodes.destroy',
        ];
        
        echo "=== User Permission Check ===\n";
        foreach ($permissionsToCheck as $perm) {
            $hasPermission = $user->can($perm);
            $exists = Permission::where('name', $perm)->exists();
            echo sprintf(
                "%-25s | User Has: %-3s | Exists in DB: %-3s\n",
                $perm,
                $hasPermission ? 'YES' : 'NO',
                $exists ? 'YES' : 'NO'
            );
        }
        
        // Check admin role
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            echo "\n=== Admin Role Permissions ===\n";
            $allPerms = $adminRole->permissions->pluck('name')->toArray();
            
            // Filter relevant permissions
            $relevantPerms = array_filter($allPerms, function($perm) {
                return str_starts_with($perm, 'eServices') || str_starts_with($perm, 'pincodes');
            });
            
            foreach ($relevantPerms as $perm) {
                echo "  ✓ {$perm}\n";
            }
            
            // Check if permissions need to be created
            echo "\n=== Missing Permissions ===\n";
            foreach ($permissionsToCheck as $perm) {
                if (!Permission::where('name', $perm)->exists()) {
                    echo "Creating permission: {$perm}\n";
                    Permission::create(['name' => $perm, 'guard_name' => 'web']);
                    $adminRole->givePermissionTo($perm);
                    echo "  ✓ Created and assigned to admin\n";
                }
            }
        }
        
        echo "\n=== SOLUTION ===\n";
        echo "1. Clear cache: php artisan cache:clear\n";
        echo "2. Clear route cache: php artisan route:clear\n";
        echo "3. Clear config cache: php artisan config:clear\n";
        echo "4. Logout and login again to refresh session\n";
    }
}
