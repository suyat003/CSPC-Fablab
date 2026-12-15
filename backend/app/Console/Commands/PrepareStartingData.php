<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * What fablab-app does with FABLAB_ADMIN_EMAIL and FABLAB_DEMO_DATA each
 * time it starts (docker/entrypoint.sh runs it after the migrations), so a
 * server can be set up from docker/.env alone, with no command typed. The
 * settings are described in config/fablab.php.
 *
 * It never deletes anything, and running it again changes nothing. A
 * setting it can't use is reported and the command fails, but the
 * entrypoint starts the site anyway: a typo in docker/.env must not keep
 * the website down.
 */
class PrepareStartingData extends Command
{
    /**
     * @var string
     */
    protected $signature = 'setup:starting-data';

    /**
     * @var string
     */
    protected $description = 'Make the admin from FABLAB_ADMIN_EMAIL, and load the sample data if FABLAB_DEMO_DATA is true';

    public function handle(): int
    {
        $ok = true;

        // The samples first. Their own accounts (@fablab.test) can't sign
        // in, so the admin below is the way in, with or without them.
        if (filter_var(config('fablab.demo_data'), FILTER_VALIDATE_BOOLEAN)) {
            $ok = $this->loadDemoData();
        }

        $email = strtolower(trim((string) config('fablab.admin_email')));

        if ($email !== '') {
            $ok = $this->makeAdmin($email) && $ok;
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /**
     * The same sample data as `./fablab.sh install --demo`, but only into a
     * database with no products yet: a restart never loads it twice, and it
     * never mixes into a real catalogue.
     */
    private function loadDemoData(): bool
    {
        if (Product::query()->exists()) {
            $this->components->info('FABLAB_DEMO_DATA: the database already has products, so the sample data was not loaded.');

            return true;
        }

        $this->components->info('FABLAB_DEMO_DATA: loading the sample data.');

        try {
            // All or nothing: a seeder that fails halfway leaves no
            // half-loaded samples behind.
            DB::transaction(fn () => $this->call('db:seed', ['--force' => true]));
        } catch (Throwable $e) {
            $this->components->error('FABLAB_DEMO_DATA: the sample data could not be loaded: ' . $e->getMessage());

            return false;
        }

        $this->components->info('FABLAB_DEMO_DATA: loaded. Its accounts (@fablab.test) cannot sign in: use the FABLAB_ADMIN_EMAIL account.');

        return true;
    }

    /**
     * Creates the admin account, or gives an existing account (say a
     * customer account from signing in once) the admin role.
     */
    private function makeAdmin(string $email): bool
    {
        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->components->error("FABLAB_ADMIN_EMAIL: \"{$email}\" is not an email address, so no admin was made.");

            return false;
        }

        $user = User::where('email', $email)->first();

        if ($user === null) {
            User::create([
                'role' => 'admin',
                'fullname' => trim((string) config('fablab.admin_name')) ?: 'Admin',
                'email' => $email,
                'contact_number' => null,
                'password' => null,
                // Whoever set docker/.env vouches for the account, as with
                // users:create. Google confirms the email again at the
                // first sign-in anyway.
                'email_verified_at' => now(),
                'phone_verified' => false,
                'status' => 'active',
            ]);

            $this->components->info("FABLAB_ADMIN_EMAIL: made the admin account {$email}. Sign in with that Google account.");

            return true;
        }

        if ($user->role !== 'admin') {
            $was = $user->role;
            $user->forceFill(['role' => 'admin'])->save();

            $this->components->info("FABLAB_ADMIN_EMAIL: {$email} was {$was}, and is the admin now.");
        }

        // Left disabled: an account ./fablab.sh set-admin-email switched off
        // must stay off, even while docker/.env still names it.
        if ($user->status === 'disabled') {
            $this->components->warn("FABLAB_ADMIN_EMAIL: {$email} is disabled, so it cannot sign in. Another admin can enable it on the Users page.");
        }

        return true;
    }
}
