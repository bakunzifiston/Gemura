<?php

namespace App\Console\Commands;

use App\Authorization\PlatformBootstrapService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class BootstrapPlatformAdmin extends Command
{
    protected $signature = 'gemura:platform:bootstrap-admin
                            {--first-name= : First name (default: PLATFORM_ADMIN_FIRST_NAME in .env)}
                            {--last-name= : Last name (default: PLATFORM_ADMIN_LAST_NAME)}
                            {--email= : E-mail address, required, used for password reset (default: PLATFORM_ADMIN_EMAIL)}
                            {--phone= : Phone number, optional (default: PLATFORM_ADMIN_PHONE)}
                            {--password-env= : Name of an environment variable holding the password (otherwise you are prompted)}
                            {--force : Do not ask for confirmation}';

    protected $description = 'ONE-TIME: create the platform "admin" account and its first administrator. Console only.';

    public function handle(PlatformBootstrapService $bootstrap): int
    {
        if ($bootstrap->isBootstrapped()) {
            $this->error('The platform has already been bootstrapped. This command can only run once.');

            return self::FAILURE;
        }

        $profile = [
            'first_name' => $this->option('first-name') ?: config('platform_admin.first_name') ?: $this->ask('First name'),
            'last_name' => $this->option('last-name') ?: config('platform_admin.last_name') ?: $this->ask('Last name'),
            'email' => $this->option('email') ?: config('platform_admin.email') ?: $this->ask('E-mail address'),
            'phone' => $this->option('phone') ?: config('platform_admin.phone') ?: $this->ask('Phone number (optional)'),
        ];

        $this->line('Administrator to create: '.trim($profile['first_name'].' '.$profile['last_name']).' <'.$profile['email'].'>'.($profile['phone'] ? ', '.$profile['phone'] : '').' (details from the options or PLATFORM_ADMIN_* in .env; the password is never read from .env).');

        $envName = $this->option('password-env');
        $password = $envName ? (string) getenv($envName) : (string) $this->secret('Password (not echoed)');

        if (! $envName && $password !== (string) $this->secret('Confirm password')) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        $validator = Validator::make($profile + ['password' => $password], [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Create the platform account and its first administrator?', false)) {
            $this->warn('Aborted. Nothing was created.');

            return self::FAILURE;
        }

        try {
            $user = $bootstrap->bootstrap($profile, $password);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Platform administrator created (user id {$user->id}). Sign in with the e-mail address you provided.");

        return self::SUCCESS;
    }
}
