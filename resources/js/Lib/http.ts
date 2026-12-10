function readCookie(name: string): string | null {
    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
    return match ? decodeURIComponent(match[1]) : null;
}

export async function apiFetch<T>(url: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers(options.headers ?? {});
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    if (!headers.has('Content-Type') && options.body) {
        headers.set('Content-Type', 'application/json');
    }

    const xsrf = readCookie('XSRF-TOKEN');
    if (xsrf) {
        headers.set('X-XSRF-TOKEN', xsrf);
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
            'Request failed.';
        throw new Error(message);
    }

    return payload as T;
}
