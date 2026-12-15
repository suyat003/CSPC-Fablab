<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Makes an admin or staff account from the command line, or gives the role
 * to an account that already exists.
 *
 * What it is for: the first admin on a fresh server. After that, an admin
 * gives roles on the Users page instead.
 *
 * How it works: everyone signs in with Google (see Auth\AuthController), so
 * an account needs only the email of its owner's Google account, with no
 * password. The first time they sign in with that Google account they land
 * in this account, with its role. Someone who signed in before being given a
 * role already has a customer account; for that email the command asks
 * before changing the account's role, and leaves everything else alone.
 */
class CreateUser extends Command
{
    /**
     * @var string
     */
    protected $signature = 'users:create
                            {--role= : admin or staff}
                            {--email= : The email of the Google account they sign in with}
                            {--name= : Full name}
                            {--phone= : Mobile number such as 09171234567 (optional)}';

    /**
     * @var string
     */
    protected $description = 'Create an admin or staff account, or give the role to an existing account';

    public function handle(): int
    {
        $role = $this->option('role') ?? select(
            label: 'Role',
            options: ['admin' => 'Admin', 'staff' => 'Staff'],
        );
        $email = trim((string) ($this->option('email') ?? text(
            label: 'Email of their Google account',
            required: true,
            hint: 'They sign in with Google using this address.',
        )));

        $validator = Validator::make(['role' => $role, 'email' => $email], [
            'role' => ['required', 'in:admin,staff'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->refuse($validator->errors()->all());
        }

        $existing = User::where('email', $email)->first();

        if ($existing) {
            return $this->giveRole($existing, $role);
        }

        $input = [
            'fullname' => $this->option('name') ?? text(label: 'Full name', required: true),
            'contact_number' => $this->option('phone') ?? text(
                label: 'Mobile number (optional)',
                placeholder: '09171234567',
            ),
        ];

        $validator = Validator::make($input, [
            'fullname' => ['required', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:20'],
        ]);

        if ($validator->fails()) {
            return $this->refuse($validator->errors()->all());
        }

        $phone = trim((string) $input['contact_number']);

        $user = User::create([
            'role' => $role,
            'fullname' => $input['fullname'],
            'email' => $email,
            'contact_number' => $phone !== '' ? $phone : null,
            'password' => null,
            // Whoever ran this command vouches for the account. Google
            // confirms the email again at the first sign-in anyway.
            'email_verified_at' => now(),
            'phone_verified' => $phone !== '',
            'status' => 'active',
        ]);

        $this->components->info(sprintf(
            'Created the %s account %s. They sign in with Google at %s',
            $user->role,
            $user->email,
            url('/login'),
        ));

        return self::SUCCESS;
    }

    /**
     * The email already has an account: change its role, once confirmed.
     * Run without a terminal (--no-interaction), the answer is no.
     */
    private function giveRole(User $user, string $role): int
    {
        if ($user->role === $role) {
            $this->components->info("{$user->email} is already {$this->kind($role)}. Nothing changed.");

            return self::SUCCESS;
        }

        $sure = confirm(
            label: "{$user->email} already has {$this->kind($user->role)} ({$user->fullname}). Make it {$this->kind($role)}?",
            default: false,
        );

        if (! $sure) {
            $this->components->error('Nothing changed.');

            return self::FAILURE;
        }

        $user->update(['role' => $role]);

        $this->components->info(sprintf(
            '%s is now %s. They sign in with Google at %s',
            $user->email,
            $this->kind($role),
            url('/login'),
        ));

        return self::SUCCESS;
    }

    /** "an admin account", "a staff account", "a customer account". */
    private function kind(string $role): string
    {
        return ($role === 'admin' ? 'an' : 'a') . " {$role} account";
    }

    /** @param  list<string>  $messages */
    private function refuse(array $messages): int
    {
        foreach ($messages as $message) {
            $this->components->error($message);
        }

        return self::FAILURE;
    }
}
