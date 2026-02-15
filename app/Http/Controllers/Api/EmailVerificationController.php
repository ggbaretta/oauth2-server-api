<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    use ApiResponse;

    public function sendVerificationEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->error('E-mail já verificado', 400);
        }

        $user->sendEmailVerificationNotification();

        return $this->success(null, 'Link de verificação enviado para seu e-mail');
    }

    public function verify(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return $this->error('Link de verificação inválido', 400);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->success(null, 'E-mail já verificado');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $this->success(null, 'E-mail verificado com sucesso');
    }

    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->error('E-mail já verificado', 400);
        }

        $user->sendEmailVerificationNotification();

        return $this->success(null, 'Link de verificação reenviado');
    }
}
