/**
 * Opens the ePay payment widget when a .epay-button is clicked.
 */
(function () {
    'use strict';

    const ENDPOINT = '/epay/api/widget/config';
    let widgetScript = null;

    /** Laravel sets this cookie and compares it with the header on every POST. */
    function csrfToken() {
        const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

        return match ? decodeURIComponent(match[1]) : '';
    }

    function loadWidget(url) {
        if (window.halyk && window.halyk.showPaymentWidget) {
            return Promise.resolve();
        }

        widgetScript = widgetScript || new Promise(function (resolve, reject) {
            const script = document.createElement('script');
            script.src = url;
            script.onload = resolve;
            script.onerror = function () {
                widgetScript = null;
                reject(new Error('The payment widget did not load'));
            };
            document.head.appendChild(script);
        });

        return widgetScript;
    }

    async function pay(params) {
        const response = await fetch(ENDPOINT, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(params),
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'The payment could not be started');
        }

        await loadWidget(data.widget_js_url);

        // Only a page to show the customer. The bank reports the payment itself to postLink.
        window.halyk.showPaymentWidget(data.config, function (result) {
            const next = result && result.success ? data.config.backLink : data.config.failureBackLink;

            if (next) {
                window.location.href = next;
            }
        });
    }

    document.addEventListener('click', async function (event) {
        const container = event.target.closest('.epay-button-container');
        const button = event.target.closest('button');

        if (!container || !button) {
            return;
        }

        event.preventDefault();
        button.disabled = true;

        try {
            await pay({
                invoice_id: container.dataset.orderId,
                amount: parseFloat(container.dataset.amount),
                description: button.dataset.description || undefined,
                account_id: button.dataset.accountId || undefined,
                name: button.dataset.name || undefined,
                language: button.dataset.language || undefined,
                currency: button.dataset.currency || undefined,
                back_link: button.dataset.backLink || undefined,
                failure_back_link: button.dataset.failureBackLink || undefined,
                post_link: button.dataset.postLink || undefined,
                failure_post_link: button.dataset.failurePostLink || undefined,
            });
        } catch (error) {
            console.error('ePay:', error);
            alert('The payment could not be started. Please try again.');
        } finally {
            button.disabled = false;
        }
    });
})();
