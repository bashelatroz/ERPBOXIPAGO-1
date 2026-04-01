import axios from 'axios';

const ACCESS_TOKEN_KEY = 'tcTokenAccess';
const rawApiBaseUrl = import.meta.env.VITE_FRONTEND_API_URL || import.meta.env.VITE_API_URL || '';
const apiBaseUrl = String(rawApiBaseUrl).replace(/\/+$/, '');

if (!apiBaseUrl && import.meta.env.DEV) {
    // Fail fast in development when backend URL is missing in env.
    console.warn('BOXIPAGO API base URL is not configured. Define VITE_FRONTEND_API_URL in .env.');
}

const apiClient = axios.create({
    baseURL: apiBaseUrl,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

apiClient.interceptors.request.use((config) => {
    const token = window.localStorage.getItem(ACCESS_TOKEN_KEY);

    if (token && !config.headers.Authorization) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    return config;
});

apiClient.interceptors.response.use(
    (response) => response,
    (error) => {
        const httpError = new Error(error.message);
        httpError.name = 'HttpRequestError';
        httpError.http = {
            status: error.response?.status ?? 0,
            body: error.response?.data ?? null,
            url: error.config?.url ?? null,
            method: (error.config?.method ?? '').toUpperCase(),
        };
        httpError.cause = error;

        return Promise.reject(httpError);
    },
);

window.axios = axios;
window.apiClient = apiClient;
window.BOXIPAGO_API_BASE_URL = apiBaseUrl;
window.BOXIPAGO_ACCESS_TOKEN_KEY = ACCESS_TOKEN_KEY;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

export { ACCESS_TOKEN_KEY, apiClient };
