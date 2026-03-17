export interface OAuthClient {
    id: number;
    name: string;
    secret?: string | null;
    first_party: boolean;
    grant_types: string[];
    scopes: string[];
    redirect_uris: string[];
    confidential: boolean;
    supports_device_flow: boolean;
    revoked: boolean;
    created_at: string;
    updated_at: string;
}
