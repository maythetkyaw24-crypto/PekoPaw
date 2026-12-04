<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Rules;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    const TABS = ['details', 'security'];

    public function show(Request $request)
    {
        $errors = $request->session()->get('errors');
        $tab = $errors && $errors->hasAny(['current_password', 'password', 'password_confirmation'])
            ? 'security'
            : (in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'details');

        return view('admin.profile.index', [
            'tab' => $tab,
            'user' => $request->user(),
            'device' => $this->describeAgent((string) $request->userAgent()),
            'ip' => $request->ip(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge([
            'phone' => Rules::cleanPhone($request->input('phone')) ?: null,
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'phone' => array_merge(Rules::phone(false), [Rule::unique('users', 'phone')->ignore($user->user_id, 'user_id')]),
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], Rules::messages() + [
            'phone.unique' => 'This phone number is already used by another account.',
            'avatar.image' => 'The profile photo must be an image.',
            'avatar.mimes' => 'Use a JPG, PNG or WEBP image.',
            'avatar.max' => 'The profile photo may be at most 2 MB.',
            'avatar.dimensions' => 'The profile photo must be at least 64 × 64 pixels.',
        ]);

        $fields = collect($data)->only(['name', 'email', 'phone'])->all();

        if ($request->hasFile('avatar')) {
            $this->deleteAvatar($user);
            $fields['avatar_path'] = $this->storeAvatar($request->file('avatar'), $user);
        } elseif ($request->boolean('remove_avatar')) {
            $this->deleteAvatar($user);
            $fields['avatar_path'] = null;
        }

        $user->update($fields);

        return redirect()->route('admin.profile')->with('success', 'Your profile was updated.');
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

        $user = $request->user();
        $user->password = $data['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        return redirect()->route('admin.profile', ['tab' => 'security'])->with('success', 'Your password was changed. "Remember me" sign-ins on other devices were signed out.');
    }

    private function storeAvatar(UploadedFile $file, User $user): string
    {
        $name = 'admin-'.$user->user_id.'-'.Str::random(10).'.'.($file->guessExtension() ?: 'jpg');
        $file->move(public_path(User::AVATAR_DIR), $name);

        return User::AVATAR_DIR.'/'.$name;
    }

    private function deleteAvatar(User $user): void
    {
        if ($user->avatar_path && str_starts_with($user->avatar_path, User::AVATAR_DIR.'/')) {
            @unlink(public_path($user->avatar_path));
        }
    }

    private function describeAgent(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Microsoft Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Unknown browser',
        };
        $os = match (true) {
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Unknown system',
        };

        return $browser.' on '.$os;
    }
}
