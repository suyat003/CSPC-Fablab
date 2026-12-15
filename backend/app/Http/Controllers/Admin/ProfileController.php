<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * The admin's profile pop-up: name, contact number, address and photo.
 *
 * update() is the only action; the pop-up is admin.profile.modal-profile,
 * in the admin navbar. A new photo goes to the public disk under
 * profile-photos/ and the old one is deleted. The number is saved as typed,
 * with no texted code, unlike a customer's (Customer\ProfileController). An
 * emptied number or address keeps its old value.
 *
 * Staff\ProfileController is the same for staff.
 */
class ProfileController extends Controller
{
    /**
     * Save the profile pop-up. The email is not on the form: sign-in finds
     * the account by its Google email, so changing it would lock the owner
     * out (see Auth\AuthController). There is no password either.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'fullname' => 'required|string|max:255',
            'contact_number' => 'nullable|string|max:20',
            'photo' => 'nullable|image|max:2048',
            'address' => 'nullable|string|max:255',
        ]);

        $user->fullname = $validated['fullname'];
        // A number typed in is not a number proven (as at Google sign-in), so
        // a new one is no longer marked verified. Texts still go to it.
        $newNumber = trim((string) ($validated['contact_number'] ?? ''));
        if ($newNumber !== '' && $newNumber !== trim((string) $user->contact_number)) {
            $user->contact_number = $newNumber;
            $user->phone_verified = false;
        }
        $user->address = $validated['address'] ?? $user->address;

        if ($request->hasFile('photo')) {
            if ($user->photo) {
                Storage::disk('uploads')->delete($user->photo);
            }
            $user->photo = $request->file('photo')->store('profile-photos', 'uploads');
        }

        $user->save();

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }
}
