<?php

namespace App\Modules\Central\DeveloperAccess\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Passport\Token;

class OauthAccessTokenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Token $this */
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'scopes'       => $this->scopes ?? [],
            'created_at'   => $this->created_at?->toISOString(),
            'expires_at'   => $this->expires_at?->toISOString(),
            'access_token' => $this->when(
                isset($this->accessToken),
                $this->accessToken
            ),
        ];
    }
}
