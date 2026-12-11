<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['departments' => Department::orderBy('code')->get()]);
    }

    public function update(Request $request)
    {
        $u = $this->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($u->id)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9]+$/'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'phone.regex' => 'The phone number may contain numbers only.',
        ]);

        $profilePhoto = $request->file('profile_photo');
        unset($data['profile_photo']);

        $previousPhotoPath = $u->profile_photo_path;
        if ($profilePhoto) {
            $photoPath = $profilePhoto->store('profile-photos', 'local');
            if (! $photoPath) {
                return back()->withErrors(['profile_photo' => 'The profile photo could not be saved. Please try again.'])->withInput();
            }
            $data['profile_photo_path'] = $photoPath;
        }

        $u->update($data);
        if (isset($photoPath) && $previousPhotoPath && $previousPhotoPath !== $photoPath
            && ! Storage::disk('local')->delete($previousPhotoPath)) {
            Log::warning('Could not delete the previous profile photo.', ['user_id' => $u->id]);
        }
        ActivityLog::record('profile.update', 'Updated profile');

        return back()->with('success', 'Profile saved.');
    }

    public function photo(User $user)
    {
        abort_unless($user->profile_photo_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($user->profile_photo_path), 404);

        return $disk->response($user->profile_photo_path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function password(Request $request)
    {
        $u = $this->user();
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($request->current_password, $u->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.'], 'password');
        }

        $u->update(['password' => $request->password]);
        ActivityLog::record('profile.password', 'Changed password');

        return back()->with('success', 'Password changed.');
    }
}
