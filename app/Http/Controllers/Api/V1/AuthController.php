<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleLoginRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\TwoFactorVerifyRequest;
use App\Models\User;
use App\Support\ApiErrorCode;
use App\Support\ApiResponse;
use Google_Client;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();


        
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return ApiResponse::error(
                'Email atau password salah.',
                ApiErrorCode::INVALID_CREDENTIALS,
                [],
                401
            );
        }

        if ($user->isTwoFactorEnabled()) {
            return ApiResponse::success([
                'requires_two_factor' => true,
                'user_id' => $user->id,
            ]);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return ApiResponse::success([
            'requires_two_factor' => false,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }

    public function verifyTwoFactor(TwoFactorVerifyRequest $request)
    {
        $user = User::findOrFail($request->user_id);

        if (! $user->isTwoFactorEnabled()) {
            return ApiResponse::error('2FA tidak aktif untuk akun ini.', ApiErrorCode::INVALID_TWO_FACTOR_CODE, [], 422);
        }

        $isValidOtp = $this->checkOtpCode($user, $request->code);
        $isValidRecovery = ! $isValidOtp && $this->checkRecoveryCode($user, $request->code);

        if (! $isValidOtp && ! $isValidRecovery) {
            return ApiResponse::error('Kode OTP/recovery salah.', ApiErrorCode::INVALID_TWO_FACTOR_CODE, [], 422);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }

    public function loginWithGoogle(GoogleLoginRequest $request)
    {
        $client = new Google_Client(['client_id' => config('services.google.client_id')]);
        $payload = $client->verifyIdToken($request->id_token);

        if (! $payload) {
            return ApiResponse::error('Token Google tidak valid.', ApiErrorCode::GOOGLE_AUTH_FAILED, [], 401);
        }

        $user = User::where('google_id', $payload['sub'])
            ->orWhere('email', $payload['email'])
            ->first();

        if (! $user) {
            return ApiResponse::error(
                'Akun tidak terdaftar. Hubungi admin untuk mendaftarkan akun Anda.',
                ApiErrorCode::GOOGLE_AUTH_FAILED,
                [],
                403
            );
        }

        if (! $user->google_id) {
            $user->update(['google_id' => $payload['sub']]);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }

    public function logout(HttpRequest $request)
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(['message' => 'Logout berhasil.']);
    }

    public function logoutAll(HttpRequest $request)
    {
        $request->user()->tokens()->delete();

        return ApiResponse::success(['message' => 'Semua sesi berhasil di-logout.']);
    }

    private function checkOtpCode(User $user, string $code): bool
    {
        $secret = Crypt::decryptString($user->two_factor_secret);

        return (new Google2FA())->verifyKey($secret, $code);
    }

    private function checkRecoveryCode(User $user, string $code): bool
    {
        $codes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true) ?? [];

        return in_array($code, $codes, true);
    }
}