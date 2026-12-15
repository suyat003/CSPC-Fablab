<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * The admin's Settings page: one switch, for in-app notifications.
 *
 * update() saves it as notifications_enabled. While it is off,
 * Support\Notifier::staffAndAdmins() skips this admin, and as staff and
 * admin notifications only go to the bell, none reach them.
 * Staff\SettingsController is the same for staff; customers have their own
 * (Customer\SettingsController).
 */
class SettingsController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', [
            'user' => auth()->user(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'notifications_enabled' => 'nullable|boolean',
        ]);

        $user = auth()->user();
        $user->notifications_enabled = (bool) ($validated['notifications_enabled'] ?? false);
        $user->save();

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Settings updated successfully.');
    }
}
