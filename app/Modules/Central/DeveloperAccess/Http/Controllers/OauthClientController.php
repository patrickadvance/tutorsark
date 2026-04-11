<?php

namespace App\Modules\Central\DeveloperAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auth\Passport\Client;
use App\Models\User;
use App\Modules\Central\DeveloperAccess\Http\Requests\StoreClientRequest;
use App\Modules\Central\DeveloperAccess\Http\Requests\UpdateClientRequest;
use App\Modules\Central\DeveloperAccess\Http\Resources\OauthClientResource;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;

class OauthClientController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the user's OAuth clients.
     */
    public function index()
    {
        return inertia('settings/developer/oauth-client/Index', [
            'clients'   => OauthClientResource::collection(Auth::user()->oauthApps()->latest()->get())->resolve(),
            'status'    => session('status'),
            'newClient' => session('newClient', null),
        ]);
    }

    /**
     * Store a newly created OAuth client.
     */
    public function store(StoreClientRequest $request, ClientRepository $clientRepository)
    {
        $user = User::findOrFail(Auth::id());

        $client = $clientRepository->createAuthorizationCodeGrantClient(
            name: $request->validated('name'),
            redirectUris: $request->validated('redirect_uris'),
            confidential: $request->validated('confidential'),
            user: $user,
            enableDeviceFlow: $request->validated('enable_device_flow', false)
        );

        return back()->with([
            'status'    => 'OAuth client created successfully.',
            'newClient' => OauthClientResource::make($client)->resolve(),
        ]);
    }

    /**
     * Display the specified OAuth client.
     */
    public function show(Client $client)
    {
        $this->abortUnlessOwner($client);

        return inertia('settings/developer/oauth-client/Show', [
            'client'     => OauthClientResource::make($client)->resolve(),
            'new_secret' => session('new_secret'),
            'status'     => session('status'),
        ]);
    }

    /**
     * Update the specified OAuth client.
     */
    public function update(UpdateClientRequest $request, ClientRepository $clientRepository, Client $client)
    {
        $this->abortUnlessOwner($client);

        $clientRepository->update(
            client: $client,
            name: $request->validated('name'),
            redirectUris: $request->validated('redirect_uris')
        );

        return back()->with('status', 'OAuth client updated successfully.');
    }

    /**
     * Remove the specified OAuth client.
     */
    public function destroy(Client $client)
    {
        $this->abortUnlessOwner($client);

        $client->delete();

        return redirect()
            ->route('school.settings.developer.oauth-clients.index')
            ->with('status', 'OAuth client deleted successfully.');
    }

    /**
     * Regenerate the client secret.
     */
    public function regenerateSecret(Client $client)
    {
        $this->abortUnlessOwner($client);

        $secret = Str::random(40);

        $client->forceFill(['secret' => $secret])->save();

        return back()->with([
            'status'     => 'Client secret regenerated successfully.',
            'new_secret' => $secret,
        ]);
    }

    /**
     * Abort with 404 if the authenticated user does not own this client.
     * Uses loose comparison to avoid string/int type mismatch from PDO.
     */
    private function abortUnlessOwner(Client $client): void
    {
        if ((int) $client->owner_id !== Auth::id() || $client->owner_type !== User::class) {
            abort(404);
        }
    }
}
