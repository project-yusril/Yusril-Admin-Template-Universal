<?php

namespace Database\Seeders;

use App\Modules\Dashboards\TemplateRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class YatuRolesSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::findOrCreate('users.all-users.view', 'web');
        $admin = Role::findOrCreate('Admin', 'web')->givePermissionTo($permission);
        $viewer = Role::findOrCreate('Viewer', 'web');
        $admin->givePermissionTo(Permission::findOrCreate(TemplateRegistry::RAG_UPLOAD_PERMISSION, 'web'));

        foreach (array_keys(config('dashboards.templates')) as $slug) {
            $view = Permission::findOrCreate(TemplateRegistry::permission($slug), 'web');
            $admin->givePermissionTo($view);
            $viewer->givePermissionTo($view);
        }
    }
}
