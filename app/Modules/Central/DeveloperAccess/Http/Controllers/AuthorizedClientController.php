<?php

namespace App\Modules\Central\DeveloperAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Central\DeveloperAccess\Http\Resources\OauthAuthorizedClientResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Passport\Token;

class AuthorizedClientController extends Controller
{
    /**
     * Display the authorized client applications management page.
     */
    public function index()
    {
        $authorizedTokens = Auth::user()
            ->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where('expires_at', '>', Date::now())
            ->get()
            ->filter(fn (Token $token) => ! $token->client->hasGrantType('personal_access'))
            ->groupBy('client_id')
            ->map(fn ($tokens) => $tokens->sortByDesc('created_at')->first())
            ->values();

        return Inertia::render('settings/developer/AuthorizedClient', [
            'authorizedClients' => OauthAuthorizedClientResource::collection($authorizedTokens)->resolve(),
            'status'            => session('status'),
        ]);
    }

    /**
     * Revoke all active tokens for a specific client application.
     */
    public function destroy($clientId)
    {
        $tokens = Auth::user()
            ->tokens()
            ->where('client_id', $clientId)
            ->where('revoked', false)
            ->get();

        if ($tokens->isEmpty()) {
            throw ValidationException::withMessages([
                'client' => ['No active tokens found for this client application.'],
            ]);
        }

        foreach ($tokens as $token) {
            $token->revoke();
            $token->refreshToken?->revoke();
        }

        $clientName = $tokens->first()->client->name ?? 'Unknown Application';

        return redirect()->back()->with(
            'status',
            "Access revoked for \"{$clientName}\" successfully."
        );
    }
}
