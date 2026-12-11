<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lawyer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = Str::lower(trim($data['email']));
        $throttleKey = 'api-login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        // Same email can exist in different firms, so check the password against each match.
        $user = User::withoutGlobalScopes()
            ->where('email', $email)
            ->get()
            ->first(fn (User $candidate) => Hash::check($data['password'], $candidate->password));

        if (! $user) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['This account is inactive. Contact your firm admin.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        return response()->json([
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
            'user' => $this->payload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->payload($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($data['email']));
        if (User::emailTakenInFirm($email, $user->firm_id !== null ? (int) $user->firm_id : null, (int) $user->id)) {
            throw ValidationException::withMessages([
                'email' => ['This email is already used in this firm.'],
            ]);
        }

        $user->name = trim($data['name']);
        $user->email = $email;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated.',
            'user' => $this->payload($user->fresh(['lawyer', 'firm', 'roles'])),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Current password is incorrect.'],
            ]);
        }

        $user->password = $data['password'];
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out']);
    }

    private function payload(User $user): array
    {
        $role = $user->isSuperAdmin()
            ? 'superadmin'
            : ($user->isFirmAdmin() ? 'firm_admin' : 'lawyer');

        $lawyerId = $user->lawyer?->id;
        if (! $lawyerId && ($user->hasRole('Lawyer') || $user->isIndividual())) {
            $lawyer = Lawyer::withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'firm_id' => $user->firm_id,
                    'title' => $user->isIndividual() ? 'Individual Lawyer' : 'Lawyer',
                    'status' => 'active',
                    'country' => null,
                    'specialties' => [],
                ],
            );
            $lawyerId = $lawyer->id;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
            'role_label' => $user->displayRoleLabel(),
            'account_type' => $user->account_type,
            'firm_id' => $user->firm_id,
            'firm_name' => $user->firm?->name,
            'lawyer_id' => $lawyerId,
        ];
    }
}
