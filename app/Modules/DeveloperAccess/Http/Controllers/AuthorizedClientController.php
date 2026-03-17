<?php

namespace App\Modules\DeveloperAccess\Http\Controllers;

use Inertia\Inertia;
use Laravel\Passport\Token;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use App\Modules\DeveloperAccess\Http\Resources\OauthAuthorizedClientResource;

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
            ->map(function ($tokens) {
                return $tokens->sortByDesc('created_at')->first();
            })
            ->values();

        $authorizedClientsCollection = OauthAuthorizedClientResource::collection($authorizedTokens)->resolve();

        return Inertia::render('settings/developer/AuthorizedClient', [
            'authorizedClients' => $authorizedClientsCollection,
            'status' => session('status'),
        ]);
    }

    /**
     * Revoke access for a specific client application.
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
