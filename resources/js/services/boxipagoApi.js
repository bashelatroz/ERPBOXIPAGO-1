import { ACCESS_TOKEN_KEY, apiClient } from '../bootstrap';

function extractToken(payload) {
    if (!payload || typeof payload !== 'object') {
        return null;
    }

    return payload.tcTokenAccess
        || payload.token
        || payload.access_token
        || payload.data?.tcTokenAccess
        || payload.data?.token
        || payload.data?.access_token
        || null;
}

export async function login(tcCorreo, tcPassword) {
    const response = await apiClient.post('/login', { tcCorreo, tcPassword });
    const token = extractToken(response.data);

    if (token) {
        window.localStorage.setItem(ACCESS_TOKEN_KEY, token);
    }

    return {
        data: response.data,
        status: response.status,
        token,
    };
}

export async function getMaquina() {
    const response = await apiClient.get('/maquina');

    return {
        data: response.data,
        status: response.status,
    };
}

export function clearToken() {
    window.localStorage.removeItem(ACCESS_TOKEN_KEY);
}
