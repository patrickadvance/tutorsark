<?php

namespace App\Modules\Central\DeveloperAccess\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OauthClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'secret'              => $this->confidential() ? $this->plainSecret : null,
            'first_party'         => (bool) $this->firstParty(),
            'grant_types'         => $this->grant_types,
            'scopes'              => $this->scopes,
            'redirect_uris'       => $this->redirect_uris,
            'confidential'        => (bool) $this->confidential(),
            'supports_device_flow' => (bool) $this->supportsDeviceFlow(),
            'revoked'             => (bool) $this->revoked,
            'created_at'          => $this->created_at,
            'updated_at'          => $this->updated_at,
        ];
    }
}
