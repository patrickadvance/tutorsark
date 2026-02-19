<?php

namespace App\Http\Controllers\Auth\Socialite;

use App\Actions\Auth\Socialite\GetProviderUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ProviderCallbackController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, GetProviderUser $getProviderUser, string $provider): RedirectResponse
    {
        $providerUser = $getProviderUser->handle($provider);

        $user = User::whereEmail($providerUser->getEmail())->firstOrFail();

        $socialAccount = $user->socialAccounts()->where([
            'provider' => $provider,
            'provider_id' => $providerUser->getId(),
        ])->first();

        if (! $socialAccount) {
            $user->socialAccounts()->create(
                $this->neededData($provider, $providerUser)
            );
        } else {
            $socialAccount->update(
                $this->neededData($provider, $providerUser)
            );
        }

        return $this->authenticate($request, $user, $provider);
    }

    /**
     *  Get social media account informations.
     */
    protected function neededData(string $provider, $providerUser): array
    {
        return [
            'provider' => $provider,
            'provider_id' => $providerUser->getId(),
            'token' => $providerUser->token,
            'token_secret' => $providerUser->tokenSecret,
            'refresh_token' => $providerUser->refreshToken,
            'expires_in' => $providerUser->expiresIn,
            'name' => $providerUser->getName(),
            'nickname' => $providerUser->getNickname(),
            'email' => $providerUser->getEmail(),
            'avatar' => $providerUser->getAvatar(),
            'context' => json_encode($providerUser),
        ];
    }

    /**
     * Authenticate the social media user
     */
    protected function authenticate(Request $request, User $user, string $provider): RedirectResponse
    {
        if ($request->state) {
            $unHashedStateQuery = Cache::pull($request->state);

            parse_str($unHashedStateQuery, $state);

            if(!empty($state['school'])) {
                $school = $user->schools()->find($state['school']);

                return redirect()->away($school->ssoUrl($user));
            }

            if ($state['request_callback_url'] != config(('app.url'))) {
                // Generate Personal Token and redirect
                return redirect()->away(
                    $state['request_callback_url'].'?'.
                        Arr::query([
                            'tutorsark_access_token' => $user->createToken($provider.'-'.time())->accessToken, // create personal access token
                        ])
                );
            }
        }

        Auth::login($user);

        return redirect()->intended('dashboard');
    }
}   
