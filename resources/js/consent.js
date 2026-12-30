/*
 * Shows the banner, saves the visitor's choice and releases blocked scripts.
 * No dependencies. Without JavaScript nothing optional ever runs.
 */
(() => {
    'use strict';

    const settings = document.currentScript.dataset;
    const released = new Set();
    let busy = false;

    const find = (selector) => document.querySelector(selector);
    const findAll = (selector) => [...document.querySelectorAll(selector)];

    function readCookie(name) {
        const pair = document.cookie.split('; ').find((item) => item.startsWith(name + '='));

        return pair ? decodeURIComponent(pair.slice(name.length + 1)) : null;
    }

    // The choice in force, or null if the visitor has to be asked.
    function choice() {
        try {
            const data = JSON.parse(readCookie(settings.cookie));

            return data && String(data.version) === settings.version ? data.categories : null;
        } catch {
            return null;
        }
    }

    // A script element only runs when it is newly inserted, so copy it.
    function run(blocked) {
        const script = document.createElement('script');

        for (const { name, value } of blocked.attributes) {
            if (!['type', 'data-consent', 'data-type'].includes(name)) {
                script.setAttribute(name, value);
            }
        }

        if (blocked.dataset.type) script.type = blocked.dataset.type;
        script.nonce = blocked.nonce;
        script.textContent = blocked.textContent;

        const loaded = new Promise((resolve) => {
            if (!script.src || script.hasAttribute('async')) return resolve();
            script.onload = script.onerror = resolve;
        });

        blocked.replaceWith(script);

        return loaded;
    }

    // One at a time, so a script can rely on the ones written before it.
    let queue = Promise.resolve();

    function release(categories) {
        for (const blocked of findAll('script[type="text/plain"][data-consent]')) {
            const category = blocked.dataset.consent;

            if (categories[category] !== true) continue;

            released.add(category);
            // Mark it now, so a second call does not queue it twice.
            blocked.type = 'text/consent-queued';
            queue = queue.then(() => run(blocked));
        }
    }

    function show(categories) {
        const banner = find('[data-consent-banner]');
        const launcher = find('[data-consent-launcher]');

        if (banner) banner.hidden = categories !== null;
        if (launcher) launcher.hidden = categories === null;
    }

    function openDialog() {
        const dialog = find('[data-consent-dialog]');

        if (!dialog || dialog.open) return;

        const current = choice() || {};

        for (const box of findAll('[data-consent-category]')) {
            box.checked = current[box.dataset.consentCategory] === true;
        }

        report('');
        dialog.showModal();
    }

    function report(kind) {
        for (const element of findAll('[data-consent-error]')) {
            element.textContent = kind === 'error' ? element.dataset.message : '';
        }

        const status = find('[data-consent-status]');

        if (status) status.textContent = kind === 'saved' ? status.dataset.message : '';
    }

    function send(method, body) {
        return fetch(settings.url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': readCookie('XSRF-TOKEN') || '',
            },
            body,
        });
    }

    async function save(selected) {
        if (busy) return;

        busy = true;
        report('');
        const buttons = findAll('.consent button');
        const focused = document.activeElement;
        buttons.forEach((button) => (button.disabled = true));

        try {
            // Turning everything off after allowing something is a withdrawal.
            const withdrawing = Object.values(selected).every((on) => !on)
                && Object.entries(choice() || {}).some(([key, on]) => on && key !== 'necessary');

            const method = withdrawing ? 'DELETE' : 'POST';
            const body = withdrawing ? undefined : JSON.stringify({ categories: selected });

            let response = await send(method, body);

            // The token is stale on cached pages and long-open tabs.
            if (response.status === 419) {
                await fetch(settings.tokenUrl, { credentials: 'same-origin' });
                response = await send(method, body);
            }

            if (!response.ok) throw new Error(`Consent not saved: ${response.status}`);

            apply(response.status === 204 ? null : (await response.json()).categories);
        } catch (error) {
            buttons.forEach((button) => (button.disabled = false));
            focused?.focus();
            report('error');
            console.error(error);
        } finally {
            busy = false;
            buttons.forEach((button) => (button.disabled = false));
        }
    }

    function apply(categories) {
        const dialog = find('[data-consent-dialog]');
        const hadFocus = dialog?.open || find('[data-consent-banner]')?.contains(document.activeElement);

        dialog?.close();
        if (categories === null) return;

        document.dispatchEvent(new CustomEvent('consent:updated', { detail: categories }));

        // A script that already ran cannot be stopped, so start the page again.
        if ([...released].some((category) => categories[category] !== true)) {
            location.reload();

            return;
        }

        show(categories);
        report('saved');
        release(categories);

        // Do not leave keyboard users on a button that just disappeared.
        const launcher = find('[data-consent-launcher]');
        if (launcher && (hadFocus || document.activeElement === document.body)) launcher.focus();
    }

    const all = (on) => Object.fromEntries(
        findAll('[data-consent-category]').map((box) => [box.dataset.consentCategory, on]),
    );

    // The banner lists no categories itself, so the dialog's are the source.
    document.addEventListener('click', (event) => {
        const target = event.target.closest(
            '[data-consent-accept], [data-consent-reject], [data-consent-save], [data-consent-open], [data-consent-close]',
        );

        if (!target) return;

        if (target.matches('[data-consent-open]')) {
            event.preventDefault();
            openDialog();
        } else if (target.matches('[data-consent-close]')) {
            find('[data-consent-dialog]').close();
        } else if (target.matches('[data-consent-accept]')) {
            save(all(true));
        } else if (target.matches('[data-consent-reject]')) {
            save(all(false));
        } else {
            save(Object.fromEntries(
                findAll('[data-consent-category]').map((box) => [box.dataset.consentCategory, box.checked]),
            ));
        }
    });

    const current = choice();
    show(current);
    if (current) release(current);
})();
