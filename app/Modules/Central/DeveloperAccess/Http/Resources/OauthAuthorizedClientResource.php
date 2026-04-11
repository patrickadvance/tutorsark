<?php

namespace App\Modules\Central\DeveloperAccess\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Passport\Token;

class OauthAuthorizedClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Token $this */
        return [
            'id'                 => $this->id,
            'client_id'          => $this->client_id,
            'client_name'        => $this->client->name,
            'client_first_party' => (bool) $this->client->firstParty(),
            'scopes'             => $this->scopes ?? [],
            'created_at'         => $this->created_at?->toISOString(),
            'updated_at'         => $this->updated_at?->toISOString(),
            'expires_at'         => $this->expires_at?->toISOString(),
        ];
    }
}
