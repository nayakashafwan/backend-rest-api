<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed roles dan permission sesuai PRD Backend Sistem Kepegawaian:
     * 5 role (super_admin, hr_admin, supervisor, employee, viewer)
     * dan 37 permission beserta pemetaannya per role.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Employee
            'employees.view',
            'employees.view-own',
            'employees.create',
            'employees.update',
            'employees.delete',
            // Master data
            'departments.manage',
            'positions.manage',
            'locations.manage',
            'shifts.manage',
            'rotation-patterns.manage',
            'holidays.manage',
            // Jadwal
            'schedules.view-own',
            'schedules.view-team',
            'schedules.view-all',
            'schedules.manage',
            'schedules.generate',
            // Presensi
            'attendance.check-in',
            'attendance.view-own',
            'attendance.view-team',
            'attendance.view-all',
            'attendance.correct',
            // Face recognition
            'face.enroll-self',
            'face.enroll-others',
            'face.re-enroll-approve',
            // Pengajuan
            'requests.create',
            'requests.view-own',
            'requests.view-team',
            'requests.view-all',
            'requests.approve-supervisor',
            'requests.approve-hr',
            'requests.cancel',
            // Laporan
            'reports.view-personal',
            'reports.view-team',
            'reports.view-all',
            'reports.export',
            // Sistem
            'system.settings',
            'system.audit-log',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $rolePermissions = [
            'super_admin' => $permissions,
            'hr_admin' => [
                'employees.view', 'employees.view-own', 'employees.create', 'employees.update', 'employees.delete',
                'departments.manage', 'positions.manage', 'locations.manage', 'shifts.manage',
                'rotation-patterns.manage', 'holidays.manage',
                'schedules.view-own', 'schedules.view-team', 'schedules.view-all', 'schedules.manage', 'schedules.generate',
                'attendance.check-in', 'attendance.view-own', 'attendance.view-team', 'attendance.view-all', 'attendance.correct',
                'face.enroll-self', 'face.enroll-others', 'face.re-enroll-approve',
                'requests.create', 'requests.view-own', 'requests.view-team', 'requests.view-all',
                'requests.approve-supervisor', 'requests.approve-hr', 'requests.cancel',
                'reports.view-personal', 'reports.view-team', 'reports.view-all', 'reports.export',
            ],
            'supervisor' => [
                'employees.view', 'employees.view-own',
                'schedules.view-own', 'schedules.view-team', 'schedules.manage',
                'attendance.check-in', 'attendance.view-own', 'attendance.view-team', 'attendance.correct',
                'face.enroll-self',
                'requests.create', 'requests.view-own', 'requests.view-team', 'requests.approve-supervisor', 'requests.cancel',
                'reports.view-personal', 'reports.view-team', 'reports.export',
            ],
            'employee' => [
                'employees.view-own',
                'schedules.view-own',
                'attendance.check-in', 'attendance.view-own',
                'face.enroll-self',
                'requests.create', 'requests.view-own', 'requests.cancel',
                'reports.view-personal',
            ],
            'viewer' => [
                'employees.view',
                'schedules.view-all',
                'attendance.view-all',
                'requests.view-all',
                'reports.view-all',
            ],
        ];

        foreach ($rolePermissions as $roleName => $rolePerms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($rolePerms);
        }
    }
}
