<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Gives the admin account a new Google email, from the server's terminal.
 *
 * What it is for: whoever runs the server choosing who the admin is, without
 * anyone signing in first. The email was typed wrong at install, someone else
 * takes over as admin, or the database came from Hostinger, where the admin
 * is the demo admin@gmail.com that the owner of that Gmail address could sign
 * in as. The Users page never changes an email, so this is the way.
 *
 * How it works: sign-in finds the account by its Google email (see
 * Auth\AuthController), so changing the email changes who signs in to it.
 * - The account keeps its name, history and role. The new email signs in to
 *   it from now on, and the old one no longer does.
 * - If the new email already has an account (its owner signed in before),
 *   that account becomes the admin instead, and the old admin account is
 *   disabled, once confirmed. Either way the old email stops being an admin.
 * - With no admin account yet, it makes one, as users:create does.
 *
 * On the Docker server: ./fablab.sh set-admin-email
 */
class SetAdminEmail extends Command
{
    /**
     * @var string
     */
    protected $signature = 'users:set-admin-email
                            {email? : The email of the Google account the admin signs in with from now on}
                            {--from= : Which admin account to change, by its current email (when there are several)}';

    /**
     * @var string
     */
    protected $description = 'Give the admin account a new Google email; the old one stops signing in to it';

    public function handle(): int
    {
        $admins = User::where('role', 'admin')->orderBy('id')->get();

        if ($admins->isEmpty()) {
            $this->components->warn('There is no admin account yet, so this makes one.');

            return $this->call('users:create', array_filter([
                '--role' => 'admin',
                '--email' => $this->argument('email'),
            ]));
        }

        $this->table(
            ['Admin account', 'Name', 'Status'],
            $admins->map(fn (User $admin) => [$admin->email, $admin->fullname, $admin->status])->all(),
        );

        $account = $this->accountToChange($admins);

        if (! $account) {
            return self::FAILURE;
        }

        if ($this->argument('email') === null && ! $this->canAsk()) {
            return $this->refuse(['Give the new email too, for example: set-admin-email you@cspc.edu.ph']);
        }

        $email = trim((string) ($this->argument('email') ?? text(
            label: 'Email of the Google account the admin signs in with from now on',
            required: true,
            hint: 'They sign in with Google using this address.',
        )));

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->refuse($validator->errors()->all());
        }

        if (strcasecmp($email, $account->email) === 0) {
            $this->components->info("{$account->email} already signs in to this admin account. Nothing changed.");

            return self::SUCCESS;
        }

        $holder = User::where('email', $email)->first();

        return $holder
            ? $this->handOver($account, $holder)
            : $this->changeEmail($account, $email);
    }

    /**
     * The admin account to change: the one --from names, the only one there
     * is, or the one picked from the list.
     *
     * @param  Collection<int, User>  $admins
     */
    private function accountToChange(Collection $admins): ?User
    {
        $from = trim((string) $this->option('from'));

        if ($from !== '') {
            $account = $admins->first(fn (User $admin) => strcasecmp($admin->email, $from) === 0);

            if (! $account) {
                $this->refuse(["{$from} is not one of the admin accounts above."]);
            }

            return $account;
        }

        if ($admins->count() === 1) {
            return $admins->first();
        }

        if (! $this->canAsk()) {
            $this->refuse(['There are several admin accounts. Say which one to change with --from=<its email>.']);

            return null;
        }

        // Keyed by email, not id: select() hands back the key only for
        // string keys.
        $email = select(
            label: 'Which admin account gets the new email?',
            options: $admins->mapWithKeys(fn (User $admin) => [$admin->email => "{$admin->email} ({$admin->fullname})"])->all(),
        );

        return $admins->firstWhere('email', $email);
    }

    /**
     * Nobody has the new email yet, so the admin account moves to it.
     */
    private function changeEmail(User $account, string $email): int
    {
        $old = $account->email;

        if (! confirm(label: "Change the admin account {$old} to {$email}?", default: true)) {
            $this->components->error('Nothing changed.');

            return self::FAILURE;
        }

        $wasDisabled = $account->status === 'disabled';

        $account->update([
            'email' => $email,
            // Whoever ran this vouches for the address. Google confirms it
            // again at the first sign-in anyway.
            'email_verified_at' => now(),
            'status' => 'active',
            // A picture Google gave the old email's owner (an uploaded one is
            // a stored path). The new owner's fills in at their first sign-in.
            'photo' => Str::startsWith((string) $account->photo, ['http://', 'https://']) ? null : $account->photo,
        ]);

        $this->components->info(sprintf(
            '%s now signs in to the admin account (%s) with Google, at %s',
            $email,
            $account->fullname,
            url('/login'),
        ));
        $this->line("  {$old} no longer signs in to it." . ($wasDisabled ? ' The account was disabled; it is active again.' : ''));
        $this->line('  The name and phone number are unchanged: the admin edits them on their profile.');
        $this->othersWhoCanSignIn($account);

        return self::SUCCESS;
    }

    /**
     * The new email already has an account: its owner signed in before
     * being made admin. That account becomes the admin, and the old admin
     * account is disabled, so the old email can't sign in as admin any more.
     */
    private function handOver(User $account, User $holder): int
    {
        $this->components->warn(sprintf(
            '%s already has %s (%s)%s.',
            $holder->email,
            $this->kind($holder->role),
            $holder->fullname,
            $holder->status === 'disabled' ? ', which is disabled' : '',
        ));
        $this->line(sprintf(
            '  %s, and %s is disabled: it can no longer sign in. Its history stays.',
            $holder->role === 'admin' ? 'It stays the admin' : 'That account becomes the admin',
            $account->email,
        ));

        if (! $this->canAsk()) {
            return $this->refuse(['Nothing changed. This one needs a yes, so run it again in a terminal.']);
        }

        if (! confirm(label: 'Go ahead?', default: false)) {
            $this->components->error('Nothing changed.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($account, $holder) {
            $holder->update(['role' => 'admin', 'status' => 'active']);
            $account->update(['status' => 'disabled']);
        });

        $this->components->info(sprintf(
            '%s is the admin now. They sign in with Google at %s',
            $holder->email,
            url('/login'),
        ));
        $this->othersWhoCanSignIn($holder);

        return self::SUCCESS;
    }

    /**
     * Every other admin or staff account that can still sign in, so a
     * leftover (say a demo account in a Hostinger copy) is easy to spot.
     */
    private function othersWhoCanSignIn(User $admin): void
    {
        // Admins first. Sorted here rather than in SQL: MySQL orders the role
        // ENUM as declared (customer, staff, admin), which puts staff first.
        $others = User::whereIn('role', ['admin', 'staff'])
            ->where('status', 'active')
            ->whereKeyNot($admin->getKey())
            ->get()
            ->sortBy([['role', 'asc'], ['email', 'asc']]);

        if ($others->isEmpty()) {
            return;
        }

        $this->newLine();
        $this->line('  Other admin and staff accounts that can sign in:');

        foreach ($others as $user) {
            $this->line("   - {$user->email} ({$user->role}, {$user->fullname})");
        }

        $this->line("  Disable any you don't recognise on Admin → Users.");
    }

    /**
     * Whether a question can be put to whoever runs this: not from a script,
     * or through docker exec without a terminal (-T).
     */
    private function canAsk(): bool
    {
        return $this->input->isInteractive()
            && ($this->laravel->runningUnitTests() || (defined('STDIN') && stream_isatty(STDIN)));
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
