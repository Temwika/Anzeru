<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Creates a lending institution ready for use: roles, branches, chart of accounts and its first admin. */
class InstitutionSetupService
{
    /** The accounts every institution starts with. */
    public const CHART = [
        ['1001', 'Cash on Hand', 'asset'],
        ['1002', 'Bank Account', 'asset'],
        ['1003', 'MTN Mobile Money', 'asset'],
        ['1004', 'Airtel Money', 'asset'],
        ['1100', 'Loans Receivable', 'asset'],
        ['2001', 'Customer Credits', 'liability'],
        ['3001', 'Capital Fund', 'equity'],
        ['4001', 'Interest Income', 'income'],
        ['4002', 'Processing Fee Income', 'income'],
        ['4003', 'Penalty Income', 'income'],
        ['5001', 'Loan Loss Expense', 'expense'],
    ];

    public static function seedRoles(): void
    {
        (new RolesAndPermissionsSeeder())->run();
    }

    public static function seedChart(string $tenantId): void
    {
        foreach (self::CHART as [$code, $name, $type]) {
            DB::table('chart_of_accounts')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'code' => $code,
                'name' => $name,
                'type' => $type,
            ]);
        }
    }

    /**
     * @param array{name:string, code:string, tagline?:string, address?:string, phones?:string, email?:string} $institution
     * @param list<array{name:string, code:string, address?:string}> $branches
     * @param array{full_name:string, email:string, password:string} $admin
     * @param array{email:string, password:string}|null $platform  optional platform operator login
     */
    public static function create(array $institution, array $branches, array $admin, ?array $platform = null): array
    {
        self::seedRoles();

        // Like the seeders, set ids and roles directly; models guard them against form input.
        return \Illuminate\Database\Eloquent\Model::unguarded(fn () => DB::transaction(function () use ($institution, $branches, $admin, $platform) {
            $tenant = Tenant::create([
                'id' => (string) Str::uuid(),
                'name' => $institution['name'],
                'code' => strtoupper($institution['code']),
                'currency' => 'ZMW',
                'timezone' => 'Africa/Lusaka',
                'plan' => 'growth',
                'status' => 'active',
                'profile' => array_filter([
                    'tradingName' => $institution['name'],
                    'tagline' => $institution['tagline'] ?? null,
                    'address' => $institution['address'] ?? null,
                    'agreementAddress' => $institution['address'] ?? null,
                    'phones' => $institution['phones'] ?? null,
                    'email' => $institution['email'] ?? null,
                    'receiptNote' => 'Thank you for your payment. Please keep this receipt for your records.',
                ]),
            ]);

            $branchModels = collect($branches)->map(fn ($b) => Branch::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenant->id,
                'name' => $b['name'],
                'code' => strtoupper($b['code']),
                'address' => $b['address'] ?? null,
            ]));

            self::seedChart($tenant->id);

            $user = User::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenant->id,
                'email' => strtolower($admin['email']),
                'password_hash' => Hash::make($admin['password']),
                'full_name' => $admin['full_name'],
                'role' => 'institution_admin',
                'approval_limit' => 0,
            ]);
            $user->assignRole('institution_admin');

            $operator = null;
            if ($platform) {
                $operator = User::create([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => null,
                    'email' => strtolower($platform['email']),
                    'password_hash' => Hash::make($platform['password']),
                    'full_name' => 'Platform Operator',
                    'role' => 'platform_admin',
                    'approval_limit' => 0,
                ]);
                $operator->assignRole('platform_admin');
            }

            AuditService::log('institution.created', 'tenant', $tenant->id, ['via' => 'setup command', 'branches' => $branchModels->count()], $tenant->id);

            return ['tenant' => $tenant, 'branches' => $branchModels, 'admin' => $user, 'platform' => $operator];
        }));
    }
}
