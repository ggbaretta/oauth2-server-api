<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\TwoFactorLoginRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected UserService $userService,
        protected Google2FA $google2fa
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->userService->create($request->validated());
        $user->sendEmailVerificationNotification();
        $token = $user->createToken('auth_token')->accessToken;

        return $this->created([
            'user' => new UserResource($user),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 'Usuário registrado. Verifique seu e-mail');
    }

    public function login(TwoFactorLoginRequest $request): JsonResponse
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return $this->unauthorized('Credenciais inválidas');
        }

        $user = Auth::user();

        if ($user->two_factor_confirmed_at) {
            $code = $request->input('two_factor_code');

            if (!$code) {
                Auth::logout();
                return $this->error('Código 2FA necessário', 403, [
                    'two_factor_required' => true,
                ]);
            }

            if (!$this->verifyTwoFactorCode($user, $code)) {
                Auth::logout();
                return $this->error('Código 2FA inválido', 422);
            }
        }

        $token = $user->createToken('auth_token')->accessToken;

        return $this->success([
            'user' => new UserResource($user),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 'Login realizado com sucesso');
    }

    public function logout(): JsonResponse
    {
        Auth::user()->token()->revoke();

        return $this->success(null, 'Logout realizado com sucesso');
    }

    public function me(): JsonResponse
    {
        return $this->success(new UserResource(Auth::user()));
    }

    protected function verifyTwoFactorCode($user, string $code): bool
    {
        $secret = Crypt::decryptString($user->two_factor_secret);

        if ($this->google2fa->verifyKey($secret, $code)) {
            return true;
        }

        if ($user->two_factor_recovery_codes) {
            $recoveryCodes = json_decode(
                Crypt::decryptString($user->two_factor_recovery_codes),
                true
            );

            if (in_array($code, $recoveryCodes)) {
                $user->update([
                    'two_factor_recovery_codes' => Crypt::encryptString(
                        json_encode(array_values(array_diff($recoveryCodes, [$code])))
                    ),
                ]);
                return true;
            }
        }

        return false;
    }
}
