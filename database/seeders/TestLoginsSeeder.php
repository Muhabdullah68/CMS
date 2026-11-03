<?php

namespace Database\Seeders;

use App\Models\FrontendUser;
use App\Models\House;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestLoginsSeeder extends Seeder
{
    /**
     * Ensure a known set of test logins exists across the admin panel,
     * the mobile API (houses) and the public portal (frontend_users).
     *
     * This seeder is idempotent and safe to run against a real-data import:
     * it only adds/updates the well-known test accounts and never touches
     * production rows.
     */
    public function run(): void
    {
        $this->seedAdminUsers();
        $this->seedHouses();
        $this->seedPortalUser();

        $this->command?->info('Test logins ensured.');
    }

    protected function seedAdminUsers(): void
    {
        $users = [
            ['username' => 'admin', 'name' => 'System Administrator', 'email' => 'admin@example.test', 'phone' => '0300-1000000', 'role_id' => 1, 'password' => 'Admin@12345'],
            ['username' => 'director', 'name' => 'Director Head Office', 'email' => 'director@example.test', 'phone' => '0300-1000001', 'role_id' => 1, 'password' => 'Password@123'],
            ['username' => 'ge.karachi', 'name' => 'Garrison Engineer Karachi', 'email' => 'ge.karachi@example.test', 'phone' => '0300-1000002', 'role_id' => 2, 'password' => 'Password@123'],
            ['username' => 'helpdesk', 'name' => 'Complaint Center Helpdesk', 'email' => 'helpdesk@example.test', 'phone' => '0300-1000003', 'role_id' => 3, 'password' => 'Password@123'],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['username' => $user['username']],
                [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'],
                    'role_id' => $user['role_id'],
                    'password' => Hash::make($user['password']),
                    'status' => 1,
                ]
            );
        }
    }

    protected function seedHouses(): void
    {
        $houses = [
            ['username' => 'house1', 'house_no' => 'H-001', 'name' => 'Resident One', 'phone' => '03012000001', 'address' => '12 Clifton Block 2', 'type' => 'Officer Quarters'],
            ['username' => 'house2', 'house_no' => 'H-002', 'name' => 'Resident Two', 'phone' => '03012000002', 'address' => '45 Saddar Road', 'type' => 'Family Quarters'],
            ['username' => 'house3', 'house_no' => 'H-003', 'name' => 'Resident Three', 'phone' => '03012000003', 'address' => '7 Model Town Link', 'type' => 'Officer Quarters'],
        ];

        $fallbackCityId = \DB::table('cities')->value('id');
        $fallbackSectorId = \DB::table('sectors')->value('id');

        foreach ($houses as $house) {
            House::updateOrCreate(
                ['username' => $house['username']],
                [
                    'house_no' => $house['house_no'],
                    'name' => $house['name'],
                    'phone' => $house['phone'],
                    'city_id' => $fallbackCityId,
                    'sector_id' => $fallbackSectorId,
                    'address' => $house['address'],
                    'type' => $house['type'],
                    'password' => 'House@123',
                    'status' => 1,
                    'password_updated_at' => now(),
                ]
            );
        }
    }

    protected function seedPortalUser(): void
    {
        $cmeId = \DB::table('cmes')->value('id');
        $cityId = \DB::table('cities')->value('id');
        $sectorId = \DB::table('sectors')->value('id');

        FrontendUser::updateOrCreate(
            ['username' => 'portaladmin'],
            [
                'name' => 'Portal Administrator',
                'email' => 'portal@example.test',
                'phone' => '0302-3000001',
                'password' => 'Portal@123',
                'status' => 1,
                'cme_ids' => $cmeId ? [$cmeId] : [],
                'group_ids' => $cityId ? [$cityId] : [],
                'node_ids' => $sectorId ? [$sectorId] : [],
                'password_updated_at' => now(),
            ]
        );
    }
}
