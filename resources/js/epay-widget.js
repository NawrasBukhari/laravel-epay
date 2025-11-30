/**
 * ePay Payment Widget Integration
 * 
 * This script handles the integration with ePay payment widget.
 */

(function() {
    'use strict';

    // Configuration
    const config = {
        widgetJsUrl: null, // Will be set from config
        apiEndpoint: '/epay/api/widget/config',
    };

    /**
     * Initialize ePay widget
     */
    function initEpayWidget() {
        // Load widget script dynamically
        loadWidgetScript();
        
        // Initialize button handlers
        initButtonHandlers();
    }

    /**
     * Load ePay widget JavaScript
     */
    function loadWidgetScript() {
        // Get widget JS URL from config endpoint
        fetch('/epay/api/widget/config', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                invoice_id: '000000', // Placeholder, will be replaced
                amount: 0,
            }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.widget_js_url) {
                config.widgetJsUrl = data.widget_js_url;
                injectWidgetScript(data.widget_js_url);
            }
        })
        .catch(error => {
            console.error('ePay: Failed to load widget configuration', error);
        });
    }

    /**
     * Inject widget script into page
     */
    function injectWidgetScript(url) {
        if (document.querySelector(`script[src="${url}"]`)) {
            return; // Already loaded
        }

        const script = document.createElement('script');
        script.src = url;
        script.async = true;
        script.onload = function() {
            console.log('ePay: Widget script loaded');
        };
        script.onerror = function() {
            console.error('ePay: Failed to load widget script');
        };
        document.head.appendChild(script);
    }

    /**
     * Initialize button handlers
     */
    function initButtonHandlers() {
        document.addEventListener('click', function(e) {
            const button = e.target.closest('.epay-button');
            if (!button) return;

            e.preventDefault();
            
            const container = button.closest('.epay-button-container');
            const orderId = container?.dataset.orderId || button.dataset.orderId;
            const amount = container?.dataset.amount || button.dataset.amount;

            if (!orderId || !amount) {
                console.error('ePay: Missing orderId or amount');
                return;
            }

            openPaymentWidget({
                invoice_id: orderId,
                amount: parseFloat(amount),
                description: button.dataset.description || container?.dataset.description,
                account_id: button.dataset.accountId || container?.dataset.accountId,
                name: button.dataset.name || container?.dataset.name,
                language: button.dataset.language || container?.dataset.language,
                currency: button.dataset.currency || container?.dataset.currency,
                back_link: button.dataset.backLink || container?.dataset.backLink,
                failure_back_link: button.dataset.failureBackLink || container?.dataset.failureBackLink,
                post_link: button.dataset.postLink || container?.dataset.postLink,
                failure_post_link: button.dataset.failurePostLink || container?.dataset.failurePostLink,
            });
        });
    }

    /**
     * Open payment widget
     */
    function openPaymentWidget(params) {
        // Get widget configuration from server
        fetch(config.apiEndpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(params),
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                console.error('ePay: Failed to get widget config', data.message);
                alert('Failed to initialize payment. Please try again.');
                return;
            }

            // Ensure widget script is loaded
            if (!window.halyk || !window.halyk.showPaymentWidget) {
                if (data.widget_js_url) {
                    injectWidgetScript(data.widget_js_url);
                    // Wait for script to load
                    setTimeout(() => showWidget(data.config), 500);
                } else {
                    console.error('ePay: Widget script not available');
                    alert('Payment widget is not available. Please refresh the page.');
                }
                return;
            }

            showWidget(data.config);
        })
        .catch(error => {
            console.error('ePay: Error opening widget', error);
            alert('An error occurred. Please try again.');
        });
    }

    /**
     * Show payment widget
     */
    function showWidget(widgetConfig) {
        if (!window.halyk || !window.halyk.showPaymentWidget) {
            console.error('ePay: Widget not available');
            return;
        }

        // Create payment object
        const paymentObject = {
            invoiceId: widgetConfig.invoiceId,
            terminal: widgetConfig.terminal,
            amount: widgetConfig.amount,
            currency: widgetConfig.currency,
            language: widgetConfig.language,
            auth: widgetConfig.auth,
        };

        // Add optional fields
        if (widgetConfig.invoiceIdAlt) paymentObject.invoiceIdAlt = widgetConfig.invoiceIdAlt;
        if (widgetConfig.backLink) paymentObject.backLink = widgetConfig.backLink;
        if (widgetConfig.failureBackLink) paymentObject.failureBackLink = widgetConfig.failureBackLink;
        if (widgetConfig.postLink) paymentObject.postLink = widgetConfig.postLink;
        if (widgetConfig.failurePostLink) paymentObject.failurePostLink = widgetConfig.failurePostLink;
        if (widgetConfig.description) paymentObject.description = widgetConfig.description;
        if (widgetConfig.accountId) paymentObject.accountId = widgetConfig.accountId;
        if (widgetConfig.name) paymentObject.name = widgetConfig.name;
        if (widgetConfig.data) paymentObject.data = widgetConfig.data;

        // Callback function
        const callback = function(result) {
            console.log('ePay: Payment result', result);
            
            if (result.success) {
                // Handle success
                if (paymentObject.postLink) {
                    window.location.href = paymentObject.postLink;
                } else if (paymentObject.backLink) {
                    window.location.href = paymentObject.backLink;
                }
            } else {
                // Handle failure
                if (paymentObject.failurePostLink) {
                    window.location.href = paymentObject.failurePostLink;
                } else if (paymentObject.failureBackLink) {
                    window.location.href = paymentObject.failureBackLink;
                }
            }
        };

        // Show widget
        try {
            window.halyk.showPaymentWidget(paymentObject, callback);
        } catch (error) {
            console.error('ePay: Error showing widget', error);
            alert('Failed to open payment widget. Please try again.');
        }
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEpayWidget);
    } else {
        initEpayWidget();
    }
})();

