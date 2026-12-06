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

// Alpine toast state driven by the global `notify` event.
export function toasts() {
    return {
        items: [],
        init() {
            window.addEventListener('notify', (event) => {
                const id = Date.now() + Math.random();
                this.items.push({ id, type: event.detail.type, message: event.detail.message });
                setTimeout(() => {
                    this.items = this.items.filter((t) => t.id !== id);
                }, 4000);
            });
        },
    };
}

window.toasts = toasts;

// Global AJAX form interception: any <form data-ajax> submits via fetch,
// shows a toast, then reloads (or follows redirect_url). Forms with file
// uploads (enctype=multipart) or data-no-ajax are left as normal submits.
document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-ajax')) {
        return;
    }

    if (form.hasAttribute('data-no-ajax') || form.enctype === 'multipart/form-data') {
        return;
    }

    event.preventDefault();

    const submitter = form.querySelector('button[type="submit"], button:not([type])');
    const original = submitter ? submitter.innerHTML : null;
    if (submitter) {
        submitter.disabled = true;
        submitter.dataset.loading = '1';
        submitter.innerHTML = '<span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white align-[-2px]"></span>';
    }

    try {
        const data = await api.post(form.action, new FormData(form));

        if (data && data.redirect_url) {
            window.location.href = data.redirect_url;
            return;
        }

        window.location.reload();
    } catch (error) {
        if (submitter) {
            submitter.disabled = false;
            submitter.innerHTML = original;
        }
        if (error.errors) {
            const first = Object.values(error.errors).flat()[0];
            if (first) notify('error', first);
        }
    }
});