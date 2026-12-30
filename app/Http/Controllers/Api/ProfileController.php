<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * "My profile" - every logged in user can edit their own info and password.
 */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(['user' => $this->present($request->user())]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'             => 'required|string|max:100',
            'email'            => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'image'            => 'nullable|image|max:2048',
            'current_password' => 'nullable|string',
            'password'         => 'nullable|string|min:6|confirmed',
        ]);

        if (!empty($data['password'])) {
            if (empty($data['current_password']) || !Hash::check($data['current_password'], $user->password)) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors'  => ['current_password' => ['বর্তমান পাসওয়ার্ড সঠিক নয়।']],
                ], 422);
            }
            $user->password = $data['password'];
        }

        if ($request->hasFile('image')) {
            $folder = public_path('uploads/users/');
            if (!is_dir($folder)) {
                mkdir($folder, 0777, true);
            }

            $file = $request->file('image');
            $name = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

            if (extension_loaded('gd')) {
                $image = (new ImageManager(new Driver()))->read($file);
                $image->cover(300, 300);
                $image->save($folder . $name);
            } else {
                $file->move($folder, $name);
            }

            if ($user->image && is_file(public_path($user->image))) {
                @unlink(public_path($user->image));
            }
            $user->image = 'uploads/users/' . $name;
        }

        $user->name  = $data['name'];
        $user->email = $data['email'];
        $user->save();

        ActivityLog::record('profile.updated', 'user', $user->id, $user->name);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user'    => $this->present($user),
        ]);
    }

    private function present(User $user): array
    {
        return [
            'id'        => $user->id,
            'name'      => $user->name,
            'email'     => $user->email,
            'role'      => $user->role,
            'status'    => $user->status,
            'image'     => $user->image,
            'image_url' => $user->image ? url($user->image) : null,
            'joined_at' => $user->created_at?->toIso8601String(),
            'news_count' => $user->news()->count(),
        ];
    }
}
