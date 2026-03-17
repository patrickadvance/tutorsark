<?php

namespace App\Modules\DeveloperAccess\Http\Controllers;

use Inertia\Inertia;
use Laravel\Passport\Token;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use App\Modules\DeveloperAccess\Http\Resources\OauthAccessTokenResource;
use App\Modules\DeveloperAccess\Http\Requests\StorePersonalAccessTokenRequest;

class PersonalAccessTokenController extends Controller
{
    /**
     * Display the personal access tokens management page.
     */
    public function index(Request $request)
    {
        $tokens = Auth::user()
            ->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where('expires_at', '>', Date::now())
            ->get()
            ->filter(fn (Token $token) => $token->client->hasGrantType('personal_access'));

        $tokensCollection = OauthAccessTokenResource::collection($tokens)->resolve();

        $scopes = collect(\Laravel\Passport\Passport::scopes())->map(function ($scope) {
            return [
                'id' => $scope->id,
                'description' => $scope->description,
            ];
        })->values();

        return Inertia::render('settings/developer/PersonalAccessToken', [
            'tokens' => $tokensCollection,
            'scopes' => $scopes,
            'status' => session('status'),
            'newToken' => session('newToken', null),
        ]);
    }

    /**
     * Create a new personal access token.
     */
    public function store(StorePersonalAccessTokenRequest $request)
    {
        $tokenResult = Auth::user()->createToken(
            $request->getTokenName(),
            $request->getScopes()
        );

        $tokenResult->token->accessToken = $tokenResult->accessToken;

        $newToken = (new OauthAccessTokenResource($tokenResult->token))->resolve();

        return redirect()->back()->with([
            'status' => 'Personal access token created successfully.',
            'newToken' => $newToken,
        ]);
    }

    /**
     * Revoke the given token.
     */
    public function destroy(string $tokenId)
    {
        $token = Auth::user()
            ->tokens()
            ->where('id', $tokenId)
            ->where('revoked', false)
            ->firstOrFail();

        $token->revoke();
        $token->refreshToken?->revoke();

        return redirect()->back()->with('status', 'Personal access token revoked successfully.');
    }
}
