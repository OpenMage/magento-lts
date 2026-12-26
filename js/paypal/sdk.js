/**
 * OpenMage
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE_AFL.txt.
 * It is also available at https://opensource.org/license/afl-3-0-php
 *
 * @category    Varien
 * @package     js
 * @copyright   Copyright (c) 2026 The OpenMage Contributors (https://www.openmage.org)
 * @license     https://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

// Prototype.js replaces Array.prototype.entries with its Enumerable alias and then deletes it, leaving none;
// the PayPal SDK iterates arrays with it when a payment session starts.
if (typeof Array.prototype.entries !== 'function') {
    Object.defineProperty(Array.prototype, 'entries', {
        configurable: true,
        writable: true,
        value: function* entries() {
            for (let i = 0; i < this.length; i++) {
                yield [i, this[i]];
            }
        }
    });
}

/**
 * Loads the PayPal JavaScript SDK v6 once per page and renders the eligible
 * PayPal, Pay Later and PayPal Credit buttons into a container.
 */
class PayPalSdk {
    static scriptPromise = null;

    static instancePromises = new Map();

    static loadScript(url) {
        if (window.paypal?.createInstance) {
            return Promise.resolve();
        }

        if (!PayPalSdk.scriptPromise) {
            PayPalSdk.scriptPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = url;
                script.async = true;
                script.onload = () => resolve();
                script.onerror = () => {
                    // Let a later render retry instead of failing on the cached rejection forever.
                    PayPalSdk.scriptPromise = null;
                    script.remove();
                    reject(new Error('Failed to load PayPal SDK'));
                };
                document.head.appendChild(script);
            });
        }

        return PayPalSdk.scriptPromise;
    }

    /**
     * @param {object} config sdkUrl, clientId, pageType, locale, testBuyerCountry, buttons
     */
    static getInstance(config) {
        const components = ['paypal-payments'];
        (config.buttons || []).forEach(button => {
            if (button.component && !components.includes(button.component)) {
                components.push(button.component);
            }
        });

        const key = `${config.clientId}|${config.pageType}|${components.join(',')}|${config.testBuyerCountry || ''}`;
        if (!PayPalSdk.instancePromises.has(key)) {
            const promise = PayPalSdk.loadScript(config.sdkUrl).then(() => {
                const options = {
                    clientId: config.clientId,
                    components,
                    pageType: config.pageType
                };
                if (config.locale) {
                    options.locale = config.locale;
                }
                if (config.testBuyerCountry) {
                    options.testBuyerCountry = config.testBuyerCountry;
                }

                return window.paypal.createInstance(options);
            });
            promise.catch(() => PayPalSdk.instancePromises.delete(key));
            PayPalSdk.instancePromises.set(key, promise);
        }

        return PayPalSdk.instancePromises.get(key);
    }

    /**
     * Render the buttons the buyer is eligible for.
     *
     * The click handler calls handlers.validate() synchronously and starts the session right away with the
     * pending handlers.createOrder() promise: a long wait first loses the click's user activation and the
     * browser blocks the PayPal window.
     *
     * A local payment method also gets the payment fields it needs (the buyer's name). Their validation is the
     * one wait before the session starts, as in PayPal's own examples.
     *
     * @param {HTMLElement} container
     * @param {object} config sdkUrl, clientId, pageType, locale, currencyCode, amount, buttonType, payerName and
     *                        buttons: the funding sources the store offers as {source, label, tag, session,
     *                        component, fields}, in display order
     * @param {object} handlers validate(), createOrder(source) => Promise<{orderId}>, onApprove(data),
     *                          onCancel(data), onError(error)
     * @returns {Promise<{destroy: Function}>}
     */
    static async renderButtons(container, config, handlers) {
        const instance = await PayPalSdk.getInstance(config);
        const eligibilityOptions = { currencyCode: config.currencyCode };
        if (config.amount) {
            eligibilityOptions.amount = config.amount;
        }
        const methods = await instance.findEligibleMethods(eligibilityOptions);

        const sessions = [];
        const elements = [];
        (config.buttons || []).forEach(button => {
            if (typeof instance[button.session] !== 'function' || !methods.isEligible(button.source)) {
                return;
            }

            const element = document.createElement(button.tag);
            if (button.source === 'paypal' && config.buttonType) {
                element.type = config.buttonType;
            } else if (!button.component) {
                const details = methods.getDetails(button.source) || {};
                element.countryCode = details.countryCode;
                if (details.productCode) {
                    element.productCode = details.productCode;
                }
            }

            const session = instance[button.session]({
                onApprove: data => handlers.onApprove(data),
                onCancel: data => handlers.onCancel(data),
                onError: error => handlers.onError(error)
            });

            const fields = PayPalSdk.createPaymentFields(session, button.fields || [], config);

            element.addEventListener('click', async () => {
                if (!handlers.validate()) {
                    return;
                }

                try {
                    if (fields.length > 0 && !(await session.validate())) {
                        return;
                    }

                    await session.start({ presentationMode: 'auto' }, handlers.createOrder(button.source));
                } catch (error) {
                    if (!error?.handled) {
                        handlers.onError(error);
                    }
                }
            });

            sessions.push(session);
            elements.push(...fields, element);
        });

        if (elements.length === 0) {
            throw new Error('PayPal is not available for this purchase.');
        }

        elements.forEach(element => container.appendChild(element));

        return {
            destroy() {
                sessions.forEach(session => session.destroy());
                elements.forEach(element => element.remove());
            }
        };
    }

    /**
     * @param {object} session a local payment method session
     * @param {string[]} types payment field types, such as 'name'
     * @param {object} config payerName prefills the name field
     * @returns {HTMLElement[]}
     */
    static createPaymentFields(session, types, config) {
        if (typeof session.createPaymentFields !== 'function') {
            return [];
        }

        return types.map(type => {
            const options = { type };
            if (type === 'name' && config.payerName) {
                options.value = config.payerName;
            }

            const wrapper = document.createElement('div');
            wrapper.className = `paypal-payment-field paypal-payment-field-${type}`;
            wrapper.appendChild(session.createPaymentFields(options));
            return wrapper;
        });
    }
}

if (typeof window !== 'undefined') {
    window.PayPalSdk = PayPalSdk;
}
