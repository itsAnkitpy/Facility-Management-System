<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Seeds master permissions that will be mirrored to tenant schemas
     * when modules are enabled by Super Admin.
     */
    public function run(): void
    {
        $permissions = [
            // RESERVATION MODULE
            [
                'module' => 'reservation',
                'permission' => 'reservation.view_bookings',
                'description' => 'View all bookings and reservations',
            ],
            [
                'module' => 'reservation',
                'permission' => 'reservation.create_bookings',
                'description' => 'Create new bookings and reservations',
            ],
            [
                'module' => 'reservation',
                'permission' => 'reservation.modify_bookings',
                'description' => 'Modify existing bookings (date, time, facility)',
            ],
            [
                'module' => 'reservation',
                'permission' => 'reservation.cancel_bookings',
                'description' => 'Cancel bookings and initiate refunds',
            ],
            [
                'module' => 'reservation',
                'permission' => 'reservation.approve_refunds',
                'description' => 'Approve or reject refund requests',
            ],
            [
                'module' => 'reservation',
                'permission' => 'reservation.view_calendar',
                'description' => 'View facility availability calendar',
            ],

            // REPORTING MODULE
            [
                'module' => 'reporting',
                'permission' => 'reporting.view_reports',
                'description' => 'View all issue reports and tickets',
            ],
            [
                'module' => 'reporting',
                'permission' => 'reporting.create_reports',
                'description' => 'Create new issue reports',
            ],
            [
                'module' => 'reporting',
                'permission' => 'reporting.assign_vendors',
                'description' => 'Assign vendors to reported issues',
            ],
            [
                'module' => 'reporting',
                'permission' => 'reporting.escalate_issues',
                'description' => 'Escalate issues to higher authority',
            ],
            [
                'module' => 'reporting',
                'permission' => 'reporting.close_issues',
                'description' => 'Mark issues as resolved and close them',
            ],
            [
                'module' => 'reporting',
                'permission' => 'reporting.view_sla_tracker',
                'description' => 'View SLA tracker and breach alerts',
            ],
            [
                'module' => 'reporting',
                'permission' => 'reporting.send_mass_communication',
                'description' => 'Send mass emails for hazard alerts',
            ],

            // REGISTRATION MODULE
            [
                'module' => 'registration',
                'permission' => 'registration.view_registrations',
                'description' => 'View all user registrations',
            ],
            [
                'module' => 'registration',
                'permission' => 'registration.approve_registrations',
                'description' => 'Approve or reject user registrations',
            ],
            [
                'module' => 'registration',
                'permission' => 'registration.manage_documents',
                'description' => 'View and manage uploaded documents',
            ],
            [
                'module' => 'registration',
                'permission' => 'registration.request_reupload',
                'description' => 'Request document re-upload from users',
            ],

            // COMMUNICATION MODULE
            [
                'module' => 'communication',
                'permission' => 'communication.view_communications',
                'description' => 'View sent communications and history',
            ],
            [
                'module' => 'communication',
                'permission' => 'communication.send_communications',
                'description' => 'Compose and send mass communications',
            ],

            // COMMON (Always available)
            [
                'module' => 'common',
                'permission' => 'common.view_users',
                'description' => 'View user list and profiles',
            ],
            [
                'module' => 'common',
                'permission' => 'common.create_users',
                'description' => 'Create new users',
            ],
            [
                'module' => 'common',
                'permission' => 'common.edit_users',
                'description' => 'Edit existing user information',
            ],
            [
                'module' => 'common',
                'permission' => 'common.delete_users',
                'description' => 'Delete or deactivate users',
            ],
            [
                'module' => 'common',
                'permission' => 'common.view_roles',
                'description' => 'View roles and their permissions',
            ],
            [
                'module' => 'common',
                'permission' => 'common.manage_roles',
                'description' => 'Create, edit, and delete roles',
            ],
            [
                'module' => 'common',
                'permission' => 'common.view_facilities',
                'description' => 'View facility list and details',
            ],
            [
                'module' => 'common',
                'permission' => 'common.manage_facilities',
                'description' => 'Create, edit, and delete facilities',
            ],
            [
                'module' => 'common',
                'permission' => 'common.manage_facility_types',
                'description' => 'Manage facility types',
            ],
            [
                'module' => 'common',
                'permission' => 'common.view_sites',
                'description' => 'View site list and details',
            ],
            [
                'module' => 'common',
                'permission' => 'common.manage_sites',
                'description' => 'Create, edit, and delete sites',
            ],
            [
                'module' => 'common',
                'permission' => 'common.view_vendors',
                'description' => 'View vendor list',
            ],
            [
                'module' => 'common',
                'permission' => 'common.manage_vendors',
                'description' => 'Create, edit, and delete vendors',
            ],
            [
                'module' => 'common',
                'permission' => 'common.view_dashboard',
                'description' => 'View admin dashboard',
            ],
        ];

        foreach ($permissions as $permission) {
            DB::table('master_permissions')->updateOrInsert(
                ['permission' => $permission['permission']],
                [
                    'module' => $permission['module'],
                    'permission' => $permission['permission'],
                    'description' => $permission['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command->info('Master permissions seeded successfully!');
        $this->command->info('Total permissions: ' . count($permissions));
    }
}

