<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AnonymizeDatabase extends Command
{
    protected $signature = 'db:anonymize {--force : Skip the production-safety confirmation}';

    protected $description = 'Anonymize personal data (emails, phones, addresses, IPs, device IDs) in the database for safe local/staging use';

    /**
     * Known safe logins we keep working after anonymization.
     * Passwords are reset to these values so the app/admin/portal remain testable.
     */
    public const DEFAULT_PASSWORDS = [
        'admin' => 'Admin@12345',
        'director' => 'Password@123',
        'ge.karachi' => 'Password@123',
        'helpdesk' => 'Password@123',
        'house1' => 'House@123',
        'house2' => 'House@123',
        'house3' => 'House@123',
        'portaladmin' => 'Portal@123',
        'applicant1' => 'Secret@123',
    ];

    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Refusing to anonymize a PRODUCTION database. Re-run with --force if you are certain.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('This will overwrite personal data in the current database. Continue?', false)) {
            $this->warn('Aborted.');

            return self::SUCCESS;
        }

        $this->info('Anonymizing personal data...');

        $this->anonymizeUsers();
        $this->anonymizeEmployees();
        $this->anonymizeFrontendUsers();
        $this->anonymizeHouses();
        $this->anonymizeComplaints();
        $this->anonymizeLoginHistory();
        $this->anonymizeRegisteredDevices();

        $this->newLine();
        $this->info('Ensuring known test logins are usable...');
        $this->resetKnownPasswords();

        $this->newLine();
        $this->info('Anonymization complete.');

        return self::SUCCESS;
    }

    protected function anonymizeUsers(): void
    {
        if (! $this->hasTable('users')) {
            return;
        }

        DB::table('users')->orderBy('id')->get(['id'])->each(function ($user) {
            DB::table('users')->where('id', $user->id)->update([
                'name' => 'User '.$user->id,
                'email' => "user{$user->id}@example.test",
                'phone' => '03000000'.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
            ]);
        });

        $this->line('  users: name/email/phone scrambled ('.$this->countTable('users').' rows)');
    }

    protected function anonymizeEmployees(): void
    {
        if (! $this->hasTable('employees')) {
            return;
        }

        DB::table('employees')->orderBy('id')->get(['id'])->each(function ($employee) {
            DB::table('employees')->where('id', $employee->id)->update([
                'name' => 'Employee '.$employee->id,
                'email' => "employee{$employee->id}@example.test",
                'phone' => '03100000'.str_pad((string) $employee->id, 3, '0', STR_PAD_LEFT),
                'address' => 'Address '.$employee->id,
            ]);
        });

        $this->line('  employees: name/email/phone/address scrambled');
    }

    protected function anonymizeFrontendUsers(): void
    {
        if (! $this->hasTable('frontend_users')) {
            return;
        }

        DB::table('frontend_users')->orderBy('id')->get(['id'])->each(function ($user) {
            DB::table('frontend_users')->where('id', $user->id)->update([
                'name' => 'Applicant '.$user->id,
                'email' => "applicant{$user->id}@example.test",
                'phone' => '03200000'.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
            ]);
        });

        $this->line('  frontend_users: name/email/phone scrambled');
    }

    protected function anonymizeHouses(): void
    {
        if (! $this->hasTable('houses')) {
            return;
        }

        DB::table('houses')->orderBy('id')->get(['id'])->each(function ($house) {
            DB::table('houses')->where('id', $house->id)->update([
                'name' => 'House '.$house->id,
                'phone' => '03300000'.str_pad((string) $house->id, 3, '0', STR_PAD_LEFT),
                'address' => 'Address '.$house->id,
                'fcm_token' => null,
            ]);
        });

        $this->line('  houses: name/phone/address scrambled, fcm_token cleared');
    }

    protected function anonymizeComplaints(): void
    {
        if (! $this->hasTable('complaints')) {
            return;
        }

        $hasReporter = collect(['reporter_name', 'reporter_phone', 'reporter_address', 'reporter_email'])
            ->every(fn ($col) => \Schema::hasColumn('complaints', $col));

        if (! $hasReporter) {
            return;
        }

        $batch = 5000;
        $total = DB::table('complaints')->count();

        for ($offset = 0; $offset < $total; $offset += $batch) {
            DB::table('complaints')->orderBy('id')->skip($offset)->take($batch)->get(['id'])->each(function ($c) {
                DB::table('complaints')->where('id', $c->id)->update([
                    'reporter_name' => 'Reporter '.$c->id,
                    'reporter_phone' => '03400000'.str_pad((string) $c->id, 3, '0', STR_PAD_LEFT),
                    'reporter_address' => 'Address '.$c->id,
                    'reporter_email' => "reporter{$c->id}@example.test",
                ]);
            });
        }

        $this->line("  complaints: reporter_* scrambled ({$total} rows)");
    }

    protected function anonymizeLoginHistory(): void
    {
        if (! $this->hasTable('login_history')) {
            return;
        }

        DB::table('login_history')->orderBy('id')->get(['id'])->each(function ($row) {
            DB::table('login_history')->where('id', $row->id)->update([
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Anonymized',
            ]);
        });

        $this->line('  login_history: ip/user_agent scrubbed');
    }

    protected function anonymizeRegisteredDevices(): void
    {
        if (! $this->hasTable('registered_devices')) {
            return;
        }

        DB::table('registered_devices')->orderBy('id')->get(['id'])->each(function ($row) {
            DB::table('registered_devices')->where('id', $row->id)->update([
                'device_id' => 'anon-device-'.$row->id,
                'device_name' => 'Anonymized Device',
            ]);
        });

        $this->line('  registered_devices: device_id/device_name scrambled');
    }

    protected function resetKnownPasswords(): void
    {
        $hash = \Hash::make('Password@123');

        foreach (self::DEFAULT_PASSWORDS as $username => $password) {
            $newHash = \Hash::make($password);

            foreach (['users', 'houses', 'frontend_users'] as $table) {
                if (! $this->hasTable($table) || ! \Schema::hasColumn($table, 'username')) {
                    continue;
                }

                $updated = DB::table($table)->where('username', $username)->update(['password' => $newHash]);

                if ($updated > 0) {
                    $this->line("  {$username} @ {$table}: set to '{$password}'");
                }
            }
        }
    }

    protected function hasTable(string $table): bool
    {
        return \Schema::hasTable($table);
    }

    protected function countTable(string $table): int
    {
        return $this->hasTable($table) ? DB::table($table)->count() : 0;
    }
}
