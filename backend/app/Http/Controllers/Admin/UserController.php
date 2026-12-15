<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The admin's Users page: every account, its role, and switching it on or off.
 *
 * Roles are given here. Sign-in is by Google only (Auth\AuthController), so a
 * new account always starts as a customer: an admin either changes that
 * account's role after its owner's first sign-in (updateRole), or adds the
 * account beforehand by the email of the owner's Google account (store), so
 * the first sign-in lands straight in the staff or admin pages.
 */
class UserController extends Controller
{
    /** The roles an account can hold, as the page names them. */
    public const ROLES = [
        'customer' => 'Customer',
        'staff' => 'Staff',
        'admin' => 'Administrator',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $role = $request->input('role', '');
        $status = $request->input('status', '');

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = User::whereIn('role', ['admin', 'staff', 'customer']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('fullname', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%");
            });
        }

        if (in_array($role, ['admin', 'staff', 'customer'], true)) {
            $query->where('role', $role);
        }

        if (in_array($status, ['active', 'disabled'], true)) {
            $query->where('status', $status);
        }

        $users = $query->latest()->paginate($perPage)->withQueryString();

        $roleCounts = User::selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role')
            ->toArray();

        return view('admin.users.users', compact('users', 'search', 'role', 'status', 'perPage', 'roleCounts'));
    }

    public function updateStatus(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Prevent disabling yourself
        if (auth()->id() == $user->id) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        $request->validate([
            'status' => 'required|in:active,disabled',
        ]);

        $user->update(['status' => $request->status]);

        return back()->with('success', 'User status updated successfully.');
    }

    /**
     * Add a staff or admin account before its owner first signs in.
     *
     * There is no password: the account waits for a Google sign-in with this
     * email, and Google confirming the email at that sign-in is what verifies
     * it. Customers are never added here; they make their own account the
     * first time they sign in.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:staff,admin'],
        ], [
            'email.unique' => 'That email already has an account. Find it in the list and use Change Role instead.',
        ]);

        $user = User::create([
            'fullname' => $validated['fullname'],
            'email' => strtolower(trim($validated['email'])),
            'password' => null,
            'role' => $validated['role'],
            'contact_number' => null,
            'phone_verified' => false,
            'status' => 'active',
        ]);

        return back()->with('success', sprintf(
            'Added %s as %s. They sign in with Google using %s.',
            $user->fullname,
            self::ROLES[$user->role],
            $user->email,
        ));
    }

    /**
     * Give an account another role: what pages its owner sees from their
     * next page load on. Nothing else about the account changes, and its
     * orders and history stay with it.
     */
    public function updateRole(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // An admin demoting themself could leave the shop with no admin, and
        // would lose this page halfway through the change.
        if (auth()->id() == $user->id) {
            return back()->with('error', 'You cannot change your own role. Ask another admin.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:' . implode(',', array_keys(self::ROLES))],
        ]);

        if ($user->role === $validated['role']) {
            return back()->with('success', "{$user->fullname} is already " . self::ROLES[$user->role] . '.');
        }

        $user->update(['role' => $validated['role']]);

        return back()->with('success', "{$user->fullname} is now " . self::ROLES[$user->role] . '.');
    }
}
