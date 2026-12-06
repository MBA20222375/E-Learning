<?php

namespace App\Http\Controllers\Api;

use App\Models\Certificate;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

class AuthController extends ApiController
{
    /**
     * POST /api/register
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|min:3|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'role'     => 'student',
            'status'   => 1,
        ]);

        $token = $user->createToken($request->input('device_name', 'api'))->plainTextToken;

        return $this->ok([
            'user'  => $user,
            'token' => $token,
        ], 'Registered successfully.', 201);
    }

    /**
     * POST /api/login
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return $this->fail('These credentials do not match our records.');
        }

        if ($user->status === false) {
            return $this->fail('This account is inactive.', [], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $token = $user->createToken($data['device_name'] ?? 'api')->plainTextToken;

        return $this->ok([
            'user'  => $user,
            'token' => $token,
        ], 'Logged in successfully.');
    }

    /**
     * POST /api/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Logged out successfully.');
    }

    /**
     * GET /api/user
     */
    public function me(Request $request)
    {
        $user = $request->user();

        $stats = [
            'enrolled_courses'   => Enrollment::where('student_id', $user->id)->count(),
            'completed_courses'  => Enrollment::where('student_id', $user->id)->where('status', 'completed')->count(),
            'certificates'       => Certificate::where('student_id', $user->id)->count(),
            'courses_created'    => $user->courses()->count(),
        ];

        return $this->ok([
            'user'  => $user,
            'stats' => $stats,
        ]);
    }

    /**
     * PUT /api/user/profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => 'sometimes|string|min:3|max:255',
            'email' => 'sometimes|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30',
            'bio'   => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('image')) {
            if ($user->image) {
                Storage::disk('public')->delete($user->image);
            }
            $data['image'] = $request->file('image')->store('profiles', 'public');
        }

        $user->update($data);

        return $this->ok($user, 'Profile updated successfully.');
    }

    /**
     * PUT /api/user/password
     */
    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($data['current_password'], $user->password)) {
            return $this->fail('The current password is incorrect.', [
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        return $this->ok(null, 'Password changed. Please sign in again.');
    }
}
