<?php

   namespace Database\Seeders;

   use App\Models\Permission;
   use App\Models\Role;
   use Illuminate\Database\Seeder;

   class RolePermissionSeeder extends Seeder
   {
      public function run(): void {
         // Reset cached roles and permissions
         app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
         // ============================================
         // Create Permissions
         // ============================================
         $permissions = [
            // Users
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',
            // Roles
            'view-roles',
            'create-roles',
            'edit-roles',
            'delete-roles',
            // Permissions
            'view-permissions',
            'create-permissions',
            'edit-permissions',
            'delete-permissions',
            // Academic Years
            'view-academic-years',
            'create-academic-years',
            'edit-academic-years',
            'delete-academic-years',
            // Institution Levels
            'view-institution-levels',
            'create-institution-levels',
            'edit-institution-levels',
            'delete-institution-levels',
            // Institutions
            'view-institutions',
            'create-institutions',
            'edit-institutions',
            'toggle-active-institutions',
            'delete-institutions',
            // Institution Headmasters
            'view-institution-headmasters',
            'create-institution-headmasters',
            'edit-institution-headmasters',
            'delete-institution-headmasters',
         ];
         foreach($permissions as $permission) {
            Permission::firstOrCreate([
               'name'       => $permission,
               'guard_name' => 'api',
            ]);
         }
         // ============================================
         // Create Roles
         // ============================================
         $roles = [
            // Super Admin: Semua permission
            'super-admin' => Permission::all()->pluck('name')->toArray(),
            // Admin: Kelola institusi + kepala sekolah sendiri
            'admin'       => [
               // Users (view only untuk melihat data user di lembaganya)
               'view-users',
               // Academic Years (hanya view)
               'view-academic-years',
               // Institution Levels (hanya view)
               'view-institution-levels',
               // Institutions (kelola sendiri)
               'view-institutions',
               'create-institutions',
               'edit-institutions',
               'toggle-active-institutions',
               'delete-institutions',
               // Institution Headmasters (kelola sendiri)
               'view-institution-headmasters',
               'create-institution-headmasters',
               'edit-institution-headmasters',
               'delete-institution-headmasters',
            ],
            // Teacher: Read-only
            'teacher'     => [
               'view-users',
               'view-institutions',
               'view-institution-headmasters',
               'view-academic-years',
               'view-institution-levels',
            ],
         ];
         foreach($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate([
               'name'       => $roleName,
               'guard_name' => 'api',
            ]);
            $role->syncPermissions($rolePermissions);
         }
         $this->command->info('RolePermissionSeeder: ' . Permission::count() . ' permissions, ' . Role::count() . ' roles created successfully!');
      }
   }