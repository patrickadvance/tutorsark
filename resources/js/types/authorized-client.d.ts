export interface AuthorizedClient {
    id: string;
    client_id: string;
    client_name: string;
    client_first_party: boolean;
    scopes: string[];
    created_at: string;
    updated_at: string;
    expires_at: string;
}
