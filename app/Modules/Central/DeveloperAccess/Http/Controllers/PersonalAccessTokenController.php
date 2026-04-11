<?php

namespace App\Modules\Central\DeveloperAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Central\DeveloperAccess\Http\Requests\StorePersonalAccessTokenRequest;
use App\Modules\Central\DeveloperAccess\Http\Resources\OauthAccessTokenResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Laravel\Passport\Token;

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

        $scopes = collect(\Laravel\Passport\Passport::scopes())->map(fn ($scope) => [
            'id'          => $scope->id,
            'description' => $scope->description,
        ])->values();

        return Inertia::render('settings/developer/PersonalAccessToken', [
            'tokens'    => OauthAccessTokenResource::collection($tokens)->resolve(),
            'scopes'    => $scopes,
            'status'    => session('status'),
            'newToken'  => session('newToken', null),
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

        // Attach the raw token string to the model so the resource can expose it once.
        $tokenResult->token->accessToken = $tokenResult->accessToken;

        return redirect()->back()->with([
            'status'   => 'Personal access token created successfully.',
            'newToken' => (new OauthAccessTokenResource($tokenResult->token))->resolve(),
        ]);
    }

    /**
     * Revoke the given personal access token.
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
