const test = cy.openmage.test.frontend.checkout.onepage;

/**
 * Selectors for the onepage checkout
 * @type {{}}
 */
test.config = {
    url: '/checkout/onepage/',
    title: 'Checkout',
    _title: '.page-title h1',
    login: {
        _section: '#opc-login',
        _buttonContinue: '#onepage-guest-register-button',
        __fields: {
            guest: { _: '#login\\:guest' },
            register: { _: '#login\\:register' },
            email: { _: '#login-email' },
            password: { _: '#login-password' },
        },
        _buttonLogin: '#checkout-step-login .col-2 .buttons-set button',
    },
    billing: {
        _section: '#opc-billing',
        _buttonContinue: '#billing-buttons-container button',
        _addressSelect: '#billing-address-select',
        __fields: {
            firstname: { _: '#billing\\:firstname' },
            lastname: { _: '#billing\\:lastname' },
            company: { _: '#billing\\:company' },
            email: { _: '#billing\\:email' },
            street1: { _: '#billing\\:street1' },
            city: { _: '#billing\\:city' },
            region: { _: '#billing\\:region_id' },
            postcode: { _: '#billing\\:postcode' },
            country: { _: '#billing\\:country_id' },
            telephone: { _: '#billing\\:telephone' },
            password: { _: '#billing\\:customer_password' },
            confirmation: { _: '#billing\\:confirm_password' },
            use_for_shipping: { _: '#billing\\:use_for_shipping_yes' },
        },
    },
    shippingMethod: {
        _section: '#opc-shipping_method',
        _buttonContinue: '#shipping-method-buttons-container button',
        _methods: '#checkout-shipping-method-load',
    },
    payment: {
        _section: '#opc-payment',
        _buttonContinue: '#payment-buttons-container button',
    },
    review: {
        _section: '#opc-review',
        _table: '#checkout-review-table',
        _totalsRows: '#checkout-review-table tfoot tr',
        _buttonPlaceOrder: '#review-buttons-container button.btn-checkout',
    },
}
