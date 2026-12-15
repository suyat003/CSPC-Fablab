<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * The customer's Settings page: one switch, for in-app notifications.
 *
 * update() saves it as notifications_enabled. It turns the bell on or off
 * and nothing else: emails and texts about an order follow what the
 * customer chose for that order (notify_email, notify_sms), as
 * Notifications\Concerns\FollowsUpdateChoice explains.
 */
class SettingsController extends Controller
{
    public function index()
    {
        return view('customer.settings.index', [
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
            ->route('customer.settings.index')
            ->with('success', 'Settings updated successfully.');
    }
}
