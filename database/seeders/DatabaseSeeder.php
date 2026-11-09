<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintFeedback;
use App\Models\ComplaintLog;
use App\Models\FrontendUser;
use App\Models\House;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with a small, self-consistent dataset
     * so the admin panel, the public web portal and the mobile API all work
     * together against the same local database.
     */
    public function run(): void
    {
        $this->seedRolePermissions();
        $this->seedLocations();
        $this->seedComplaintCatalog();
        $this->seedDesignationsAndEmployees();
        $this->seedAdminUsers();
        $this->seedHouses();
        $this->seedFrontendUsers();
        $this->seedInventory();
        $this->seedSlaRules();
        $this->seedAppUpdates();
        $this->seedAppFeatures();
        $this->seedDemoComplaints();
    }

    protected function seedAppFeatures(): void
    {
        $this->call(AppFeatureSeeder::class);
    }

    protected function seedRolePermissions(): void
    {
        $modules = [
            'dashboard', 'users', 'frontend-users', 'cmes', 'city', 'sector',
            'roles', 'employees', 'designation', 'houses', 'complaints',
            'category', 'sub-category', 'complaint-titles', 'approvals',
            'spares', 'reports', 'sla', 'registered-devices',
        ];

        foreach ($modules as $module) {
            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => 1, 'module_name' => $module],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    protected function seedLocations(): void
    {
        $cmes = [
            ['name' => 'CME Karachi', 'status' => 1],
            ['name' => 'CME Lahore', 'status' => 1],
        ];

        foreach ($cmes as $cme) {
            DB::table('cmes')->updateOrInsert(
                ['name' => $cme['name']],
                ['status' => $cme['status'], 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $cmeKarachi = DB::table('cmes')->where('name', 'CME Karachi')->value('id');
        $cmeLahore = DB::table('cmes')->where('name', 'CME Lahore')->value('id');

        $cities = [
            ['cme_id' => $cmeKarachi, 'name' => 'GE Karachi Central', 'status' => 1],
            ['cme_id' => $cmeLahore, 'name' => 'GE Lahore Cantt', 'status' => 1],
        ];

        foreach ($cities as $city) {
            DB::table('cities')->updateOrInsert(
                ['name' => $city['name']],
                ['cme_id' => $city['cme_id'], 'status' => $city['status'], 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $cityKarachi = DB::table('cities')->where('name', 'GE Karachi Central')->value('id');
        $cityLahore = DB::table('cities')->where('name', 'GE Lahore Cantt')->value('id');

        $sectors = [
            ['cme_id' => $cmeKarachi, 'city_id' => $cityKarachi, 'name' => 'Node Clifton', 'status' => 1],
            ['cme_id' => $cmeKarachi, 'city_id' => $cityKarachi, 'name' => 'Node Saddar', 'status' => 1],
            ['cme_id' => $cmeLahore, 'city_id' => $cityLahore, 'name' => 'Node Model Town', 'status' => 1],
        ];

        foreach ($sectors as $sector) {
            DB::table('sectors')->updateOrInsert(
                ['name' => $sector['name']],
                [
                    'cme_id' => $sector['cme_id'],
                    'city_id' => $sector['city_id'],
                    'status' => $sector['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    protected function seedComplaintCatalog(): void
    {
        $catalog = [
            'Electrical' => [
                'app_name' => 'Electric',
                'sub' => ['Wiring', 'Lighting'],
                'titles' => ['Power Failure', 'Flickering Light', 'Short Circuit'],
            ],
            'Plumbing' => [
                'app_name' => 'Plumbing',
                'sub' => ['Leakage', 'Drainage'],
                'titles' => ['Water Leakage', 'Blocked Drain', 'Low Water Pressure'],
            ],
            'Sanitary' => [
                'app_name' => 'Sanitary',
                'sub' => ['Toilet', 'Sewerage'],
                'titles' => ['Toilet Not Working', 'Sewerage Overflow'],
            ],
            'Kitchen' => [
                'app_name' => 'Kitchen',
                'sub' => ['Gas', 'Appliances'],
                'titles' => ['Gas Leakage', 'Stove Not Working'],
            ],
            'Civil Works' => [
                'app_name' => 'Civil',
                'sub' => ['Masonry', 'Paint'],
                'titles' => ['Broken Wall', 'Ceiling Seepage'],
            ],
        ];

        foreach ($catalog as $name => $data) {
            DB::table('complaint_categories')->updateOrInsert(
                ['name' => $name],
                [
                    'app_name' => $data['app_name'],
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $categoryId = DB::table('complaint_categories')->where('name', $name)->value('id');

            foreach ($data['sub'] as $sub) {
                DB::table('sub_categories')->updateOrInsert(
                    ['category_id' => $categoryId, 'name' => $sub],
                    [
                        'app_name' => $sub,
                        'status' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            foreach ($data['titles'] as $title) {
                DB::table('complaint_titles')->updateOrInsert(
                    ['category_id' => $categoryId, 'title' => $title],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    protected function seedDesignationsAndEmployees(): void
    {
        $designations = [
            'Electrical' => 'Electrician',
            'Plumbing' => 'Plumber',
            'Sanitary' => 'Sanitary Worker',
            'Kitchen' => 'Kitchen Technician',
            'Civil Works' => 'Mason',
        ];

        foreach ($designations as $categoryName => $designationName) {
            $categoryId = DB::table('complaint_categories')->where('name', $categoryName)->value('id');
            if (!$categoryId) {
                continue;
            }

            DB::table('designations')->updateOrInsert(
                ['category_id' => $categoryId, 'name' => $designationName],
                ['status' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $cityKarachi = DB::table('cities')->where('name', 'GE Karachi Central')->value('id');
        $sectorClifton = DB::table('sectors')->where('name', 'Node Clifton')->value('id');

        $employees = [
            ['name' => 'Ali Raza', 'category' => 'Electrical', 'phone' => '0300-0000001'],
            ['name' => 'Bilal Ahmed', 'category' => 'Plumbing', 'phone' => '0300-0000002'],
            ['name' => 'Usman Tariq', 'category' => 'Sanitary', 'phone' => '0300-0000003'],
        ];

        foreach ($employees as $employee) {
            $categoryId = DB::table('complaint_categories')->where('name', $employee['category'])->value('id');
            $designationId = DB::table('designations')->where('category_id', $categoryId)->value('id');

            DB::table('employees')->updateOrInsert(
                ['name' => $employee['name']],
                [
                    'category_id' => $categoryId,
                    'designation_id' => $designationId,
                    'phone' => $employee['phone'],
                    'city_id' => $cityKarachi,
                    'sector_id' => $sectorClifton,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    protected function seedAdminUsers(): void
    {
        $users = [
            [
                'username' => 'admin',
                'name' => 'System Administrator',
                'email' => 'admin@example.test',
                'phone' => '0300-1000000',
                'role_id' => 1,
                'password' => 'Admin@12345',
            ],
            [
                'username' => 'director',
                'name' => 'Director Head Office',
                'email' => 'director@example.test',
                'phone' => '0300-1000001',
                'role_id' => 1,
                'password' => 'Password@123',
            ],
            [
                'username' => 'ge.karachi',
                'name' => 'Garrison Engineer Karachi',
                'email' => 'ge.karachi@example.test',
                'phone' => '0300-1000002',
                'role_id' => 2,
                'password' => 'Password@123',
            ],
            [
                'username' => 'helpdesk',
                'name' => 'Complaint Center Helpdesk',
                'email' => 'helpdesk@example.test',
                'phone' => '0300-1000003',
                'role_id' => 3,
                'password' => 'Password@123',
            ],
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
        $cityKarachi = DB::table('cities')->where('name', 'GE Karachi Central')->value('id');
        $cityLahore = DB::table('cities')->where('name', 'GE Lahore Cantt')->value('id');
        $sectorClifton = DB::table('sectors')->where('name', 'Node Clifton')->value('id');
        $sectorSaddar = DB::table('sectors')->where('name', 'Node Saddar')->value('id');
        $sectorModelTown = DB::table('sectors')->where('name', 'Node Model Town')->value('id');

        $houses = [
            ['username' => 'house1', 'house_no' => 'H-001', 'name' => 'Resident One', 'phone' => '0301-2000001', 'city_id' => $cityKarachi, 'sector_id' => $sectorClifton, 'address' => '12 Clifton Block 2', 'type' => 'Officer Quarters'],
            ['username' => 'house2', 'house_no' => 'H-002', 'name' => 'Resident Two', 'phone' => '0301-2000002', 'city_id' => $cityKarachi, 'sector_id' => $sectorSaddar, 'address' => '45 Saddar Road', 'type' => 'Family Quarters'],
            ['username' => 'house3', 'house_no' => 'H-003', 'name' => 'Resident Three', 'phone' => '0301-2000003', 'city_id' => $cityLahore, 'sector_id' => $sectorModelTown, 'address' => '7 Model Town Link', 'type' => 'Officer Quarters'],
        ];

        foreach ($houses as $house) {
            House::updateOrCreate(
                ['username' => $house['username']],
                [
                    'house_no' => $house['house_no'],
                    'name' => $house['name'],
                    'phone' => $house['phone'],
                    'city_id' => $house['city_id'],
                    'sector_id' => $house['sector_id'],
                    'address' => $house['address'],
                    'type' => $house['type'],
                    'password' => 'House@123',
                    'status' => 1,
                    'password_updated_at' => now(),
                ]
            );
        }
    }

    protected function seedFrontendUsers(): void
    {
        $cmeKarachi = DB::table('cmes')->where('name', 'CME Karachi')->value('id');
        $cityKarachi = DB::table('cities')->where('name', 'GE Karachi Central')->value('id');
        $sectorClifton = DB::table('sectors')->where('name', 'Node Clifton')->value('id');
        $sectorSaddar = DB::table('sectors')->where('name', 'Node Saddar')->value('id');

        FrontendUser::updateOrCreate(
            ['username' => 'portaladmin'],
            [
                'name' => 'Portal Administrator',
                'email' => 'portal@example.test',
                'phone' => '0302-3000001',
                'password' => 'Portal@123',
                'status' => 1,
                'cme_ids' => [$cmeKarachi],
                'group_ids' => [$cityKarachi],
                'node_ids' => [$sectorClifton, $sectorSaddar],
                'password_updated_at' => now(),
            ]
        );
    }

    protected function seedInventory(): void
    {
        $cityKarachi = DB::table('cities')->where('name', 'GE Karachi Central')->value('id');
        $sectorClifton = DB::table('sectors')->where('name', 'Node Clifton')->value('id');
        $electricalId = DB::table('complaint_categories')->where('name', 'Electrical')->value('id');
        $plumbingId = DB::table('complaint_categories')->where('name', 'Plumbing')->value('id');

        DB::table('vendors')->updateOrInsert(
            ['name' => 'Acme Supplies'],
            ['company' => 'Acme Trading Co.', 'phone' => '0303-4000001', 'address' => 'Industrial Area, Karachi', 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('brands')->updateOrInsert(
            ['name' => 'Acme'],
            ['category_id' => $electricalId, 'created_at' => now(), 'updated_at' => now()]
        );
        $brandId = DB::table('brands')->where('name', 'Acme')->value('id');

        $spares = [
            ['product_code' => 'SP-LED-01', 'item_name' => 'LED Bulb 12W', 'category_id' => $electricalId, 'unit_price' => 250.00, 'stock_quantity' => 120, 'total_received_quantity' => 120],
            ['product_code' => 'SP-WIRE-01', 'item_name' => 'Electrical Wire (per m)', 'category_id' => $electricalId, 'unit_price' => 80.00, 'stock_quantity' => 500, 'total_received_quantity' => 500],
            ['product_code' => 'SP-PIPE-01', 'item_name' => 'PVC Pipe 2 inch', 'category_id' => $plumbingId, 'unit_price' => 320.00, 'stock_quantity' => 60, 'total_received_quantity' => 60],
        ];

        foreach ($spares as $spare) {
            DB::table('spares')->updateOrInsert(
                ['product_code' => $spare['product_code']],
                [
                    'brand_id' => $brandId,
                    'item_name' => $spare['item_name'],
                    'category_id' => $spare['category_id'],
                    'city_id' => $cityKarachi,
                    'sector_id' => $sectorClifton,
                    'unit_price' => $spare['unit_price'],
                    'total_received_quantity' => $spare['total_received_quantity'],
                    'issued_quantity' => 0,
                    'stock_quantity' => $spare['stock_quantity'],
                    'threshold_level' => 10,
                    'supplier' => 'Acme Supplies',
                    'last_updated' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    protected function seedSlaRules(): void
    {
        $categories = DB::table('complaint_categories')->pluck('id');

        foreach ($categories as $categoryId) {
            foreach (['normal' => [4, 48], 'emergency' => [1, 6]] as $priority => $times) {
                DB::table('sla_rules')->updateOrInsert(
                    ['category_id' => $categoryId, 'priority' => $priority],
                    [
                        'max_response_time' => $times[0],
                        'max_resolution_time' => $times[1],
                        'status' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    protected function seedAppUpdates(): void
    {
        DB::table('app_updates')->updateOrInsert(
            ['platform' => 'android', 'version_code' => 1],
            [
                'version_name' => '1.0.0',
                'is_force_update' => 0,
                'update_url' => 'https://example.test/app/cms-1.0.0.apk',
                'message' => 'Initial release',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    protected function seedDemoComplaints(): void
    {
        $house1 = House::where('username', 'house1')->first();
        $house2 = House::where('username', 'house2')->first();
        $employee = DB::table('employees')->where('name', 'Ali Raza')->first();

        $electricalId = DB::table('complaint_categories')->where('name', 'Electrical')->value('id');
        $plumbingId = DB::table('complaint_categories')->where('name', 'Plumbing')->value('id');
        $powerFailure = DB::table('complaint_titles')->where('title', 'Power Failure')->value('id');
        $waterLeakage = DB::table('complaint_titles')->where('title', 'Water Leakage')->value('id');

        $complaints = [
            [
                'house' => $house1,
                'category_id' => $electricalId,
                'complaint_title_id' => $powerFailure,
                'title' => null,
                'description' => 'Complete power failure in the living area since morning.',
                'priority' => 'emergency',
                'status' => 'assigned',
                'assigned_employee_id' => $employee?->id,
                'logs' => [
                    ['action' => 'created', 'remarks' => 'Complaint registered via App', 'action_by' => null],
                    ['action' => 'assigned', 'remarks' => 'Assigned to Ali Raza', 'action_by' => $employee?->id],
                ],
            ],
            [
                'house' => $house2,
                'category_id' => $plumbingId,
                'complaint_title_id' => $waterLeakage,
                'title' => null,
                'description' => 'Water leaking from the kitchen sink pipe.',
                'priority' => 'normal',
                'status' => 'resolved',
                'assigned_employee_id' => null,
                'logs' => [
                    ['action' => 'created', 'remarks' => 'Complaint registered via App', 'action_by' => null],
                    ['action' => 'resolved', 'remarks' => 'Leak repaired', 'action_by' => null],
                ],
                'feedback' => [
                    'overall_rating' => 'good',
                    'rating_score' => 4,
                    'comments' => 'Quick response, thank you.',
                ],
            ],
        ];

        foreach ($complaints as $data) {
            $house = $data['house'];
            if (!$house) {
                continue;
            }

            $complaint = Complaint::create([
                'house_id' => $house->id,
                'city_id' => $house->city_id,
                'sector_id' => $house->sector_id,
                'category_id' => $data['category_id'],
                'complaint_title_id' => $data['complaint_title_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'assigned_employee_id' => $data['assigned_employee_id'],
            ]);

            foreach ($data['logs'] as $log) {
                ComplaintLog::create([
                    'complaint_id' => $complaint->id,
                    'action_by' => $log['action_by'],
                    'action' => $log['action'],
                    'remarks' => $log['remarks'],
                ]);
            }

            if (isset($data['feedback'])) {
                ComplaintFeedback::create([
                    'complaint_id' => $complaint->id,
                    'house_id' => $house->id,
                    'overall_rating' => $data['feedback']['overall_rating'],
                    'rating_score' => $data['feedback']['rating_score'],
                    'comments' => $data['feedback']['comments'],
                    'feedback_date' => now(),
                    'submitted_by' => $house->house_no,
                ]);
            }
        }
    }
}
