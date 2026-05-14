<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ServiceWizardPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create permissions for service wizard
        $permissions = [
            'service-wizard.index',
            'serviceQuestions.index',
            'serviceQuestions.create',
            'serviceQuestions.store',
            'serviceQuestions.show',
            'serviceQuestions.edit',
            'serviceQuestions.update',
            'serviceQuestions.destroy',
            'serviceQuestions.batch',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Give permissions to admin role (role_id = 2)
        $adminRole = Role::find(2);
        if ($adminRole) {
            $adminRole->givePermissionTo($permissions);
        }
    }
}
