<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;

class FixPermissions extends Command
{
    protected $signature = 'permissions:fix {--user= : User ID to assign admin role (optional)}';
    protected $description = 'Fix permissions: clear cache, sync all route permissions, assign to admin role';

    public function handle()
    {
        $this->info('Step 1: Clearing permission cache...');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->info('  ✓ Cache cleared');

        $this->info('Step 2: Ensuring admin role exists...');
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->info("  ✓ Admin role ID: {$adminRole->id}");

        $this->info('Step 3: Syncing all route-based permissions...');
        $routes = \Illuminate\Support\Facades\Route::getRoutes();
        $skipControllers = ['LoginController', 'ForgotPasswordController', 'ResetPasswordController', 'RegisterController', 'PayPalController'];
        $count = 0;

        foreach ($routes as $route) {
            $name = $route->getName();
            if (!$name) continue;
            if (str_starts_with($name, 'LaravelInstaller') || str_starts_with($name, 'LaravelUpdater') || str_starts_with($name, 'debugbar') || str_starts_with($name, 'cashier.')) continue;

            try {
                $controller = class_basename($route->getController());
                if (in_array($controller, $skipControllers)) continue;
                if (str_contains($controller, 'API')) continue;
            } catch (\Throwable $e) {
                continue;
            }

            try {
                $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                if (!$adminRole->hasPermissionTo($permission)) {
                    $adminRole->givePermissionTo($permission);
                    $count++;
                }
            } catch (\Throwable $e) {
                // skip duplicates
            }
        }
        $this->info("  ✓ {$count} new permissions assigned to admin role");

        $this->info('Step 4: Checking admin users...');
        $userId = $this->option('user');

        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                $user->syncRoles(['admin']);
                $this->info("  ✓ User [{$user->email}] assigned admin role");
            } else {
                $this->error("  User ID {$userId} not found");
            }
        } else {
            // Show users without admin role
            $admins = User::role('admin')->get();
            if ($admins->isEmpty()) {
                $this->warn('  No admin users found!');
                $firstUser = User::first();
                if ($firstUser) {
                    $firstUser->syncRoles(['admin']);
                    $this->info("  ✓ Assigned admin role to first user: {$firstUser->email}");
                }
            } else {
                foreach ($admins as $admin) {
                    $this->info("  ✓ Admin: {$admin->email}");
                }
            }
        }

        $this->info('Step 5: Clearing all caches...');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->info('  ✓ All caches cleared');

        $this->info('');
        $this->info('Done! Please logout and login again.');
    }
}
