/**
 * Storefront helpers shared by the frontend specs: test data, customer accounts, cart and onepage checkout.
 *
 * The data relies on the Magento 1.9.2.4 sample data that CI installs (`ddev openmage-install -q`).
 * Every spec creates its own customer with a random email address, so specs don't depend on each other.
 */

/**
 * Sample data products used by the storefront specs
 * @type {{simple: {}, simple2: {}, configurable: {}}}
 */
cy.openmage.frontend.products = {
    simple: {
        id: 397,
        sku: 'hde010',
        name: 'Madison Earbuds',
        url: '/madison-earbuds.html',
        price: 35,
    },
    simple2: {
        id: 395,
        sku: 'hde005',
        name: '8GB Memory Card',
        url: '/8gb-memory-card.html',
        price: 20,
    },
    configurable: {
        id: 404,
        sku: 'msj006c',
        name: 'Plaid Cotton Shirt',
        url: '/men/shirts/plaid-cotton-shirt-476.html',
        price: 160,
        options: {
            color: 'Red',
            size: 'M',
        },
    },
};

/**
 * Billing and shipping address for the checkout specs. The sample data taxes goods shipped to the US
 * at 8.25% for guests and at a state rate for logged-in customers (5.879% in Texas); shipping isn't taxed.
 * @type {{}}
 */
cy.openmage.frontend.address = {
    firstname: 'John',
    lastname: 'Doe',
    company: 'OpenMage',
    street1: '1 Main Street',
    city: 'Austin',
    region: 'Texas',
    postcode: '78701',
    country: 'US',
    telephone: '5125550100',
};

/**
 * Flat rate shipping is $5.00 per item in the sample data
 * @type {number}
 */
cy.openmage.frontend.flatRatePerItem = 5;

/**
 * Formats an amount the way the storefront prints USD prices
 * @param {number} amount
 * @returns {string}
 */
