<?php

namespace App\Http\Controllers\Settings;

use App\Enums\ApiTokenAbility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StorePersonalAccessTokenRequest;
use App\Http\Resources\PersonalAccessTokenResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonalAccessTokenController extends Controller
{
    /**
     * Display the personal access tokens management page.
     */
    public function index(Request $request): Response
    {
        $tokens = $request->user()
            ->tokens()
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest()
            ->get();

        return Inertia::render('settings/developer/PersonalAccessToken', [
            'tokens' => PersonalAccessTokenResource::collection($tokens)->resolve(),
            'scopes' => ApiTokenAbility::options(),
            'status' => session('status'),
            'newToken' => session('newToken'),
        ]);
    }

    /**
     * Create a new personal access token. The plain-text token is shown once.
     */
    public function store(StorePersonalAccessTokenRequest $request): RedirectResponse
    {
        $newToken = $request->user()->createToken(
            $request->getTokenName(),
            $request->getScopes() ?: [ApiTokenAbility::READ->value],
            now()->addDays(config('sanctum.personal_access_token_days')),
        );

        $newToken->accessToken->plainTextToken = $newToken->plainTextToken;

        return redirect()->back()->with([
            'status' => 'Personal access token created successfully.',
            'newToken' => (new PersonalAccessTokenResource($newToken->accessToken))->resolve(),
        ]);
    }

    /**
     * Revoke the given personal access token.
     */
    public function destroy(Request $request, string $tokenId): RedirectResponse
    {
        $request->user()->tokens()->whereKey($tokenId)->firstOrFail()->delete();

        return redirect()->back()->with('status', 'Personal access token revoked successfully.');
    }
}
