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
                            {--first-name= : First name}
                            {--last-name= : Last name}
                            {--email= : E-mail address (required; used for password reset)}
                            {--phone= : Phone number (optional)}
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
            'first_name' => $this->option('first-name') ?: $this->ask('First name'),
            'last_name' => $this->option('last-name') ?: $this->ask('Last name'),
            'email' => $this->option('email') ?: $this->ask('E-mail address'),
            'phone' => $this->option('phone') ?: $this->ask('Phone number (optional)'),
        ];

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
