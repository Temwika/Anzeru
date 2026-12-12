<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use App\Services\InstitutionSetupService;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\password;
use function Laravel\Prompts\table;
use function Laravel\Prompts\text;

/**
 * First-run setup for a real (non-demo) deployment: creates the institution and its first admin.
 * Run once from the server shell:  php artisan chilimbitso:setup
 */
class SetupInstitution extends Command
{
    protected $signature = 'chilimbitso:setup
        {--name= : Institution name, e.g. "Chilimbitso Money Lending"}
        {--code= : Short code, 2-12 letters, e.g. CHILIMBITSO}
        {--tagline= : Tagline printed on documents}
        {--address= : Address printed on receipts and agreements}
        {--phones= : Phone numbers printed on documents}
        {--email= : Contact e-mail printed on documents}
        {--branch=* : Branch as "Name:CODE" or "Name:CODE:Address"; repeat for more}
        {--admin-name= : First admin\'s full name}
        {--admin-email= : First admin\'s e-mail (their login)}
        {--admin-password= : First admin\'s password; leave out to be asked privately}
        {--platform-email= : Also create a platform operator login with this e-mail}
        {--platform-password= : Platform operator password; leave out to be asked privately}
        {--force : Skip the final confirmation}';

    protected $description = 'Create the lending institution, its branches and its first admin on a fresh install';

    public function handle(): int
    {
        try {
            return $this->setup();
        } catch (\InvalidArgumentException) {
            $this->warn('Nothing was created.');
            return self::FAILURE;
        }
    }

    private function setup(): int
    {
        $interactive = $this->input->isInteractive();
        if ($interactive) {
            info('Chilimbitso setup');
            note('This creates your institution, its branches and the first admin login. The admin can add staff afterwards.');
        }

        $institution = [
            'name' => $this->field('name', 'Institution name', 'Chilimbitso Money Lending', fn ($v) => $this->len($v, 3, 120)),
            'code' => strtoupper($this->field('code', 'Short code (letters, 2–12)', 'CHILIMBITSO', fn ($v) => preg_match('/^[A-Za-z0-9]{2,12}$/', (string) $v) ? (Tenant::where('code', strtoupper($v))->exists() ? 'An institution with this code already exists.' : null) : 'Use 2 to 12 letters or digits.')),
            'tagline' => $this->field('tagline', 'Tagline', 'Together, We Grow', fn ($v) => null, required: false),
            'address' => $this->field('address', 'Address for receipts and agreements', 'Last Hope Complex, Sinda Town Centre', fn ($v) => null, required: false),
            'phones' => $this->field('phones', 'Phone numbers', '+260 977 700 630', fn ($v) => null, required: false),
            'email' => $this->field('email', 'Contact e-mail', 'chilimbitso@gmail.com', fn ($v) => blank($v) || filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid e-mail, or leave it blank.', required: false),
        ];

        $branches = $this->branches($interactive);
        if ($branches === null) {
            return self::FAILURE;
        }

        $admin = [
            'full_name' => $this->field('admin-name', 'First admin: full name', null, fn ($v) => $this->len($v, 3, 120)),
            'email' => strtolower($this->field('admin-email', 'First admin: e-mail (their login)', null, fn ($v) => $this->loginEmail($v))),
        ];
        $admin['password'] = $this->askPassword('admin-password', 'First admin: password');
        if ($admin['password'] === null) {
            return self::FAILURE;
        }

        $platform = null;
        $platformEmail = $this->option('platform-email');
        if (! $platformEmail && $interactive && confirm('Also create a platform operator login (manages institutions)?', default: false)) {
            $platformEmail = text('Platform operator: e-mail', required: true, validate: fn ($v) => $this->loginEmail($v, [$admin['email']]));
        }
        if ($platformEmail) {
            if ($error = $this->loginEmail($platformEmail, [$admin['email']])) {
                $this->error("--platform-email: {$error}");
                return self::FAILURE;
            }
            $pw = $this->askPassword('platform-password', 'Platform operator: password');
            if ($pw === null) {
                return self::FAILURE;
            }
            $platform = ['email' => strtolower($platformEmail), 'password' => $pw];
        }

        if ($interactive) {
            table(['Setting', 'Value'], array_filter([
                ['Institution', "{$institution['name']} ({$institution['code']})"],
                ['Address', $institution['address'] ?: '—'],
                ['Phones', $institution['phones'] ?: '—'],
                ['Branches', collect($branches)->map(fn ($b) => "{$b['name']} ({$b['code']})")->implode(', ')],
                ['Admin', "{$admin['full_name']} <{$admin['email']}>"],
                $platform ? ['Platform operator', $platform['email']] : null,
            ]));
        }
        if (! $this->option('force') && $interactive && ! confirm('Create all of this now?', default: true)) {
            $this->warn('Nothing was created.');
            return self::FAILURE;
        }

        $result = InstitutionSetupService::create($institution, $branches, $admin, $platform);

        $this->newLine();
        $this->info("{$result['tenant']->name} is ready, with {$result['branches']->count()} branch" . ($result['branches']->count() === 1 ? '' : 'es') . ' and the standard chart of accounts.');
        $this->line("Sign in at " . rtrim(config('app.url'), '/') . "/app/login as {$admin['email']}.");
        if ($result['platform']) {
            $this->line("Platform operator signs in at " . rtrim(config('app.url'), '/') . "/platform/login as {$result['platform']->email}.");
        }
        $this->line('Next: add loan products and staff from the admin screens.');

        return self::SUCCESS;
    }

    /** An option value if given, otherwise a prompt when interactive. Validation runs on both. */
    private function field(string $option, string $label, ?string $default, callable $validate, bool $required = true): string
    {
        $value = $this->option($option);
        if ($value === null && $this->input->isInteractive()) {
            return text($label, default: $default ?? '', required: $required, validate: $validate);
        }
        $value = $value ?? '';
        if (($required && blank($value)) || ($error = $validate($value))) {
            $this->error("--{$option}: " . ($error ?? 'is required.'));
            throw new \InvalidArgumentException();
        }
        return $value;
    }

    /** Passwords: from the option, or asked twice without echo. At least 10 characters. */
    private function askPassword(string $option, string $label): ?string
    {
        $rule = fn ($v) => mb_strlen((string) $v) >= 10 ? null : 'Use at least 10 characters.';
        $value = $this->option($option);
        if ($value !== null) {
            if ($error = $rule($value)) {
                $this->error("--{$option}: {$error}");
                return null;
            }
            return $value;
        }
        if (! $this->input->isInteractive()) {
            $this->error("--{$option} is required when not running interactively.");
            return null;
        }
        $first = password($label, required: true, validate: $rule, hint: 'At least 10 characters.');
        password('Type it again', required: true, validate: fn ($v) => $v === $first ? null : 'The passwords do not match.');
        return $first;
    }

    /** @return list<array{name:string, code:string, address:?string}>|null */
    private function branches(bool $interactive): ?array
    {
        $given = $this->option('branch');
        $branches = [];
        foreach ($given as $spec) {
            $parts = array_map('trim', explode(':', $spec, 3));
            if (count($parts) < 2 || $this->len($parts[0], 2, 80) || ! preg_match('/^[A-Za-z0-9]{2,8}$/', $parts[1])) {
                $this->error("--branch \"{$spec}\": use \"Name:CODE\" with a 2–8 letter code, e.g. \"Sinda Main:SND\".");
                return null;
            }
            $branches[] = ['name' => $parts[0], 'code' => strtoupper($parts[1]), 'address' => $parts[2] ?? null];
        }

        if (! $given && $interactive) {
            do {
                $n = count($branches) + 1;
                $name = text("Branch {$n}: name", default: $n === 1 ? 'Sinda Main' : '', required: true, validate: fn ($v) => $this->len($v, 2, 80));
                $code = strtoupper(text("Branch {$n}: code (2–8 letters)", default: $n === 1 ? 'SND' : '', required: true,
                    validate: fn ($v) => ! preg_match('/^[A-Za-z0-9]{2,8}$/', $v) ? 'Use 2 to 8 letters or digits.'
                        : (in_array(strtoupper($v), array_column($branches, 'code'), true) ? 'Already used for another branch.' : null)));
                $address = text("Branch {$n}: address", required: false);
                $branches[] = ['name' => $name, 'code' => $code, 'address' => $address ?: null];
            } while (confirm('Add another branch?', default: false));
        }

        if (! $branches) {
            $this->error('Give at least one branch with --branch="Name:CODE".');
            return null;
        }
        if (count(array_unique(array_column($branches, 'code'))) !== count($branches)) {
            $this->error('Each branch needs its own code.');
            return null;
        }
        return $branches;
    }

    private function loginEmail(?string $email, array $taken = []): ?string
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Enter a valid e-mail address.';
        }
        if (in_array(strtolower($email), $taken, true) || User::withoutGlobalScopes()->whereRaw('LOWER(email) = ?', [strtolower($email)])->exists()) {
            return 'Someone already signs in with this e-mail.';
        }
        return null;
    }

    private function len(?string $v, int $min, int $max): ?string
    {
        $l = mb_strlen(trim((string) $v));
        return $l < $min || $l > $max ? "Use {$min} to {$max} characters." : null;
    }
}
