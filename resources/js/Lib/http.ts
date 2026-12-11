function readCookie(name: string): string | null {
    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
    return match ? decodeURIComponent(match[1]) : null;
}

function csrfToken(): string | null {
    const meta = document.querySelector('meta[name="csrf-token"]');
    const fromMeta = meta?.getAttribute('content');
    if (fromMeta) {
        return fromMeta;
    }

    return readCookie('XSRF-TOKEN');
}

export async function apiFetch<T>(url: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers(options.headers ?? {});
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    if (!headers.has('Content-Type') && options.body) {
        headers.set('Content-Type', 'application/json');
    }

    const token = csrfToken();
    if (token) {
        headers.set('X-CSRF-TOKEN', token);
        headers.set('X-XSRF-TOKEN', token);
    }

    const response = await fetch(url, {
        ...options,
        credentials: 'same-origin',
        headers,
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        const message =
            (payload as { message?: string; error?: string }).message ||
            (payload as { error?: string }).error ||
            (response.status === 419
                ? 'Session expired. Refresh the page and try again.'
                : 'Request failed.');
        throw new Error(message);
    }

    return payload as T;
}
