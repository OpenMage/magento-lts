const test = cy.openmage.test.frontend.checkout.success;

/**
 * Selectors for the order success page
 * @type {{}}
 */
test.config = {
    url: '/checkout/onepage/success/',
    title: 'Your order has been received.',
    _title: '.page-title h1',
    _orderNumber: '.col-main p',
    orderNumberText: 'Your order # is:',
}
