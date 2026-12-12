/* GLQuest — klient API (tylko dane programu nauczania) */

const API = 'api.php';

async function parse(response) {
    let data = null;
    try {
        data = await response.json();
    } catch {
        throw new Error(`Serwer zwrócił nieprawidłową odpowiedź (HTTP ${response.status}).`);
    }
    if (!response.ok || !data?.ok) {
        throw new Error(data?.error || `Operacja nie powiodła się (HTTP ${response.status}).`);
    }
    return data;
}

export async function apiGet(action, params = {}) {
    const query = new URLSearchParams({ action, ...params });
    const response = await fetch(`${API}?${query.toString()}`, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
    });
    return parse(response);
}

export async function bootstrap() {
    return apiGet('bootstrap');
}

export async function health() {
    return apiGet('health');
}
