<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected Google2FA $google2fa
    ) {}

    public function enable(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->two_factor_confirmed_at) {
            return $this->error('2FA já está ativado', 400);
        }

        $secret = $this->google2fa->generateSecretKey();

        $user->update([
            'two_factor_secret' => Crypt::encryptString($secret),
        ]);

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        return $this->success([
            'secret' => $secret,
            'qr_code_url' => $qrCodeUrl,
        ], 'Escaneie o QR Code no seu app autenticador e confirme com o código');
    }

    public function confirm(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();

        if (!$user->two_factor_secret) {
            return $this->error('2FA não foi iniciado. Execute /2fa/enable primeiro', 400);
        }

        if ($user->two_factor_confirmed_at) {
            return $this->error('2FA já está confirmado', 400);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);

        if (!$this->google2fa->verifyKey($secret, $request->code)) {
            return $this->error('Código inválido', 422);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->update([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString($recoveryCodes->toJson()),
        ]);

        return $this->success([
            'recovery_codes' => $recoveryCodes,
        ], '2FA ativado com sucesso. Guarde os códigos de recuperação em local seguro');
    }

    public function disable(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (!$user->two_factor_confirmed_at) {
            return $this->error('2FA não está ativado', 400);
        }

        if (!$this->verifyCode($user, $request->code)) {
            return $this->error('Código inválido', 422);
        }

        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        return $this->success(null, '2FA desativado com sucesso');
    }

    public function recoveryCodes(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();

        if (!$user->two_factor_confirmed_at) {
            return $this->error('2FA não está ativado', 400);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);

        if (!$this->google2fa->verifyKey($secret, $request->code)) {
            return $this->error('Código inválido', 422);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->update([
            'two_factor_recovery_codes' => Crypt::encryptString($recoveryCodes->toJson()),
        ]);

        return $this->success([
            'recovery_codes' => $recoveryCodes,
        ], 'Novos códigos de recuperação gerados');
    }

    protected function generateRecoveryCodes(): Collection
    {
        return Collection::times(8, fn () => Str::random(10));
    }

    protected function verifyCode($user, string $code): bool
    {
        $secret = Crypt::decryptString($user->two_factor_secret);

        if ($this->google2fa->verifyKey($secret, $code)) {
            return true;
        }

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

        return false;
    }
}
