<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\Area;
use App\Models\University;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $permissions = [
            'manage_students',
            'approve_students',
            'reject_students',
            'manage_drivers',
            'manage_vehicles',
            'manage_universities',
            'manage_areas',
            'manage_payments',
            'view_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $accountant = Role::firstOrCreate(['name' => 'accountant']);

        $superAdmin->syncPermissions($permissions);
        $admin->syncPermissions([
            'manage_students',
            'approve_students',
            'reject_students',
            'manage_drivers',
            'manage_vehicles',
            'manage_universities',
            'manage_areas',
            'view_reports',
        ]);
        $accountant->syncPermissions(['manage_payments', 'view_reports']);

        $user = User::firstOrCreate(
            ['phone' => '01000000000'],
            [
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'password' => Hash::make('password'),
                'user_type' => UserType::Admin,
                'phone_verified_at' => now(),
            ]
        );

        $user->syncRoles(['super_admin']);

        // مواعيد الترحيل صارت خاصية للجامعة نفسها
        University::firstOrCreate(
            ['name' => 'Default University'],
            [
                'transport_service' => 'round_trip',
                'available_service_types' => ['outbound', 'return', 'round_trip'],
                'is_active' => true,
            ]
        );

        Area::firstOrCreate(['name' => 'Default Area']);
    }
}
