<?php

namespace App\Modules\DeveloperAccess\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\Auth\Passport\Client;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\ClientRepository;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Modules\DeveloperAccess\Http\Requests\StoreClientRequest;
use App\Modules\DeveloperAccess\Http\Requests\UpdateClientRequest;
use App\Modules\DeveloperAccess\Http\Resources\OauthClientResource;

class OauthClientController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return inertia('settings/developer/oauth-client/Index', [
            'clients' => OauthClientResource::collection(Auth::user()->oauthApps()->latest()->get())->resolve(),
            'status' => session('status'),
            'newClient' => session('newClient', null),
        ]);
    }

    /**
     * Store a newly created resource in storage.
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
            'status' => 'OAuth client created successfully.',
            'newClient' => OauthClientResource::make($client)->resolve(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Client $client)
    {
        if ($client->owner_id !== Auth::id() || $client->owner_type !== User::class) {
            abort(404);
        }

        return inertia('settings/developer/oauth-client/Show', [
            'client' => OauthClientResource::make($client)->resolve(),
            'new_secret' => session('new_secret'),
            'status' => session('status'),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateClientRequest $request, ClientRepository $clientRepository, Client $client)
    {
        if ($client->owner_id !== Auth::id() || $client->owner_type !== User::class) {
            abort(404);
        }

        $clientRepository->update(
            client: $client,
            name: $request->validated('name'),
            redirectUris: $request->validated('redirect_uris')
        );

        return back()->with('status', 'OAuth client updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Client $client)
    {
        if ($client->owner_id !== Auth::id() || $client->owner_type !== User::class) {
            abort(404);
        }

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
        if ($client->owner_id !== Auth::id() || $client->owner_type !== User::class) {
            abort(404);
        }

        $secret = Str::random(40);

        $client->forceFill([
            'secret' => $secret,
        ])->save();

        return back()->with([
            'status' => 'Client secret regenerated successfully.',
            'new_secret' => $secret,
        ]);
    }
}
