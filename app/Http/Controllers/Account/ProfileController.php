<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Support\Rules;
use Illuminate\Validation\Rule;

/**
 * Flowchart "Profile management": Display user & user pet info → Add new pet? → Edit? → Enter new user info or passwords.
 * Screen 26 (account details, pets, addresses, change password).
 */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('account.profile', [
            'user' => $user,
            'pets' => $user->pets()->with('animalCategory')->orderBy('name')->get(),
            'addresses' => $user->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['phone' => Rules::cleanPhone($request->input('phone')), 'email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'phone' => array_merge(Rules::phone(), [Rule::unique('users', 'phone')->ignore($user->user_id, 'user_id')]),
        ], Rules::messages() + ['phone.unique' => 'This phone number is already used by another account.']);

        $user->update($data);

        return redirect()->route('profile')->with('success', 'Your account details were saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => array_merge(Rules::password(), ['different:current_password']),
        ], Rules::messages() + [
            'current_password.current_password' => 'Your current password is not correct.',
            'password.different' => 'The new password must be different from the current one.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->to(route('profile').'#password')->with('success', 'Your password was changed.');
    }
}
