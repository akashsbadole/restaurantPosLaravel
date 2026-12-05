function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export function notify(type, message) {
    window.dispatchEvent(new CustomEvent('notify', { detail: { type, message } }));
}

function toFormData(data) {
    if (data instanceof FormData) {
        return data;
    }

    const form = new FormData();

    if (data && typeof data === 'object') {
        for (const [key, value] of Object.entries(data)) {
            if (value === undefined || value === null) {
                continue;
            }
            form.append(key, value);
        }
    }

    return form;
}

async function request(method, url, data) {
    const options = {
        method,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        },
    };

    if (method !== 'GET' && data !== undefined) {
        options.body = toFormData(data);
    }

    const response = await fetch(url, options);

    let payload = null;
    const text = await response.text();

    if (text) {
        try {
            payload = JSON.parse(text);
        } catch {
            payload = null;
        }
    }

    if (!response.ok) {
        const message = payload?.message || 'Something went wrong. Please try again.';
        const error = new Error(message);
        error.errors = payload?.errors ?? null;
        error.status = response.status;
        notify('error', message);
        throw error;
    }

    if (payload && payload.status) {
        notify('success', payload.status);
    }

    return payload;
}

export const api = {
    get: (url) => request('GET', url),
    post: (url, data) => request('POST', url, data),
    notify,
};

window.api = api;