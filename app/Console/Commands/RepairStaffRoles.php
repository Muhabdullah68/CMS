<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Repairs the staff role wiring for the admin panel.
 *
 * Problem this solves: several staff accounts pointed at roles that had been
 * soft deleted. Because Role uses SoftDeletes, the relation resolved to null,
 * every permission check returned false and the admin panel answered 403 for
 * the whole account (not just one page).
 *
 * The command is idempotent: running it twice changes nothing.
 */
class RepairStaffRoles extends Command
{
    protected $signature = 'cms:repair-staff-roles
                            {--dry-run : Report what would change without writing anything}';

    protected $description = 'Point staff accounts at live roles and give the Admin role every module the routes require.';

    /**
     * Staff account => role that must exist and be live.
     */
    private const ACCOUNT_ROLES = [
        'admin' => 'admin',
        'director' => 'admin',
        'ge.karachi' => 'ge',
        'helpdesk' => 'complaint officer',
    ];

    /**
     * City/sector scope for the geographically scoped accounts.
     */
    private const ACCOUNT_SCOPE = [
        'ge.karachi' => ['city_ids' => ['8'], 'sector_ids' => ['9', '18', '19']],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $this->line($dryRun ? 'DRY RUN - nothing will be written' : 'Repairing staff roles...');

        // 1. Make sure every role we need exists and is not soft deleted.
        $roleIds = [];
        foreach (self::ACCOUNT_ROLES as $account => $roleName) {
            $role = Role::whereRaw('LOWER(role_name) = ?', [strtolower($roleName)])
                ->whereNull('deleted_at')
                ->first();

            if (! $role) {
                $this->error("  [$account] no live role named '$roleName' - skipping");
                continue;
            }

            $roleIds[$account] = $role;
        }

        // 2. Re-point accounts whose role is missing or soft deleted.
        foreach (self::ACCOUNT_ROLES as $account => $roleName) {
            $user = User::where('username', $account)->first();

            if (! $user) {
                $this->warn("  [$account] account not found - skipping");
                continue;
            }

            if (! isset($roleIds[$account])) {
                continue;
            }

            $role = $roleIds[$account];
            $changes = [];

            if ((int) $user->role_id !== (int) $role->id) {
                $changes[] = "role_id {$user->role_id} -> {$role->id} ({$role->role_name})";
                $user->role_id = $role->id;
            }

            foreach (self::ACCOUNT_SCOPE[$account] ?? [] as $column => $value) {
                $current = (array) $user->{$column};
                $target = array_values(array_map('intval', $value));

                if ($current !== $target) {
                    $changes[] = "$column " . json_encode($current) . ' -> ' . json_encode($target);
                    // The column is cast to array, so the array itself is
                    // assigned - handing it a JSON string would encode it twice.
                    $user->{$column} = $target;
                }
            }

            if ($changes) {
                if ($dryRun) {
                    $this->line("  [$account] would update: " . implode('; ', $changes));
                } else {
                    $user->save();
                    $this->info("  [$account] updated: " . implode('; ', $changes));
                }
            } else {
                $this->line("  [$account] already correct ({$role->role_name})");
            }
        }

        // 3. The Admin role needs every module the routes ask for.
        $modules = $this->modulesUsedByRoutes();
        $adminRole = Role::whereRaw('LOWER(role_name) = ?', ['admin'])->whereNull('deleted_at')->first();

        if (! $adminRole) {
            $this->error('No live admin role found - skipping permission backfill');

            return self::FAILURE;
        }

        $have = RolePermission::where('role_id', $adminRole->id)->whereNull('deleted_at')
            ->pluck('module_name')->unique()->all();

        $missing = array_values(array_diff($modules, $have));

        foreach ($missing as $module) {
            if ($dryRun) {
                $this->line("  would grant '{$module}' to role {$adminRole->id} ({$adminRole->role_name})");
                continue;
            }

            RolePermission::updateOrCreate(
                ['role_id' => $adminRole->id, 'module_name' => $module],
                ['deleted_at' => null]
            );
            $this->info("  granted '{$module}' to role {$adminRole->id} ({$adminRole->role_name})");
        }

        if (! $missing) {
            $this->line("  admin role already covers all " . count($modules) . ' modules');
        }

        // 4. Report the result for every seeded account.
        $this->newLine();
        foreach (array_keys(self::ACCOUNT_ROLES) as $account) {
            $user = User::where('username', $account)->first();

            if (! $user) {
                continue;
            }

            $role = $user->role;
            $canReachAdmin = $role ? $role->hasPermission('dashboard') : false;
            $this->line(sprintf(
                '  %-12s role=%-10s admin_panel=%s',
                $account,
                $role?->role_name ?? 'NONE (soft deleted)',
                $canReachAdmin ? 'ok' : 'BLOCKED'
            ));
        }

        return self::SUCCESS;
    }

    /**
     * Every permission module referenced by the route files.
     *
     * @return array<int, string>
     */
    private function modulesUsedByRoutes(): array
    {
        $modules = [];

        foreach (glob(base_path('routes').DIRECTORY_SEPARATOR.'*.php') as $file) {
            $contents = (string) file_get_contents($file);

            if (preg_match_all("/permission:([a-zA-Z0-9_.-]+)/", $contents, $matches)) {
                foreach ($matches[1] as $permission) {
                    $modules[explode('.', $permission)[0]] = true;
                }
            }
        }

        $modules = array_keys($modules);
        sort($modules);

        return $modules;
    }
}
