export interface PersonalAccessToken {
    id: string;
    name: string;
    scopes: string[];
    created_at: string;
    expires_at: string | null;
    last_used_at?: string | null;
    access_token?: string;
}

export interface TokenScope {
    id: string;
    description: string;
}
