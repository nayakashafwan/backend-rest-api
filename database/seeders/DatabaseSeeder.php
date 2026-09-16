<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed aplikasi: roles & permission (sesuai PRD), master data minimal,
     * dan satu akun super_admin untuk pengujian API.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
        ]);

        $department = Department::firstOrCreate(
            ['code' => 'IT'],
            ['name' => 'Teknologi Informasi', 'is_active' => true],
        );

        $position = Position::firstOrCreate(
            ['code' => 'HRIS-ADM'],
            [
                'department_id' => $department->id,
                'name' => 'Administrator HRIS',
                'level' => 1,
                'is_active' => true,
            ],
        );

        $location = Location::firstOrCreate(
            ['name' => 'Kantor Pusat JSD'],
            [
                'address' => 'Jakarta, Indonesia',
                'latitude' => -6.2000000,
                'longitude' => 106.8166666,
                'radius_meters' => 100,
                'timezone' => 'Asia/Jakarta',
                'is_active' => true,
            ],
        );

        $user = User::firstOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Super Admin',
                'password' => 'password',
            ],
        );
        $user->assignRole('super_admin');

        Employee::firstOrCreate(
            ['user_id' => $user->id],
            [
                'nip' => 'JSD-0001',
                'full_name' => 'Super Admin',
                'department_id' => $department->id,
                'position_id' => $position->id,
                'primary_location_id' => $location->id,
                'hire_date' => now()->toDateString(),
                'status' => 'active',
            ],
        );
    }
}
