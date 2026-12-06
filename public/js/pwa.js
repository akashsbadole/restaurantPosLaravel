(function () {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js').catch(function () {
            // Registration failure is non-fatal.
        });
    });

    // Expose a tiny offline queue used by the POS. Orders are stored locally
    // and flushed to the server when connectivity returns; the server de-dupes
    // on orders.client_uuid.
    const QUEUE_KEY = 'appixen_pos_queue';

    function readQueue() {
        try {
            return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
        } catch (e) {
            return [];
        }
    }

    function writeQueue(queue) {
        localStorage.setItem(QUEUE_KEY, JSON.stringify(queue));
    }

    window.posQueue = {
        enqueue: function (payload) {
            const queue = readQueue();
            queue.push(payload);
            writeQueue(queue);
        },
        size: function () {
            return readQueue().length;
        },
        flush: async function (endpoint, csrf) {
            const queue = readQueue();
            if (!queue.length) {
                return 0;
            }
            let sent = 0;
            const remaining = [];
            for (const item of queue) {
                try {
                    const res = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf || '',
                        },
                        body: JSON.stringify(item),
                    });
                    if (res.ok) {
                        sent += 1;
                    } else {
                        remaining.push(item);
                    }
                } catch (e) {
                    remaining.push(item);
                }
            }
            writeQueue(remaining);
            return sent;
        },
    };

    window.addEventListener('online', function () {
        window.dispatchEvent(new CustomEvent('pos:online'));
    });
})();