cy.openmage.frontend.price = (amount) => {
    return '$' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

/**
 * Reads the form key from a storefront page, for requests that bypass the UI
 * @param {string} url
 * @returns {Cypress.Chainable<string>}
 */
cy.openmage.frontend.formKey = (url = '/customer/account/login/') => {
    return cy.request(url).then((response) => {
        const match = response.body.match(/name="form_key" type="hidden" value="([^"]+)"|name="form_key" value="([^"]+)"/);
        expect(match, 'form_key on ' + url).to.not.equal(null);
        return match[1] || match[2];
    });
};

/**
 * Customer account helpers
 */
cy.openmage.frontend.customer = {
    password: 'veryl0ngpassw0rd',

    /**
     * Builds a customer with a unique email address
     * @param {{}} overrides
     * @returns {{firstname: string, lastname: string, email: string, password: string}}
     */
    build: (overrides = {}) => {
        return {
            firstname: 'John',
            lastname: 'Doe',
            email: cy.openmage.utils.generateRandomEmail(),
            password: cy.openmage.frontend.customer.password,
            ...overrides,
        };
    },

    /**
     * Registers the customer with a request to the registration form; the browser is logged in afterwards.
     * The registration form itself is covered by customer/account.cy.js.
     * @param {{}} customer
     */
    register: (customer) => {
        cy.log(`Registering ${customer.email}`);
        cy.openmage.frontend.formKey('/customer/account/create/').then((formKey) => {
            cy.request({
                method: 'POST',
                url: '/customer/account/createpost/',
                form: true,
                body: {
                    form_key: formKey,
                    firstname: customer.firstname,
                    lastname: customer.lastname,
                    email: customer.email,
                    password: customer.password,
                    confirmation: customer.password,
                },
                // Login renews the session ID: following the redirect in the same request would send the old cookie
                followRedirect: false,
            }).then((response) => {
                expect(response.status).to.eq(302);
                expect(response.headers.location, 'redirect after registration').to.match(/\/customer\/account\/(index\/)?$/);
            });
        });
        cy.openmage.frontend.customer.assertLoggedIn();
        // The sample data has active carts of customer IDs that don't exist yet: a new customer can inherit one
        cy.openmage.frontend.cart.empty();
    },

    /**
     * Logs in through the login form
     * @param {{}} customer
     */
    login: (customer) => {
        const login = cy.openmage.test.frontend.customer.login.config;
        cy.log(`Logging in as ${customer.email}`);
        cy.visit(login.url);
        cy.get(login.__fields.email._).clear().type(customer.email);
        cy.get(login.__fields.password._).clear().type(customer.password, { log: false });
        cy.get(login._buttonSubmit).click();
        cy.url().should('include', '/customer/account');
        cy.get('.welcome-msg').should('include.text', `${customer.firstname} ${customer.lastname}`);
    },

    /**
     * Registers a new customer once per spec and restores the logged-in session for every test
     * @param {{}} customer
     */
    session: (customer) => {
        cy.session(customer.email, () => {
            cy.openmage.frontend.customer.register(customer);
        }, {
            validate: () => {
                cy.openmage.frontend.customer.assertLoggedIn();
            },
        });
    },

    /**
     * Logs out and waits for the "You are now logged out" page
     */
    logout: () => {
        cy.visit('/customer/account/logout/');
        cy.url().should('include', '/customer/account/logoutSuccess');
    },

    /**
     * Checks that the session belongs to a logged-in customer: the account page doesn't redirect to the login page
     */
    assertLoggedIn: () => {
        cy.request({ url: '/customer/account/', followRedirect: false }).its('status').should('eq', 200);
    },

    /**
     * Saves a default billing and shipping address through the address form
     * @param {{}} address
     */
    addDefaultAddress: (address = cy.openmage.frontend.address) => {
        const book = cy.openmage.test.frontend.customer.address.config;
        cy.visit(book.new.url);
        cy.openmage.frontend.fillAddress(book.new.__fields, address);
        // The first address becomes the default one without checkboxes
        cy.get(book._form).then(($form) => {
            [book.new.__fields.default_billing._, book.new.__fields.default_shipping._].forEach((checkbox) => {
                if ($form.find(checkbox).length > 0) {
                    cy.get(checkbox).check();
                }
            });
        });
        cy.get(book._buttonSubmit).click();
        cy.openmage.validation.hasSuccessMessage('The address has been saved.');
    },
};

/**
 * Fills an address form; `fields` maps address keys to selectors
 * @param {{}} fields
 * @param {{}} address
 */
cy.openmage.frontend.fillAddress = (fields, address) => {
    cy.get(fields.firstname._).clear().type(address.firstname);
    cy.get(fields.lastname._).clear().type(address.lastname);
    if (fields.company !== undefined && address.company) {
        cy.get(fields.company._).clear().type(address.company);
    }
    cy.get(fields.street1._).clear().type(address.street1);
    cy.get(fields.country._).select(address.country);
    cy.get(fields.region._).should('be.visible').select(address.region);
    cy.get(fields.city._).clear().type(address.city);
    cy.get(fields.postcode._).clear().type(address.postcode);
    cy.get(fields.telephone._).clear().type(address.telephone);
};

/**
 * Shopping cart helpers
 */
cy.openmage.frontend.cart = {
    /**
     * Adds a product without required options to the cart from its product page
     * @param {{}} product
     * @param {number} qty
     */
    add: (product, qty = 1) => {
        const page = cy.openmage.test.frontend.catalog.product.config;
        cy.log(`Adding ${qty} x ${product.name} to the cart`);
        cy.visit(product.url);
        cy.get(page._qty).clear().type(String(qty));
        cy.get(page._buttonAddToCart).click();
        cy.openmage.frontend.cart.assertAdded(product);
    },

    /**
     * Empties the cart if it has items
     */
    empty: () => {
        const cart = cy.openmage.test.frontend.checkout.cart.config;
        cy.visit(cart.url);
        cy.get('body').then(($body) => {
            if ($body.find(cart._buttonEmpty).length > 0) {
                cy.get(cart._buttonEmpty).click();
            }
        });
        cy.get(cart._title).should('include.text', cart.emptyTitle);
    },

    /**
     * Checks the cart page after a product was added
     * @param {{}} product
     */
    assertAdded: (product) => {
        cy.url().should('include', cy.openmage.test.frontend.checkout.cart.config.url);
        cy.openmage.validation.hasSuccessMessage(`${product.name} was added to your shopping cart.`);
    },
};

/**
 * Onepage checkout helpers. Each step is an AJAX request; the helpers wait for it and for the next step to open.
 */
cy.openmage.frontend.checkout = {
    /**
     * Registers the AJAX routes of the onepage checkout; call before visiting the checkout
     */
    intercept: () => {
        ['saveMethod', 'saveBilling', 'saveShipping', 'saveShippingMethod', 'savePayment', 'saveOrder'].forEach((step) => {
            cy.intercept('POST', `**/checkout/onepage/${step}/**`).as(step);
        });
    },

    /**
     * Opens the checkout from the cart page
     */
    start: () => {
        const cart = cy.openmage.test.frontend.checkout.cart.config;
        const checkout = cy.openmage.test.frontend.checkout.onepage.config;
        cy.openmage.frontend.checkout.intercept();
        cy.visit(cart.url);
        cy.get(cart._buttonCheckout).first().click();
        cy.url().should('include', checkout.url);
        cy.get(checkout._title).should('include.text', checkout.title);
    },

    /**
     * Chooses "Checkout as Guest" or "Register" in the first step
     * @param {'guest'|'register'} method
     */
    method: (method) => {
        const checkout = cy.openmage.test.frontend.checkout.onepage.config;
        cy.get(checkout.login.__fields[method]._).check();
        cy.get(checkout.login._buttonContinue).click();
        cy.wait('@saveMethod');
        cy.get(checkout.billing._section).should('have.class', 'active');
    },

    /**
     * Fills and submits the billing step, shipping to the same address
     * @param {{}} address
     * @param {{email: string|undefined, password: string|undefined}} customer for guests and registrations
     */
    billing: (address, customer = {}) => {
        const billing = cy.openmage.test.frontend.checkout.onepage.config.billing;
        cy.get(billing._section).should('have.class', 'active');
        cy.openmage.frontend.fillAddress(billing.__fields, address);
        if (customer.email) {
            cy.get(billing.__fields.email._).clear().type(customer.email);
        }
        if (customer.password) {
            cy.get(billing.__fields.password._).type(customer.password, { log: false });
            cy.get(billing.__fields.confirmation._).type(customer.password, { log: false });
        }
        cy.get(billing.__fields.use_for_shipping._).check();
        cy.get(billing._buttonContinue).click();
        cy.wait('@saveBilling').its('response.statusCode').should('eq', 200);
    },

    /**
     * Selects a shipping or payment method. When only one method is available, the storefront hides its
     * pre-selected radio button and shows only the label.
     * @param {string} selector
     */
    selectRadio: (selector) => {
        cy.get(selector).then(($radio) => {
            if ($radio.is(':visible')) {
                cy.wrap($radio).check();
            } else {
                cy.get(`label[for="${$radio.attr('id')}"]`).should('be.visible');
                cy.wrap($radio).should('be.checked');
            }
        });
    },

    /**
     * Selects a shipping method and submits the step
     * @param {string} code, e.g. flatrate_flatrate
     */
    shippingMethod: (code = 'flatrate_flatrate') => {
        const step = cy.openmage.test.frontend.checkout.onepage.config.shippingMethod;
        cy.get(step._section).should('have.class', 'active');
        cy.openmage.frontend.checkout.selectRadio(`#s_method_${code}`);
        cy.get(step._buttonContinue).click();
        cy.wait('@saveShippingMethod').its('response.statusCode').should('eq', 200);
    },

    /**
     * Selects a payment method and submits the step
     * @param {string} code, e.g. cashondelivery
     */
    payment: (code = 'cashondelivery') => {
        const step = cy.openmage.test.frontend.checkout.onepage.config.payment;
        cy.get(step._section).should('have.class', 'active');
        cy.openmage.frontend.checkout.selectRadio(`#p_method_${code}`);
        cy.get(step._buttonContinue).click();
        cy.wait('@savePayment').its('response.statusCode').should('eq', 200);
    },

    /**
     * Checks totals rows, found by the label in their first cell
     * @param {string} rows selector of the totals rows, e.g. '#checkout-review-table tfoot tr'
     * @param {{subtotal: string|undefined, shipping: string|undefined, tax: string|undefined, grandTotal: string|undefined}} totals
     */
    assertTotals: (rows, totals) => {
        const labels = {
            subtotal: 'Subtotal',
            shipping: 'Shipping & Handling',
            tax: 'Tax',
            grandTotal: 'Grand Total',
        };
        Object.keys(totals).forEach((key) => {
            cy.get(rows)
                .filter((index, row) => row.cells.length > 0 && row.cells[0].textContent.trim().startsWith(labels[key]))
                .first()
                .find('.price')
                .last()
                .should('have.text', totals[key]);
        });
    },

    /**
     * Places the order from the review step and yields the order number shown on the success page
     * @returns {Cypress.Chainable<string>}
     */
    placeOrder: () => {
        const checkout = cy.openmage.test.frontend.checkout.onepage.config;
        cy.get(checkout.review._section).should('have.class', 'active');
        cy.get(checkout.review._buttonPlaceOrder).click();
        cy.wait('@saveOrder').its('response.body.success').should('eq', true);

        const success = cy.openmage.test.frontend.checkout.success.config;
        cy.url().should('include', success.url);
        cy.get(success._title).should('include.text', success.title);
        // Guests get the number as text, customers as a link to the order
        return cy.contains(success._orderNumber, success.orderNumberText).invoke('text').then((text) => {
            const match = text.match(/(\d+)\.\s*$/);
            expect(match, 'order number on the success page').to.not.equal(null);
            return cy.log(`Placed order #${match[1]}`).then(() => match[1]);
        });
    },
};
