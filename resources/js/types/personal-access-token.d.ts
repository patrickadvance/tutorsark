export interface PersonalAccessToken {
    id: string;
    name: string;
    scopes: string[];
    created_at: string;
    expires_at: string;
    access_token?: string;
}

export interface TokenScope {
    id: string;
    description: string;
}
