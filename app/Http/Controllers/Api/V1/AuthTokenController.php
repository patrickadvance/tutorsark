<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IssueTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Issues and revokes Sanctum personal access tokens for API clients (mobile apps,
 * integrations, load-test harnesses). Tokens are only issued to members of the school
 * whose domain is being called, and honour two-factor authentication.
 */
class AuthTokenController extends Controller
{
    public function store(IssueTokenRequest $request, TwoFactorAuthenticationProvider $twoFactor): JsonResponse
    {
        /** @var User|null $user */
        $user = User::withoutGlobalScopes()->where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password) || ! $user->belongsToCurrentSchool()) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if ($user->two_factor_secret && $user->two_factor_confirmed_at) {
            $code = (string) $request->validated('code');

            if ($code === '' || ! $twoFactor->verify(decrypt($user->two_factor_secret), $code)) {
                throw ValidationException::withMessages([
                    'code' => [__('A valid two-factor authentication code is required.')],
                ]);
            }
        }

        $token = $user->createToken(
            $request->validated('device_name'),
            $request->abilities(),
            now()->addDays(config('sanctum.personal_access_token_days')),
        );

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'abilities' => $token->accessToken->abilities,
            'expires_at' => $token->accessToken->expires_at?->toISOString(),
        ], Response::HTTP_CREATED);
    }

    /**
     * Revoke the token used for this request.
     */
    public function destroy(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        if (method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->noContent();
    }
}
