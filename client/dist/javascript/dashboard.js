
/**
 * ---------------------------------------------------------------------------
 * dashboard.js - "Dashboard" (paid plan) and "Renew Plan" (expired paid plan)
 * ---------------------------------------------------------------------------
 * Uses the existing PHP route:
 *
 * routeUrl?action=openDashboard&url=<domain>
 *
 * PHP handles the dashboard-link API request and redirects to the
 * dashboard sign-in link. The dashboard link never reaches JavaScript.
 *
 * Supports:
 *   AIOA.dashboard.load()  - Compatibility with existing app.js.
 *   AIOA.dashboard.reset() - Clear dashboard state on domain changes.
 */
(function (AIOA, window, document) {
    'use strict';

    const { $$ } = AIOA.util;

    let requestVersion = 0;

    function getCurrentDomain() {
        return String(AIOA.state.activeDomain || '')
            .trim()
            .toLowerCase();
    }

    /**
     * Clear dashboard state when the selected domain changes.
     */
    function reset() {
        requestVersion++;
    }

    /**
     * Build the PHP openDashboard GET URL using the routeUrl
     * provided by the PHP layout.
     */
    function redirectUrl(domain) {
        const base = AIOA.config.routeUrl;

        if (!base) {
            throw new Error('Dashboard route URL is missing.');
        }

        const url = new URL(base, window.location.origin);

        url.searchParams.set('action', 'openDashboard');
        url.searchParams.set('url', domain);

        return url.href;
    }

    /**
     * Compatibility method.
     * PHP handles the dashboard-link API request when the button is clicked.
     */
    function load() {
        const domain = getCurrentDomain();

        if (!domain) {
            return Promise.reject(
                new Error('Selected website domain is missing.')
            );
        }

        return Promise.resolve(null);
    }

    function showError(err) {
        const reason = err instanceof TypeError
            ? 'Please check your connection.'
            : (err && err.message) || '';

        AIOA.ui.toast(
            'error',
            'Could not open the dashboard',
            (reason ? reason + ' ' : '') + 'Please try again.'
        );
    }

    /**
     * Open the PHP redirect route in a new tab.
     */
    function openDashboard(button) {
        const domain = getCurrentDomain();

        if (!domain) {
            showError(new Error('Please select a website first.'));
            return;
        }

        const currentVersion = ++requestVersion;

        let url;

        try {
            url = redirectUrl(domain);
        } catch (err) {
            showError(err);
            return;
        }

        // Open synchronously during the click to avoid popup blocking.
        const win = window.open('', '_blank');

        if (win && !win.closed) {
            try {
                win.document.title = 'Opening dashboard…';

                win.document.body.style.cssText =
                    'font-family:system-ui,sans-serif;' +
                    'display:grid;place-items:center;' +
                    'min-height:90vh;color:#420083';

                win.document.body.textContent =
                    'Opening your All in One Accessibility dashboard…';
            } catch (e) {
                // Continue with navigation if the tab is not scriptable.
            }
        }

        if (currentVersion !== requestVersion) {
            if (win && !win.closed) {
                win.close();
            }
            return;
        }

        if (win && !win.closed) {
            win.opener = null;
            win.location.href = url;
        } else {
            AIOA.ui.toast(
                'success',
                'Your dashboard is ready to open',
                'Your browser blocked the new tab.',
                {
                    href: url,
                    label: 'Open dashboard'
                }
            );
        }
    }

    // Dashboard button click handler.
    $$('[data-aioa-dashboard]').forEach((button) => {
        button.addEventListener('click', () => {
            openDashboard(button);
        });
    });

    // Reset state when the selected website changes.
    document.addEventListener('aioa:domain-changed', reset);

    AIOA.dashboard = {
        load: load,
        reset: reset
    };

})(window.AIOA, window, document);
